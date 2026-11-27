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
 * Class Callbacks
 */
final class Callbacks
{
    use OptionsTrait;

    //-------------------------------------------------
    // DataTables - Callbacks
    //-------------------------------------------------

    /**
     * Callback for whenever a TR element is created for the table's body.
     *
     * @var array<string, mixed>|null
     */
    protected $createdRow;

    /**
     * Function that is called every time DataTables performs a draw.
     *
     * @var array<string, mixed>|null
     */
    protected $drawCallback;

    /**
     * Footer display callback function.
     *
     * @var array<string, mixed>|null
     */
    protected $footerCallback;

    /**
     * Number formatting callback function.
     *
     * @var array<string, mixed>|null
     */
    protected $formatNumber;

    /**
     * Header display callback function.
     *
     * @var array<string, mixed>|null
     */
    protected $headerCallback;

    /**
     * Table summary information display callback.
     *
     * @var array<string, mixed>|null
     */
    protected $infoCallback;

    /**
     * Initialisation complete callback.
     *
     * @var array<string, mixed>|null
     */
    protected $initComplete;

    /**
     * Pre-draw callback.
     *
     * @var array<string, mixed>|null
     */
    protected $preDrawCallback;

    /**
     * Row draw callback.
     *
     * @var array<string, mixed>|null
     */
    protected $rowCallback;

    /**
     * Callback that defines where and how a saved state should be loaded.
     *
     * @var array<string, mixed>|null
     */
    protected $stateLoadCallback;

    /**
     * State loaded callback.
     *
     * @var array<string, mixed>|null
     */
    protected $stateLoaded;

    /**
     * State loaded - data manipulation callback.
     *
     * @var array<string, mixed>|null
     */
    protected $stateLoadParams;

    /**
     * Callback that defines how the table state is stored and where.
     *
     * @var array<string, mixed>|null
     */
    protected $stateSaveCallback;

    /**
     * State save - data manipulation callback.
     *
     * @var array<string, mixed>|null
     */
    protected $stateSaveParams;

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
                                   'created_row'         => null,
                                   'draw_callback'       => null,
                                   'footer_callback'     => null,
                                   'format_number'       => null,
                                   'header_callback'     => null,
                                   'info_callback'       => null,
                                   'init_complete'       => null,
                                   'pre_draw_callback'   => null,
                                   'row_callback'        => null,
                                   'state_load_callback' => null,
                                   'state_loaded'        => null,
                                   'state_load_params'   => null,
                                   'state_save_callback' => null,
                                   'state_save_params'   => null,
                               ]);

        $resolver->setAllowedTypes('created_row', ['null', 'array']);
        $resolver->setAllowedTypes('draw_callback', ['null', 'array']);
        $resolver->setAllowedTypes('footer_callback', ['null', 'array']);
        $resolver->setAllowedTypes('format_number', ['null', 'array']);
        $resolver->setAllowedTypes('header_callback', ['null', 'array']);
        $resolver->setAllowedTypes('info_callback', ['null', 'array']);
        $resolver->setAllowedTypes('init_complete', ['null', 'array']);
        $resolver->setAllowedTypes('pre_draw_callback', ['null', 'array']);
        $resolver->setAllowedTypes('row_callback', ['null', 'array']);
        $resolver->setAllowedTypes('state_load_callback', ['null', 'array']);
        $resolver->setAllowedTypes('state_loaded', ['null', 'array']);
        $resolver->setAllowedTypes('state_load_params', ['null', 'array']);
        $resolver->setAllowedTypes('state_save_callback', ['null', 'array']);
        $resolver->setAllowedTypes('state_save_params', ['null', 'array']);

        return $this;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return array<string, mixed>|null
     */
    public function getCreatedRow(): ?array
    {
        return $this->createdRow;
    }

    /**
     * @param array<string, mixed>|null $createdRow
     *
     * @return $this
     * @throws Exception
     */
    public function setCreatedRow($createdRow): self
    {
        if (is_array($createdRow)) {
            $this->validateArrayForTemplateAndOther($createdRow);
        }

        $this->createdRow = $createdRow;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getDrawCallback(): ?array
    {
        return $this->drawCallback;
    }

    /**
     * @param array<string, mixed>|null $drawCallback
     *
     * @return $this
     * @throws Exception
     */
    public function setDrawCallback($drawCallback): self
    {
        if (is_array($drawCallback)) {
            $this->validateArrayForTemplateAndOther($drawCallback);
        }

        $this->drawCallback = $drawCallback;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getFooterCallback(): ?array
    {
        return $this->footerCallback;
    }

    /**
     * @param array<string, mixed>|null $footerCallback
     *
     * @return $this
     * @throws Exception
     */
    public function setFooterCallback($footerCallback): self
    {
        if (is_array($footerCallback)) {
            $this->validateArrayForTemplateAndOther($footerCallback);
        }

        $this->footerCallback = $footerCallback;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getFormatNumber(): ?array
    {
        return $this->formatNumber;
    }

    /**
     * @param array<string, mixed>|null $formatNumber
     *
     * @return $this
     * @throws Exception
     */
    public function setFormatNumber($formatNumber): self
    {
        if (is_array($formatNumber)) {
            $this->validateArrayForTemplateAndOther($formatNumber);
        }

        $this->formatNumber = $formatNumber;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getHeaderCallback(): ?array
    {
        return $this->headerCallback;
    }

    /**
     * @param array<string, mixed>|null $headerCallback
     *
     * @return $this
     * @throws Exception
     */
    public function setHeaderCallback($headerCallback): self
    {
        if (is_array($headerCallback)) {
            $this->validateArrayForTemplateAndOther($headerCallback);
        }

        $this->headerCallback = $headerCallback;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getInfoCallback(): ?array
    {
        return $this->infoCallback;
    }

    /**
     * @param array<string, mixed>|null $infoCallback
     *
     * @return $this
     * @throws Exception
     */
    public function setInfoCallback($infoCallback): self
    {
        if (is_array($infoCallback)) {
            $this->validateArrayForTemplateAndOther($infoCallback);
        }

        $this->infoCallback = $infoCallback;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getInitComplete(): ?array
    {
        return $this->initComplete;
    }

    /**
     * @param array<string, mixed>|null $initComplete
     *
     * @return $this
     * @throws Exception
     */
    public function setInitComplete($initComplete): self
    {
        if (is_array($initComplete)) {
            $this->validateArrayForTemplateAndOther($initComplete);
        }

        $this->initComplete = $initComplete;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getPreDrawCallback(): ?array
    {
        return $this->preDrawCallback;
    }

    /**
     * @param array<string, mixed>|null $preDrawCallback
     *
     * @return $this
     * @throws Exception
     */
    public function setPreDrawCallback($preDrawCallback): self
    {
        if (is_array($preDrawCallback)) {
            $this->validateArrayForTemplateAndOther($preDrawCallback);
        }

        $this->preDrawCallback = $preDrawCallback;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getRowCallback(): ?array
    {
        return $this->rowCallback;
    }

    /**
     * @param array<string, mixed>|null $rowCallback
     *
     * @return $this
     * @throws Exception
     */
    public function setRowCallback($rowCallback): self
    {
        if (is_array($rowCallback)) {
            $this->validateArrayForTemplateAndOther($rowCallback);
        }

        $this->rowCallback = $rowCallback;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getStateLoadCallback(): ?array
    {
        return $this->stateLoadCallback;
    }

    /**
     * @param array<string, mixed>|null $stateLoadCallback
     *
     * @return $this
     * @throws Exception
     */
    public function setStateLoadCallback($stateLoadCallback): self
    {
        if (is_array($stateLoadCallback)) {
            $this->validateArrayForTemplateAndOther($stateLoadCallback);
        }

        $this->stateLoadCallback = $stateLoadCallback;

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
    public function getStateSaveCallback(): ?array
    {
        return $this->stateSaveCallback;
    }

    /**
     * @param array<string, mixed>|null $stateSaveCallback
     *
     * @return $this
     * @throws Exception
     */
    public function setStateSaveCallback($stateSaveCallback): self
    {
        if (is_array($stateSaveCallback)) {
            $this->validateArrayForTemplateAndOther($stateSaveCallback);
        }

        $this->stateSaveCallback = $stateSaveCallback;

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
}
