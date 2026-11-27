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

/**
 * Trait HtmlContainerTrait
 */
trait HtmlContainerTrait
{
    /**
     * Start HTML code.
     *
     * @var string|null
     */
    protected $startHtml;

    /**
     * End HTML code.
     *
     * @var string|null
     */
    protected $endHtml;

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return string|null
     */
    public function getStartHtml(): ?string
    {
        return $this->startHtml;
    }

    /**
     * @param string|null $startHtml
     *
     * @return self
     */
    public function setStartHtml($startHtml): self
    {
        $this->startHtml = $startHtml;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getEndHtml(): ?string
    {
        return $this->endHtml;
    }

    /**
     * @param string|null $endHtml
     *
     * @return self
     */
    public function setEndHtml($endHtml): self
    {
        $this->endHtml = $endHtml;

        return $this;
    }
}
