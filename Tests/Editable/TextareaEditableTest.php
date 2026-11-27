<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Editable;

use Doctrine\DBAL\Types\Exception\TypesException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Editable\TextareaEditable;

/**
 * @internal
 */
#[CoversClass(TextareaEditable::class)]
final class TextareaEditableTest extends TestCase
{
    /**
     * @return void
     */
    public function testGetType(): void
    {
        self::assertSame('textarea', new TextareaEditable()->getType());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testDefaultRows(): void
    {
        $editable = new TextareaEditable();
        $editable->set([]);

        self::assertSame(7, $editable->getRows());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testOverridingRows(): void
    {
        $editable = new TextareaEditable();
        $editable->set(['rows' => 12]);

        self::assertSame(12, $editable->getRows());
    }
}
