<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Column;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Column\ColumnInterface;
use Sg\DatatablesBundle\Datatable\Column\MultiselectColumn;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

/**
 * Class MultiselectColumnTest
 *
 * @internal
 */
#[CoversClass(MultiselectColumn::class)]
final class MultiselectColumnTest extends TestCase
{
    /**
     * @return void
     */
    public function testIsUnique(): void
    {
        $column = new MultiselectColumn();

        self::assertTrue($column->isUnique());
    }

    /**
     */
    public function testAllowedPositionsAreFirstOrLast(): void
    {
        $column = new MultiselectColumn();

        self::assertSame([0, ColumnInterface::LAST_POSITION], $column->allowedPositions());
    }

    /**
     * @throws TypesException
     */
    public function testAddDataToOutputArraySetsTheCheckboxVisibilityFlag(): void
    {
        $column = new MultiselectColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['actions' => [[]]]);

        $row = [];
        $column->addDataToOutputArray($row);

        self::assertTrue($row['sg_datatables_cbox']);
    }

    /**
     * @throws TypesException
     */
    public function testSetAttributesRejectsTypeAndValueKeys(): void
    {
        $column = new MultiselectColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->setDatatableName('my_table');

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('MultiselectColumn::setAttributes(): The type attribute is not supported.');

        $column->setAttributes(['type' => 'checkbox']);
    }

    /**
     * @throws Exception
     */
    public function testSetAttributesMergesNameAndClass(): void
    {
        $column = new MultiselectColumn();
        $column->setDatatableName('my_table');

        $column->setAttributes(['class' => 'extra']);

        $attributes = $column->getAttributes();
        self::assertSame('sg-datatables-my_table-multiselect-checkbox[]', $attributes['name']);
        self::assertSame('sg-datatables-my_table-multiselect-checkbox extra', $attributes['class']);
    }

    /**
     * @throws TypesException
     * @throws \PHPUnit\Framework\MockObject\Exception
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function testRenderSingleFieldConvertsBooleanValueToInt(): void
    {
        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
             ->method('render')
             ->with(
                 '@SgDatatables/render/multiselect.html.twig',
                 self::callback(
                     static fn(array $vars) => $vars['value'] === 1,
                 ),
             )
             ->willReturn('<input type="checkbox">');

        $column = new MultiselectColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['actions' => [[]], 'value' => 'active']);
        $column->setTwig($twig);
        $column->setIndex(0);

        $row = ['active' => true, 'sg_datatables_cbox' => true];
        $column->renderSingleField($row);

        self::assertSame('<input type="checkbox">', $row[0]);
    }

    /**
     * @return void
     */
    public function testGetColumnTypeIsMultiselect(): void
    {
        $column = new MultiselectColumn();

        self::assertSame('multiselect', $column->getColumnType());
    }
}
