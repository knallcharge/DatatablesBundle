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

namespace Sg\DatatablesBundle\Datatable\Filter;

use Exception;
use Override;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Class Select2Filter
 */
class Select2Filter extends SelectFilter
{
    /**
     * Select2 supports displaying a placeholder by default using the placeholder option.
     * Default: null.
     *
     * @var string|null
     */
    #[Override]
    protected $placeholder;

    /**
     * Setting this option to true will enable an "x" icon that will reset the selection to the placeholder.
     * Default: null.
     *
     * @var bool|null
     */
    protected $allowClear;

    /**
     * Tagging support.
     * Default: null.
     *
     * @var bool|null
     */
    protected $tags;

    /**
     * i18n language code.
     * Default: null (get locale).
     *
     * @var string|null
     */
    protected $language;

    /**
     * URL to get the results from.
     * Default: null.
     *
     * @var string|null
     */
    protected $url;

    /**
     * Wait some milliseconds before triggering the request.
     * Default: 250.
     *
     * @var int
     */
    protected $delay;

    /**
     * The AJAX cache.
     * Default: true.
     *
     * @var bool
     */
    protected $cache;

    //-------------------------------------------------
    // FilterInterface
    //-------------------------------------------------

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getTemplate()
    {
        return '@SgDatatables/filter/select2.html.twig';
    }

    //-------------------------------------------------
    // OptionsInterface
    //-------------------------------------------------

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function configureOptions(OptionsResolver $resolver)
    {
        parent::configureOptions($resolver);

        $resolver->setDefaults([
                                   'placeholder' => null,
                                   'allow_clear' => null,
                                   'tags'        => null,
                                   'language'    => null,
                                   'url'         => null,
                                   'delay'       => 250,
                                   'cache'       => true,
                               ]);

        $resolver->setAllowedTypes('placeholder', ['string', 'null']);
        $resolver->setAllowedTypes('allow_clear', ['bool', 'null']);
        $resolver->setAllowedTypes('tags', ['bool', 'null']);
        $resolver->setAllowedTypes('language', ['string', 'null']);
        $resolver->setAllowedTypes('url', ['string', 'null']);
        $resolver->setAllowedTypes('delay', 'int');
        $resolver->setAllowedTypes('cache', 'bool');

        $resolver->setNormalizer('allow_clear', static function (Options $options, ?bool $value) {
            if ($options['placeholder'] === null && $value === true) {
                throw new Exception('Select2Filter::configureOptions(): The allow_clear option will only work if a placeholder is set.');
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
    public function getPlaceholder(): ?string
    {
        return $this->placeholder;
    }

    /**
     * @return bool|null
     */
    public function getAllowClear(): ?bool
    {
        return $this->allowClear;
    }

    /**
     * @param bool|null $allowClear
     *
     * @return $this
     */
    public function setAllowClear($allowClear): self
    {
        $this->allowClear = $allowClear;

        return $this;
    }

    /**
     * @return bool|null
     */
    public function getTags(): ?bool
    {
        return $this->tags;
    }

    /**
     * @param bool|null $tags
     *
     * @return $this
     */
    public function setTags($tags): self
    {
        $this->tags = $tags;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getLanguage(): ?string
    {
        return $this->language;
    }

    /**
     * @param string|null $language
     *
     * @return $this
     */
    public function setLanguage($language): self
    {
        $this->language = $language;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getUrl(): ?string
    {
        return $this->url;
    }

    /**
     * @param string|null $url
     *
     * @return $this
     */
    public function setUrl($url): self
    {
        $this->url = $url;

        return $this;
    }

    /**
     * @return int
     */
    public function getDelay(): int
    {
        return $this->delay;
    }

    /**
     * @param int $delay
     *
     * @return $this
     */
    public function setDelay($delay): self
    {
        $this->delay = $delay;

        return $this;
    }

    /**
     * @return bool
     */
    public function isCache(): bool
    {
        return $this->cache;
    }

    /**
     * @param bool $cache
     *
     * @return $this
     */
    public function setCache($cache): self
    {
        $this->cache = $cache;

        return $this;
    }
}
