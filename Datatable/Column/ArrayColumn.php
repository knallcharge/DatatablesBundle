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

use DateTime;

use Override;

use function count;
use function is_array;

/**
 * Class ArrayColumn
 */
class ArrayColumn extends Column
{
    /**
     * {@inheritdoc}
     */
    #[Override]
    public function renderSingleField(array &$row)
    {
        $dataKey       = (string)$this->data;
        $row[$dataKey] = $this->arrayToString($row[$dataKey] ?? []);

        return parent::renderSingleField($row);
    }

    /**
     * @param array<array-key, mixed> $array
     * @param int                     $tab
     */
    protected function arrayToString(array $array, $tab = 0): string
    {
        $arrayField         = '';
        $isArrayAssociative = $this->isAssociative($array);
        foreach ($array as $key => $arrayElement) {
            $arrayField = str_repeat('&nbsp&nbsp', $tab);

            if ($isArrayAssociative) {
                $arrayField .= $key . ': ';
            }

            if (is_array($arrayElement)) {
                $arrayField .= '[<br/>';
                $arrayField .= $this->arrayToString($arrayElement, $tab + 1);
                $arrayField .= ']<br/>';

                continue;
            }

            if ($arrayElement instanceof DateTime) {
                $arrayField .= $arrayElement->format('Y-m-d') . '<br/>';

                continue;
            }

            $arrayField .= $arrayElement . '<br/>';
        }

        return $arrayField;
    }

    /**
     * @param array<array-key, mixed> $array
     */
    protected function isAssociative(array $array): bool
    {
        if (count($array) === 0) {
            return false;
        }

        return !array_is_list($array);
    }
}
