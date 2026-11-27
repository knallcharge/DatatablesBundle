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

use Closure;

use function call_user_func;

/**
 * Trait RenderIfTrait
 */
trait RenderIfTrait
{
    /**
     * Render an object only if conditions are TRUE.
     *
     * @var Closure|null
     */
    protected $renderIf;

    //-------------------------------------------------
    // Helper
    //-------------------------------------------------

    /**
     * Checks whether the object may be added.
     *
     * @param array<array-key, mixed> $row
     *
     * @return bool
     */
    public function callRenderIfClosure(array $row = []): bool
    {
        if ($this->renderIf instanceof Closure) {
            return call_user_func($this->renderIf, $row);
        }

        return true;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return Closure|null
     */
    public function getRenderIf(): ?callable
    {
        return $this->renderIf;
    }

    /**
     * @param Closure|null $renderIf
     *
     * @return self
     */
    public function setRenderIf($renderIf): self
    {
        $this->renderIf = $renderIf;

        return $this;
    }
}
