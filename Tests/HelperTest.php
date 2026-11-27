<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Random\RandomException;
use Sg\DatatablesBundle\Datatable\Helper;

/**
 * Class HelperTest
 *
 * @internal
 */
#[CoversClass(Helper::class)]
final class HelperTest extends TestCase
{
    /**
     * @return void
     * @throws RandomException
     */
    public function testGenerateUniqueIDWithoutPrefix(): void
    {
        $id = Helper::generateUniqueID();

        self::assertIsString($id);
        self::assertNotSame('', $id);
        self::assertStringNotContainsString('-', $id);
    }

    /**
     * @return void
     * @throws RandomException
     */
    public function testGenerateUniqueIDWithPrefix(): void
    {
        $id = Helper::generateUniqueID('my-prefix');

        self::assertStringStartsWith('my-prefix-', $id);
    }

    /**
     * @return void
     * @throws RandomException
     */
    public function testGenerateUniqueIDIsUnique(): void
    {
        $first  = Helper::generateUniqueID();
        $second = Helper::generateUniqueID();

        self::assertNotSame($first, $second);
    }

    /**
     * @return void
     */
    public function testGetDataPropertyPathWithoutNestedArray(): void
    {
        [$path, $value] = Helper::getDataPropertyPath('createdBy.allowed');

        self::assertSame('[createdBy][allowed]', $path);
        self::assertNull($value);
    }

    /**
     * @return void
     */
    public function testGetDataPropertyPathWithSingleSegment(): void
    {
        [$path, $value] = Helper::getDataPropertyPath('title');

        self::assertSame('[title]', $path);
        self::assertNull($value);
    }

    /**
     * Regression test: getDataPropertyPath()'s &$value by-reference out-parameter
     * was changed this session to an explicit tuple return. This covers the
     * "nested to-many" branch exactly as used by Column::renderToMany() for an
     * association like 'comments[].createdBy.username'.
     */
    public function testGetDataPropertyPathWithNestedArray(): void
    {
        [$path, $value] = Helper::getDataPropertyPath('comments[].createdBy.username');

        self::assertSame('[comments]', $path);
        self::assertSame('[createdBy][username]', $value);
    }

    /**
     * @return void
     */
    public function testGetDataPropertyPathWithNestedArrayAndSingleProperty(): void
    {
        [$path, $value] = Helper::getDataPropertyPath('comments[].username');

        self::assertSame('[comments]', $path);
        self::assertSame('[username]', $value);
    }

    /**
     * Regression test: this is the exact value shape
     * Helper::getPropertyPathObjectNotation() emits for a toMany edit, and the
     * one Controller/DatatableController::assertFieldIsEditable() must
     * correctly parse (a bug fixed this session - brackets must be stripped
     * before validating each segment against Doctrine metadata).
     */
    public function testGetPropertyPathObjectNotationRoundTripsWithGetDataPropertyPath(): void
    {
        [$path, $value] = Helper::getDataPropertyPath('comments[].createdBy.username');

        $objectNotation = Helper::getPropertyPathObjectNotation($path, 3, $value);

        self::assertSame('comments[3].createdBy.username', $objectNotation);
    }

    /**
     * @return void
     */
    public function testGetPropertyPathObjectNotationWithSingleProperty(): void
    {
        $objectNotation = Helper::getPropertyPathObjectNotation('[comments]', 0, '[username]');

        self::assertSame('comments[0].username', $objectNotation);
    }
}
