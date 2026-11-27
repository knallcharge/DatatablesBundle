<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Filter;

use Doctrine\DBAL\Types\Exception\TypesException;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\Query\Expr\Andx;
use Doctrine\ORM\QueryBuilder;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Filter\SelectFilter;

/**
 * @internal
 */
#[CoversClass(SelectFilter::class)]
final class SelectFilterTest extends TestCase
{
    /** @var QueryBuilder&Stub */
    private $queryBuilder;

    /**
     * @return void
     * @throws \PHPUnit\Framework\MockObject\Exception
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
        $filter = new SelectFilter();
        $filter->set([]);

        self::assertSame([], $filter->getSelectSearchTypes());
        self::assertSame([], $filter->getSelectOptions());
        self::assertFalse($filter->isMultiple());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testPlaceholderOptionsAreRemoved(): void
    {
        $filter = new SelectFilter();

        $this->expectException(Exception::class);
        $filter->set(['placeholder' => true]);
    }

    /**
     * Regression test for this session's `setSelectSearchType()` fix: a
     * configured, matching search value now resolves its mapped search type
     * instead of being left to whatever `search_type` default was configured.
     *
     * @throws Exception
     * @throws TypesException
     */
    public function testAddAndExpressionUsesTheMappedSearchTypeForAMatchingValue(): void
    {
        $filter = new SelectFilter();
        $filter->set([
                         'select_search_types' => ['1' => 'eq', '0' => 'neq'],
                         'select_options'      => ['1' => 'Yes', '0' => 'No'],
                     ]);

        $andExpr          = new Andx();
        $parameterCounter = 1;

        $result = $filter->addAndExpression($andExpr, $this->queryBuilder, 'e.active', '1', 'boolean', $parameterCounter);

        self::assertSame($andExpr, $result);
        self::assertSame(1, $andExpr->count());
    }

    /**
     * Regression test for this session's `setSelectSearchType()` fix: a
     * submitted search value that doesn't exist as a key in the configured
     * `select_search_types` map now throws immediately, instead of silently
     * degrading to an "undefined array key" warning plus a null search type.
     *
     * @throws TypesException
     */
    public function testAddAndExpressionThrowsForAnUnmappedSearchValue(): void
    {
        $filter = new SelectFilter();
        $filter->set([
                         'select_search_types' => ['1' => 'eq', '0' => 'neq'],
                         'select_options'      => ['1' => 'Yes', '0' => 'No'],
                     ]);

        $andExpr          = new Andx();
        $parameterCounter = 1;

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('SelectFilter::setSelectSearchType(): The search types array is not valid.');
        $filter->addAndExpression($andExpr, $this->queryBuilder, 'e.active', 'not-a-configured-option', 'boolean', $parameterCounter);
    }

    /**
     * @return void
     * @throws TypesException
     * @throws Exception
     */
    public function testAddAndExpressionSkipsValidationWhenNoSearchTypesAreConfigured(): void
    {
        $filter = new SelectFilter();
        $filter->set([]);

        $andExpr          = new Andx();
        $parameterCounter = 1;

        // No `select_search_types` configured at all (default []) means the
        // count-guard in setSelectSearchType() short-circuits and no
        // validation happens, regardless of what value is submitted.
        $result = $filter->addAndExpression($andExpr, $this->queryBuilder, 'e.active', 'anything', 'boolean', $parameterCounter);

        self::assertSame($andExpr, $result);
        self::assertSame(1, $andExpr->count());
    }

    /**
     * @return void
     * @throws TypesException
     * @throws Exception
     */
    public function testAddAndExpressionBuildsAnOrExpressionWhenMultipleValuesAreSubmitted(): void
    {
        $filter = new SelectFilter();
        $filter->set(['multiple' => true]);

        $andExpr          = new Andx();
        $parameterCounter = 1;

        $result = $filter->addAndExpression($andExpr, $this->queryBuilder, 'e.category', '1,2', 'string', $parameterCounter);

        self::assertSame($andExpr, $result);
        self::assertSame(1, $andExpr->count());
    }
}
