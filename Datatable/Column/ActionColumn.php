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

use Closure;
use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use Override;
use Sg\DatatablesBundle\Datatable\Action\Action;
use Sg\DatatablesBundle\Datatable\Helper;
use Sg\DatatablesBundle\Datatable\HtmlContainerTrait;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

use function array_key_exists;
use function count;
use function is_array;
use function is_bool;

/**
 * Class ActionColumn
 */
class ActionColumn extends AbstractColumn
{
    /*
     * This Column has a 'start_html' and a 'end_html' option.
     * <startHtml> action1 action2 actionX </endHtml>
     */
    use HtmlContainerTrait;

    /**
     * The Actions container.
     * A required option.
     *
     * @var array<int, Action>
     */
    protected $actions = [];

    //-------------------------------------------------
    // ColumnInterface
    //-------------------------------------------------

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function dqlConstraint($dql)
    {
        return $dql === null;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function isSelectColumn()
    {
        return false;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function addDataToOutputArray(array &$row)
    {
        $actionRowItems = array_map(static function (Action $action) use ($row) { return $action->callRenderIfClosure($row); }, $this->actions);

        if (!is_array($row['sg_datatables_actions'] ?? null)) {
            $row['sg_datatables_actions'] = [];
        }

        $row['sg_datatables_actions'][$this->getIndex()] = $actionRowItems;
    }

    /**
     * {@inheritdoc}
     *
     * @throws LoaderError|RuntimeError|SyntaxError
     */
    #[Override]
    public function renderSingleField(array &$row)
    {
        $parameters = [];
        $attributes = [];
        $values     = [];

        foreach ($this->actions as $actionKey => $action) {
            $routeParameters = $action->getRouteParameters();
            if (is_array($routeParameters)) {
                foreach ($routeParameters as $key => $value) {
                    if (array_key_exists($value, $row) && $row[$value] !== null) {
                        $parameters[$actionKey][$key] = $row[$value];
                    } else {
                        [$path] = Helper::getDataPropertyPath($value);
                        $entry = $this->accessor->getValue($row, $path);

                        if ($entry === null || $entry === false || $entry === 0 || $entry === 0.0 || $entry === '' || $entry === '0' || $entry === []) {
                            $parameters[$actionKey][$key] = $value;
                        } else {
                            $parameters[$actionKey][$key] = $entry;
                        }
                    }
                }
            } elseif ($routeParameters instanceof Closure) {
                $parameters[$actionKey] = $routeParameters($row);
            } else {
                $parameters[$actionKey] = [];
            }

            $actionAttributes = $action->getAttributes();
            if (is_array($actionAttributes)) {
                $attributes[$actionKey] = $actionAttributes;
            } elseif ($actionAttributes instanceof Closure) {
                $attributes[$actionKey] = $actionAttributes($row);
            } else {
                $attributes[$actionKey] = [];
            }

            if ($action->isButton()) {
                if ($action->getButtonValue() !== null) {
                    if (array_key_exists($action->getButtonValue(), $row) && $row[$action->getButtonValue()] !== null) {
                        $values[$actionKey] = $row[$action->getButtonValue()];
                    } else {
                        $values[$actionKey] = $action->getButtonValue();
                    }

                    if (is_bool($values[$actionKey])) {
                        $values[$actionKey] = (int)$values[$actionKey];
                    }

                    if ($action->isButtonValuePrefix() === true) {
                        $values[$actionKey] = 'sg-datatables-' . $this->getDatatableName() . '-action-button-' . $actionKey . '-' . $values[$actionKey];
                    }
                } else {
                    $values[$actionKey] = null;
                }
            }
        }

        $row[$this->getIndex()] = $this->twig->render(
            $this->getCellContentTemplate(),
            [
                'actions'              => $this->actions,
                'route_parameters'     => $parameters,
                'attributes'           => $attributes,
                'values'               => $values,
                'render_if_actions'    => is_array($row['sg_datatables_actions'] ?? null) ? $row['sg_datatables_actions'][$this->index] : [],
                'start_html_container' => $this->startHtml,
                'end_html_container'   => $this->endHtml,
            ],
        );
    }

    /**
     * {@inheritdoc}
     *
     * @throws Exception
     */
    #[Override]
    public function renderToMany(array &$row)
    {
        throw new Exception('ActionColumn::renderToMany(): This function should never be called.');
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getCellContentTemplate()
    {
        return '@SgDatatables/render/action.html.twig';
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getColumnType()
    {
        return parent::ACTION_COLUMN;
    }

    //-------------------------------------------------
    // Options
    //-------------------------------------------------

    /**
     * @return $this
     *
     * @throws TypesException
     */
    #[Override]
    public function configureOptions(OptionsResolver $resolver)
    {
        parent::configureOptions($resolver);

        $resolver->remove('dql');
        $resolver->remove('data');
        $resolver->remove('default_content');

        // the 'orderable' option is removed, but via getter it returns 'false' for the view
        $resolver->remove('orderable');
        $resolver->remove('order_data');
        $resolver->remove('order_sequence');

        // the 'searchable' option is removed, but via getter it returns 'false' for the view
        $resolver->remove('searchable');

        $resolver->remove('join_type');
        $resolver->remove('type_of_field');

        $resolver->setRequired(['actions']);

        $resolver->setDefaults([
                                   'start_html' => null,
                                   'end_html'   => null,
                               ]);

        $resolver->setAllowedTypes('actions', 'array');
        $resolver->setAllowedTypes('start_html', ['null', 'string']);
        $resolver->setAllowedTypes('end_html', ['null', 'string']);

        return $this;
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return Action[]
     */
    public function getActions(): array
    {
        return $this->actions;
    }

    /**
     * @param array<int, array<string, mixed>> $actions
     *
     * @return $this
     *
     * @throws Exception|TypesException
     */
    public function setActions(array $actions)
    {
        if (count($actions) > 0) {
            foreach ($actions as $action) {
                $this->addAction($action);
            }
        } else {
            throw new Exception('ActionColumn::setActions(): The actions array should contain at least one element.');
        }

        return $this;
    }

    /**
     * Add action.
     *
     * @param array<string, mixed> $action
     *
     * @return $this
     *
     * @throws TypesException|Exception
     */
    public function addAction(array $action)
    {
        $newAction       = new Action($this->datatableName);
        $this->actions[] = $newAction->set($action);

        return $this;
    }

    /**
     * Remove action.
     *
     * @return $this
     */
    public function removeAction(Action $action): self
    {
        foreach ($this->actions as $index => $existingAction) {
            if ($action === $existingAction) {
                unset($this->actions[$index]);

                break;
            }
        }

        return $this;
    }

    /**
     * @return bool
     */
    #[Override]
    public function getOrderable()
    {
        return false;
    }

    /**
     * @return bool
     */
    #[Override]
    public function getSearchable()
    {
        return false;
    }
}
