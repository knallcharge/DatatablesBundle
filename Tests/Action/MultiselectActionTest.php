<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Action;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Action\MultiselectAction;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

/**
 * Class MultiselectActionTest
 *
 * @internal
 */
#[CoversClass(MultiselectAction::class)]
final class MultiselectActionTest extends TestCase
{
    /**
     * @return void
     * @throws Exception
     */
    public function testSetAttributesWithNullAddsOwnClass(): void
    {
        $action = new MultiselectAction('post_datatable');
        $action->setAttributes(null);

        self::assertSame(
            ['class' => 'sg-datatables-post_datatable-multiselect-action'],
            $action->getAttributes(),
        );
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testSetAttributesMergesExistingClass(): void
    {
        $action = new MultiselectAction('post_datatable');
        $action->setAttributes(['class' => 'my-class']);

        self::assertSame(
            ['class' => 'sg-datatables-post_datatable-multiselect-action my-class'],
            $action->getAttributes(),
        );
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testSetAttributesPreservesOtherKeys(): void
    {
        $action = new MultiselectAction('post_datatable');
        $action->setAttributes(['data-foo' => 'bar']);

        self::assertSame(
            [
                'data-foo' => 'bar',
                'class'    => 'sg-datatables-post_datatable-multiselect-action',
            ],
            $action->getAttributes(),
        );
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testSetAttributesRejectsHref(): void
    {
        $action = new MultiselectAction('post_datatable');

        $this->expectException(Exception::class);
        $action->setAttributes(['href' => '/foo']);
    }

    /**
     * Regression test: MultiselectAction narrows the inherited 'attributes'
     * option to disallow a Closure (a MultiselectAction renders once for the
     * whole table, not per row, so a per-row Closure makes no sense) -
     * confirmed this session as intentional, not a bug.
     *
     * @throws TypesException
     */
    public function testSetViaOptionsResolverRejectsClosureAttributes(): void
    {
        $action = new MultiselectAction('post_datatable');

        $this->expectException(InvalidOptionsException::class);
        $action->set(['attributes' => static fn(array $row) => []]);
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testSetViaOptionsResolverAcceptsArrayAttributes(): void
    {
        $action = new MultiselectAction('post_datatable');
        $action->set(['attributes' => ['data-foo' => 'bar']]);

        self::assertSame(
            [
                'data-foo' => 'bar',
                'class'    => 'sg-datatables-post_datatable-multiselect-action',
            ],
            $action->getAttributes(),
        );
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testSetViaOptionsResolverAcceptsNullAttributes(): void
    {
        $action = new MultiselectAction('post_datatable');
        $action->set(['attributes' => null]);

        self::assertSame(
            ['class' => 'sg-datatables-post_datatable-multiselect-action'],
            $action->getAttributes(),
        );
    }
}
