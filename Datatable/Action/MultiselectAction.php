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

namespace Sg\DatatablesBundle\Datatable\Action;

use Exception;
use Override;
use Symfony\Component\OptionsResolver\OptionsResolver;

use function array_key_exists;
use function is_array;

/**
 * Class MultiselectAction
 */
class MultiselectAction extends Action
{
    //-------------------------------------------------
    // Options
    //-------------------------------------------------

    /**
     * {@inheritdoc}
     *
     * A MultiselectAction is rendered once for the whole datatable, not per row,
     * so unlike a plain Action its 'attributes' option cannot be a per-row Closure.
     *
     * @return $this
     */
    #[Override]
    public function configureOptions(OptionsResolver $resolver)
    {
        parent::configureOptions($resolver);

        $resolver->setAllowedTypes('attributes', ['null', 'array']);

        return $this;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @param array<string, mixed>|null $attributes
     *
     * @return $this
     * @throws Exception
     *
     */
    #[Override]
    public function setAttributes($attributes)
    {
        $value = 'sg-datatables-' . $this->datatableName . '-multiselect-action';

        if (is_array($attributes)) {
            if (array_key_exists('href', $attributes)) {
                throw new Exception('MultiselectAction::setAttributes(): The href attribute is not allowed in this context.');
            }

            if (array_key_exists('class', $attributes)) {
                $attributes['class'] = $value . ' ' . $attributes['class'];
            } else {
                $attributes['class'] = $value;
            }
        } else {
            $attributes = ['class' => $value];
        }

        $this->attributes = $attributes;

        return $this;
    }
}
