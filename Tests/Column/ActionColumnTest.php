<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Column;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Column\ActionColumn;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

/**
 * Class ActionColumnTest
 *
 * @internal
 */
#[CoversClass(ActionColumn::class)]
final class ActionColumnTest extends TestCase
{
    /**
     * Regression test: ActionColumn::$actions needed an explicit `= []`
     * default. Without it, Symfony's PropertyAccessor detects the
     * addAction()/removeAction() pair and uses the adder/remover write
     * strategy, which calls getActions() *before* any action is added to
     * diff the old/new collections - fataling with "Return value must be
     * of type array, null returned" the moment set() resolves the
     * 'actions' option. This exercises exactly that code path.
     *
     * @throws TypesException
     */
    public function testSetViaOptionsResolverPopulatesActions(): void
    {
        $column = new ActionColumn();
        $column->initOptions();
        $column->setCustomDql(false);

        $column->set([
                         'actions' => [
                             ['route' => 'post_edit'],
                             ['route' => 'post_delete'],
                         ],
                     ]);

        self::assertCount(2, $column->getActions());
        self::assertSame('post_edit', $column->getActions()[0]->getRoute());
    }

    /**
     * @throws TypesException
     */
    public function testActionsOptionIsRequired(): void
    {
        $column = new ActionColumn();
        $column->initOptions();
        $column->setCustomDql(false);

        $this->expectException(Exception::class);
        $column->set([]);
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testSetActionsThrowsOnAnEmptyArray(): void
    {
        $column = new ActionColumn();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('ActionColumn::setActions(): The actions array should contain at least one element.');

        $column->setActions([]);
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testAddDataToOutputArrayInitializesTheSharedActionsBucketOnce(): void
    {
        $column = new ActionColumn();
        $column->setDatatableName('my_table');
        $column->addAction(['route' => 'post_edit']);
        $column->setIndex(3);

        $row = [];
        $column->addDataToOutputArray($row);

        self::assertArrayHasKey('sg_datatables_actions', $row);
        self::assertArrayHasKey(3, $row['sg_datatables_actions']);
    }

    /**
     * @throws TypesException
     * @throws \PHPUnit\Framework\MockObject\Exception
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function testRenderSingleFieldResolvesRouteParametersFromTheRow(): void
    {
        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
             ->method('render')
             ->with(
                 '@SgDatatables/render/action.html.twig',
                 self::callback(
                     static fn(array $vars) => $vars['route_parameters'][0]['id'] === 42,
                 ),
             )
             ->willReturn('<a>edit</a>');

        $column = new ActionColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['actions' => [['route' => 'post_edit', 'route_parameters' => ['id' => 'id']]]]);
        $column->setTwig($twig);
        $column->setIndex(0);

        $row = ['id' => 42];
        $column->addDataToOutputArray($row);
        $column->renderSingleField($row);

        self::assertSame('<a>edit</a>', $row[0]);
    }

    /**
     * @throws Exception
     */
    public function testRenderToManyIsNeverCallable(): void
    {
        $column = new ActionColumn();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('ActionColumn::renderToMany(): This function should never be called.');

        $row = [];
        $column->renderToMany($row);
    }

    /**
     * @return void
     */
    public function testOrderableAndSearchableAreAlwaysFalse(): void
    {
        $column = new ActionColumn();

        self::assertFalse($column->getOrderable());
        self::assertFalse($column->getSearchable());
    }

    /**
     * @return void
     */
    public function testIsNotASelectColumn(): void
    {
        $column = new ActionColumn();

        self::assertFalse($column->isSelectColumn());
    }

    /**
     * @return void
     */
    public function testDqlConstraintOnlyAcceptsNull(): void
    {
        $column = new ActionColumn();

        self::assertTrue($column->dqlConstraint(null));
        self::assertFalse($column->dqlConstraint('anything'));
    }

    /**
     * @throws TypesException
     */
    public function testRemoveActionRemovesExactlyThatInstance(): void
    {
        $column = new ActionColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['actions' => [['route' => 'a'], ['route' => 'b']]]);

        $toRemove = $column->getActions()[0];
        $column->removeAction($toRemove);

        self::assertCount(1, $column->getActions());
        self::assertSame('b', array_values($column->getActions())[0]->getRoute());
    }
}
