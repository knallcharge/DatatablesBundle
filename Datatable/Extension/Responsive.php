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

use function array_keys;
use function in_array;
use function is_array;

/**
 * Class Responsive
 */
final class Responsive
{
    use OptionsTrait;

    //-------------------------------------------------
    // DataTables - Responsive Extension
    //-------------------------------------------------

    /**
     * Responsive details options.
     * Required option.
     *
     * @var array<string, mixed>|bool
     */
    protected $details;

    /**
     * @throws Exception
     * @throws TypesException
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
        $resolver->setRequired('details');

        $resolver->setAllowedTypes('details', ['array', 'bool']);

        return $this;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return array<string, mixed>|bool
     */
    public function getDetails()
    {
        return $this->details;
    }

    /**
     * @param array<string, mixed>|bool $details
     *
     * @return $this
     * @throws Exception
     *
     */
    public function setDetails($details): self
    {
        if (is_array($details)) {
            foreach (array_keys($details) as $key) {
                if (in_array($key, ['type', 'target', 'renderer', 'display'], true) === false) {
                    throw new Exception("Responsive::setDetails(): $key is not an valid option.");
                }
            }

            if (is_array($details['renderer'])) {
                $this->validateArrayForTemplateAndOther($details['renderer']);
            }

            if (is_array($details['display'])) {
                $this->validateArrayForTemplateAndOther($details['display']);
            }
        }

        $this->details = $details;

        return $this;
    }
}
