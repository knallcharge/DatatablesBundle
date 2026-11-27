<?php /** @noinspection DuplicatedCode */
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
use Override;
use Sg\DatatablesBundle\Datatable\Editable\EditableInterface;
use Sg\DatatablesBundle\Datatable\Filter\SelectFilter;
use Sg\DatatablesBundle\Datatable\Helper;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

use function array_keys;
use function count;
use function in_array;
use function is_array;

/**
 * Class BooleanColumn
 */
class BooleanColumn extends AbstractColumn
{
    use EditableTrait;

    use FilterableTrait;

    /**
     * @internal
     */
    public const string RENDER_TRUE_VALUE = 'true';

    /**
     * @internal
     */
    public const string RENDER_FALSE_VALUE = 'false';

    /**
     * The icon for a value that is true.
     * Default: null.
     *
     * @var string|null
     */
    protected $trueIcon;

    /**
     * The icon for a value that is false.
     * Default: null.
     *
     * @var string|null
     */
    protected $falseIcon;

    /**
     * The label for a value that is true.
     * Default: null.
     *
     * @var string|null
     */
    protected $trueLabel;

    /**
     * The label for a value that is false.
     * Default: null.
     *
     * @var string|null
     */
    protected $falseLabel;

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
            if ($this->editable !== null && $this->isEditableContentRequired($row) === true) {
                $content = $this->renderTemplate($this->accessor->getValue($row, $path), $row[$this->editable->getPk()]);
            } else {
                $content = $this->renderTemplate($this->accessor->getValue($row, $path));
            }

            $this->accessor->setValue($row, $path, $content);
        }

        return $this;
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
            $entries = $this->accessor->getValue($row, $path);

            if (is_array($entries) && count($entries) > 0) {
                foreach (array_keys($entries) as $key) {
                    $currentPath       = $path . '[' . $key . ']' . ($value ?? '');
                    $currentObjectPath = Helper::getPropertyPathObjectNotation($path, $key, $value);

                    if ($this->editable !== null && $this->isEditableContentRequired($row) === true) {
                        $content = $this->renderTemplate(
                            $this->accessor->getValue($row, $currentPath),
                            $row[$this->editable->getPk()],
                            $currentObjectPath,
                        );
                    } else {
                        $content = $this->renderTemplate($this->accessor->getValue($row, $currentPath));
                    }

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
    public function getCellContentTemplate(): string
    {
        return '@SgDatatables/render/boolean.html.twig';
    }

    /**
     * {@inheritdoc}
     *
     * @return string|null
     *
     * @throws LoaderError|RuntimeError|SyntaxError
     */
    #[Override]
    public function renderPostCreateDatatableJsContent()
    {
        if ($this->editable instanceof EditableInterface) {
            return $this->twig->render(
                '@SgDatatables/column/column_post_create_dt.js.twig',
                [
                    'column_class_editable_selector' => $this->getColumnClassEditableSelector(),
                    'editable_options'               => $this->editable,
                    'entity_class_name'              => $this->getEntityClassName(),
                    'column_dql'                     => $this->dql,
                    'original_type_of_field'         => $this->getOriginalTypeOfField(),
                ],
            );
        }

        return null;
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

        $resolver->setDefaults(
            [
                'filter'      => [
                    SelectFilter::class,
                    [
                        'search_type'    => 'eq',
                        'select_options' => ['' => 'Any', '1' => 'Yes', '0' => 'No'],
                    ],
                ],
                'true_icon'   => null,
                'false_icon'  => null,
                'true_label'  => null,
                'false_label' => null,
                'editable'    => null,
            ],
        );

        $resolver->setAllowedTypes('filter', 'array');
        $resolver->setAllowedTypes('true_icon', ['null', 'string']);
        $resolver->setAllowedTypes('false_icon', ['null', 'string']);
        $resolver->setAllowedTypes('true_label', ['null', 'string']);
        $resolver->setAllowedTypes('false_label', ['null', 'string']);
        $resolver->setAllowedTypes('editable', ['null', 'array']);

        $resolver->setNormalizer('true_label', static function (Options $options, ?string $value) {
            if ($options['true_icon'] === null && $value === null) {
                $value = self::RENDER_TRUE_VALUE;
            }

            return $value;
        });

        $resolver->setNormalizer('false_label', static function (Options $options, ?string $value) {
            if ($options['false_icon'] === null && $value === null) {
                $value = self::RENDER_FALSE_VALUE;
            }

            return $value;
        });

        return $this;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return string|null
     */
    public function getTrueIcon(): ?string
    {
        return $this->trueIcon;
    }

    /**
     * @param string|null $trueIcon
     *
     * @return $this
     */
    public function setTrueIcon($trueIcon): self
    {
        $this->trueIcon = $trueIcon;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getFalseIcon(): ?string
    {
        return $this->falseIcon;
    }

    /**
     * @param string|null $falseIcon
     *
     * @return $this
     */
    public function setFalseIcon($falseIcon): self
    {
        $this->falseIcon = $falseIcon;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getTrueLabel(): ?string
    {
        return $this->trueLabel;
    }

    /**
     * @param string|null $trueLabel
     *
     * @return $this
     */
    public function setTrueLabel($trueLabel): self
    {
        $this->trueLabel = $trueLabel;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getFalseLabel(): ?string
    {
        return $this->falseLabel;
    }

    /**
     * @param string|null $falseLabel
     *
     * @return $this
     */
    public function setFalseLabel($falseLabel): self
    {
        $this->falseLabel = $falseLabel;

        return $this;
    }

    //-------------------------------------------------
    // Helper
    //-------------------------------------------------

    /**
     * Render template.
     *
     * @param string|null     $data
     * @param string|int|null $primaryKey
     * @param string|null     $path
     *
     * @return string
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    private function renderTemplate($data, $primaryKey = null, $path = null): string
    {
        $renderVars = [
            'data'            => $this->isCustomDql() && in_array($data, [0, 1, '0', '1'], true) ? (bool)$data : $data,
            'default_content' => $this->getDefaultContent(),
            'true_label'      => $this->trueLabel,
            'true_icon'       => $this->trueIcon,
            'false_label'     => $this->falseLabel,
            'false_icon'      => $this->falseIcon,
        ];

        // editable vars
        if ($primaryKey !== null && $this->editable !== null) {
            $renderVars = array_merge($renderVars, [
                'column_class_editable_selector' => $this->getColumnClassEditableSelector(),
                'pk'                             => $primaryKey,
                'path'                           => $path,
                'empty_text'                     => $this->editable->getEmptyText(),
            ]);
        }

        return $this->twig->render(
            $this->getCellContentTemplate(),
            $renderVars,
        );
    }
}
