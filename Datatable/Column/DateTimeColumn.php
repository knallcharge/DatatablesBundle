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
use Exception;
use Override;
use Random\RandomException;
use Sg\DatatablesBundle\Datatable\Editable\EditableInterface;
use Sg\DatatablesBundle\Datatable\Filter\TextFilter;
use Sg\DatatablesBundle\Datatable\Helper;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

use function array_keys;
use function count;
use function is_array;
use function is_string;

/**
 * Class DateTimeColumn
 */
class DateTimeColumn extends AbstractColumn
{
    use EditableTrait;

    use FilterableTrait;

    /**
     * Moment.js date format.
     * Default: 'lll'.
     *
     * @see http://momentjs.com/
     *
     * @var string
     */
    protected $dateFormat;

    /**
     * Use the time ago format.
     * Default: false.
     *
     * @var bool
     */
    protected $timeago;

    //-------------------------------------------------
    // ColumnInterface
    //-------------------------------------------------

    /**
     * {@inheritdoc}
     *
     * @throws LoaderError|RuntimeError|SyntaxError|RandomException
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
     * @throws LoaderError|RuntimeError|SyntaxError|RandomException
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
    public function getCellContentTemplate()
    {
        return '@SgDatatables/render/datetime.html.twig';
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

        $resolver->setDefaults([
                                   'date_format' => 'lll',
                                   'timeago'     => false,
                                   'filter'      => [TextFilter::class, []],
                                   'editable'    => null,
                               ]);

        $resolver->setAllowedTypes('date_format', 'string');
        $resolver->setAllowedTypes('timeago', 'bool');
        $resolver->setAllowedTypes('filter', 'array');
        $resolver->setAllowedTypes('editable', ['null', 'array']);

        return $this;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * Get date format.
     *
     * @return string
     */
    public function getDateFormat(): string
    {
        return $this->dateFormat;
    }

    /**
     * Set date format.
     *
     * @param string $dateFormat
     *
     * @return $this
     * @throws Exception
     *
     */
    public function setDateFormat($dateFormat): self
    {
        if (!is_string($dateFormat) || $dateFormat === '' || $dateFormat === '0') {
            throw new Exception('DateTimeColumn::setDateFormat(): A non-empty string is expected.');
        }

        $this->dateFormat = $dateFormat;

        return $this;
    }

    /**
     * @return bool
     */
    public function isTimeago(): bool
    {
        return $this->timeago;
    }

    /**
     * @param bool $timeago
     *
     * @return $this
     */
    public function setTimeago($timeago): self
    {
        $this->timeago = $timeago;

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
     * @throws RandomException
     */
    private function renderTemplate($data, $primaryKey = null, $path = null): string
    {
        $renderVars = [
            'data'            => $data,
            'default_content' => $this->getDefaultContent(),
            'date_format'     => $this->dateFormat,
            'timeago'         => $this->timeago,
            'datatable_name'  => $this->getDatatableName(),
            'row_id'          => Helper::generateUniqueID(),
        ];

        // editable vars
        if ($primaryKey !== null) {
            $renderVars = array_merge($renderVars, [
                'column_class_editable_selector' => $this->getColumnClassEditableSelector(),
                'pk'                             => $primaryKey,
                'path'                           => $path,
            ]);
        }

        return $this->twig->render(
            $this->getCellContentTemplate(),
            $renderVars,
        );
    }
}
