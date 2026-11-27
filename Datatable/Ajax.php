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

use function in_array;
use function is_array;

/**
 * Class Ajax
 */
class Ajax
{
    use OptionsTrait;

    //-------------------------------------------------
    // DataTables - Ajax/Data
    //-------------------------------------------------

    /**
     * URL set as the Ajax data source for the table.
     * Default: null.
     *
     * @var string|null
     */
    protected $url;

    /**
     * Send request as POST or GET.
     * Default: 'GET'.
     *
     * @var 'GET'|'POST'
     */
    protected $method;

    /**
     * Data to be sent.
     * Default: null.
     *
     * @var array<string, mixed>|null
     */
    protected $data;

    /**
     * Use Datatables' Pipeline.
     * Default: 0 (disable).
     *
     * @see https://datatables.net/examples/server_side/pipeline.html
     *
     * @var int Number of pages to cache. Set to zero to disable feature.
     */
    protected $pipeline;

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
                                   'url'      => null,
                                   'method'   => 'GET',
                                   'data'     => null,
                                   'pipeline' => 0,
                               ]);

        $resolver->setAllowedTypes('url', ['null', 'string']);
        $resolver->setAllowedTypes('method', 'string');
        $resolver->setAllowedTypes('data', ['null', 'array']);
        $resolver->setAllowedTypes('pipeline', 'int');

        $resolver->setAllowedValues('method', ['GET', 'POST']);

        return $this;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return string|null
     */
    public function getUrl(): ?string
    {
        return $this->url;
    }

    /**
     * @param string|null $url
     *
     * @return $this
     */
    public function setUrl($url): self
    {
        $this->url = $url;

        return $this;
    }

    /**
     * @return 'GET'|'POST'
     */
    public function getMethod(): string
    {
        return $this->method;
    }

    /**
     * @return string
     *
     * @deprecated Use getMethod() instead
     */
    public function getType(): string
    {
        return $this->getMethod();
    }

    /**
     * @param string $method
     *
     * @return $this
     * @throws Exception
     */
    public function setMethod($method): self
    {
        if (!in_array($method, ['GET', 'POST'], true)) {
            throw new Exception('Ajax::setMethod(): The method must be "GET" or "POST".');
        }

        $this->method = $method;

        return $this;
    }

    /**
     * @param string $method
     *
     * @return Ajax
     *
     * @deprecated Use setMethod() instead
     * @throws Exception
     */
    public function setType($method): self
    {
        return $this->setMethod($method);
    }

    /**
     * @return string|null
     * @throws JsonException
     */
    public function getData()
    {
        if (is_array($this->data)) {
            return $this->optionToJson($this->data);
        }

        return $this->data;
    }

    /**
     * @param array<string, mixed>|null $data
     *
     * @return $this
     */
    public function setData($data): self
    {
        $this->data = $data;

        return $this;
    }

    /**
     * @return int
     */
    public function getPipeline(): int
    {
        return $this->pipeline;
    }

    /**
     * @param int $pipeline
     *
     * @return $this
     */
    public function setPipeline($pipeline): self
    {
        $this->pipeline = $pipeline;

        return $this;
    }
}
