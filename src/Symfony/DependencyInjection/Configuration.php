<?php

declare(strict_types=1);

namespace Hugronaphor\CircuitBreaker\Symfony\DependencyInjection;

use Hugronaphor\CircuitBreaker\CircuitBreakerFactory;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('hugronaphor_circuit_breaker');

        $treeBuilder->getRootNode()
          ->children()
          ->scalarNode('storage')
          ->defaultValue('doctrine')
          ->info('Storage backend: "doctrine", "dynamodb", "in_memory", or custom service ID.')
          ->example('dynamodb')
          ->end()
          ->integerNode('default_failure_threshold')
          ->defaultValue(CircuitBreakerFactory::DEFAULT_FAILURE_THRESHOLD)
          ->min(1)
          ->info('Default number of failures before opening the circuit.')
          ->end()
          ->integerNode('default_recovery_timeout')
          ->defaultValue(CircuitBreakerFactory::DEFAULT_RECOVERY_TIMEOUT_SECONDS)
          ->min(1)
          ->info('Default seconds to wait before testing if a service has recovered.')
          ->end()
          ->arrayNode('dynamodb')
          ->addDefaultsIfNotSet()
          ->children()
          ->scalarNode('table_name')
          ->defaultValue('circuit_breaker_state')
          ->info('DynamoDB table name.')
          ->end()
          ->scalarNode('region')
          ->defaultValue('eu-central-1')
          ->info('AWS region for DynamoDB.')
          ->end()
          ->end()
          ->end()
          ->end();

        return $treeBuilder;
    }

}