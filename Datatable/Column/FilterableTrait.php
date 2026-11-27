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

namespace Sg\DatatablesBundle\Datatable\Column;

use Exception;
use Sg\DatatablesBundle\Datatable\Factory;
use Sg\DatatablesBundle\Datatable\Filter\FilterInterface;

use function array_key_exists;
use function count;
use function is_array;
use function is_string;

/**
 * Trait FilterableTrait
 */
trait FilterableTrait
{
    /**
     * A FilterInterface instance for individual filtering.
     * Default: See the column type.
     *
     * @var FilterInterface
     */
    protected $filter;

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * Get Filter instance.
     *
     * @return FilterInterface
     */
    public function getFilter(): FilterInterface
    {
        return $this->filter;
    }

    /**
     * Set Filter instance.
     *
     * @param array<int, mixed> $filterClassAndOptions
     *
     * @return self
     * @throws Exception
     */
    public function setFilter(array $filterClassAndOptions): self
    {
        if (count($filterClassAndOptions) !== 2) {
            throw new Exception('AbstractColumn::setFilter(): Two arguments expected.');
        }

        if (!array_key_exists(0, $filterClassAndOptions) || !is_string($filterClassAndOptions[0]) && !$filterClassAndOptions[0] instanceof FilterInterface) {
            throw new Exception('AbstractColumn::setFilter(): Set a Filter class.');
        }

        if (!array_key_exists(1, $filterClassAndOptions) || !is_array($filterClassAndOptions[1])) {
            throw new Exception('AbstractColumn::setFilter(): Set an options array.');
        }

        $newFilter    = Factory::create($filterClassAndOptions[0], FilterInterface::class);
        $this->filter = $newFilter->set($filterClassAndOptions[1]);

        return $this;
    }
}
