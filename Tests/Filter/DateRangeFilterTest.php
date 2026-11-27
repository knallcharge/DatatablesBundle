<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Filter;

use Doctrine\DBAL\Types\Exception\TypesException;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\Query\Expr\Andx;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use ReflectionException;
use ReflectionProperty;
use Sg\DatatablesBundle\Datatable\Filter\DateRangeFilter;

/**
 * Regression coverage for this session's `addAndExpression()` separator fix:
 * the guard changed from a loose `str_contains($searchValue, '-')` to the
 * precise `str_contains($searchValue, ' - ')`, traced to the bundle's own
 * `Resources/views/filter/daterange.html.twig:105` JS, which always formats
 * the picker's value as `start . ' - ' . end`.
 *
 * @internal
 */
#[CoversClass(DateRangeFilter::class)]
final class DateRangeFilterTest extends TestCase
{
    /** @var QueryBuilder&Stub */
    private $queryBuilder;

    /**
     * @return void
     * @throws Exception
     */
    protected function setUp(): void
    {
        $this->queryBuilder = self::createStub(QueryBuilder::class);
        $this->queryBuilder->method('expr')->willReturn(new Expr());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notARealRangeProvider(): iterable
    {
        yield 'empty string' => [''];
        yield 'a single ISO date, no range separator present' => ['2024-01-15'];
        yield 'a single US-formatted date' => ['01/15/2024'];
    }

    /**
     * @param string $searchValue
     *
     * @return void
     * @throws TypesException
     * @throws \Exception
     */
    #[DataProvider('notARealRangeProvider')]
    public function testAddAndExpressionLeavesTheExpressionUntouchedWithoutTheExactSeparator(string $searchValue): void
    {
        $filter = new DateRangeFilter();
        $filter->set([]);

        $andExpr          = new Andx();
        $parameterCounter = 1;

        $result = $filter->addAndExpression($andExpr, $this->queryBuilder, 'e.createdAt', $searchValue, 'datetime', $parameterCounter);

        self::assertSame($andExpr, $result);
        self::assertSame(0, $andExpr->count());
        self::assertSame(1, $parameterCounter);
    }

    /**
     * @return void
     * @throws TypesException
     * @throws \Exception
     */
    public function testAddAndExpressionParsesARealRangeSeparatedBySpaceDashSpace(): void
    {
        $filter = new DateRangeFilter();
        $filter->set([]);

        $andExpr          = new Andx();
        $parameterCounter = 1;

        $result = $filter->addAndExpression($andExpr, $this->queryBuilder, 'e.createdAt', '01/01/2024 - 01/15/2024', 'datetime', $parameterCounter);

        self::assertSame($andExpr, $result);
        self::assertSame(1, $andExpr->count());
        self::assertSame(3, $parameterCounter);
    }

    /**
     * @return void
     */
    public function testGetType(): void
    {
        self::assertSame('text', new DateRangeFilter()->getType());
    }

    /**
     * @return void
     */
    public function testGetTemplate(): void
    {
        self::assertSame('@SgDatatables/filter/daterange.html.twig', new DateRangeFilter()->getTemplate());
    }

    /**
     * @return void
     * @throws TypesException|ReflectionException
     */
    public function testSearchTypeOptionIsRemoved(): void
    {
        $filter = new DateRangeFilter();
        $filter->set([]);

        // search_type is removed from the resolver entirely by this filter;
        // confirm it simply isn't present rather than guessing a value.
        self::assertArrayNotHasKey('search_type', self::readOptions($filter));
    }

    /**
     * @param DateRangeFilter $filter
     *
     * @return array<string, mixed>
     * @throws ReflectionException
     */
    private static function readOptions(DateRangeFilter $filter): array
    {
        return new ReflectionProperty($filter, 'options')->getValue($filter);
    }
}
