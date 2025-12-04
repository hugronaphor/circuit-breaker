<?php

declare(strict_types=1);

namespace Hugronaphor\CircuitBreaker\Symfony\DependencyInjection;

use Hugronaphor\CircuitBreaker\Bridge\Doctrine\DoctrineCircuitBreakerStorage;
use Hugronaphor\CircuitBreaker\Bridge\DynamoDb\DynamoDbCircuitBreakerStorage;
use Hugronaphor\CircuitBreaker\Bridge\DynamoDb\DynamoDbClientFactory;
use Hugronaphor\CircuitBreaker\CircuitBreakerFactory;
use Hugronaphor\CircuitBreaker\Storage\CircuitBreakerStorageInterface;
use Hugronaphor\CircuitBreaker\Storage\InMemoryStorage;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Reference;

final class HugronaphorCircuitBreakerExtension extends Extension
{

    /**
     * @param array<mixed> $configs
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        // Load base services.
        $loader = new YamlFileLoader(
          $container,
          new FileLocator(__DIR__ . '/../config'),
        );
        $loader->load('services.yaml');

        // Configure storage based on settings.
        $this->configureStorage($container, $config);

        // Configure factory defaults.
        $this->configureFactory($container, $config);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function configureStorage(ContainerBuilder $container, array $config): void
    {
        $storageType = $config['storage'];

        switch ($storageType) {
            case 'doctrine':
                $container->setAlias(
                  CircuitBreakerStorageInterface::class,
                  DoctrineCircuitBreakerStorage::class,
                )->setPublic(false);
                break;

            case 'dynamodb':
                $this->configureDynamoDb($container, $config['dynamodb']);
                $container->setAlias(
                  CircuitBreakerStorageInterface::class,
                  DynamoDbCircuitBreakerStorage::class,
                )->setPublic(false);
                break;

            case 'in_memory':
                $container->setAlias(
                  CircuitBreakerStorageInterface::class,
                  InMemoryStorage::class,
                )->setPublic(false);
                break;

            default:
                // Custom service ID provided.
                $container->setAlias(
                  CircuitBreakerStorageInterface::class,
                  $storageType,
                )->setPublic(false);
        }
    }

    /**
     * @param array<string, mixed> $dynamoConfig
     */
    private function configureDynamoDb(ContainerBuilder $container, array $dynamoConfig): void
    {
        // Register DynamoDB client (async-aws/dynamo-db).
        $clientDefinition = new Definition(\AsyncAws\DynamoDb\DynamoDbClient::class);
        $clientDefinition->setFactory([DynamoDbClientFactory::class, 'create']);
        $clientDefinition->setArguments([$dynamoConfig['region']]);
        $container->setDefinition('hugronaphor_circuit_breaker.dynamodb_client', $clientDefinition);

        // Register DynamoDB storage.
        $storageDefinition = new Definition(DynamoDbCircuitBreakerStorage::class);
        $storageDefinition->setArguments([
          new Reference('hugronaphor_circuit_breaker.dynamodb_client'),
          $dynamoConfig['table_name'],
        ]);
        $container->setDefinition(DynamoDbCircuitBreakerStorage::class, $storageDefinition);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function configureFactory(ContainerBuilder $container, array $config): void
    {
        $factoryDefinition = $container->getDefinition(CircuitBreakerFactory::class);
        $factoryDefinition->setArgument(1, $config['default_failure_threshold']);
        $factoryDefinition->setArgument(2, $config['default_recovery_timeout']);
    }

    public function getAlias(): string
    {
        return 'hugronaphor_circuit_breaker';
    }

}