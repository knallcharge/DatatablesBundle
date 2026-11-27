<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Column;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Column\Column;
use Sg\DatatablesBundle\Datatable\Editable\TextEditable;
use Sg\DatatablesBundle\Datatable\Filter\TextFilter;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

/**
 * Class ColumnTest
 *
 * @internal
 */
#[CoversClass(Column::class)]
final class ColumnTest extends TestCase
{
    /**
     * @throws TypesException
     */
    public function testDefaultFilterIsATextFilter(): void
    {
        $column = new Column();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['dql' => 'title', 'data' => 'title']);

        self::assertInstanceOf(TextFilter::class, $column->getFilter());
        self::assertNull($column->getEditable());
    }

    /**
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws TypesException
     * @throws \PHPUnit\Framework\MockObject\Exception
     * @throws Exception
     */
    public function testRenderSingleFieldRendersEditableContentWhenConfigured(): void
    {
        $twig = self::createStub(Environment::class);
        $twig->method('render')->willReturn('<a>rendered</a>');

        $column = new Column();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['dql' => 'title', 'data' => 'title']);
        $column->setTwig($twig);
        $column->setDatatableName('my_table');
        $column->setEditable(new TextEditable()->set([]));

        $row = ['title' => 'Hello', 'id' => 42];
        $column->renderSingleField($row);

        self::assertSame('<a>rendered</a>', $row['title']);
    }

    /**
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws TypesException
     * @throws \PHPUnit\Framework\MockObject\Exception
     */
    public function testRenderSingleFieldLeavesRowUntouchedWithoutAnEditable(): void
    {
        $twig = $this->createMock(Environment::class);
        $twig->expects($this->never())->method('render');

        $column = new Column();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['dql' => 'title', 'data' => 'title']);
        $column->setTwig($twig);

        $row = ['title' => 'Hello'];
        $column->renderSingleField($row);

        self::assertSame('Hello', $row['title']);
    }

    /**
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws TypesException
     * @throws \PHPUnit\Framework\MockObject\Exception
     * @throws Exception
     */
    public function testRenderToManyRendersEveryEntryOfAToManyEditableField(): void
    {
        $twig = self::createStub(Environment::class);
        $twig->method('render')->willReturn('<a>x</a>');

        $column = new Column();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['dql' => 'comments.text', 'data' => 'comments[].text']);
        $column->setTwig($twig);
        $column->setDatatableName('my_table');
        $column->setEditable(new TextEditable()->set([]));

        $row = [
            'id'       => 99,
            'comments' => [
                ['text' => 'first', 'id' => 1],
                ['text' => 'second', 'id' => 2],
            ],
        ];

        $column->renderToMany($row);

        self::assertSame('<a>x</a>', $row['comments'][0]['text']);
        self::assertSame('<a>x</a>', $row['comments'][1]['text']);
    }

    /**
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws TypesException
     */
    public function testRenderPostCreateDatatableJsContentIsNullWithoutAnEditable(): void
    {
        $column = new Column();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['dql' => 'title', 'data' => 'title']);

        self::assertNull($column->renderPostCreateDatatableJsContent());
    }

    /**
     * @throws TypesException
     * @throws \PHPUnit\Framework\MockObject\Exception
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws Exception
     */
    public function testRenderPostCreateDatatableJsContentRendersWithAnEditable(): void
    {
        $twig = self::createStub(Environment::class);
        $twig->method('render')->willReturn('<script></script>');

        $column = new Column();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['dql' => 'title', 'data' => 'title']);
        $column->setTwig($twig);
        $column->setDatatableName('my_table');
        $column->setEntityClassName('App\Entity\Post');
        $column->setEditable(new TextEditable()->set([]));

        self::assertSame('<script></script>', $column->renderPostCreateDatatableJsContent());
    }

    /**
     * @return void
     */
    public function testGetCellContentTemplate(): void
    {
        $column = new Column();

        self::assertSame('@SgDatatables/render/column.html.twig', $column->getCellContentTemplate());
    }

    /**
     * Regression test: EditableTrait::setEditable() must reject a 2-element
     * array whose keys are not 0 and 1 with a clear Exception, not an
     * uncaught "Undefined array key" warning.
     *
     * @throws TypesException
     */
    public function testSetEditableRejectsANonContiguousArray(): void
    {
        $column = new Column();
        $column->initOptions();
        $column->setCustomDql(false);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('EditableTrait::setEditable(): Set a Editable class.');

        $column->setEditable([1 => TextEditable::class, 2 => []]);
    }

    /**
     * @throws TypesException
     */
    public function testSetEditableRejectsAWrongSizeArray(): void
    {
        $column = new Column();
        $column->initOptions();
        $column->setCustomDql(false);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('EditableTrait::setEditable(): Two arguments expected.');

        $column->setEditable([TextEditable::class]);
    }

    /**
     * @throws TypesException
     * @throws Exception
     */
    public function testSetEditableAcceptsAClassNameAndOptionsArray(): void
    {
        $column = new Column();
        $column->initOptions();
        $column->setCustomDql(false);

        $column->setEditable([TextEditable::class, []]);

        self::assertInstanceOf(TextEditable::class, $column->getEditable());
    }

    /**
     * Regression test: FilterableTrait::setFilter() must reject a 2-element
     * array whose keys are not 0 and 1 with a clear Exception.
     *
     * @throws TypesException
     */
    public function testSetFilterRejectsANonContiguousArray(): void
    {
        $column = new Column();
        $column->initOptions();
        $column->setCustomDql(false);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('AbstractColumn::setFilter(): Set a Filter class.');

        $column->setFilter([1 => TextFilter::class, 2 => []]);
    }

    /**
     * @throws TypesException
     */
    public function testSetFilterRejectsAMissingOptionsArray(): void
    {
        $column = new Column();
        $column->initOptions();
        $column->setCustomDql(false);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('AbstractColumn::setFilter(): Set an options array.');

        $column->setFilter([0 => TextFilter::class, 2 => []]);
    }
}
