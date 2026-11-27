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
use Sg\DatatablesBundle\Datatable\Filter\TextFilter;
use Sg\DatatablesBundle\Datatable\Helper;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

use function array_keys;
use function count;
use function is_array;

/**
 * Class ImageColumn
 */
class ImageColumn extends AbstractColumn
{
    use FilterableTrait;

    /**
     * The imagine filter used to display image preview.
     * Required option.
     *
     * @see https://github.com/liip/LiipImagineBundle#create-thumbnails
     *
     * @var string
     */
    protected $imagineFilter;

    /**
     * The imagine filter used to display the enlarged image's size;
     * if not set or null, no filter will be applied;
     * $enlarged need to be set to true.
     * Default: null.
     *
     * @see https://github.com/liip/LiipImagineBundle#create-thumbnails
     *
     * @var string|null
     */
    protected $imagineFilterEnlarged;

    /**
     * The relative path.
     * Required option.
     *
     * @var string
     */
    protected $relativePath;

    /**
     * The placeholder url.
     * e.g. "http://placehold.it"
     * Default: null.
     *
     * @var string|null
     */
    protected $holderUrl;

    /**
     * The default width of the placeholder.
     * Default: '50'.
     *
     * @var string
     */
    protected $holderWidth;

    /**
     * The default height of the placeholder.
     * Default: '50'.
     *
     * @var string
     */
    protected $holderHeight;

    /**
     * Enlarge thumbnail.
     * Default: false.
     *
     * @var bool
     */
    protected $enlarge;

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
            $content = $this->renderImageTemplate($this->accessor->getValue($row, $path), '-image');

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
        // e.g. images[ ].fileName
        //     => $path = [images]
        //     => $value = [fileName]
        [$path, $value] = Helper::getDataPropertyPath($this->data);

        if ($this->accessor->isReadable($row, $path)) {
            $images = $this->accessor->getValue($row, $path);

            if (is_array($images) && count($images) > 0) {
                foreach (array_keys($images) as $key) {
                    $currentPath = $path . '[' . $key . ']' . ($value ?? '');
                    $content     = $this->renderImageTemplate($this->accessor->getValue($row, $currentPath), '-gallery-image');
                    $this->accessor->setValue($row, $currentPath, $content);
                }
            } else {
                // create an entry for the placeholder image
                $currentPath = $path . '[0]' . ($value ?? '');
                $content     = $this->renderImageTemplate(null, '-gallery-image');
                $this->accessor->setValue($row, $currentPath, $content);
            }
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getCellContentTemplate()
    {
        return '@SgDatatables/render/thumb.html.twig';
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

        $resolver->setRequired(['imagine_filter']);
        $resolver->setRequired(['relative_path']);

        $resolver->setDefaults([
                                   'filter'                  => [TextFilter::class, []],
                                   'imagine_filter_enlarged' => null,
                                   'holder_url'              => null,
                                   'holder_width'            => '50',
                                   'holder_height'           => '50',
                                   'enlarge'                 => false,
                               ]);

        $resolver->setAllowedTypes('filter', 'array');
        $resolver->setAllowedTypes('imagine_filter', 'string');
        $resolver->setAllowedTypes('imagine_filter_enlarged', ['null', 'string']);
        $resolver->setAllowedTypes('relative_path', 'string');
        $resolver->setAllowedTypes('holder_url', ['null', 'string']);
        $resolver->setAllowedTypes('holder_width', 'string');
        $resolver->setAllowedTypes('holder_height', 'string');
        $resolver->setAllowedTypes('enlarge', 'bool');

        $resolver->setNormalizer('enlarge', static function (Options $options, bool $value) {
            if ($options['imagine_filter_enlarged'] === null && $value === true) {
                throw new Exception('ImageColumn::configureOptions(): For the enlarge option, imagine_filter_enlarged should not be null.');
            }

            return $value;
        });

        return $this;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return string
     */
    public function getImagineFilter(): string
    {
        return $this->imagineFilter;
    }

    /**
     * @param string $imagineFilter
     *
     * @return $this
     */
    public function setImagineFilter($imagineFilter): self
    {
        $this->imagineFilter = $imagineFilter;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getImagineFilterEnlarged(): ?string
    {
        return $this->imagineFilterEnlarged;
    }

    /**
     * @param string|null $imagineFilterEnlarged
     *
     * @return $this
     */
    public function setImagineFilterEnlarged($imagineFilterEnlarged): self
    {
        $this->imagineFilterEnlarged = $imagineFilterEnlarged;

        return $this;
    }

    /**
     * @return string
     */
    public function getRelativePath(): string
    {
        return $this->relativePath;
    }

    /**
     * @param string $relativePath
     *
     * @return $this
     */
    public function setRelativePath($relativePath): self
    {
        $this->relativePath = $relativePath;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getHolderUrl(): ?string
    {
        return $this->holderUrl;
    }

    /**
     * @param string|null $holderUrl
     *
     * @return $this
     */
    public function setHolderUrl($holderUrl): self
    {
        $this->holderUrl = $holderUrl;

        return $this;
    }

    /**
     * @return string
     */
    public function getHolderWidth(): string
    {
        return $this->holderWidth;
    }

    /**
     * @param string $holderWidth
     *
     * @return $this
     */
    public function setHolderWidth($holderWidth): self
    {
        $this->holderWidth = $holderWidth;

        return $this;
    }

    /**
     * @return string
     */
    public function getHolderHeight(): string
    {
        return $this->holderHeight;
    }

    /**
     * @param string $holderHeight
     *
     * @return $this
     */
    public function setHolderHeight($holderHeight): self
    {
        $this->holderHeight = $holderHeight;

        return $this;
    }

    /**
     * @return bool
     */
    public function isEnlarge(): bool
    {
        return $this->enlarge;
    }

    /**
     * @param bool $enlarge
     *
     * @return $this
     */
    public function setEnlarge($enlarge): self
    {
        $this->enlarge = $enlarge;

        return $this;
    }

    //-------------------------------------------------
    // Helper
    //-------------------------------------------------

    /**
     * Render image template.
     *
     * @param string $data
     * @param string $classSuffix
     *
     * @return string
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    private function renderImageTemplate($data, $classSuffix): string
    {
        return $this->twig->render(
            $this->getCellContentTemplate(),
            [
                'data'        => $data,
                'image'       => $this,
                'image_class' => 'sg-datatables-' . $this->getDatatableName() . $classSuffix,
            ],
        );
    }
}
