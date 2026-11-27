<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Response;

use ArrayIterator;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Exception;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Column\Column;
use Sg\DatatablesBundle\Datatable\Column\ColumnBuilder;
use Sg\DatatablesBundle\Datatable\DatatableInterface;
use Sg\DatatablesBundle\Response\DatatableFormatter;

/**
 * Class DatatableFormatterTest
 *
 * Covers `runFormatter()`'s column-data remapping. This session found and fixed a real
 * order-dependency bug here: two previously-separate full passes over the column list
 * (custom-DQL alias unwrapping, then dql->data remapping) had been merged into a single
 * per-column pass, so a plain column's own raw key could be consumed before an earlier
 * custom-DQL column's alias-unwrapping step ran. The fix restored the two separate passes.
 * `Column` instances are used directly (via their public setters, bypassing the full
 * `OptionsResolver` flow) since `addDataToOutputArray()`/`renderCellContent()` short-circuit
 * safely without an `editable` configured, so no Twig/accessor wiring is needed.
 *
 * @internal
 */
#[CoversClass(DatatableFormatter::class)]
#[AllowMockObjectsWithoutExpectations]
final class DatatableFormatterTest extends TestCase
{
    /** @var DatatableInterface&Stub */
    private $dataTable;

    /** @var ColumnBuilder&Stub */
    private $columnBuilder;

    /**
     * @return void
     * @throws \PHPUnit\Framework\MockObject\Exception
     */
    protected function setUp(): void
    {
        $this->dataTable     = self::createStub(DatatableInterface::class);
        $this->columnBuilder = self::createStub(ColumnBuilder::class);
        $this->dataTable->method('getColumnBuilder')->willReturn($this->columnBuilder);
        $this->dataTable->method('getLineFormatter')->willReturn(null);
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testCustomDqlAliasUnwrappingAndDqlToDataRemappingBothApply(): void
    {
        $authorColumn = new Column();
        $authorColumn->setData('author.name');
        $authorColumn->setCustomDql(true);
        $authorColumn->setSentInResponse(true);

        $statusColumn = new Column();
        $statusColumn->setData('statusLabel');
        $statusColumn->setCustomDql(false);
        $statusColumn->setDql('status_code');
        $statusColumn->setSentInResponse(true);

        $this->columnBuilder->method('getColumns')->willReturn([$authorColumn, $statusColumn]);

        $paginator = $this->createPaginatorStub([
                                                    ['author_name' => 'Alice', 'status_code' => 'active'],
                                                ]);

        $formatter = new DatatableFormatter();
        $formatter->runFormatter($paginator, $this->dataTable);

        $row = $formatter->getOutput()['data'][0];

        self::assertSame('Alice', $row['author']['name']);
        self::assertArrayNotHasKey('author_name', $row);
        self::assertSame('active', $row['statusLabel']);
        self::assertArrayNotHasKey('status_code', $row);
    }

    /**
     * @return void
     * @throws \PHPUnit\Framework\MockObject\Exception
     */
    public function testCustomDqlUnwrappingIsOrderIndependent(): void
    {
        // Two independent custom-DQL columns: declaring them in either order must fully
        // unwrap both, since pass 1 now iterates every column for isCustomDql() before
        // pass 2 (dql->data remapping) ever runs for any column.
        $authorColumn = new Column();
        $authorColumn->setData('author.name');
        $authorColumn->setCustomDql(true);
        $authorColumn->setSentInResponse(true);

        $categoryColumn = new Column();
        $categoryColumn->setData('category.title');
        $categoryColumn->setCustomDql(true);
        $categoryColumn->setSentInResponse(true);

        $rawRow = ['author_name' => 'Alice', 'category_title' => 'News'];

        foreach ([[$authorColumn, $categoryColumn], [$categoryColumn, $authorColumn]] as $columns) {
            $this->columnBuilder = self::createStub(ColumnBuilder::class);
            $this->columnBuilder->method('getColumns')->willReturn($columns);
            $this->dataTable = self::createStub(DatatableInterface::class);
            $this->dataTable->method('getColumnBuilder')->willReturn($this->columnBuilder);
            $this->dataTable->method('getLineFormatter')->willReturn(null);

            $paginator = $this->createPaginatorStub([$rawRow]);

            $formatter = new DatatableFormatter();
            $formatter->runFormatter($paginator, $this->dataTable);

            $row = $formatter->getOutput()['data'][0];

            self::assertSame('Alice', $row['author']['name']);
            self::assertSame('News', $row['category']['title']);
        }
    }

    /**
     * @return void
     */
    public function testPartialColumnsStoredInKeyZeroAreMergedIntoRow(): void
    {
        $column = new Column();
        $column->setCustomDql(false);
        $column->setData('title');
        $column->setSentInResponse(true);

        $this->columnBuilder->method('getColumns')->willReturn([$column]);

        $paginator = $this->createPaginatorStub([
                                                    [0 => ['title' => 'Hello', 'extra' => 'value'], 'title' => 'ignored'],
                                                ]);

        $formatter = new DatatableFormatter();
        $formatter->runFormatter($paginator, $this->dataTable);

        $row = $formatter->getOutput()['data'][0];

        self::assertArrayNotHasKey(0, $row);
        self::assertSame('Hello', $row['title']);
        self::assertSame('value', $row['extra']);
    }

    /**
     * @return void
     * @throws \PHPUnit\Framework\MockObject\Exception
     */
    public function testLineFormatterIsAppliedToEachRow(): void
    {
        $column = new Column();
        $column->setCustomDql(false);
        $column->setData('title');
        $column->setSentInResponse(true);

        $this->columnBuilder->method('getColumns')->willReturn([$column]);
        $this->dataTable = self::createStub(DatatableInterface::class);
        $this->dataTable->method('getColumnBuilder')->willReturn($this->columnBuilder);
        $this->dataTable->method('getLineFormatter')->willReturn(static function (array $row): array {
            $row['title'] = strtoupper((string)$row['title']);

            return $row;
        });

        $paginator = $this->createPaginatorStub([['title' => 'hello']]);

        $formatter = new DatatableFormatter();
        $formatter->runFormatter($paginator, $this->dataTable);

        self::assertSame('HELLO', $formatter->getOutput()['data'][0]['title']);
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testColumnNotSentInResponseIsRemovedFromOutput(): void
    {
        $visibleColumn = new Column();
        $visibleColumn->setCustomDql(false);
        $visibleColumn->setData('title');
        $visibleColumn->setSentInResponse(true);

        $hiddenColumn = new Column();
        $hiddenColumn->setCustomDql(false);
        $hiddenColumn->setData('secretField');
        $hiddenColumn->setDql('secretField');
        $hiddenColumn->setSentInResponse(false);

        $this->columnBuilder->method('getColumns')->willReturn([$visibleColumn, $hiddenColumn]);

        $paginator = $this->createPaginatorStub([
                                                    ['title' => 'Hello', 'secretField' => 'topsecret'],
                                                ]);

        $formatter = new DatatableFormatter();
        $formatter->runFormatter($paginator, $this->dataTable);

        $row = $formatter->getOutput()['data'][0];

        self::assertSame('Hello', $row['title']);
        self::assertArrayNotHasKey('secretField', $row);
    }

    /**
     * @param array<int, array<array-key, mixed>> $rows
     *
     * @return Paginator<mixed>&Stub
     */
    private function createPaginatorStub(array $rows): Paginator
    {
        $paginator = $this->getMockBuilder(Paginator::class)
                          ->disableOriginalConstructor()
                          ->onlyMethods(['getIterator'])
                          ->getMock();

        $paginator->method('getIterator')->willReturn(new ArrayIterator($rows));

        return $paginator;
    }
}
