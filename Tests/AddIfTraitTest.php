<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\AddIfTrait;

/**
 * Class AddIfTraitTest
 *
 * AddIfTrait is used by AbstractColumn/ActionColumn/MultiselectColumn (all
 * covered in dedicated Column/ tests), so it's exercised here directly via a
 * minimal anonymous host to avoid coupling this test to those classes.
 *
 * @internal
 */
#[CoversClass(AddIfTrait::class)]
final class AddIfTraitTest extends TestCase
{
    /**
     * @return void
     */
    public function testCallAddIfClosureReturnsTrueByDefault(): void
    {
        $host = new class {
            use AddIfTrait;
        };

        self::assertNull($host->getAddIf());
        self::assertTrue($host->callAddIfClosure());
    }

    /**
     * @return void
     */
    public function testCallAddIfClosureEvaluatesClosure(): void
    {
        $host = new class {
            use AddIfTrait;
        };

        $host->setAddIf(static fn(): bool => false);

        self::assertFalse($host->callAddIfClosure());
    }

    /**
     * @return void
     */
    public function testSetAddIfAcceptsNull(): void
    {
        $host = new class {
            use AddIfTrait;
        };

        $host->setAddIf(static fn(): bool => false);
        $host->setAddIf(null);

        self::assertNull($host->getAddIf());
        self::assertTrue($host->callAddIfClosure());
    }
}
