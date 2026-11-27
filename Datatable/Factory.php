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

namespace Sg\DatatablesBundle\Datatable;

use Exception;

use function is_string;

/**
 * Class Factory
 */
final class Factory
{
    /**
     * Create.
     *
     * @throws Exception
     */
    public static function create($class, $interface)
    {
        $classIsEmpty = $class === null || $class === false || $class === 0 || $class === 0.0 || $class === '' || $class === '0' || $class === [];

        if ($classIsEmpty || (!is_string($class) && !$class instanceof $interface)) {
            throw new Exception("Factory::create(): String or $interface expected.");
        }

        if ($class instanceof $interface) {
            return $class;
        }

        if (is_string($class) && class_exists($class)) {
            $instance = new $class();

            if (!$instance instanceof $interface) {
                throw new Exception("Factory::create(): String or $interface expected.");
            }

            return $instance;
        }

        throw new Exception("Factory::create(): $class is not callable.");
    }
}
