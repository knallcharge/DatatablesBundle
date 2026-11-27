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

namespace Sg\DatatablesBundle\Datatable\Column;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\Mapping\ClassMetadata;
use Doctrine\Persistence\Mapping\MappingException;
use Exception;
use Psr\Cache\InvalidArgumentException;
use ReflectionException;
use Sg\DatatablesBundle\Datatable\Factory;
use Symfony\Component\Routing\RouterInterface;
use Twig\Environment;

use function array_key_exists;
use function count;

/**
 * Class ColumnBuilder
 */
class ColumnBuilder
{
    /**
     * The class metadata.
     *
     * @var ClassMetadata<object>
     */
    private $metadata;

    /**
     * The Twig Environment.
     *
     * @var Environment
     */
    private $twig;

    /**
     * The router.
     *
     * @var RouterInterface
     */
    private $router;

    /**
     * The name of the associated Datatable.
     *
     * @var string
     */
    private $datatableName;

    /**
     * The doctrine orm entity manager service.
     *
     * @var EntityManagerInterface
     */
    private $entityManager;

    /**
     * The generated Columns.
     *
     * @var array<int, AbstractColumn>
     */
    private $columns;

    /**
     * This variable stores the array of column names as keys and column ids as values
     * in order to perform search column id by name.
     *
     * @var array<string, int>
     */
    private $columnNames;

    /**
     * Unique Columns.
     *
     * @var array<string, AbstractColumn>
     */
    private $uniqueColumns;

    /**
     * The fully-qualified class name of the entity (e.g. AppBundle\Entity\Post).
     *
     * @var string
     */
    private $entityClassName;

    /**
     * @param ClassMetadata<object> $metadata
     * @param string                $datatableName
     */
    public function __construct(ClassMetadata $metadata, Environment $twig, RouterInterface $router, $datatableName, EntityManagerInterface $entityManager)
    {
        $this->metadata      = $metadata;
        $this->twig          = $twig;
        $this->router        = $router;
        $this->datatableName = $datatableName;
        $this->entityManager = $entityManager;

        $this->columns         = [];
        $this->columnNames     = [];
        $this->uniqueColumns   = [];
        $this->entityClassName = $metadata->getName();
    }

    //-------------------------------------------------
    // Builder
    //-------------------------------------------------

    /**
     * Add Column.
     *
     * @param string|null            $dql
     * @param ColumnInterface|string $class
     * @param array<string, mixed>   $options
     *
     * @return $this
     * @throws Exception
     * @throws InvalidArgumentException
     */
    public function add($dql, $class, array $options = []): self
    {
        $column = Factory::create($class, ColumnInterface::class);
        $column->initOptions();

        $this->handleDqlProperties($dql, $options, $column);
        $this->setEnvironmentProperties($column);
        $column->set($options);

        $this->setTypeProperties($dql, $column);
        $this->addColumn($dql, $column);

        $this->checkUnique();

        return $this;
    }

    /**
     * Remove Column.
     *
     * @param string|null $dql
     *
     * @return $this
     */
    public function remove($dql): self
    {
        foreach ($this->columns as $column) {
            if ($column->getDql() === $dql) {
                $this->removeColumn($dql, $column);

                break;
            }
        }

        return $this;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return array<int, AbstractColumn>
     */
    public function getColumns(): array
    {
        return $this->columns;
    }

    /**
     * @return array<string, int>
     */
    public function getColumnNames(): array
    {
        return $this->columnNames;
    }

    /**
     * Get a unique Column by his type.
     *
     * @param string $columnType
     *
     * @return mixed|null
     */
    public function getUniqueColumn($columnType)
    {
        return $this->uniqueColumns[$columnType] ?? null;
    }

    //-------------------------------------------------
    // Helper
    //-------------------------------------------------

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
     * Get metadata from association.
     *
     * @param string                $association
     * @param ClassMetadata<object> $metadata
     *
     * @return ClassMetadata<object>
     *
     * @throws Exception
     */
    private function getMetadataFromAssociation($association, ClassMetadata $metadata): ClassMetadata
    {
        $targetClass = $metadata->getAssociationTargetClass($association);

        return $this->getMetadata($targetClass);
    }

    /**
     * @param ClassMetadata<object> $metadata
     * @param AbstractColumn        $column
     * @param string                $field
     *
     * @return void
     */
    private function setTypeOfField(ClassMetadata $metadata, AbstractColumn $column, $field): void
    {
        if ($column->getTypeOfField() === null) {
            $column->setTypeOfField($metadata->getTypeOfField($field));
        }

        $column->setOriginalTypeOfField($metadata->getTypeOfField($field));
    }

    /**
     * Handle dql properties.
     *
     * @param string               $dql
     * @param array<string, mixed> $options
     * @param AbstractColumn       $column
     *
     * @return void
     * @throws Exception
     */
    private function handleDqlProperties($dql, array $options, AbstractColumn $column): void
    {
        // the Column 'data' property has normally the same value as 'dql'
        $column->setData($dql);

        if (array_key_exists('dql', $options) && $options['dql'] !== null) {
            $column->setCustomDql(true);
        } else {
            $column->setCustomDql(false);
            $column->setDql($dql);
        }
    }

    /**
     * Set environment properties.
     *
     * @param AbstractColumn $column
     *
     * @return void
     */
    private function setEnvironmentProperties(AbstractColumn $column): void
    {
        $column->setDatatableName($this->datatableName);
        $column->setEntityClassName($this->entityClassName);
        $column->setTwig($this->twig);
        $column->setRouter($this->router);
    }

    /**
     * Sets some types.
     *
     * @param string         $dql
     * @param AbstractColumn $column
     *
     * @return void
     * @throws Exception
     */
    private function setTypeProperties($dql, AbstractColumn $column): void
    {
        if ($column->isSelectColumn() === true && $column->isCustomDql() === false) {
            $metadata = $this->metadata;
            $parts    = explode('.', $dql);
            // add associations types
            if ($column->isAssociation() === true) {
                while (count($parts) > 1) {
                    $currentPart = array_shift($parts);

                    // @noinspection PhpUndefinedMethodInspection
                    $column->addTypeOfAssociation($metadata->getAssociationMapping($currentPart)['type']);
                    $metadata = $this->getMetadataFromAssociation($currentPart, $metadata);
                }
            } else {
                $column->setTypeOfAssociation(null);
            }

            // set the type of the field
            $this->setTypeOfField($metadata, $column, $parts[0]);
        } else {
            $column->setTypeOfAssociation(null);
            $column->setOriginalTypeOfField(null);
        }
    }

    /**
     * Adds a Column.
     *
     * @param string|null    $dql
     * @param AbstractColumn $column
     *
     * @return void
     */
    private function addColumn($dql, AbstractColumn $column): void
    {
        if ($column->callAddIfClosure() === true) {
            $this->columns[] = $column;
            $index           = count($this->columns) - 1;

            if ($dql !== null) {
                $this->columnNames[$dql] = $index;
            }

            $column->setIndex($index);

            // Use the Column-Index as data source for Columns with 'dql' === null
            if ($column->getDql() === null && $column->getData() === null) {
                $column->setData($index);
            }

            if ($column->isUnique() === true) {
                $this->uniqueColumns[$column->getColumnType()] = $column;
            }
        }
    }

    /**
     * Removes a Column.
     *
     * @param string|null    $dql
     * @param AbstractColumn $column
     *
     * @return void
     */
    private function removeColumn($dql, AbstractColumn $column): void
    {
        // Remove column from columns
        foreach ($this->columns as $index => $existingColumn) {
            if ($existingColumn === $column) {
                unset($this->columns[$index]);
                $this->columns = array_values($this->columns);

                break;
            }
        }

        // Remove column from columnNames
        if ($dql !== null && array_key_exists($dql, $this->columnNames)) {
            unset($this->columnNames[$dql]);
        }

        // Reindex columnNames and the columns' own indices
        foreach ($this->columns as $index => $existingColumn) {
            $columnDql = $existingColumn->getDql();

            if ($columnDql !== null) {
                $this->columnNames[$columnDql] = $index;
            }

            $existingColumn->setIndex($index);
        }

        // Remove column from uniqueColumns
        foreach ($this->uniqueColumns as $index => $existingColumn) {
            if ($existingColumn === $column) {
                unset($this->uniqueColumns[$index]);
                $this->uniqueColumns = array_values($this->uniqueColumns);

                break;
            }
        }
    }

    /**
     * Check unique.
     *
     * @return void
     * @throws Exception
     *
     */
    private function checkUnique(): void
    {
        $unique = $this->uniqueColumns;

        if (count(array_unique($unique)) < count($unique)) {
            throw new Exception('ColumnBuilder::checkUnique(): Unique columns are only allowed once.');
        }
    }
}
