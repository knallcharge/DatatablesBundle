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

namespace Sg\DatatablesBundle\Datatable\Filter;

use Doctrine\ORM\Query\Expr\Andx;
use Doctrine\ORM\QueryBuilder;
use Exception;
use Override;
use Symfony\Component\OptionsResolver\OptionsResolver;

use function array_key_exists;
use function count;
use function is_array;

/**
 * Class SelectFilter
 */
class SelectFilter extends AbstractFilter
{
    /**
     * This allows to define a search type (e.g. 'like' or 'isNull') for each item in 'selectOptions'.
     * Default: array() - The default value of searchType is used.
     *
     * @var array<string, string>
     */
    protected $selectSearchTypes;

    /**
     * Select options for this filter type (e.g. for boolean column: '1' => 'Yes', '0' => 'No').
     * Default: array().
     *
     * @var array<string, string>
     */
    protected $selectOptions;

    /**
     * Lets the user select more than one option in the select list.
     * Default: false.
     *
     * @var bool
     */
    protected $multiple;

    //-------------------------------------------------
    // FilterInterface
    //-------------------------------------------------

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getTemplate()
    {
        return '@SgDatatables/filter/select.html.twig';
    }

    /**
     * {@inheritdoc}
     *
     * @param string $searchValue
     *
     * @throws Exception
     */
    #[Override]
    public function addAndExpression(Andx $andExpr, QueryBuilder $qb, $searchField, $searchValue, $searchTypeOfField, &$parameterCounter)
    {
        $searchValues = explode(',', $searchValue);
        if ($this->multiple === true && is_array($searchValues) && count($searchValues) > 1) {
            $orExpr = $qb->expr()->orX();

            foreach ($searchValues as $searchValue) {
                $this->setSelectSearchType($searchValue);
                $orExpr->add($this->getExpression($qb->expr()->andX(), $qb, $this->searchType, $searchField, $searchValue, $searchTypeOfField, $parameterCounter));
            }

            return $andExpr->add($orExpr);
        }

        $this->setSelectSearchType($searchValue);

        return $this->getExpression($andExpr, $qb, $this->searchType, $searchField, $searchValue, $searchTypeOfField, $parameterCounter);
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

        // placeholder is not a valid attribute on a <select> input
        $resolver->remove('placeholder');
        $resolver->remove('placeholder_text');

        $resolver->setDefaults([
                                   'select_search_types' => [],
                                   'select_options'      => [],
                                   'multiple'            => false,
                               ]);

        $resolver->setAllowedTypes('select_search_types', 'array');
        $resolver->setAllowedTypes('select_options', 'array');
        $resolver->setAllowedTypes('multiple', 'bool');

        return $this;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return array<string, string>
     */
    public function getSelectSearchTypes(): array
    {
        return $this->selectSearchTypes;
    }

    /**
     * @param array<string, string> $selectSearchTypes
     *
     * @return $this
     */
    public function setSelectSearchTypes(array $selectSearchTypes): self
    {
        $this->selectSearchTypes = $selectSearchTypes;

        return $this;
    }

    /**
     * @return array<string, string>
     */
    public function getSelectOptions(): array
    {
        return $this->selectOptions;
    }

    /**
     * @param array<string, string> $selectOptions
     *
     * @return $this
     */
    public function setSelectOptions(array $selectOptions): self
    {
        $this->selectOptions = $selectOptions;

        return $this;
    }

    /**
     * @return bool
     */
    public function isMultiple(): bool
    {
        return $this->multiple;
    }

    /**
     * @param bool $multiple
     *
     * @return $this
     */
    public function setMultiple($multiple): self
    {
        $this->multiple = $multiple;

        return $this;
    }

    //-------------------------------------------------
    // Private
    //-------------------------------------------------

    /**
     * @throws Exception
     */
    private function setSelectSearchType(string $searchValue): void
    {
        $searchTypesCount = count($this->selectSearchTypes);

        if ($searchTypesCount > 0) {
            if (array_key_exists($searchValue, $this->selectSearchTypes) && $searchTypesCount === count($this->selectOptions)) {
                $this->searchType = $this->selectSearchTypes[$searchValue];
            } else {
                throw new Exception('SelectFilter::setSelectSearchType(): The search types array is not valid.');
            }
        }
    }
}
