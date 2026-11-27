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

namespace Sg\DatatablesBundle\DependencyInjection;

use Override;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Class Configuration
 */
final class Configuration implements ConfigurationInterface
{
    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('sg_datatables');
        $rootNode    = $treeBuilder->getRootNode();
        $this->addDatatableSection($rootNode);

        return $treeBuilder;
    }

    /**
     * Add datatable section.
     */
    private function addDatatableSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
            ->arrayNode('datatable')->addDefaultsIfNotSet()
            ->children()
            ->arrayNode('query')->addDefaultsIfNotSet()
            ->children()
            ->booleanNode('translation_query_hints')
            ->defaultFalse()
            ->end()
            ->end()
            ->end()
            ->end()
            ->end()
            ->end();
    }
}
