<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Column;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\Mapping\ClassMetadata;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Psr\Cache\InvalidArgumentException;
use Sg\DatatablesBundle\Datatable\Column\Column;
use Sg\DatatablesBundle\Datatable\Column\ColumnBuilder;
use Sg\DatatablesBundle\Datatable\Column\MultiselectColumn;
use Symfony\Component\Routing\RouterInterface;
use Twig\Environment;

/**
 * Class ColumnBuilderTest
 *
 * @internal
 */
#[CoversClass(ColumnBuilder::class)]
final class ColumnBuilderTest extends TestCase
{
    /** @var ClassMetadata<object>&Stub */
    private $metadata;

    /** @var Environment&Stub */
    private $twig;

    /** @var RouterInterface&Stub */
    private $router;

    /** @var EntityManagerInterface&Stub */
    private $entityManager;

    /**
     * @return void
     * @throws \PHPUnit\Framework\MockObject\Exception
     */
    protected function setUp(): void
    {
        $this->metadata = self::createStub(ClassMetadata::class);
        $this->metadata->method('getName')->willReturn('App\Entity\Post');
        $this->metadata->method('getTypeOfField')->willReturn('string');

        $this->twig          = self::createStub(Environment::class);
        $this->router        = self::createStub(RouterInterface::class);
        $this->entityManager = self::createStub(EntityManagerInterface::class);
    }

    /**
     * @throws Exception|InvalidArgumentException
     */
    public function testAddBuildsAColumnWithResolvedTypeOfField(): void
    {
        $builder = new ColumnBuilder($this->metadata, $this->twig, $this->router, 'my_table', $this->entityManager);
        $builder->add('title', Column::class, ['title' => 'Title']);

        $columns = $builder->getColumns();
        self::assertCount(1, $columns);
        self::assertSame('title', $columns[0]->getDql());
        self::assertSame('string', $columns[0]->getTypeOfField());
        self::assertSame(0, $columns[0]->getIndex());
        self::assertSame(['title' => 0], $builder->getColumnNames());
    }

    /**
     * Regression test: removing a column used to leave every remaining
     * column's own $index stale (only columnNames was reindexed). Confirm
     * getIndex() always reflects the column's current array position.
     *
     * @throws Exception|InvalidArgumentException
     */
    public function testRemoveReindexesTheRemainingColumnsOwnIndex(): void
    {
        $builder = new ColumnBuilder($this->metadata, $this->twig, $this->router, 'my_table', $this->entityManager);
        $builder->add('title', Column::class);
        $builder->add('body', Column::class);
        $builder->add('summary', Column::class);

        $builder->remove('title');

        $columns = $builder->getColumns();
        self::assertCount(2, $columns);
        self::assertSame('body', $columns[0]->getDql());
        self::assertSame(0, $columns[0]->getIndex());
        self::assertSame('summary', $columns[1]->getDql());
        self::assertSame(1, $columns[1]->getIndex());
        self::assertSame(['body' => 0, 'summary' => 1], $builder->getColumnNames());
    }

    /**
     * Regression test for a bug fixed after this test suite first exposed
     * it: ColumnBuilder::addColumn() used to store unique columns keyed by
     * column *type* (`$this->uniqueColumns[$column->getColumnType()] =
     * $column`), so adding a second column of the same unique type silently
     * overwrote the first entry under that same key *before* the
     * uniqueness check ever ran, making the "Unique columns are only
     * allowed once" guard dead code. Fixed by detecting the collision at
     * the point of insertion, before the overwrite happens, and throwing
     * there instead of in a separate post-hoc checkUnique() pass.
     *
     * @throws InvalidArgumentException
     */
    public function testAddingASecondUniqueColumnThrows(): void
    {
        $builder = new ColumnBuilder($this->metadata, $this->twig, $this->router, 'my_table', $this->entityManager);
        $builder->add(null, MultiselectColumn::class, ['actions' => [[]]]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('ColumnBuilder::addColumn(): Unique columns are only allowed once.');
        $builder->add(null, MultiselectColumn::class, ['actions' => [[]]]);
    }

    /**
     * @throws Exception|InvalidArgumentException
     */
    public function testAddIfFalseSkipsTheColumn(): void
    {
        $builder = new ColumnBuilder($this->metadata, $this->twig, $this->router, 'my_table', $this->entityManager);
        $builder->add('title', Column::class, ['add_if' => static fn() => false]);

        self::assertCount(0, $builder->getColumns());
        self::assertSame([], $builder->getColumnNames());
    }

    /**
     * Regression test for a bug fixed after this test suite first exposed
     * it: addColumn() used to store the column's own array index as a raw
     * int into its 'data' property whenever both dql and data are null (the
     * normal case for an ActionColumn/MultiselectColumn, which never set
     * 'data' and require dql === null) - see the comment "Use the
     * Column-Index as data source for Columns with 'dql' === null" in
     * ColumnBuilder.php. But AbstractColumn::getData() is natively typed
     * `: ?string` in a strict_types=1 file, so returning that int
     * unconditionally threw a TypeError on every read - fatal for any real
     * datatable containing such a column the moment
     * Response/DatatableFormatter::runFormatter() called
     * `(string)$column->getData()`. Fixed by storing the index as a string.
     *
     * @throws Exception|InvalidArgumentException
     */
    public function testColumnWithoutDqlOrDataGetsItsIndexAsAStringDataValue(): void
    {
        $builder = new ColumnBuilder($this->metadata, $this->twig, $this->router, 'my_table', $this->entityManager);
        $builder->add(null, MultiselectColumn::class, ['actions' => [[]]]);

        self::assertSame('0', $builder->getColumns()[0]->getData());
    }
}
