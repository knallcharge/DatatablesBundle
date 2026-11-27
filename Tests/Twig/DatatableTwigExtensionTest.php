<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Twig;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Twig\DatatableTwigExtension;
use stdClass;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Class DatatableTwigExtensionTest
 *
 * Only the pure, self-contained parts of this extension are unit-tested here
 * (`boolVar()`, and that `getFunctions()`/`getFilters()` register what they claim
 * to). The `datatablesRender*()` methods need a real `Twig\Environment` rendering
 * actual templates and are integration-level concerns, out of scope for a unit test.
 *
 * @internal
 */
#[CoversClass(DatatableTwigExtension::class)]
final class DatatableTwigExtensionTest extends TestCase
{
    /**
     * @return void
     */
    public function testBoolVarReturnsTrueForTruthyValues(): void
    {
        $extension = new DatatableTwigExtension();

        self::assertSame('true', $extension->boolVar(true));
        self::assertSame('true', $extension->boolVar(1));
        self::assertSame('true', $extension->boolVar('non-empty'));
    }

    /**
     * @return void
     */
    public function testBoolVarReturnsFalseForFalsyValues(): void
    {
        $extension = new DatatableTwigExtension();

        self::assertSame('false', $extension->boolVar(false));
        self::assertSame('false', $extension->boolVar(0));
        self::assertSame('false', $extension->boolVar(null));
        self::assertSame('false', $extension->boolVar(''));
    }

    /**
     * @return void
     */
    public function testGetNameReturnsTheExtensionIdentifier(): void
    {
        $extension = new DatatableTwigExtension();

        self::assertSame('sg_datatables_twig_extension', $extension->getName());
    }

    /**
     * @return void
     */
    public function testGetFunctionsRegistersAllFiveFunctions(): void
    {
        $extension = new DatatableTwigExtension();
        $functions = $extension->getFunctions();

        self::assertCount(5, $functions);

        foreach ($functions as $function) {
            self::assertInstanceOf(TwigFunction::class, $function);
        }

        $names = array_map(static fn(TwigFunction $f): string => $f->getName(), $functions);
        self::assertSame([
                             'sg_datatables_render',
                             'sg_datatables_render_html',
                             'sg_datatables_render_js',
                             'sg_datatables_render_filter',
                             'sg_datatables_render_multiselect_actions',
                         ], $names);
    }

    /**
     * @return void
     */
    public function testGetFiltersRegistersTheBoolVarFilter(): void
    {
        $extension = new DatatableTwigExtension();
        $filters   = $extension->getFilters();

        self::assertCount(1, $filters);
        self::assertInstanceOf(TwigFilter::class, $filters[0]);
        self::assertSame('sg_datatables_bool_var', $filters[0]->getName());

        $callable = $filters[0]->getCallable();
        self::assertIsCallable($callable);
        self::assertSame('true', $callable(new stdClass()));
    }
}
