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

use function array_key_exists;
use function array_keys;
use function in_array;
use function is_string;

/**
 * Class RowGroup
 */
final class RowGroup
{
    use OptionsTrait;

    //-------------------------------------------------
    // DataTables - RowGroup Extension
    //-------------------------------------------------

    /**
     * The data point to get the grouping information.
     * Required option.
     *
     * @var string
     */
    protected $dataSrc;

    /**
     * Provide a function that can be used to control the data shown in the start grouping row.
     * Optional.
     *
     * @var array<string, mixed>
     */
    protected $startRender;

    /**
     * Provide a function that can be used to control the data shown in the end grouping row.
     * Optional.
     *
     * @var array<string, mixed>
     */
    protected $endRender;

    /**
     * Set the class name to be used for the grouping rows.
     * Optional.
     *
     * @var string
     */
    protected $className;

    /**
     * Text to show for rows which have null or undefined group data.
     * Optional.
     *
     * @var string
     */
    protected $emptyDataGroup;

    /**
     * Provides the ability to disable row grouping at initialisation
     * Optional.
     *
     * @var bool
     */
    protected $enable;

    /**
     * Set the class name to be used for the grouping end rows
     * Optional.
     *
     * @var string
     */
    protected $endClassName;

    /**
     * Set the class name to be used for the grouping start rows
     * Optional.
     *
     * @var string
     */
    protected $startClassName;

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
        $resolver->setRequired('data_src');
        $resolver->setDefined('start_render');
        $resolver->setDefined('end_render');
        $resolver->setDefined('enable');
        $resolver->setDefined('class_name');
        $resolver->setDefined('empty_data_group');
        $resolver->setDefined('end_class_name');
        $resolver->setDefined('start_class_name');

        $resolver->setDefaults([
                                   'enable' => true,
                               ]);

        $resolver->setAllowedTypes('data_src', ['string']);
        $resolver->setAllowedTypes('start_render', ['array']);
        $resolver->setAllowedTypes('end_render', ['array']);
        $resolver->setAllowedTypes('enable', ['bool']);
        $resolver->setAllowedTypes('class_name', ['string']);
        $resolver->setAllowedTypes('empty_data_group', ['string']);
        $resolver->setAllowedTypes('end_class_name', ['string']);
        $resolver->setAllowedTypes('start_class_name', ['string']);

        return $this;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return string
     */
    public function getDataSrc(): string
    {
        return $this->dataSrc;
    }

    /**
     * @param string $dataSrc
     *
     * @return $this
     * @throws Exception
     *
     */
    public function setDataSrc($dataSrc): self
    {
        if (is_string($dataSrc) && ($dataSrc === '' || $dataSrc === '0')) {
            throw new Exception('RowGroup::setDataSrc(): the column name is empty.');
        }

        $this->dataSrc = $dataSrc;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getStartRender(): array
    {
        return $this->startRender;
    }

    /**
     * @param array<string, mixed> $startRender
     *
     * @return RowGroup
     * @throws Exception
     */
    public function setStartRender($startRender): self
    {
        if (array_key_exists('template', $startRender) === false) {
            throw new Exception('RowGroup::setStartRender(): The "template" option is required.');
        }

        foreach (array_keys($startRender) as $key) {
            if (in_array($key, ['template', 'vars'], true) === false) {
                throw new Exception("RowGroup::setStartRender(): $key is not a valid option.");
            }
        }

        $this->startRender = $startRender;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getEndRender(): array
    {
        return $this->endRender;
    }

    /**
     * @param array<string, mixed> $endRender
     *
     * @return RowGroup
     * @throws Exception
     */
    public function setEndRender($endRender): self
    {
        if (array_key_exists('template', $endRender) === false) {
            throw new Exception('RowGroup::setEndRender(): The "template" option is required.');
        }

        foreach (array_keys($endRender) as $key) {
            if (in_array($key, ['template', 'vars'], true) === false) {
                throw new Exception("RowGroup::setEndRender(): $key is not a valid option.");
            }
        }

        $this->endRender = $endRender;

        return $this;
    }

    /**
     * @return string
     */
    public function getClassName(): string
    {
        return $this->className;
    }

    /**
     * @param string $className
     *
     * @return RowGroup
     * @throws Exception
     */
    public function setClassName($className): self
    {
        if (is_string($className) && ($className === '' || $className === '0')) {
            throw new Exception('RowGroup::setClassName(): the class name is empty.');
        }

        $this->className = $className;

        return $this;
    }

    /**
     * @return string
     */
    public function getEmptyDataGroup(): string
    {
        return $this->emptyDataGroup;
    }

    /**
     * @param string $emptyDataGroup
     *
     * @return RowGroup
     * @throws Exception
     */
    public function setEmptyDataGroup($emptyDataGroup): self
    {
        if (is_string($emptyDataGroup) && ($emptyDataGroup === '' || $emptyDataGroup === '0')) {
            throw new Exception('RowGroup::setEmptyDataGroup(): the empty data group text is empty.');
        }

        $this->emptyDataGroup = $emptyDataGroup;

        return $this;
    }

    /**
     * @return bool
     */
    public function getEnable(): bool
    {
        return $this->enable;
    }

    /**
     * @param bool $enable
     *
     * @return RowGroup
     */
    public function setEnable($enable): self
    {
        $this->enable = $enable;

        return $this;
    }

    /**
     * @return string
     */
    public function getEndClassName(): string
    {
        return $this->endClassName;
    }

    /**
     * @param string $endClassName
     *
     * @return RowGroup
     * @throws Exception
     */
    public function setEndClassName($endClassName): self
    {
        if (is_string($endClassName) && ($endClassName === '' || $endClassName === '0')) {
            throw new Exception('RowGroup::setEndClassName(): the end class name is empty.');
        }

        $this->endClassName = $endClassName;

        return $this;
    }

    /**
     * @return string
     */
    public function getStartClassName(): string
    {
        return $this->startClassName;
    }

    /**
     * @param string $startClassName
     *
     * @return RowGroup
     * @throws Exception
     */
    public function setStartClassName($startClassName): self
    {
        if (is_string($startClassName) && ($startClassName === '' || $startClassName === '0')) {
            throw new Exception('RowGroup::setStartClassName(): the start class name is empty.');
        }

        $this->startClassName = $startClassName;

        return $this;
    }
}
