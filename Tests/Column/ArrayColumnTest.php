<?php
declare(strict_types=1);

/*
 * This file is part of the SgDatatablesBundle package.
 *
 * (c) stwe <https://github.com/stwe/DatatablesBundle>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Sg\DatatablesBundle\Tests\Column;

use DateTime;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionException;
use Sg\DatatablesBundle\Datatable\Column\ArrayColumn;

/**
 * Class ArrayColumnTest
 *
 * @internal
 */
#[CoversNothing]
final class ArrayColumnTest extends TestCase
{
    /**
     * @throws ReflectionException
     */
    public function testIsAssociative(): void
    {
        $arrayColumn = new ArrayColumn();
        self::assertFalse(self::callMethod($arrayColumn, 'isAssociative', [['a', 'b']]));
        self::assertTrue(self::callMethod($arrayColumn, 'isAssociative', [['a' => 1, 'b' => 1]]));
    }

    /**
     * @throws ReflectionException
     */
    public function testArrayToString(): void
    {
        $arrayColumn = new ArrayColumn();
        $result      = self::callMethod($arrayColumn, 'arrayToString', [['a', 'b' => ['d' => new DateTime()]]]);
        self::assertNotEmpty($result);
        self::assertIsString($result);
    }

    /**
     * @param object             $obj
     * @param string             $name
     * @param array<int, mixed>  $args
     *
     * @return mixed
     * @throws ReflectionException
     */
    public static function callMethod($obj, $name, array $args): mixed
    {
        $class = new ReflectionClass($obj);
        return $class->getMethod($name)->invokeArgs($obj, $args);
    }
}
