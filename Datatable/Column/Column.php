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
use Override;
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

/**
 * Class Column
 */
class Column extends AbstractColumn
{
    // The Column is editable.
    use EditableTrait;
    use FilterableTrait;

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

        if ($this->editable !== null && $this->accessor->isReadable($row, $path) && $this->isEditableContentRequired($row)) {
            $content = $this->renderTemplate($this->accessor->getValue($row, $path), $row[$this->editable->getPk()]);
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

        if ($this->editable !== null && $this->accessor->isReadable($row, $path) && $this->isEditableContentRequired($row)) {
            // e.g. comments[ ].createdBy.username
            //     => $path = [comments]
            //     => $value = [createdBy][username]

            $entries = $this->accessor->getValue($row, $path);

            if (is_array($entries) && count($entries) > 0) {
                foreach (array_keys($entries) as $key) {
                    $currentPath       = $path . '[' . $key . ']' . ($value ?? '');
                    $currentObjectPath = Helper::getPropertyPathObjectNotation($path, $key, $value);

                    $content = $this->renderTemplate(
                        $this->accessor->getValue($row, $currentPath),
                        $row[$this->editable->getPk()],
                        $currentObjectPath,
                    );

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
        return '@SgDatatables/render/column.html.twig';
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
                                   'filter'   => [TextFilter::class, []],
                                   'editable' => null,
                               ]);

        $resolver->setAllowedTypes('filter', 'array');
        $resolver->setAllowedTypes('editable', ['null', 'array']);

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
    private function renderTemplate($data, $primaryKey, $path = null): string
    {
        return $this->twig->render(
            $this->getCellContentTemplate(),
            [
                'data'                           => $data,
                'column_class_editable_selector' => $this->getColumnClassEditableSelector(),
                'pk'                             => $primaryKey,
                'path'                           => $path,
            ],
        );
    }
}
