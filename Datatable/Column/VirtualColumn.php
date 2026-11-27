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

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use Override;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Class VirtualColumn
 */
class VirtualColumn extends Column
{
    /**
     * Order field.
     *
     * @var string|null
     */
    protected $orderColumn;

    /**
     * Search field.
     *
     * @var string|null
     */
    protected $searchColumn;

    //-------------------------------------------------
    // Options
    //-------------------------------------------------

    /**
     * @return $this
     *
     * @throws TypesException
     */
    #[Override]
    public function configureOptions(OptionsResolver $resolver)
    {
        parent::configureOptions($resolver);

        $resolver->remove('data');
        $resolver->remove('join_type');
        $resolver->remove('editable');

        $resolver->setDefaults([
                                   'orderable'     => false,
                                   'searchable'    => false,
                                   'order_column'  => null,
                                   'search_column' => null,
                               ]);

        $resolver->setAllowedTypes('order_column', ['null', 'string', 'array']);
        $resolver->setAllowedTypes('search_column', ['null', 'string', 'array']);

        $resolver->setNormalizer('orderable', static function (Options $options, bool $value) {
            if ($options['order_column'] === null && $value === true) {
                throw new Exception('VirtualColumn::configureOptions(): For the orderable option, order_column should not be null.');
            }

            return $value;
        });

        $resolver->setNormalizer('searchable', static function (Options $options, bool $value) {
            if ($options['search_column'] === null && $value === true) {
                throw new Exception('VirtualColumn::configureOptions(): For the searchable option, search_column should not be null.');
            }

            return $value;
        });

        return $this;
    }

    //-------------------------------------------------
    // ColumnInterface
    //-------------------------------------------------

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function isSelectColumn()
    {
        return false;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getColumnType()
    {
        return parent::VIRTUAL_COLUMN;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return string|null
     */
    public function getOrderColumn(): ?string
    {
        return $this->orderColumn;
    }

    /**
     * @param string|null $orderColumn
     *
     * @return $this
     */
    public function setOrderColumn($orderColumn): self
    {
        $this->orderColumn = $orderColumn;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getSearchColumn(): ?string
    {
        return $this->searchColumn;
    }

    /**
     * @param string|null $searchColumn
     *
     * @return $this
     */
    public function setSearchColumn($searchColumn): self
    {
        $this->searchColumn = $searchColumn;

        return $this;
    }
}
