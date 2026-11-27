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

use Closure;
use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use Override;
use Sg\DatatablesBundle\Datatable\Filter\TextFilter;
use Sg\DatatablesBundle\Datatable\Helper;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

use function array_keys;
use function call_user_func;
use function count;
use function is_array;
use function is_callable;

/**
 * Class AttributeColumn
 */
class AttributeColumn extends AbstractColumn
{
    // The AttributeColumn is filterable.
    use FilterableTrait;

    /**
     * The Attributes container.
     * Default: null.
     *
     * @var array<string, mixed>|Closure|null
     */
    protected $attributes;

    //-------------------------------------------------
    // ColumnInterface
    //-------------------------------------------------

    /**
     * {@inheritdoc}
     *
     * @throws LoaderError|RuntimeError|SyntaxError
     */
    #[Override]
    public function renderSingleField(array &$row)
    {
        [$path] = Helper::getDataPropertyPath($this->data);

        if ($this->accessor->isReadable($row, $path)) {
            $renderAttributes = is_callable($this->attributes) ? call_user_func($this->attributes, $row) : (array)$this->attributes;

            $content = $this->twig->render(
                $this->getCellContentTemplate(),
                [
                    'attributes' => $renderAttributes,
                    'data'       => $this->accessor->getValue($row, $path),
                ],
            );

            $this->accessor->setValue($row, $path, $content);
        }
    }

    /**
     * {@inheritdoc}
     *
     * @throws LoaderError|RuntimeError|SyntaxError
     */
    #[Override]
    public function renderToMany(array &$row)
    {
        [$path, $value] = Helper::getDataPropertyPath($this->data);

        if ($this->accessor->isReadable($row, $path)) {
            // e.g. comments[ ].createdBy.username
            //     => $path = [comments]
            //     => $value = [createdBy][username]

            $entries          = $this->accessor->getValue($row, $path);
            $renderAttributes = is_callable($this->attributes) ? call_user_func($this->attributes, $row) : (array)$this->attributes;

            if (is_array($entries) && count($entries) > 0) {
                foreach (array_keys($entries) as $key) {
                    $currentPath = $path . '[' . $key . ']' . ($value ?? '');

                    $content = $this->renderTemplate($this->accessor->getValue($row, $currentPath), $renderAttributes);

                    $this->accessor->setValue($row, $currentPath, $content);
                }
            }
            // no placeholder - leave this blank
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getCellContentTemplate()
    {
        return '@SgDatatables/render/attributeColumn.html.twig';
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getColumnType()
    {
        return parent::ACTION_COLUMN;
    }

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

        $resolver->setDefaults([
                                   'filter'     => [TextFilter::class, []],
                                   'attributes' => null,
                               ]);

        $resolver->setAllowedTypes('filter', 'array');
        $resolver->setAllowedTypes('attributes', ['null', 'array', Closure::class]);

        return $this;
    }

    /**
     * @return array<string, mixed>|Closure|null
     */
    public function getAttributes()
    {
        return $this->attributes;
    }

    /**
     * @param array<string, mixed>|Closure|null $attributes
     *
     * @return $this
     * @throws Exception
     *
     */
    public function setAttributes($attributes): self
    {
        $this->attributes = $attributes;

        return $this;
    }

    //-------------------------------------------------
    // Helper
    //-------------------------------------------------

    /**
     * Render template.
     *
     * @param string|null          $data
     * @param array<string, mixed> $attributes
     *
     * @return string
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    private function renderTemplate(?string $data, array $attributes = []): string
    {
        return $this->twig->render(
            $this->getCellContentTemplate(),
            [
                'data'       => $data,
                'attributes' => $attributes,
            ],
        );
    }
}
