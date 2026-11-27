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

use Exception;
use Sg\DatatablesBundle\Datatable\Editable\EditableInterface;
use Sg\DatatablesBundle\Datatable\Factory;

use function array_key_exists;
use function count;
use function is_array;
use function is_string;

/**
 * Trait EditableTrait
 */
trait EditableTrait
{
    /**
     * An EditableInterface instance.
     * Default: null.
     *
     * @var EditableInterface|null
     */
    protected $editable;

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return EditableInterface|null
     */
    public function getEditable(): ?EditableInterface
    {
        return $this->editable;
    }

    /**
     * @param array<int, mixed>|EditableInterface|null $editableClassAndOptions
     *
     * @return self
     * @throws Exception
     */
    public function setEditable($editableClassAndOptions): self
    {
        if (is_array($editableClassAndOptions)) {
            if (count($editableClassAndOptions) !== 2) {
                throw new Exception('EditableTrait::setEditable(): Two arguments expected.');
            }

            if (!array_key_exists(0, $editableClassAndOptions) || !is_string($editableClassAndOptions[0]) && !$editableClassAndOptions[0] instanceof EditableInterface) {
                throw new Exception('EditableTrait::setEditable(): Set a Editable class.');
            }

            if (!array_key_exists(1, $editableClassAndOptions) || !is_array($editableClassAndOptions[1])) {
                throw new Exception('EditableTrait::setEditable(): Set an options array.');
            }

            $newEditable    = Factory::create($editableClassAndOptions[0], EditableInterface::class);
            $this->editable = $newEditable->set($editableClassAndOptions[1]);
        } else {
            $this->editable = $editableClassAndOptions;
        }

        return $this;
    }

    //-------------------------------------------------
    // Helper
    //-------------------------------------------------

    /**
     * Get class selector name for editable.
     *
     * @return string
     */
    protected function getColumnClassEditableSelector(): string
    {
        return 'sg-datatables-' . $this->getDatatableName() . '-editable-column-' . $this->index;
    }
}
