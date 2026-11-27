<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use JsonException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Ajax;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

/**
 * Class AjaxTest
 *
 * @internal
 */
#[CoversClass(Ajax::class)]
final class AjaxTest extends TestCase
{
    /**
     * @return void
     * @throws TypesException
     * @throws JsonException
     */
    public function testDefaults(): void
    {
        $ajax = new Ajax();
        $ajax->set([]);

        self::assertNull($ajax->getUrl());
        self::assertSame('GET', $ajax->getMethod());
        self::assertNull($ajax->getData());
        self::assertSame(0, $ajax->getPipeline());
    }

    /**
     * @return void
     * @throws TypesException
     * @throws JsonException
     */
    public function testSetViaOptionsResolver(): void
    {
        $ajax = new Ajax();
        $ajax->set([
                       'url'      => '/datatable/data',
                       'method'   => 'POST',
                       'data'     => ['foo' => 'bar'],
                       'pipeline' => 5,
                   ]);

        self::assertSame('/datatable/data', $ajax->getUrl());
        self::assertSame('POST', $ajax->getMethod());
        self::assertSame('{"foo":"bar"}', $ajax->getData());
        self::assertSame(5, $ajax->getPipeline());
    }

    /**
     * @return void
     * @throws JsonException
     */
    public function testGetDataReturnsScalarUnchanged(): void
    {
        $ajax = new Ajax();
        $ajax->setData(null);

        self::assertNull($ajax->getData());
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testGetTypeIsDeprecatedAliasForGetMethod(): void
    {
        $ajax = new Ajax();
        $ajax->setMethod('POST');

        self::assertSame('POST', $ajax->getType());
    }

    /**
     * Regression test for a bug found and fixed this session:
     * Ajax::setMethod() previously had zero validation, so a direct call with
     * anything other than 'GET'/'POST' left $this->method set to a bogus
     * value, which later crashed deep inside
     * DatatableResponse::getRequestParams() with a confusing null-dereference
     * instead of a clear error at the source.
     *
     * @throws Exception
     * @throws Exception
     */
    public function testSetMethodAcceptsGetAndPost(): void
    {
        $ajax = new Ajax();

        $ajax->setMethod('GET');
        self::assertSame('GET', $ajax->getMethod());

        $ajax->setMethod('POST');
        self::assertSame('POST', $ajax->getMethod());
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testSetMethodRejectsUnsupportedValue(): void
    {
        $ajax = new Ajax();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Ajax::setMethod(): The method must be "GET" or "POST".');
        $ajax->setMethod('PUT');
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testSetTypeDelegatesToSetMethodValidation(): void
    {
        $ajax = new Ajax();

        $this->expectException(Exception::class);
        $ajax->setType('DELETE');
    }

    /**
     * The OptionsResolver entry point (Ajax::set()) enforces the same
     * 'GET'/'POST' constraint independently via setAllowedValues(), but
     * surfaces a different exception type than the direct setter.
     *
     * @throws TypesException
     */
    public function testSetViaOptionsResolverRejectsUnsupportedMethod(): void
    {
        $ajax = new Ajax();

        $this->expectException(InvalidOptionsException::class);
        $ajax->set(['method' => 'PUT']);
    }
}
