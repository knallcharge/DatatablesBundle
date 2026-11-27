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
use JsonException;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

use function array_key_exists;
use function array_keys;
use function in_array;
use function is_array;

use const JSON_THROW_ON_ERROR;

/**
 * Trait OptionsTrait
 */
trait OptionsTrait
{
    /**
     * Options container.
     *
     * @var array<string, mixed>
     */
    protected $options;

    /**
     * The PropertyAccessor.
     *
     * @var PropertyAccessorInterface
     */
    protected $accessor;

    //-------------------------------------------------
    // Public
    //-------------------------------------------------

    /**
     * Init optionsTrait.
     *
     * @param bool $resolve
     *
     * @return self
     *
     * @throws TypesException
     */
    public function initOptions($resolve = false): self
    {
        $this->options = [];

        // @noinspection PhpUndefinedMethodInspection
        $this->accessor = PropertyAccess::createPropertyAccessorBuilder()
                                        ->enableMagicCall()
                                        ->getPropertyAccessor();

        if ($resolve === true) {
            $this->set($this->options);
        }

        return $this;
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return self
     *
     * @throws TypesException
     */
    public function set(array $options): self
    {
        $resolver = new OptionsResolver();
        $this->configureOptions($resolver);

        $this->options = $resolver->resolve($options);
        $this->callingSettersWithOptions($this->options);

        return $this;
    }

    /**
     * Option to JSON.
     *
     * @param mixed $value
     *
     * @return ($value is array ? string : mixed)
     *
     * @throws JsonException
     */
    protected function optionToJson($value)
    {
        if (is_array($value)) {
            return json_encode($value, JSON_THROW_ON_ERROR);
        }

        return $value;
    }

    /**
     * Validates an array whether the "template" and "vars" options are set.
     *
     * @param array<string, mixed> $array
     * @param array<int, string>   $other
     *
     * @return bool
     * @throws Exception
     *
     */
    protected function validateArrayForTemplateAndOther(array $array, array $other = ['template', 'vars']): bool
    {
        if (array_key_exists('template', $array) === false) {
            throw new Exception('OptionsTrait::validateArrayForTemplateAndOther(): The "template" option is required.');
        }

        foreach (array_keys($array) as $key) {
            if (in_array($key, $other, true) === false) {
                throw new Exception("OptionsTrait::validateArrayForTemplateAndOther(): $key is not an valid option.");
            }
        }

        return true;
    }

    //-------------------------------------------------
    // Helper
    //-------------------------------------------------

    /**
     * Calls the setters.
     *
     * @param array<string, mixed> $options
     *
     * @return self
     */
    private function callingSettersWithOptions(array $options): self
    {
        foreach ($options as $setter => $value) {
            $this->accessor->setValue($this, $setter, $value);
        }

        return $this;
    }
}
