<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Column;

use Doctrine\DBAL\Types\Exception\TypesException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Column\BooleanColumn;
use Sg\DatatablesBundle\Datatable\Filter\SelectFilter;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

/**
 * Class BooleanColumnTest
 *
 * @internal
 */
#[CoversClass(BooleanColumn::class)]
final class BooleanColumnTest extends TestCase
{
    /**
     * @throws TypesException
     */
    public function testDefaultFilterIsASelectFilterWithYesNoOptions(): void
    {
        $column = new BooleanColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['dql' => 'active', 'data' => 'active']);

        self::assertInstanceOf(SelectFilter::class, $column->getFilter());
    }

    /**
     * The 'true_label'/'false_label' normalizer only falls back to the
     * RENDER_TRUE_VALUE/RENDER_FALSE_VALUE constants when no icon is set.
     *
     * @throws TypesException
     */
    public function testTrueAndFalseLabelsDefaultToRenderConstantsWithoutAnIcon(): void
    {
        $column = new BooleanColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['dql' => 'active', 'data' => 'active']);

        self::assertSame(BooleanColumn::RENDER_TRUE_VALUE, $column->getTrueLabel());
        self::assertSame(BooleanColumn::RENDER_FALSE_VALUE, $column->getFalseLabel());
    }

    /**
     * @throws TypesException
     */
    public function testTrueLabelStaysNullWhenATrueIconIsConfigured(): void
    {
        $column = new BooleanColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['dql' => 'active', 'data' => 'active', 'true_icon' => 'fa-check']);

        self::assertNull($column->getTrueLabel());
    }

    /**
     * @throws Exception
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws TypesException
     */
    public function testRenderSingleFieldRendersTheBooleanTemplate(): void
    {
        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
             ->method('render')
             ->with(
                 '@SgDatatables/render/boolean.html.twig',
                 self::callback(
                     static fn(array $vars) => $vars['data'] === true,
                 ),
             )
             ->willReturn('<i class="fa-check"></i>');

        $column = new BooleanColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['dql' => 'active', 'data' => 'active']);
        $column->setCustomDql(true);
        $column->setTwig($twig);

        $row = ['active' => true];
        $column->renderSingleField($row);

        self::assertSame('<i class="fa-check"></i>', $row['active']);
    }

    /**
     * @throws TypesException
     * @throws Exception
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function testRenderToManyRendersEveryEntry(): void
    {
        $twig = self::createStub(Environment::class);
        $twig->method('render')->willReturn('<i></i>');

        $column = new BooleanColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['dql' => 'flags.active', 'data' => 'flags[].active']);
        $column->setTwig($twig);

        $row = [
            'flags' => [
                ['active' => true],
                ['active' => false],
            ],
        ];

        $column->renderToMany($row);

        self::assertSame('<i></i>', $row['flags'][0]['active']);
        self::assertSame('<i></i>', $row['flags'][1]['active']);
    }

    /**
     * @return void
     */
    public function testGetCellContentTemplate(): void
    {
        $column = new BooleanColumn();

        self::assertSame('@SgDatatables/render/boolean.html.twig', $column->getCellContentTemplate());
    }
}
