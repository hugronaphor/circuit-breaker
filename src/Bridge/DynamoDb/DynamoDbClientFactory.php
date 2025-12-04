<?php

declare(strict_types=1);

namespace Hugronaphor\CircuitBreaker\Bridge\DynamoDb;

use AsyncAws\DynamoDb\DynamoDbClient;

/**
 * Factory for creating DynamoDB client instances using async-aws/dynamo-db.
 *
 * In Lambda, credentials are automatically provided via IAM role.
 * No need to configure access keys.
 */
final class DynamoDbClientFactory
{
    /**
     * Create a DynamoDB client for the specified region.
     */
    public static function create(string $region = 'eu-central-1'): DynamoDbClient
    {
        return new DynamoDbClient([
          'region' => $region,
            // In Lambda, credentials come from IAM role automatically.
            // Locally, use AWS CLI profile or environment variables.
        ]);
    }

    /**
     * Create a DynamoDB client for local development with DynamoDB Local.
     */
    public static function createLocal(string $endpoint = 'http://localhost:8000'): DynamoDbClient
    {
        return new DynamoDbClient([
          'region' => 'local',
          'endpoint' => $endpoint,
          'accessKeyId' => 'local',
          'accessKeySecret' => 'local',
        ]);
    }
}
