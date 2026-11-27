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

namespace Sg\DatatablesBundle\Response;

use Doctrine\ORM\Tools\Pagination\Paginator;
use Sg\DatatablesBundle\Datatable\Column\ColumnInterface;
use Sg\DatatablesBundle\Datatable\DatatableInterface;
use Sg\DatatablesBundle\Datatable\RowsPreloaderInterface;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessor;

use function array_key_exists;
use function call_user_func;
use function is_callable;

/**
 * Class DatatableFormatter
 */
final class DatatableFormatter
{
    /**
     * The output array.
     *
     * @var array{data: array<int, array<string, mixed>>}
     */
    private $output;

    /**
     * The PropertyAccessor.
     * Provides functions to read and write from/to an object or array using a simple string notation.
     *
     * @var PropertyAccessor
     */
    private $accessor;

    public function __construct()
    {
        $this->output = ['data' => []];

        $this->accessor = PropertyAccess::createPropertyAccessor();
    }

    //-------------------------------------------------
    // Formatter
    //-------------------------------------------------

    /**
     * Create the output array.
     *
     * @param Paginator<mixed>   $paginator
     * @param DatatableInterface $datatable
     *
     * @return void
     */
    public function runFormatter(Paginator $paginator, DatatableInterface $datatable): void
    {
        $lineFormatter = $datatable->getLineFormatter();
        $columns       = $datatable->getColumnBuilder()->getColumns();

        $rows = [];
        foreach ($paginator as $row) {
            // Adding custom DQL fields make PARTIAL columns stored in key 0
            if (array_key_exists(0, $row) && $row[0] !== null) {
                $row = array_merge($row, $row[0]);
                unset($row[0]);
            }

            // Format custom DQL fields output ('custom.dql.name' => $row['custom']['dql']['name'] = 'value')
            foreach ($columns as $column) {
                $columnData = (string)$column->getData();

                // @noinspection PhpUndefinedMethodInspection
                if ($column->isCustomDql() === true) {
                    $columnAlias = str_replace('.', '_', $columnData);
                    $columnPath  = '[' . str_replace('.', '][', $columnData) . ']';
                    if ($columnAlias !== $columnData) {
                        $this->accessor->setValue($row, $columnPath, $row[$columnAlias]);
                        unset($row[$columnAlias]);
                    }
                }
            }

            // Set (if necessary) the custom data source for the Columns with a 'data' option
            foreach ($columns as $column) {
                $columnData = (string)$column->getData();
                $dql        = $column->getDql();

                // @noinspection PhpUndefinedMethodInspection
                if ($dql !== null && $dql !== $columnData && array_key_exists($columnData, $row) === false && ($column->isAssociation() === false)) {
                    $dqlKey           = $dql;
                    $row[$columnData] = $row[$dqlKey];
                    unset($row[$dqlKey]);
                }
            }

            $rows[] = $row;
        }

        // Let the datatable batch-load anything its lineFormatter needs (e.g. warm up the
        // entity manager's identity map) once for the whole page, instead of once per row.
        if ($datatable instanceof RowsPreloaderInterface) {
            $datatable->preloadRows($rows);
        }

        foreach ($rows as $row) {
            // 2. Call the the lineFormatter to format row items
            if (is_callable($lineFormatter)) {
                $row = $lineFormatter($row);
            }

            /** @var ColumnInterface $column */
            foreach ($columns as $column) {
                // 3. Add some special data to the output array. For example, the visibility of actions.
                $column->addDataToOutputArray($row);
                // 4. Call Columns renderContent method to format row items (e.g. for images or boolean values)
                $column->renderCellContent($row);
            }

            foreach ($columns as $column) {
                if (!$column->getSentInResponse()) {
                    unset($row[(string)$column->getDql()]);
                }
            }

            $this->output['data'][] = $row;
        }
    }

    //-------------------------------------------------
    // Getters && Setters
    //-------------------------------------------------

    /**
     * @return array{data: array<int, array<string, mixed>>}
     */
    public function getOutput(): array
    {
        return $this->output;
    }
}
