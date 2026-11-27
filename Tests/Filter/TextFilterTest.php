<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Filter;

use Doctrine\DBAL\Types\Exception\TypesException;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\Query\Expr\Andx;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Filter\TextFilter;

/**
 * @internal
 */
#[CoversClass(TextFilter::class)]
final class TextFilterTest extends TestCase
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
     */
    public function testGetType(): void
    {
        self::assertSame('text', new TextFilter()->getType());
    }

    /**
     * @return void
     */
    public function testGetTemplate(): void
    {
        self::assertSame('@SgDatatables/filter/input.html.twig', new TextFilter()->getTemplate());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testAddAndExpressionUsesTheConfiguredSearchType(): void
    {
        $filter = new TextFilter();
        $filter->set(['search_type' => 'eq']);

        $andExpr          = new Andx();
        $parameterCounter = 1;

        $result = $filter->addAndExpression($andExpr, $this->queryBuilder, 'e.title', 'Foo', 'string', $parameterCounter);

        self::assertSame($andExpr, $result);
        self::assertSame(1, $andExpr->count());
        self::assertSame(2, $parameterCounter);
    }
}
