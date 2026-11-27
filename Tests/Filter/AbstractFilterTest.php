<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Filter;

use Doctrine\DBAL\Types\Exception\TypesException;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\Query\Expr\Andx;
use Doctrine\ORM\Query\Expr\Orx;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Filter\AbstractFilter;
use Sg\DatatablesBundle\Datatable\Filter\TextFilter;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

/**
 * Tests the shared option handling and expression-building helpers in
 * AbstractFilter, exercised through TextFilter (the simplest concrete filter,
 * it adds no options of its own).
 *
 * @internal
 */
#[CoversClass(AbstractFilter::class)]
final class AbstractFilterTest extends TestCase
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
     * @return void
     * @throws TypesException
     */
    public function testDefaults(): void
    {
        $filter = new TextFilter();
        $filter->set([]);

        self::assertSame('like', $filter->getSearchType());
        self::assertNull($filter->getSearchColumn());
        self::assertNull($filter->getInitialSearch());
        self::assertNull($filter->getClasses());
        self::assertFalse($filter->isCancelButton());
        self::assertTrue($filter->isPlaceholder());
        self::assertNull($filter->getPlaceholderText());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testOverridingDefaults(): void
    {
        $filter = new TextFilter();
        $filter->set([
                         'search_type'      => 'eq',
                         'search_column'    => 'title',
                         'initial_search'   => 'foo',
                         'classes'          => 'my-filter',
                         'cancel_button'    => true,
                         'placeholder'      => false,
                         'placeholder_text' => 'Search...',
                     ]);

        self::assertSame('eq', $filter->getSearchType());
        self::assertSame('title', $filter->getSearchColumn());
        self::assertSame('foo', $filter->getInitialSearch());
        self::assertSame('my-filter', $filter->getClasses());
        self::assertTrue($filter->isCancelButton());
        self::assertFalse($filter->isPlaceholder());
        self::assertSame('Search...', $filter->getPlaceholderText());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testSearchTypeOnlyAllowsTheDocumentedValues(): void
    {
        $filter = new TextFilter();

        $this->expectException(InvalidOptionsException::class);
        $filter->set(['search_type' => 'not-a-real-search-type']);
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testAddOrExpressionBuildsALikeComparisonByDefault(): void
    {
        $filter = new TextFilter();
        $filter->set([]);

        $orExpr           = new Orx();
        $parameterCounter = 1;

        $result = $filter->addOrExpression($orExpr, $this->queryBuilder, $filter->getSearchType(), 'e.title', 'foo', 'string', $parameterCounter);

        self::assertSame($orExpr, $result);
        self::assertSame(1, $orExpr->count());
        self::assertSame(2, $parameterCounter);
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testAddAndExpressionSkipsLikeComparisonForIncompatibleIntegerColumn(): void
    {
        $filter = new TextFilter();
        $filter->set([]);

        $andExpr          = new Andx();
        $parameterCounter = 1;

        // 'foo' can't be converted to an int, so this must be flagged as an
        // incompatible type and short-circuit to a guaranteed-false clause
        // instead of ever reaching the LIKE/EQ branch.
        $result = $filter->addAndExpression($andExpr, $this->queryBuilder, 'e.age', 'foo', 'integer', $parameterCounter);

        self::assertSame($andExpr, $result);
        self::assertSame(1, $andExpr->count());
    }
}
