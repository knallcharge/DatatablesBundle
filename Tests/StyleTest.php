<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Sg\DatatablesBundle\Datatable\Style;

/**
 * Class StyleTest
 *
 * Style is a pure public-constant catalog (public API consumed by downstream
 * apps), so a smoke test confirming the documented constants still exist and
 * hold non-empty strings is sufficient coverage.
 *
 * @internal
 */
#[CoversClass(Style::class)]
final class StyleTest extends TestCase
{
    /**
     * @return void
     */
    public function testBaseStyleIsDisplay(): void
    {
        self::assertSame('display', Style::BASE_STYLE);
    }

    /**
     * @return void
     */
    public function testBootstrap4StyleConstant(): void
    {
        self::assertSame('table table-striped table-bordered', Style::BOOTSTRAP_4_STYLE);
    }

    /**
     * @return void
     */
    public function testAllConstantsAreNonEmptyOrDocumentedEmptyString(): void
    {
        $reflection = new ReflectionClass(Style::class);
        $constants  = $reflection->getConstants();

        self::assertNotEmpty($constants);

        foreach ($constants as $name => $value) {
            self::assertIsString($value, "$name should be a string");

            if ($name !== 'BASE_STYLE_NO_CLASSES') {
                self::assertNotSame('', $value, "$name should not be empty");
            }
        }
    }
}
