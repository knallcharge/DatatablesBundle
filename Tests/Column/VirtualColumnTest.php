<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Column;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Column\VirtualColumn;

/**
 * Class VirtualColumnTest
 *
 * @internal
 */
#[CoversClass(VirtualColumn::class)]
final class VirtualColumnTest extends TestCase
{
    /**
     * @return void
     */
    public function testIsNotASelectColumn(): void
    {
        $column = new VirtualColumn();

        self::assertFalse($column->isSelectColumn());
    }

    /**
     * @return void
     */
    public function testGetColumnTypeIsVirtual(): void
    {
        $column = new VirtualColumn();

        self::assertSame('virtual', $column->getColumnType());
    }

    /**
     * @throws TypesException
     */
    public function testOrderableThrowsWithoutAnOrderColumn(): void
    {
        $column = new VirtualColumn();
        $column->initOptions();
        $column->setCustomDql(false);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('VirtualColumn::configureOptions(): For the orderable option, order_column should not be null.');

        $column->set(['orderable' => true]);
    }

    /**
     * @throws TypesException
     */
    public function testSearchableThrowsWithoutASearchColumn(): void
    {
        $column = new VirtualColumn();
        $column->initOptions();
        $column->setCustomDql(false);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('VirtualColumn::configureOptions(): For the searchable option, search_column should not be null.');

        $column->set(['searchable' => true]);
    }

    /**
     * @throws TypesException
     */
    public function testOrderableIsAcceptedWithAnOrderColumn(): void
    {
        $column = new VirtualColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['orderable' => true, 'order_column' => 'realColumn']);

        self::assertTrue($column->getOrderable());
        self::assertSame('realColumn', $column->getOrderColumn());
    }

    /**
     * @throws TypesException
     */
    public function testDefaultsAreNotOrderableOrSearchable(): void
    {
        $column = new VirtualColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set([]);

        self::assertFalse($column->getOrderable());
        self::assertFalse($column->getSearchable());
        self::assertNull($column->getOrderColumn());
        self::assertNull($column->getSearchColumn());
    }
}
