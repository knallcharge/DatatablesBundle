<?php
declare(strict_types=1);

/*
 * This file is part of the SgDatatablesBundle package.
 *
 * (c) stwe <https://github.com/stwe/DatatablesBundle>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Sg\DatatablesBundle\Response;

use Doctrine\DBAL\Exception as DBALException;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\Mapping\ClassMetadata;
use Doctrine\Persistence\Mapping\MappingException;
use Exception;
use Psr\Cache\InvalidArgumentException;
use ReflectionException;
use Sg\DatatablesBundle\Datatable\Ajax;
use Sg\DatatablesBundle\Datatable\Column\AbstractColumn;
use Sg\DatatablesBundle\Datatable\Column\ColumnInterface;
use Sg\DatatablesBundle\Datatable\Column\VirtualColumn;
use Sg\DatatablesBundle\Datatable\DatatableInterface;
use Sg\DatatablesBundle\Datatable\Features;
use Sg\DatatablesBundle\Datatable\Filter\AbstractFilter;
use Sg\DatatablesBundle\Datatable\Filter\FilterInterface;
use Sg\DatatablesBundle\Datatable\Options;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessor;

use function array_key_exists;
use function count;
use function func_get_args;
use function in_array;

/**
 * Class DatatableQueryBuilder
 */
final class DatatableQueryBuilder
{
    /**
     * @internal
     */
    public const int DISABLE_PAGINATION = -1;

    /**
     * Hard upper bound on the number of rows a single page can return,
     * applied even to an explicit "show all" (DISABLE_PAGINATION) request,
     * so a client cannot force the whole table to be materialized at once.
     *
     * @internal
     */
    public const int MAX_PAGE_LENGTH = 10000;

    /**
     * Fallback page length used when the client omits 'length' entirely.
     *
     * @internal
     */
    public const int DEFAULT_PAGE_LENGTH = 10;

    /**
     * @internal
     */
    public const int INIT_PARAMETER_COUNTER = 100;

    /**
     * Kept well below INIT_PARAMETER_COUNTER so the global-search and
     * individual-filtering placeholder ranges never overlap.
     *
     * @internal
     */
    public const int INIT_GLOBAL_SEARCH_PARAMETER_COUNTER = 0;

    /**
     * $_GET or $_POST parameters.
     *
     * @var array<string, mixed>
     */
    private $requestParams;

    /**
     * The EntityManager.
     *
     * @var EntityManagerInterface
     */
    private $entityManager;

    /**
     * The short name of the entity.
     *
     * @var string
     */
    private $entityShortName;

    /**
     * The class metadata for $entityName.
     *
     * @var ClassMetadata<object>
     */
    private $metadata;

    /**
     * The root ID of the entity.
     *
     * @var string|null
     */
    private $rootEntityIdentifier;

    /**
     * The QueryBuilder.
     *
     * @var QueryBuilder
     */
    private $qb;

    /**
     * The PropertyAccessor.
     * Provides functions to read and write from/to an object or array using a simple string notation.
     *
     * @var PropertyAccessor
     */
    private $accessor;

    /**
     * All Columns of the Datatable.
     *
     * @var array<int, AbstractColumn>
     */
    private $columns;

    /**
     * Contains all Columns to create a SELECT FROM statement.
     *
     * @var array<int|string, array<int, string>>
     */
    private $selectColumns;

    /**
     * Contains an information for each Column, whether to search in it.
     *
     * @var array<int|string, array<int, string>|null>
     */
    private $searchColumns;

    /**
     * Contains an information about each column, whether it is sortable.
     *
     * @var array<int|string, array<int, string>|null>
     */
    private $orderColumns;

    /**
     * Contains all informations to create joins.
     *
     * @var array<string, array<string, string>>
     */
    private $joins;

    /**
     * The Datatable Options instance.
     *
     * @var Options
     */
    private $options;

    /**
     * The Datatable Features instance.
     *
     * @var Features
     */
    private $features;

    /**
     * The Datatable Ajax instance.
     *
     * @var Ajax
     */
    private $ajax;

    /**
     * Flag indicating state of query cache for records retrieval. This value is passed to Query object when it is
     * prepared. Default value is false.
     *
     * @var bool
     */
    private $useQueryCache = false;

    /**
     * Flag indicating state of query cache for records counting. This value is passed to Query object when it is
     * created. Default value is false.
     *
     * @var bool
     */
    private $useCountQueryCache = false;

    /**
     * Arguments to pass when configuring result cache on query for records retrieval. Those arguments are used when
     * calling useResultCache method on Query object when one is created.
     *
     * @var array<int, mixed>
     */
    private $useResultCacheArgs = [false];

    /**
     * Arguments to pass when configuring result cache on query for counting records. Those arguments are used when
     * calling useResultCache method on Query object when one is created.
     *
     * @var array<int, mixed>
     */
    private $useCountResultCacheArgs = [false];

    /**
     * @var array<string, int>
     */
    private $columnNames;

    //-------------------------------------------------
    // Ctor. && Init column arrays
    //-------------------------------------------------
    /**
     * @param array<string, mixed> $requestParams
     *
     * @throws Exception
     * @throws InvalidArgumentException
     */
    public function __construct(array $requestParams, DatatableInterface $datatable)
    {
        $this->requestParams = $requestParams;

        $this->entityManager = $datatable->getEntityManager();

        $this->metadata        = $this->getMetadata($datatable->getEntity());
        $this->entityShortName = $this->getSafeName(mb_strtolower($this->metadata->getReflectionClass()->getShortName()));

        $this->rootEntityIdentifier = $this->getIdentifier($this->metadata);

        $this->qb       = $this->entityManager->createQueryBuilder()->from($datatable->getEntity(), $this->entityShortName);
        $this->accessor = PropertyAccess::createPropertyAccessor();

        $this->columns     = $datatable->getColumnBuilder()->getColumns();
        $this->columnNames = $datatable->getColumnBuilder()->getColumnNames();

        $this->selectColumns = [];
        $this->searchColumns = [];
        $this->orderColumns  = [];
        $this->joins         = [];

        $this->options  = $datatable->getOptions();
        $this->features = $datatable->getFeatures();
        $this->ajax     = $datatable->getAjax();

        $this->initColumnArrays();
    }

    //-------------------------------------------------
    // Public
    //-------------------------------------------------

    /**
     * Build query.
     *
     * @return $this
     * @deprecated no longer used by internal code
     *
     */
    public function buildQuery(): self
    {
        return $this;
    }

    /**
     * @return QueryBuilder
     */
    public function getQb(): QueryBuilder
    {
        return $this->qb;
    }

    /**
     * @param QueryBuilder $qb
     *
     * @return $this
     */
    public function setQb($qb): self
    {
        $this->qb = $qb;

        return $this;
    }

    /**
     * Get the built qb.
     *
     * @return QueryBuilder
     * @throws Exception
     */
    public function getBuiltQb(): QueryBuilder
    {
        $qb = clone $this->qb;

        $this->setSelectFrom($qb);
        $this->setJoins($qb);
        $this->setWhere($qb);
        $this->setOrderBy($qb);
        $this->setLimit($qb);

        return $qb;
    }

    /**
     * Constructs a Query instance.
     *
     * @return Query
     * @throws Exception
     */
    public function execute(): Query
    {
        $qb = $this->getBuiltQb();

        $query = $qb->getQuery();
        $query->setHydrationMode(AbstractQuery::HYDRATE_ARRAY)->useQueryCache($this->useQueryCache);
        if (array_key_exists(0, $this->useResultCacheArgs) && $this->useResultCacheArgs[0] === true) {
            $query->enableResultCache($this->useResultCacheArgs[1] ?? null);
        }

        return $query;
    }

    /**
     * Query results before filtering.
     *
     * @return int
     * @throws NoResultException
     * @throws NonUniqueResultException
     */
    public function getCountAllResults(): int
    {
        $qb = clone $this->qb;
        $qb->select('count(distinct ' . $this->entityShortName . '.' . ($this->rootEntityIdentifier ?? '') . ')');
        $qb->resetDQLPart('orderBy');
        $this->setJoins($qb);

        $query = $qb->getQuery();
        $query->useQueryCache($this->useCountQueryCache);
        if (array_key_exists(0, $this->useCountResultCacheArgs) && $this->useCountResultCacheArgs[0] === true) {
            $query->enableResultCache($this->useCountResultCacheArgs[1] ?? null);
        }

        return !$qb->getDQLPart('groupBy')
            ? (int)$query->getSingleScalarResult()
            // avoid hydrating full entities just to count the result rows
            : count($query->getResult(AbstractQuery::HYDRATE_SCALAR));
    }

    /**
     * Defines whether query used for records retrieval should use query cache if available.
     *
     * @param bool $bool
     *
     * @return $this
     */
    public function useQueryCache($bool): self
    {
        $this->useQueryCache = $bool;

        return $this;
    }

    /**
     * Defines whether query used for counting records should use query cache if available.
     *
     * @param bool $bool
     *
     * @return $this
     */
    public function useCountQueryCache($bool): self
    {
        $this->useCountQueryCache = $bool;

        return $this;
    }

    /**
     * Set wheter or not to cache result of records retrieval query and if so, for how long and under which ID. Method is
     * consistent with {@see AbstractQuery::useResultCache} method.
     *
     * @param bool        $bool          flag defining whether use caching or not
     * @param int|null    $lifetime      lifetime of cache in seconds
     * @param string|null $resultCacheId string identifier for result cache if left empty ID will be generated by Doctrine
     *
     * @return $this
     */
    public function useResultCache($bool, $lifetime = null, $resultCacheId = null): self
    {
        $this->useResultCacheArgs = func_get_args();

        return $this;
    }

    /**
     * Set wheter or not to cache result of records counting query and if so, for how long and under which ID. Method is
     * consistent with {@see AbstractQuery::useResultCache} method.
     *
     * @param bool        $bool          flag defining whether use caching or not
     * @param int|null    $lifetime      lifetime of cache in seconds
     * @param string|null $resultCacheId string identifier for result cache if left empty ID will be generated by Doctrine
     *
     * @return $this
     */
    public function useCountResultCache($bool, $lifetime = null, $resultCacheId = null): self
    {
        $this->useCountResultCacheArgs = func_get_args();

        return $this;
    }

    /**
     * Init column arrays for select, search, order and joins.
     *
     * @return void
     * @throws Exception
     * @throws InvalidArgumentException
     */
    private function initColumnArrays(): void
    {
        foreach ($this->columns as $key => $column) {
            $dql  = $column->getDql();
            $data = $column->getData();

            $currentPart  = $this->entityShortName;
            $currentAlias = $currentPart;
            $metadata     = $this->metadata;

            if ($column->isCustomDql() === true) {
                $columnAlias = str_replace('.', '_', $data);

                // Select
                $selectDql = preg_replace('/\{([\w]+)\}/', '$1', $dql);
                $this->addSelectColumn(null, ($selectDql ?? '') . ' ' . $columnAlias);
                // Order on alias column name
                $this->addOrderColumn($column, null, $columnAlias);
                // Fix subqueries alias duplication
                $searchDql = preg_replace('/\{([\w]+)\}/', '$1_search', $dql);
                $this->addSearchColumn($column, null, $searchDql);
            } elseif ($column->isSelectColumn() === true) {
                $parts = explode('.', $dql);

                while (count($parts) > 1) {
                    $previousPart  = $currentPart;
                    $previousAlias = $currentAlias;

                    $currentPart  = array_shift($parts);
                    $currentAlias = ($previousPart === $this->entityShortName ? '' : $previousPart . '_') . $currentPart;
                    $currentAlias = $this->getSafeName($currentAlias);

                    if (!array_key_exists($previousAlias . '.' . $currentPart, $this->joins)) {
                        $this->addJoin($previousAlias . '.' . $currentPart, $currentAlias, $column->getJoinType());
                    }

                    $metadata = $this->setIdentifierFromAssociation($currentAlias, $currentPart, $metadata);
                }

                $this->addSelectColumn($currentAlias, $this->getIdentifier($metadata));
                $this->addSelectColumn($currentAlias, $parts[0]);
                $this->addSearchOrderColumn($column, $currentAlias, $parts[0]);
            } else {
                // Add Order-Field for VirtualColumn
                if ($column instanceof VirtualColumn && $column->getOrderable() === true) {
                    $orderColumns = (array)$column->getOrderColumn();
                    foreach ($orderColumns as $orderColumn) {
                        $orderParts = explode('.', $orderColumn);
                        if (count($orderParts) < 2) {
                            $orderColumnName = $orderColumn;
                            if (!array_key_exists($orderColumnName, $this->columnNames)
                                || $this->accessor->getValue($this->columns[$this->columnNames[$orderColumnName]], 'customDql') === null) {
                                $orderColumn = $this->entityShortName . '.' . $orderColumnName;
                            }
                        }
                        $this->orderColumns[$key][] = $orderColumn;
                    }
                } else {
                    $this->orderColumns[] = null;
                }

                // Add Search-Field for VirtualColumn
                if ($column instanceof VirtualColumn && $column->getSearchable() === true) {
                    $searchColumns = (array)$column->getSearchColumn();
                    foreach ($searchColumns as $searchColumn) {
                        $searchParts = explode('.', $searchColumn);
                        if (count($searchParts) < 2) {
                            $searchColumn = $this->entityShortName . '.' . $searchColumn;
                        }
                        $this->searchColumns[$key][] = $searchColumn;
                    }
                } else {
                    $this->searchColumns[] = null;
                }
            }
        }
    }

    //-------------------------------------------------
    // Private/Public - Setup query
    //-------------------------------------------------

    /**
     * Set select from.
     *
     * @param QueryBuilder $qb
     *
     * @return void
     */
    private function setSelectFrom(QueryBuilder $qb): void
    {
        foreach ($this->selectColumns as $tableName => $tableFields) {
            if ($tableName === 0 || $tableName === '' || $tableName === '0') {
                $qb->addSelect($tableFields);
            } else {
                $qb->addSelect($tableName);
            }
        }
    }

    /**
     * @param QueryBuilder $qb
     *
     * @return void
     */
    private function setJoins(QueryBuilder $qb): void
    {
        foreach ($this->joins as $key => $value) {
            $qb->{$value['type']}($key, $value['alias']);
        }
    }

    /**
     * Searching / Filtering.
     * Construct the WHERE clause for server-side processing SQL query.
     *
     * @param QueryBuilder $qb
     *
     * @return void
     */
    private function setWhere(QueryBuilder $qb): void
    {
        // global filtering
        if (array_key_exists('search', $this->requestParams) && $this->requestParams['search'] !== null && $this->requestParams['search']['value'] !== '') {
            $orExpr = $qb->expr()->orX();

            $globalSearch     = $this->requestParams['search']['value'];
            $globalSearchType = $this->options->getGlobalSearchType();
            $parameterCounter = self::INIT_GLOBAL_SEARCH_PARAMETER_COUNTER;

            foreach ($this->columns as $key => $column) {
                if ($this->isSearchableColumn($column) === true) {
                    /** @var AbstractFilter $filter */
                    $filter            = $this->accessor->getValue($column, 'filter');
                    $searchType        = $globalSearchType;
                    $searchFields      = (array)$this->searchColumns[$key];
                    $searchValue       = $globalSearch;
                    $searchTypeOfField = $column->getTypeOfField();
                    foreach ($searchFields as $searchField) {
                        $orExpr = $filter->addOrExpression($orExpr, $qb, $searchType, $searchField, $searchValue, $searchTypeOfField, $parameterCounter);
                    }
                }
            }

            if ($orExpr->count() > 0) {
                $qb->andWhere($orExpr);
            }
        }

        // individual filtering
        if ($this->accessor->getValue($this->options, 'individualFiltering') === true) {
            $andExpr = $qb->expr()->andX();

            $parameterCounter = self::INIT_PARAMETER_COUNTER;

            foreach ($this->columns as $key => $column) {
                if ($this->isSearchableColumn($column) === true) {
                    if (array_key_exists($key, $this->requestParams['columns']) === false) {
                        continue;
                    }

                    $searchValue = $this->requestParams['columns'][$key]['search']['value'];

                    if ($searchValue !== '' && $searchValue !== null) {
                        /** @var FilterInterface $filter */
                        $filter            = $this->accessor->getValue($column, 'filter');
                        $searchFields      = (array)$this->searchColumns[$key];
                        $searchTypeOfField = $column->getTypeOfField();
                        foreach ($searchFields as $searchField) {
                            $andExpr = $filter->addAndExpression($andExpr, $qb, $searchField, $searchValue, $searchTypeOfField, $parameterCounter);
                        }
                    }
                }
            }

            if ($andExpr->count() > 0) {
                $qb->andWhere($andExpr);
            }
        }
    }

    /**
     * Ordering.
     * Construct the ORDER BY clause for server-side processing SQL query.
     *
     * @param QueryBuilder $qb
     *
     * @return void
     */
    private function setOrderBy(QueryBuilder $qb): void
    {
        if (array_key_exists('order', $this->requestParams) && $this->requestParams['order'] !== null && count($this->requestParams['order'])) {
            foreach ($this->requestParams['order'] as $orderIndex => $orderValue) {
                $columnIdx = (int)$orderValue['column'];

                if (!array_key_exists($columnIdx, $this->requestParams['columns']) || !array_key_exists($columnIdx, $this->orderColumns)) {
                    continue;
                }

                $requestColumn = $this->requestParams['columns'][$columnIdx];

                if ($requestColumn['orderable'] === 'true') {
                    $columnNames    = (array)$this->orderColumns[$columnIdx];
                    $orderDirection = $this->requestParams['order'][$orderIndex]['dir'];

                    foreach ($columnNames as $columnName) {
                        $qb->addOrderBy($columnName, $orderDirection);
                    }
                }
            }
        }
    }

    /**
     * Paging.
     * Construct the LIMIT clause for server-side processing SQL query.
     *
     * @param QueryBuilder $qb
     *
     * @return void
     * @throws Exception
     */
    private function setLimit(QueryBuilder $qb): void
    {
        if ($this->features->getPaging() === true || $this->features->getPaging() === null) {
            if (array_key_exists('start', $this->requestParams) && $this->requestParams['start'] !== null) {
                $length = (array_key_exists(
                        'length',
                        $this->requestParams,
                    ) && $this->requestParams['length'] !== null) ? (int)$this->requestParams['length'] : self::DEFAULT_PAGE_LENGTH;
                $length = self::DISABLE_PAGINATION === $length ? self::MAX_PAGE_LENGTH : max(0, min($length, self::MAX_PAGE_LENGTH));

                $qb->setFirstResult(max(0, (int)$this->requestParams['start']))->setMaxResults($length);
            }
        } elseif ($this->ajax->getPipeline() > 0) {
            throw new Exception('DatatableQueryBuilder::setLimit(): For disabled paging, the ajax Pipeline-Option must be turned off.');
        }
    }

    //-------------------------------------------------
    // Private - Helper
    //-------------------------------------------------

    /**
     * Set identifier from association.
     *
     * @author Gaultier Boniface <https://github.com/wysow>
     *
     * @param array<int|string, mixed>|string $association
     * @param string                          $key
     * @param ClassMetadata<object>|null      $metadata
     *
     * @return ClassMetadata<object>
     *
     * @throws Exception
     */
    private function setIdentifierFromAssociation($association, $key, $metadata = null): ClassMetadata
    {
        if ($metadata === null) {
            $metadata = $this->metadata;
        }

        $targetEntityClass = $metadata->getAssociationTargetClass($key);
        $targetMetadata    = $this->getMetadata($targetEntityClass);
        $this->addSelectColumn($association, $this->getIdentifier($targetMetadata));

        return $targetMetadata;
    }

    /**
     * Add select column.
     *
     * @param string $columnTableName
     * @param string $data
     *
     * @return void
     */
    private function addSelectColumn($columnTableName, $data): void
    {
        $columnTableName = (string)$columnTableName;

        if (array_key_exists($columnTableName, $this->selectColumns) && $this->selectColumns[$columnTableName] !== null) {
            if (!in_array($data, $this->selectColumns[$columnTableName], true)) {
                $this->selectColumns[$columnTableName][] = $data;
            }
        } else {
            $this->selectColumns[$columnTableName][] = $data;
        }
    }

    /**
     * Add order column.
     *
     * @param object $column
     * @param string $columnTableName
     * @param string $data
     *
     * @return void
     */
    private function addOrderColumn($column, $columnTableName, $data): void
    {
        $this->accessor->getValue($column, 'orderable') === true ? $this->orderColumns[] = ($columnTableName ? $columnTableName . '.' : '') . $data : $this->orderColumns[] = null;
    }

    /**
     * Add search column.
     *
     * @param object $column
     * @param string $columnTableName
     * @param string $data
     *
     * @return void
     */
    private function addSearchColumn($column, $columnTableName, $data): void
    {
        $this->accessor->getValue(
            $column,
            'searchable',
        ) === true ? $this->searchColumns[] = ($columnTableName ? $columnTableName . '.' : '') . $data : $this->searchColumns[] = null;
    }

    /**
     * Add search/order column.
     *
     * @param object $column
     * @param string $columnTableName
     * @param string $data
     *
     * @return void
     */
    private function addSearchOrderColumn($column, $columnTableName, $data): void
    {
        $this->addOrderColumn($column, $columnTableName, $data);
        $this->addSearchColumn($column, $columnTableName, $data);
    }

    /**
     * Add join.
     *
     * @param string $columnTableName
     * @param string $alias
     * @param string $type
     *
     * @return void
     */
    private function addJoin($columnTableName, $alias, $type): void
    {
        $this->joins[$columnTableName] = [
            'alias' => $alias,
            'type'  => $type,
        ];
    }

    /**
     * @param string $entityName
     *
     * @return ClassMetadata<object>
     * @throws ReflectionException
     * @throws Exception
     */
    private function getMetadata($entityName): ClassMetadata
    {
        try {
            $metadata = $this->entityManager->getMetadataFactory()->getMetadataFor($entityName);
        } catch (MappingException $exception) {
            throw new Exception('DatatableQueryBuilder::getMetadata(): Given object ' . $entityName . ' is not a Doctrine Entity.', previous: $exception);
        }

        return $metadata;
    }

    /**
     * Get safe name.
     *
     * @param string $name
     *
     * @return string
     */
    private function getSafeName($name): string
    {
        try {
            $reservedKeywordsList = $this->entityManager->getConnection()->getDatabasePlatform()?->getReservedKeywordsList();
            $isReservedKeyword    = $reservedKeywordsList->isKeyword($name);
        } catch (DBALException) {
            $isReservedKeyword = false;
        }

        return $isReservedKeyword ? "_$name" : $name;
    }

    /**
     * @param ClassMetadata<object> $metadata
     *
     * @return string|null
     */
    private function getIdentifier(ClassMetadata $metadata): ?string
    {
        $identifiers = $metadata->getIdentifierFieldNames();

        return array_shift($identifiers);
    }

    /**
     * Is searchable column.
     *
     * @param ColumnInterface $column
     *
     * @return bool
     */
    private function isSearchableColumn(ColumnInterface $column): bool
    {
        $searchColumn = $this->accessor->getValue($column, 'dql') !== null && $this->accessor->getValue($column, 'searchable') === true;

        if ($this->options->isSearchInNonVisibleColumns() === false) {
            return $searchColumn && $this->accessor->getValue($column, 'visible') === true;
        }

        return $searchColumn;
    }
}
