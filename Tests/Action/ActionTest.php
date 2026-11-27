<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Action;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Action\Action;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

/**
 * Class ActionTest
 *
 * Also exercises HtmlContainerTrait and RenderIfTrait, both used by Action.
 *
 * @internal
 */
#[CoversClass(Action::class)]
final class ActionTest extends TestCase
{
    /**
     * @return void
     * @throws TypesException
     */
    public function testDefaults(): void
    {
        $action = new Action('post_datatable');
        $action->set([]);

        self::assertSame('post_datatable', $action->getDatatableName());
        self::assertNull($action->getRoute());
        self::assertNull($action->getRouteParameters());
        self::assertNull($action->getIcon());
        self::assertNull($action->getLabel());
        self::assertFalse($action->isConfirm());
        self::assertNull($action->getConfirmMessage());
        self::assertNull($action->getAttributes());
        self::assertFalse($action->isButton());
        self::assertNull($action->getButtonValue());
        self::assertFalse($action->isButtonValuePrefix());
        self::assertNull($action->getStartHtml());
        self::assertNull($action->getEndHtml());
        self::assertTrue($action->callRenderIfClosure());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testSetViaOptionsResolver(): void
    {
        $action = new Action('post_datatable');
        $action->set([
                         'route'               => 'post_show',
                         'route_parameters'    => ['id' => 'id'],
                         'icon'                => 'fa-eye',
                         'label'               => 'Show',
                         'confirm'             => true,
                         'confirm_message'     => 'Are you sure?',
                         'attributes'          => ['data-foo' => 'bar'],
                         'button'              => true,
                         'button_value'        => 'show',
                         'button_value_prefix' => true,
                         'start_html'          => '<div>',
                         'end_html'            => '</div>',
                     ]);

        self::assertSame('post_show', $action->getRoute());
        self::assertSame(['id' => 'id'], $action->getRouteParameters());
        self::assertSame('fa-eye', $action->getIcon());
        self::assertSame('Show', $action->getLabel());
        self::assertTrue($action->isConfirm());
        self::assertSame('Are you sure?', $action->getConfirmMessage());
        self::assertSame(['data-foo' => 'bar'], $action->getAttributes());
        self::assertTrue($action->isButton());
        self::assertSame('show', $action->getButtonValue());
        self::assertTrue($action->isButtonValuePrefix());
        self::assertSame('<div>', $action->getStartHtml());
        self::assertSame('</div>', $action->getEndHtml());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testRouteParametersAcceptsClosure(): void
    {
        $action  = new Action('post_datatable');
        $closure = static fn(array $row) => ['id' => $row['id']];

        $action->set(['route_parameters' => $closure]);

        self::assertSame($closure, $action->getRouteParameters());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testInvalidOptionTypeThrows(): void
    {
        $action = new Action('post_datatable');

        $this->expectException(InvalidOptionsException::class);
        $action->set(['confirm' => 'not-a-bool']);
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testSetAttributesRejectsHref(): void
    {
        $action = new Action('post_datatable');

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Action::setAttributes(): The href attribute is not allowed in this context.');
        $action->setAttributes(['href' => '/foo']);
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testSetAttributesRejectsValue(): void
    {
        $action = new Action('post_datatable');

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Action::setAttributes(): The value attribute is not allowed in this context.');
        $action->setAttributes(['value' => 'foo']);
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testSetAttributesAcceptsClosure(): void
    {
        $action  = new Action('post_datatable');
        $closure = static fn(array $row) => ['data-id' => $row['id']];

        $action->setAttributes($closure);

        self::assertSame($closure, $action->getAttributes());
    }

    /**
     * @return void
     */
    public function testCallRenderIfClosureReturnsTrueByDefault(): void
    {
        $action = new Action('post_datatable');

        self::assertTrue($action->callRenderIfClosure(['id' => 1]));
    }

    /**
     * @return void
     */
    public function testCallRenderIfClosureEvaluatesClosure(): void
    {
        $action = new Action('post_datatable');
        $action->setRenderIf(static fn(array $row): bool => $row['visible'] === true);

        self::assertTrue($action->callRenderIfClosure(['visible' => true]));
        self::assertFalse($action->callRenderIfClosure(['visible' => false]));
    }

    /**
     * @return void
     */
    public function testHtmlContainerSetters(): void
    {
        $action = new Action('post_datatable');
        $action->setStartHtml('<ul>');
        $action->setEndHtml('</ul>');

        self::assertSame('<ul>', $action->getStartHtml());
        self::assertSame('</ul>', $action->getEndHtml());
    }
}
