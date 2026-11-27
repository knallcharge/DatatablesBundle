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

namespace Sg\DatatablesBundle\Datatable\Extension;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use Sg\DatatablesBundle\Datatable\OptionsTrait;
use Symfony\Component\OptionsResolver\OptionsResolver;

use function is_array;

/**
 * Class Button
 */
final class Button
{
    use OptionsTrait;

    //-------------------------------------------------
    // DataTables - Buttons Extension - buttons.buttons
    //-------------------------------------------------

    /**
     * Function describing the action to take on activation.
     *
     * @var array<string, mixed>|null
     */
    protected $action;

    /**
     * Ensure that any requirements have been satisfied before initialising a button.
     *
     * @var array<string, mixed>|null
     */
    protected $available;

    /**
     * Button class name.
     *
     * @var string|null
     */
    protected $className;

    /**
     * Function that is called when the button is destroyed.
     *
     * @var array<string, mixed>|null
     */
    protected $destroy;

    /**
     * Initial enabled state.
     *
     * @var bool|null
     */
    protected $enabled;

    /**
     * Based extends object.
     *
     * @var string|null
     */
    protected $extend;

    /**
     * Button initialisation callback function.
     *
     * @var array<string, mixed>|null
     */
    protected $init;

    /**
     * Key activation configuration.
     *
     * @var string|null
     */
    protected $key;

    /**
     * Button name for use in selectors.
     *
     * @var string|null
     */
    protected $name;

    /**
     * Unique namespace for every button.
     *
     * @var string|null
     */
    protected $namespace;

    /**
     * Visible text.
     *
     * @var string|null
     */
    protected $text;

    /**
     * Button title attribute text.
     *
     * @var string|null
     */
    protected $titleAttr;

    //-------------------------------------------------
    // All special button options
    //-------------------------------------------------

    /**
     * Button options.
     *
     * @var array<string, mixed>|null
     */
    protected $buttonOptions;

    /**
     * @throws Exception|TypesException
     */
    public function __construct()
    {
        $this->initOptions();
    }

    //-------------------------------------------------
    // Options
    //-------------------------------------------------

    /**
     * Configure options.
     *
     * @return $this
     */
    public function configureOptions(OptionsResolver $resolver): self
    {
        $resolver->setDefaults([
                                   'action'         => null,
                                   'available'      => null,
                                   'class_name'     => null,
                                   'destroy'        => null,
                                   'enabled'        => null,
                                   'extend'         => null,
                                   'init'           => null,
                                   'key'            => null,
                                   'name'           => null,
                                   'namespace'      => null,
                                   'text'           => null,
                                   'title_attr'     => null,
                                   'button_options' => null,
                               ]);

        $resolver->setAllowedTypes('action', ['array', 'null']);
        $resolver->setAllowedTypes('available', ['array', 'null']);
        $resolver->setAllowedTypes('class_name', ['string', 'null']);
        $resolver->setAllowedTypes('destroy', ['array', 'null']);
        $resolver->setAllowedTypes('enabled', ['bool', 'null']);
        $resolver->setAllowedTypes('extend', ['string', 'null']);
        $resolver->setAllowedTypes('init', ['array', 'null']);
        $resolver->setAllowedTypes('key', ['string', 'null']);
        $resolver->setAllowedTypes('name', ['string', 'null']);
        $resolver->setAllowedTypes('namespace', ['string', 'null']);
        $resolver->setAllowedTypes('text', ['string', 'null']);
        $resolver->setAllowedTypes('title_attr', ['string', 'null']);
        $resolver->setAllowedTypes('button_options', ['array', 'null']);

        return $this;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return array<string, mixed>|null
     */
    public function getAction(): ?array
    {
        return $this->action;
    }

    /**
     * @param array<string, mixed>|null $action
     *
     * @return $this
     * @throws Exception
     */
    public function setAction($action): self
    {
        if (is_array($action)) {
            $this->validateArrayForTemplateAndOther($action);
        }

        $this->action = $action;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getAvailable(): ?array
    {
        return $this->available;
    }

    /**
     * @param array<string, mixed>|null $available
     *
     * @return $this
     * @throws Exception
     */
    public function setAvailable($available): self
    {
        if (is_array($available)) {
            $this->validateArrayForTemplateAndOther($available);
        }

        $this->available = $available;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getClassName(): ?string
    {
        return $this->className;
    }

    /**
     * @param string|null $className
     *
     * @return $this
     */
    public function setClassName($className): self
    {
        $this->className = $className;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getDestroy(): ?array
    {
        return $this->destroy;
    }

    /**
     * @param array<string, mixed>|null $destroy
     *
     * @return $this
     * @throws Exception
     */
    public function setDestroy($destroy): self
    {
        if (is_array($destroy)) {
            $this->validateArrayForTemplateAndOther($destroy);
        }

        $this->destroy = $destroy;

        return $this;
    }

    /**
     * @return bool|null
     */
    public function getEnabled(): ?bool
    {
        return $this->enabled;
    }

    /**
     * @param bool|null $enabled
     *
     * @return $this
     */
    public function setEnabled($enabled): self
    {
        $this->enabled = $enabled;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getExtend(): ?string
    {
        return $this->extend;
    }

    /**
     * @param string|null $extend
     *
     * @return $this
     */
    public function setExtend($extend): self
    {
        $this->extend = $extend;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getInit(): ?array
    {
        return $this->init;
    }

    /**
     * @param array<string, mixed>|null $init
     *
     * @return $this
     * @throws Exception
     */
    public function setInit($init): self
    {
        if (is_array($init)) {
            $this->validateArrayForTemplateAndOther($init);
        }

        $this->init = $init;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getKey(): ?string
    {
        return $this->key;
    }

    /**
     * @param string|null $key
     *
     * @return $this
     */
    public function setKey($key): self
    {
        $this->key = $key;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * @param string|null $name
     *
     * @return $this
     */
    public function setName($name): self
    {
        $this->name = $name;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getNamespace(): ?string
    {
        return $this->namespace;
    }

    /**
     * @param string|null $namespace
     *
     * @return $this
     */
    public function setNamespace($namespace): self
    {
        $this->namespace = $namespace;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getText(): ?string
    {
        return $this->text;
    }

    /**
     * @param string|null $text
     *
     * @return $this
     */
    public function setText($text): self
    {
        $this->text = $text;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getTitleAttr(): ?string
    {
        return $this->titleAttr;
    }

    /**
     * @param string|null $titleAttr
     *
     * @return $this
     */
    public function setTitleAttr($titleAttr): self
    {
        $this->titleAttr = $titleAttr;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getButtonOptions(): ?array
    {
        return $this->buttonOptions;
    }

    /**
     * @param array<string, mixed>|null $buttonOptions
     *
     * @return $this
     */
    public function setButtonOptions($buttonOptions): self
    {
        $this->buttonOptions = $buttonOptions;

        return $this;
    }
}
