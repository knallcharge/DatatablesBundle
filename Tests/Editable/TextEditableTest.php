<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Editable;

use Doctrine\DBAL\Types\Exception\TypesException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Editable\TextEditable;

/**
 * @internal
 */
#[CoversClass(TextEditable::class)]
final class TextEditableTest extends TestCase
{
    /**
     * @return void
     */
    public function testGetType(): void
    {
        self::assertSame('text', new TextEditable()->getType());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testDefaults(): void
    {
        $editable = new TextEditable();
        $editable->set([]);

        self::assertTrue($editable->isClear());
        self::assertNull($editable->getPlaceholder());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testOverridingDefaults(): void
    {
        $editable = new TextEditable();
        $editable->set([
                           'clear'       => false,
                           'placeholder' => 'Enter a value',
                       ]);

        self::assertFalse($editable->isClear());
        self::assertSame('Enter a value', $editable->getPlaceholder());
    }
}
