<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Editable;

use Doctrine\DBAL\Types\Exception\TypesException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Editable\AbstractEditable;
use Sg\DatatablesBundle\Datatable\Editable\TextEditable;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

/**
 * Tests the shared option handling in AbstractEditable, exercised through the
 * simplest concrete subclass (TextEditable adds nothing but 'clear'/'placeholder').
 *
 * @internal
 */
#[CoversClass(AbstractEditable::class)]
final class AbstractEditableTest extends TestCase
{
    /**
     * @return void
     * @throws TypesException
     */
    public function testDefaults(): void
    {
        $editable = new TextEditable();
        $editable->set([]);

        self::assertSame('sg_datatables_edit', $editable->getUrl());
        self::assertNull($editable->getParams());
        self::assertNull($editable->getDefaultValue());
        self::assertSame('editable-empty', $editable->getEmptyClass());
        self::assertSame('Empty', $editable->getEmptyText());
        self::assertSame('#FFFF80', $editable->getHighlight());
        self::assertSame('popup', $editable->getMode());
        self::assertNull($editable->getName());
        self::assertSame('id', $editable->getPk());
        self::assertNull($editable->getEditableIf());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testOverridingDefaults(): void
    {
        $editable = new TextEditable();
        $editable->set([
                           'url'           => 'custom_edit_route',
                           'params'        => ['foo' => 'bar'],
                           'default_value' => 'n/a',
                           'empty_class'   => 'is-empty',
                           'empty_text'    => 'None',
                           'highlight'     => '#FFFFFF',
                           'mode'          => 'inline',
                           'name'          => 'title',
                           'pk'            => 'uuid',
                       ]);

        self::assertSame('custom_edit_route', $editable->getUrl());
        self::assertSame(['foo' => 'bar'], $editable->getParams());
        self::assertSame('n/a', $editable->getDefaultValue());
        self::assertSame('is-empty', $editable->getEmptyClass());
        self::assertSame('None', $editable->getEmptyText());
        self::assertSame('#FFFFFF', $editable->getHighlight());
        self::assertSame('inline', $editable->getMode());
        self::assertSame('title', $editable->getName());
        self::assertSame('uuid', $editable->getPk());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testModeOnlyAllowsPopupOrInline(): void
    {
        $editable = new TextEditable();

        $this->expectException(InvalidOptionsException::class);
        $editable->set(['mode' => 'not-a-real-mode']);
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testCallEditableIfClosureDefaultsToTrueWithoutAClosure(): void
    {
        $editable = new TextEditable();
        $editable->set([]);

        self::assertTrue($editable->callEditableIfClosure(['id' => 1]));
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testCallEditableIfClosureInvokesTheConfiguredClosure(): void
    {
        $editable = new TextEditable();
        $editable->set([
                           'editable_if' => static fn(array $row): bool => $row['active'] === true,
                       ]);

        self::assertTrue($editable->callEditableIfClosure(['active' => true]));
        self::assertFalse($editable->callEditableIfClosure(['active' => false]));
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testEditableIfMustBeAClosureOrNull(): void
    {
        $editable = new TextEditable();

        $this->expectException(InvalidOptionsException::class);
        $editable->set(['editable_if' => 'not-a-closure']);
    }
}
