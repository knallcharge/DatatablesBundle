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

use Override;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Class CombodateEditable
 */
class CombodateEditable extends AbstractEditable
{
    /**
     * Format used for sending value to server.
     *
     * @var string
     */
    protected $format;

    /**
     * Format used for displaying date. If not specified equals to $format.
     *
     * @var string|null
     */
    protected $viewFormat;

    /**
     * Minimum value in years dropdown.
     * Default: 1970.
     *
     * @var int
     */
    protected $minYear;

    /**
     * Maximum value in years dropdown.
     * Default: 2035.
     *
     * @var int
     */
    protected $maxYear;

    /**
     * Step of values in minutes dropdown.
     * Default: 5.
     *
     * @var int
     */
    protected $minuteStep;

    /**
     * Step of values in seconds dropdown.
     * Default: 1.
     *
     * @var int
     */
    protected $secondStep;

    /**
     * If false - number of days in dropdown is always 31.
     * If true - number of days depends on selected month and year.
     * Default: false.
     *
     * @var bool
     */
    protected $smartDays;

    //-------------------------------------------------
    // FilterInterface
    //-------------------------------------------------

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getType()
    {
        return 'combodate';
    }

    //-------------------------------------------------
    // Options
    //-------------------------------------------------

    /**
     * @return $this
     */
    #[Override]
    public function configureOptions(OptionsResolver $resolver)
    {
        parent::configureOptions($resolver);

        $resolver->setDefaults([
                                   'format'      => 'YYYY-MM-DD',
                                   'view_format' => null,
                                   'min_year'    => 1970,
                                   'max_year'    => 2035,
                                   'minute_step' => 5,
                                   'second_step' => 1,
                                   'smart_days'  => false,
                               ]);

        $resolver->setAllowedTypes('format', 'string');
        $resolver->setAllowedTypes('view_format', ['string', 'null']);
        $resolver->setAllowedTypes('min_year', 'int');
        $resolver->setAllowedTypes('max_year', 'int');
        $resolver->setAllowedTypes('minute_step', 'int');
        $resolver->setAllowedTypes('second_step', 'int');
        $resolver->setAllowedTypes('smart_days', 'bool');

        return $this;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return string
     */
    public function getFormat(): string
    {
        return $this->format;
    }

    /**
     * @param string $format
     *
     * @return $this
     */
    public function setFormat($format): self
    {
        $this->format = $format;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getViewFormat(): ?string
    {
        return $this->viewFormat;
    }

    /**
     * @param string|null $viewFormat
     *
     * @return $this
     */
    public function setViewFormat($viewFormat): self
    {
        $this->viewFormat = $viewFormat;

        return $this;
    }

    /**
     * @return int
     */
    public function getMinYear(): int
    {
        return $this->minYear;
    }

    /**
     * @param int $minYear
     *
     * @return $this
     */
    public function setMinYear($minYear): self
    {
        $this->minYear = $minYear;

        return $this;
    }

    /**
     * @return int
     */
    public function getMaxYear(): int
    {
        return $this->maxYear;
    }

    /**
     * @param int $maxYear
     *
     * @return $this
     */
    public function setMaxYear($maxYear): self
    {
        $this->maxYear = $maxYear;

        return $this;
    }

    /**
     * @return int
     */
    public function getMinuteStep(): int
    {
        return $this->minuteStep;
    }

    /**
     * @param int $minuteStep
     *
     * @return $this
     */
    public function setMinuteStep($minuteStep): self
    {
        $this->minuteStep = $minuteStep;

        return $this;
    }

    /**
     * @return int
     */
    public function getSecondStep(): int
    {
        return $this->secondStep;
    }

    /**
     * @param int $secondStep
     *
     * @return $this
     */
    public function setSecondStep($secondStep): self
    {
        $this->secondStep = $secondStep;

        return $this;
    }

    /**
     * @return bool
     */
    public function isSmartDays(): bool
    {
        return $this->smartDays;
    }

    /**
     * @param bool $smartDays
     *
     * @return $this
     */
    public function setSmartDays($smartDays): self
    {
        $this->smartDays = $smartDays;

        return $this;
    }
}
