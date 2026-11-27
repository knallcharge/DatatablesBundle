<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Filter;

use Doctrine\DBAL\Types\Exception\TypesException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Filter\NumberFilter;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\UndefinedOptionsException;
use TypeError;

/**
 * @internal
 */
#[CoversClass(NumberFilter::class)]
final class NumberFilterTest extends TestCase
{
    /**
     * @return void
     * @throws TypesException
     */
    public function testDefaults(): void
    {
        $filter = new NumberFilter();
        $filter->set([]);

        self::assertSame('0', $filter->getMin());
        self::assertSame('100', $filter->getMax());
        self::assertSame('1', $filter->getStep());
        self::assertFalse($filter->isShowLabel());
        self::assertNull($filter->getDatalist());
        self::assertSame('number', $filter->getType());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testOverridingDefaults(): void
    {
        $filter = new NumberFilter();
        $filter->set([
                         'min'        => '10',
                         'max'        => '20',
                         'step'       => '0.5',
                         'show_label' => true,
                         'datalist'   => [10, 15, 20],
                         'type'       => 'range',
                     ]);

        self::assertSame('10', $filter->getMin());
        self::assertSame('20', $filter->getMax());
        self::assertSame('0.5', $filter->getStep());
        self::assertTrue($filter->isShowLabel());
        self::assertSame([10, 15, 20], $filter->getDatalist());
        self::assertSame('range', $filter->getType());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testTypeOnlyAllowsNumberOrRange(): void
    {
        $filter = new NumberFilter();

        $this->expectException(InvalidOptionsException::class);
        $filter->set(['type' => 'text']);
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testPlaceholderOptionIsRemoved(): void
    {
        $filter = new NumberFilter();

        $this->expectException(UndefinedOptionsException::class);
        $filter->set(['placeholder' => true]);
    }

    /**
     * Latent bug found while writing these tests, out of this session's assigned
     * scope to fix (same family as the already-documented Select2Filter bug):
     * NumberFilter::configureOptions() removes the 'placeholder' option from the
     * resolver entirely, so `set()` never calls the inherited `setPlaceholder()`
     * and `$this->placeholder` stays `null`. But `isPlaceholder(): bool`
     * (inherited from AbstractFilter, never overridden here) does
     * `return $this->placeholder;`, and AbstractFilter.php has
     * `declare(strict_types=1)`, so returning `null` from a `: bool` method
     * throws a TypeError. This is reachable in practice: NumberFilter inherits
     * TextFilter's `@SgDatatables/filter/input.html.twig` template, which reads
     * `column.filter.placeholder` (Twig resolves that to `isPlaceholder()`).
     * Documenting, not fixing — not part of this session's approved changes.
     *
     * @throws TypesException
     */
    public function testIsPlaceholderThrowsBecausePlaceholderIsNeverInitialized(): void
    {
        $filter = new NumberFilter();
        $filter->set([]);

        $this->expectException(TypeError::class);
        $filter->isPlaceholder();
    }
}
