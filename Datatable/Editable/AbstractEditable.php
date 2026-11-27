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

namespace Sg\DatatablesBundle\Datatable\Editable;

use Closure;
use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use Override;
use Sg\DatatablesBundle\Datatable\OptionsTrait;
use Symfony\Component\OptionsResolver\OptionsResolver;

use function call_user_func;

/**
 * Class AbstractEditable
 */
abstract class AbstractEditable implements EditableInterface
{
    use OptionsTrait;

    //-------------------------------------------------
    // X-editable Options
    //-------------------------------------------------

    /**
     * Url for submit.
     * Default: 'sg_datatables_edit'.
     *
     * @var string
     */
    protected $url;

    /**
     * Additional params for submit It is appended to original ajax data (pk, name and value).
     * Default: null.
     *
     * @var array<string, mixed>|null
     */
    protected $params;

    /**
     * Value that will be displayed in input if original field value is empty (null|undefined|'').
     * Default: null.
     *
     * @var string|null
     */
    protected $defaultValue;

    /**
     * Css class applied when editable text is empty.
     * Default: 'editable-empty'.
     *
     * @var string
     */
    protected $emptyClass;

    /**
     * Text shown when element is empty.
     * Default: 'Empty'.
     *
     * @var string
     */
    protected $emptyText;

    /**
     * Color used to highlight element after update.
     * Default: '#FFFF80'.
     *
     * @var string
     */
    protected $highlight;

    /**
     * Mode of editable, can be 'popup' or 'inline'.
     * Default: 'popup'.
     *
     * @var string
     */
    protected $mode;

    /**
     * Name of field. Will be submitted on server. Can be taken from id attribute.
     * Default: null.
     *
     * @var string|null
     */
    protected $name;

    /**
     * Primary key of editable object.
     * Default: 'id'.
     *
     * @var string
     */
    protected $primaryKey;

    //-------------------------------------------------
    // Custom Options
    //-------------------------------------------------

    /**
     * Editable only if conditions are True.
     *
     * @var Closure|null
     */
    protected $editableIf;

    /**
     * @throws Exception|TypesException
     */
    public function __construct()
    {
        $this->initOptions();
    }

    //-------------------------------------------------
    // EditableInterface
    //-------------------------------------------------

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function callEditableIfClosure(array $row = [])
    {
        if ($this->editableIf instanceof Closure) {
            return call_user_func($this->editableIf, $row);
        }

        return true;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getPk()
    {
        return $this->primaryKey;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getEmptyText()
    {
        return $this->emptyText;
    }

    //-------------------------------------------------
    // Options
    //-------------------------------------------------

    /**
     * @return $this
     */
    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
                                   'url'           => 'sg_datatables_edit',
                                   'params'        => null,
                                   'default_value' => null,
                                   'empty_class'   => 'editable-empty',
                                   'empty_text'    => 'Empty',
                                   'highlight'     => '#FFFF80',
                                   'mode'          => 'popup',
                                   'name'          => null,
                                   'pk'            => 'id',
                                   'editable_if'   => null,
                               ]);

        $resolver->setAllowedTypes('url', 'string');
        $resolver->setAllowedTypes('params', ['null', 'array']);
        $resolver->setAllowedTypes('default_value', ['string', 'null']);
        $resolver->setAllowedTypes('empty_class', 'string');
        $resolver->setAllowedTypes('empty_text', 'string');
        $resolver->setAllowedTypes('highlight', 'string');
        $resolver->setAllowedTypes('mode', 'string');
        $resolver->setAllowedTypes('name', ['string', 'null']);
        $resolver->setAllowedTypes('pk', 'string');
        $resolver->setAllowedTypes('editable_if', [Closure::class, 'null']);

        $resolver->setAllowedValues('mode', ['popup', 'inline']);

        return $this;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return string
     */
    public function getUrl(): string
    {
        return $this->url;
    }

    /**
     * @param string $url
     *
     * @return $this
     */
    public function setUrl($url): self
    {
        $this->url = $url;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getParams(): ?array
    {
        return $this->params;
    }

    /**
     * @param array<string, mixed>|null $params
     *
     * @return $this
     */
    public function setParams($params): self
    {
        $this->params = $params;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getDefaultValue(): ?string
    {
        return $this->defaultValue;
    }

    /**
     * @param string|null $defaultValue
     *
     * @return $this
     */
    public function setDefaultValue($defaultValue): self
    {
        $this->defaultValue = $defaultValue;

        return $this;
    }

    /**
     * @return string
     */
    public function getEmptyClass(): string
    {
        return $this->emptyClass;
    }

    /**
     * @param string $emptyClass
     *
     * @return $this
     */
    public function setEmptyClass($emptyClass): self
    {
        $this->emptyClass = $emptyClass;

        return $this;
    }

    /**
     * @param string $emptyText
     *
     * @return $this
     */
    public function setEmptyText($emptyText): self
    {
        $this->emptyText = $emptyText;

        return $this;
    }

    /**
     * @return string
     */
    public function getHighlight(): string
    {
        return $this->highlight;
    }

    /**
     * @param string $highlight
     *
     * @return $this
     */
    public function setHighlight($highlight): self
    {
        $this->highlight = $highlight;

        return $this;
    }

    /**
     * @return string
     */
    public function getMode(): string
    {
        return $this->mode;
    }

    /**
     * @param string $mode
     *
     * @return $this
     */
    public function setMode($mode): self
    {
        $this->mode = $mode;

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
     * @param string $primaryKey
     *
     * @return $this
     */
    public function setPk($primaryKey): self
    {
        $this->primaryKey = $primaryKey;

        return $this;
    }

    /**
     * @return Closure|null
     */
    public function getEditableIf(): ?callable
    {
        return $this->editableIf;
    }

    /**
     * @param Closure|null $editableIf
     *
     * @return $this
     */
    public function setEditableIf($editableIf): self
    {
        $this->editableIf = $editableIf;

        return $this;
    }
}
