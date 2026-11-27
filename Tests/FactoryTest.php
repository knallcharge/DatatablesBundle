<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests;

use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Editable\EditableInterface;
use Sg\DatatablesBundle\Datatable\Editable\TextEditable;
use Sg\DatatablesBundle\Datatable\Factory;
use Sg\DatatablesBundle\Datatable\Filter\FilterInterface;
use stdClass;

/**
 * Class FactoryTest
 *
 * @internal
 */
#[CoversClass(Factory::class)]
final class FactoryTest extends TestCase
{
    /**
     * @return void
     * @throws Exception
     */
    public function testCreatesInstanceFromClassString(): void
    {
        $instance = Factory::create(TextEditable::class, EditableInterface::class);

        self::assertInstanceOf(TextEditable::class, $instance);
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testReturnsAlreadyConstructedInstanceAsIs(): void
    {
        $existing = new TextEditable();

        $instance = Factory::create($existing, EditableInterface::class);

        self::assertSame($existing, $instance);
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testThrowsOnNull(): void
    {
        $this->expectException(Exception::class);
        Factory::create(null, EditableInterface::class);
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testThrowsOnEmptyString(): void
    {
        $this->expectException(Exception::class);
        Factory::create('', EditableInterface::class);
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testThrowsOnNonExistentClass(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('is not callable');
        Factory::create('Sg\DatatablesBundle\Datatable\Editable\DoesNotExist', EditableInterface::class);
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testThrowsWhenClassDoesNotImplementInterface(): void
    {
        $this->expectException(Exception::class);
        Factory::create(stdClass::class, EditableInterface::class);
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testThrowsWhenInstanceDoesNotImplementInterface(): void
    {
        $this->expectException(Exception::class);
        Factory::create(new stdClass(), FilterInterface::class);
    }
}
