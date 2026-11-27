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

namespace Sg\DatatablesBundle\Datatable;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use Symfony\Component\OptionsResolver\OptionsResolver;

use function is_array;

/**
 * Class Events
 */
final class Events
{
    use OptionsTrait;

    //-------------------------------------------------
    // DataTables - Events
    // -------------------
    // The "draw" event is already used by this bundle.
    // The "init" event is reserved.
    //-------------------------------------------------

    /**
     * Fired when the column widths are recalculated.
     *
     * @var array<string, mixed>|null
     */
    protected $columnSizing;

    /**
     * Fired when the visibility of a column changes.
     *
     * @var array<string, mixed>|null
     */
    protected $columnVisibility;

    /**
     * Fired when a table is destroyed.
     *
     * @var array<string, mixed>|null
     */
    protected $destroy;

    /**
     * An error has occurred during DataTables processing of data.
     *
     * @var array<string, mixed>|null
     */
    protected $error;

    /**
     * Fired when the page length is changed.
     *
     * @var array<string, mixed>|null
     */
    protected $length;

    /**
     * Fired when the data contained in the table is ordered.
     *
     * @var array<string, mixed>|null
     */
    protected $order;

    /**
     * Fired when the table's paging is updated.
     *
     * @var array<string, mixed>|null
     */
    protected $page;

    /**
     * Triggered immediately before data load.
     *
     * @var array<string, mixed>|null
     */
    protected $preInit;

    /**
     * Fired before an Ajax request is made.
     *
     * @var array<string, mixed>|null
     */
    protected $preXhr;

    /**
     * Fired when DataTables is processing data.
     *
     * @var array<string, mixed>|null
     */
    protected $processing;

    /**
     * Fired when the table is filtered.
     *
     * @var array<string, mixed>|null
     */
    protected $search;

    /**
     * Fired once state has been loaded and applied.
     *
     * @var array<string, mixed>|null
     */
    protected $stateLoaded;

    /**
     * Fired when loading state from storage.
     *
     * @var array<string, mixed>|null
     */
    protected $stateLoadParams;

    /**
     * Fired when saving table state information.
     *
     * @var array<string, mixed>|null
     */
    protected $stateSaveParams;

    /**
     * Fired when an Ajax request is completed.
     *
     * @var array<string, mixed>|null
     */
    protected $xhr;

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
                                   'column_sizing'     => null,
                                   'column_visibility' => null,
                                   'destroy'           => null,
                                   'error'             => null,
                                   'length'            => null,
                                   'order'             => null,
                                   'page'              => null,
                                   'pre_init'          => null,
                                   'pre_xhr'           => null,
                                   'processing'        => null,
                                   'search'            => null,
                                   'state_loaded'      => null,
                                   'state_load_params' => null,
                                   'state_save_params' => null,
                                   'xhr'               => null,
                               ]);

        $resolver->setAllowedTypes('column_sizing', ['null', 'array']);
        $resolver->setAllowedTypes('column_visibility', ['null', 'array']);
        $resolver->setAllowedTypes('destroy', ['null', 'array']);
        $resolver->setAllowedTypes('error', ['null', 'array']);
        $resolver->setAllowedTypes('length', ['null', 'array']);
        $resolver->setAllowedTypes('order', ['null', 'array']);
        $resolver->setAllowedTypes('page', ['null', 'array']);
        $resolver->setAllowedTypes('pre_init', ['null', 'array']);
        $resolver->setAllowedTypes('pre_xhr', ['null', 'array']);
        $resolver->setAllowedTypes('processing', ['null', 'array']);
        $resolver->setAllowedTypes('search', ['null', 'array']);
        $resolver->setAllowedTypes('state_loaded', ['null', 'array']);
        $resolver->setAllowedTypes('state_load_params', ['null', 'array']);
        $resolver->setAllowedTypes('state_save_params', ['null', 'array']);
        $resolver->setAllowedTypes('xhr', ['null', 'array']);

        return $this;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return array<string, mixed>|null
     */
    public function getColumnSizing(): ?array
    {
        return $this->columnSizing;
    }

    /**
     * @param array<string, mixed>|null $columnSizing
     *
     * @return $this
     * @throws Exception
     */
    public function setColumnSizing($columnSizing): self
    {
        if (is_array($columnSizing)) {
            $this->validateArrayForTemplateAndOther($columnSizing);
        }

        $this->columnSizing = $columnSizing;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getColumnVisibility(): ?array
    {
        return $this->columnVisibility;
    }

    /**
     * @param array<string, mixed>|null $columnVisibility
     *
     * @return $this
     * @throws Exception
     */
    public function setColumnVisibility($columnVisibility): self
    {
        if (is_array($columnVisibility)) {
            $this->validateArrayForTemplateAndOther($columnVisibility);
        }

        $this->columnVisibility = $columnVisibility;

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
     * @return array<string, mixed>|null
     */
    public function getError(): ?array
    {
        return $this->error;
    }

    /**
     * @param array<string, mixed>|null $error
     *
     * @return $this
     * @throws Exception
     */
    public function setError($error): self
    {
        if (is_array($error)) {
            $this->validateArrayForTemplateAndOther($error);
        }

        $this->error = $error;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getLength(): ?array
    {
        return $this->length;
    }

    /**
     * @param array<string, mixed>|null $length
     *
     * @return $this
     * @throws Exception
     */
    public function setLength($length): self
    {
        if (is_array($length)) {
            $this->validateArrayForTemplateAndOther($length);
        }

        $this->length = $length;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getOrder(): ?array
    {
        return $this->order;
    }

    /**
     * @param array<string, mixed>|null $order
     *
     * @return $this
     * @throws Exception
     */
    public function setOrder($order): self
    {
        if (is_array($order)) {
            $this->validateArrayForTemplateAndOther($order);
        }

        $this->order = $order;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getPage(): ?array
    {
        return $this->page;
    }

    /**
     * @param array<string, mixed>|null $page
     *
     * @return $this
     * @throws Exception
     */
    public function setPage($page): self
    {
        if (is_array($page)) {
            $this->validateArrayForTemplateAndOther($page);
        }

        $this->page = $page;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getPreInit(): ?array
    {
        return $this->preInit;
    }

    /**
     * @param array<string, mixed>|null $preInit
     *
     * @return $this
     * @throws Exception
     */
    public function setPreInit($preInit): self
    {
        if (is_array($preInit)) {
            $this->validateArrayForTemplateAndOther($preInit);
        }

        $this->preInit = $preInit;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getPreXhr(): ?array
    {
        return $this->preXhr;
    }

    /**
     * @param array<string, mixed>|null $preXhr
     *
     * @return $this
     * @throws Exception
     */
    public function setPreXhr($preXhr): self
    {
        if (is_array($preXhr)) {
            $this->validateArrayForTemplateAndOther($preXhr);
        }

        $this->preXhr = $preXhr;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getProcessing(): ?array
    {
        return $this->processing;
    }

    /**
     * @param array<string, mixed>|null $processing
     *
     * @return $this
     * @throws Exception
     */
    public function setProcessing($processing): self
    {
        if (is_array($processing)) {
            $this->validateArrayForTemplateAndOther($processing);
        }

        $this->processing = $processing;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getSearch(): ?array
    {
        return $this->search;
    }

    /**
     * @param array<string, mixed>|null $search
     *
     * @return $this
     * @throws Exception
     */
    public function setSearch($search): self
    {
        if (is_array($search)) {
            $this->validateArrayForTemplateAndOther($search);
        }

        $this->search = $search;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getStateLoaded(): ?array
    {
        return $this->stateLoaded;
    }

    /**
     * @param array<string, mixed>|null $stateLoaded
     *
     * @return $this
     * @throws Exception
     */
    public function setStateLoaded($stateLoaded): self
    {
        if (is_array($stateLoaded)) {
            $this->validateArrayForTemplateAndOther($stateLoaded);
        }

        $this->stateLoaded = $stateLoaded;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getStateLoadParams(): ?array
    {
        return $this->stateLoadParams;
    }

    /**
     * @param array<string, mixed>|null $stateLoadParams
     *
     * @return $this
     * @throws Exception
     */
    public function setStateLoadParams($stateLoadParams): self
    {
        if (is_array($stateLoadParams)) {
            $this->validateArrayForTemplateAndOther($stateLoadParams);
        }

        $this->stateLoadParams = $stateLoadParams;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getStateSaveParams(): ?array
    {
        return $this->stateSaveParams;
    }

    /**
     * @param array<string, mixed>|null $stateSaveParams
     *
     * @return $this
     * @throws Exception
     */
    public function setStateSaveParams($stateSaveParams): self
    {
        if (is_array($stateSaveParams)) {
            $this->validateArrayForTemplateAndOther($stateSaveParams);
        }

        $this->stateSaveParams = $stateSaveParams;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getXhr(): ?array
    {
        return $this->xhr;
    }

    /**
     * @param array<string, mixed>|null $xhr
     *
     * @return $this
     * @throws Exception
     */
    public function setXhr($xhr): self
    {
        if (is_array($xhr)) {
            $this->validateArrayForTemplateAndOther($xhr);
        }

        $this->xhr = $xhr;

        return $this;
    }
}
