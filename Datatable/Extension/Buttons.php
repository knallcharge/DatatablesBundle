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
use JsonException;
use Sg\DatatablesBundle\Datatable\OptionsTrait;
use Symfony\Component\OptionsResolver\OptionsResolver;

use function count;
use function is_array;

/**
 * Class Buttons
 */
final class Buttons
{
    use OptionsTrait;

    //-------------------------------------------------
    // DataTables - Buttons Extension
    //-------------------------------------------------

    /**
     * List of built-in buttons to show.
     * Default: null.
     *
     * @var array<int, string>|null
     */
    protected $showButtons;

    /**
     * List of buttons to be created.
     * Default: null.
     *
     * @var array<int, Button>|null
     */
    protected $createButtons;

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
     * @return $this
     */
    public function configureOptions(OptionsResolver $resolver): self
    {
        $resolver->setDefaults([
                                   'show_buttons'   => null,
                                   'create_buttons' => null,
                               ]);

        $resolver->setAllowedTypes('show_buttons', ['null', 'array']);
        $resolver->setAllowedTypes('create_buttons', ['null', 'array']);

        return $this;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return string|null
     * @throws JsonException
     */
    public function getShowButtons()
    {
        if (is_array($this->showButtons)) {
            return $this->optionToJson($this->showButtons);
        }

        return $this->showButtons;
    }

    /**
     * @param array<int, string>|null $showButtons
     *
     * @return $this
     */
    public function setShowButtons($showButtons): self
    {
        $this->showButtons = $showButtons;

        return $this;
    }

    /**
     * @return array<int, Button>|null
     */
    public function getCreateButtons(): ?array
    {
        return $this->createButtons;
    }

    /**
     * @param array<int, array<string, mixed>>|null $createButtons
     *
     * @return $this
     *
     * @throws TypesException|Exception
     */
    public function setCreateButtons($createButtons): self
    {
        if (is_array($createButtons)) {
            if (count($createButtons) > 0) {
                if ($this->createButtons === null) {
                    $this->createButtons = [];
                }

                foreach ($createButtons as $button) {
                    $newButton             = new Button();
                    $this->createButtons[] = $newButton->set($button);
                }
            } else {
                throw new Exception('Buttons::setCreateButtons(): The createButtons array should contain at least one element.');
            }
        } else {
            $this->createButtons = $createButtons;
        }

        return $this;
    }
}
