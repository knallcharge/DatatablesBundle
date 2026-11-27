<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Response;

use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Psr\Cache\InvalidArgumentException;
use ReflectionClass;
use ReflectionException;
use Sg\DatatablesBundle\Datatable\Ajax;
use Sg\DatatablesBundle\Datatable\Column\ColumnBuilder;
use Sg\DatatablesBundle\Datatable\DatatableInterface;
use Sg\DatatablesBundle\Response\DatatableQueryBuilder;
use Sg\DatatablesBundle\Response\DatatableResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Class DatatableResponseTest
 *
 * @internal
 */
#[CoversClass(DatatableResponse::class)]
final class DatatableResponseTest extends TestCase
{
    /**
     * This session fixed a real bug here: `getRequestParams()` used to leave its
     * `$parameterBag` possibly `null` (two independent `if`s, no `else`). It is now
     * an exhaustive `match` on `mb_strtoupper($ajax->getMethod())`. Exercised here via
     * reflection on the private method, directly with a real `Request`, to confirm the
     * 'GET'/'POST' routing without needing a full `DatatableQueryBuilder` construction.
     *
     * @throws ReflectionException
     * @throws Exception
     */
    public function testGetRequestParamsReadsFromQueryForGetMethod(): void
    {
        $request = Request::create('/datatables', 'GET', ['draw' => '1', 'foo' => 'bar']);

        $ajax = self::createStub(Ajax::class);
        $ajax->method('getMethod')->willReturn('GET');

        $datatable = self::createStub(DatatableInterface::class);
        $datatable->method('getAjax')->willReturn($ajax);

        $response = $this->createDatatableResponse($request);

        $result = self::callMethod($response, 'getRequestParams', [$datatable]);

        self::assertSame(['draw' => '1', 'foo' => 'bar'], $result);
    }

    /**
     * @throws ReflectionException
     * @throws Exception
     */
    public function testGetRequestParamsReadsFromRequestForPostMethod(): void
    {
        $request = Request::create('/datatables', 'POST', ['draw' => '2']);

        $ajax = self::createStub(Ajax::class);
        $ajax->method('getMethod')->willReturn('POST');

        $datatable = self::createStub(DatatableInterface::class);
        $datatable->method('getAjax')->willReturn($ajax);

        $response = $this->createDatatableResponse($request);

        $result = self::callMethod($response, 'getRequestParams', [$datatable]);

        self::assertSame(['draw' => '2'], $result);
    }

    /**
     * @throws InvalidArgumentException
     * @throws Exception
     */
    public function testGetDatatableQueryBuilderThrowsWithoutSetDatatable(): void
    {
        $response = $this->createDatatableResponse(Request::create('/datatables'));

        $this->expectException(Exception::class);
        $response->getDatatableQueryBuilder();
    }

    /**
     * `getDatatableQueryBuilder()` caches its builder: once one exists, it is returned
     * as-is without rebuilding. Verified by injecting a pre-built stub directly into the
     * private `$datatableQueryBuilder` property via reflection (avoids needing a full,
     * heavy `DatatableQueryBuilder` construction just to prove the cache works) and
     * confirming `getAjax()` is never called again (which `createDatatableQueryBuilder()`
     * would need in order to rebuild).
     *
     * @throws InvalidArgumentException
     * @throws ReflectionException
     * @throws \PHPUnit\Framework\MockObject\Exception
     * @throws Exception
     */
    public function testGetDatatableQueryBuilderReturnsCachedInstance(): void
    {
        $response = $this->createDatatableResponse(Request::create('/datatables'));

        $datatable = $this->createMock(DatatableInterface::class);
        $datatable->method('getColumnBuilder')->willReturn($this->createEmptyColumnBuilderStub());
        $datatable->expects($this->never())->method('getAjax');

        $reflection        = new ReflectionClass($response);
        $datatableProperty = $reflection->getProperty('datatable');
        $datatableProperty->setValue($response, $datatable);

        // DatatableQueryBuilder is final (can't be doubled); a real,
        // constructor-skipped instance is enough since only object identity matters here.
        $cachedBuilder   = new ReflectionClass(DatatableQueryBuilder::class)->newInstanceWithoutConstructor();
        $builderProperty = $reflection->getProperty('datatableQueryBuilder');
        $builderProperty->setValue($response, $cachedBuilder);

        self::assertSame($cachedBuilder, $response->getDatatableQueryBuilder());
    }

    /**
     * @throws Exception
     */
    private function createDatatableResponse(Request $request): DatatableResponse
    {
        $requestStack = self::createStub(RequestStack::class);
        $requestStack->method('getCurrentRequest')->willReturn($request);

        return new DatatableResponse($requestStack);
    }

    /**
     * @return ColumnBuilder&Stub
     */
    private function createEmptyColumnBuilderStub(): ColumnBuilder
    {
        $columnBuilder = self::createStub(ColumnBuilder::class);
        $columnBuilder->method('getColumns')->willReturn([]);

        return $columnBuilder;
    }

    /**
     * @param array<int, mixed> $args
     *
     * @throws ReflectionException
     */
    private static function callMethod(object $obj, string $name, array $args): mixed
    {
        $class = new ReflectionClass($obj);

        return $class->getMethod($name)->invokeArgs($obj, $args);
    }
}
