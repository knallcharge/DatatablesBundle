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

namespace Sg\DatatablesBundle\Tests\Response;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadataFactory;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\Mapping\ClassMetadata;
use Exception;
use Override;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Psr\Cache\InvalidArgumentException;
use ReflectionClass;
use Sg\DatatablesBundle\Datatable\Ajax;
use Sg\DatatablesBundle\Datatable\Column\ColumnBuilder;
use Sg\DatatablesBundle\Datatable\DatatableInterface;
use Sg\DatatablesBundle\Datatable\Features;
use Sg\DatatablesBundle\Datatable\Options;
use Sg\DatatablesBundle\Response\DatatableQueryBuilder;

/**
 * Class DatatableQueryBuilderTest
 *
 * @internal
 */
#[CoversNothing]
final class DatatableQueryBuilderTest extends TestCase
{
    /** @var EntityManagerInterface&Stub */
    private $entityManager;

    /** @var ClassMetadataFactory&Stub */
    private $classMetadataFactory;

    /** @var Connection&Stub */
    private $connection;

    /** @var QueryBuilder&MockObject */
    private $queryBuilder;

    /** @var ClassMetadata<object>&Stub */
    private $classMetadata;

    /** @var ReflectionClass<object>&Stub */
    private $reflectionClass;

    /** @var ColumnBuilder&Stub */
    private $columnBuilder;

    /** @var Options&Stub */
    private $options;

    /** @var Features&Stub */
    private $features;

    /** @var Ajax&Stub */
    private $ajax;

    /** @var DatatableInterface&Stub */
    private $dataTable;

    /**
     * {@inheritdoc}
     */
    #[Override]
    protected function setUp(): void
    {
        $this->entityManager        = self::createStub(EntityManagerInterface::class);
        $this->classMetadataFactory = self::createStub(ClassMetadataFactory::class);
        $this->connection           = self::createStub(Connection::class);
        $this->queryBuilder         = $this->createMock(QueryBuilder::class);
        $this->classMetadata        = self::createStub(ClassMetadata::class);
        $this->reflectionClass      = self::createStub(ReflectionClass::class);
        $this->columnBuilder        = self::createStub(ColumnBuilder::class);
        $this->options              = self::createStub(Options::class);
        $this->features             = self::createStub(Features::class);
        $this->ajax                 = self::createStub(Ajax::class);
        $this->dataTable            = self::createStub(DatatableInterface::class);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function testUsingAPrefixedAliasWhenShortNameIsAReservedWord(): void
    {
        $entityName = '\App\Entity\Order';
        $shortName  = 'Order';
        $this->queryBuilder->expects($this->once())->method('from')->with($entityName, '_order')->willReturn($this->queryBuilder);

        $this->getDataTableQueryBuilder($entityName, $shortName);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function testUsingTheSortNameWhenShortNameIsNotAReservedWord(): void
    {
        $entityName = '\App\Entity\Account';
        $shortName  = 'Account';
        $this->queryBuilder->expects($this->once())->method('from')->with($entityName, 'account')->willReturn($this->queryBuilder);

        $this->getDataTableQueryBuilder($entityName, $shortName);
    }

    /**
     * @param array<string, mixed> $requestParams
     *
     * @throws InvalidArgumentException
     */
    private function getDataTableQueryBuilder(string $entityName, string $shortName, array $requestParams = []): DatatableQueryBuilder
    {
        $this->reflectionClass->method('getShortName')->willReturn($shortName);
        $this->classMetadata->method('getReflectionClass')->willReturn($this->reflectionClass);
        $this->classMetadata->method('getIdentifierFieldNames')->willReturn([]);
        $this->classMetadataFactory->method('getMetadataFor')->willReturn($this->classMetadata);
        $this->connection->method('getDatabasePlatform')->willReturn(new MySQLPlatform());
        $this->entityManager->method('getMetadataFactory')->willReturn($this->classMetadataFactory);
        $this->entityManager->method('createQueryBuilder')->willReturn($this->queryBuilder);
        $this->entityManager->method('getConnection')->willReturn($this->connection);
        $this->columnBuilder->method('getColumns')->willReturn([]);
        $this->columnBuilder->method('getColumnNames')->willReturn([]);
        $this->dataTable->method('getEntity')->willReturn($entityName);
        $this->dataTable->method('getEntityManager')->willReturn($this->entityManager);
        $this->dataTable->method('getColumnBuilder')->willReturn($this->columnBuilder);
        $this->dataTable->method('getOptions')->willReturn($this->options);
        $this->dataTable->method('getFeatures')->willReturn($this->features);
        $this->dataTable->method('getAjax')->willReturn($this->ajax);

        return new DatatableQueryBuilder($requestParams, $this->dataTable);
    }

    /**
     * This session added `MAX_PAGE_LENGTH`: an explicit "show all" request
     * (`length = -1`) is now capped at 10000 rows instead of being truly
     * unbounded.
     *
     * @throws InvalidArgumentException
     * @throws Exception
     */
    public function testSetLimitCapsShowAllRequestAtMaxPageLength(): void
    {
        $this->queryBuilder->method('from')->willReturn($this->queryBuilder);
        $this->queryBuilder->expects($this->once())->method('setFirstResult')->with(0)->willReturn($this->queryBuilder);
        $this->queryBuilder->expects($this->once())->method('setMaxResults')->with(DatatableQueryBuilder::MAX_PAGE_LENGTH)->willReturn($this->queryBuilder);

        $qb = $this->getDataTableQueryBuilder('\App\Entity\Account', 'Account', ['start' => 0, 'length' => DatatableQueryBuilder::DISABLE_PAGINATION]);
        $qb->getBuiltQb();
    }

    /**
     * A normal, explicit page length under the cap is passed through unchanged.
     *
     * @throws InvalidArgumentException
     * @throws Exception
     */
    public function testSetLimitPassesThroughAnOrdinaryPageLength(): void
    {
        $this->queryBuilder->method('from')->willReturn($this->queryBuilder);
        $this->queryBuilder->expects($this->once())->method('setFirstResult')->with(20)->willReturn($this->queryBuilder);
        $this->queryBuilder->expects($this->once())->method('setMaxResults')->with(10)->willReturn($this->queryBuilder);

        $qb = $this->getDataTableQueryBuilder('\App\Entity\Account', 'Account', ['start' => 20, 'length' => 10]);
        $qb->getBuiltQb();
    }
}
