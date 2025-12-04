<?php

declare(strict_types=1);

namespace Hugronaphor\CircuitBreaker\Bridge\DynamoDb;

use AsyncAws\DynamoDb\DynamoDbClient;
use AsyncAws\DynamoDb\Input\DeleteItemInput;
use AsyncAws\DynamoDb\Input\GetItemInput;
use AsyncAws\DynamoDb\Input\PutItemInput;
use AsyncAws\DynamoDb\ValueObject\AttributeValue;
use Hugronaphor\CircuitBreaker\CircuitBreakerState;
use Hugronaphor\CircuitBreaker\Storage\CircuitBreakerSnapshot;
use Hugronaphor\CircuitBreaker\Storage\CircuitBreakerStorageInterface;

/**
 * DynamoDB implementation of circuit breaker storage using async-aws/dynamo-db.
 *
 * Ideal for AWS Lambda deployments where:
 * - Multiple Lambda instances need shared state
 * - Database connections are expensive (cold starts)
 * - You want serverless, pay-per-request pricing
 *
 * DynamoDB provides:
 * - Single-digit millisecond latency
 * - No connection pooling needed (HTTP API)
 * - Automatic scaling
 */
final class DynamoDbCircuitBreakerStorage implements CircuitBreakerStorageInterface
{

    public function __construct(
      private readonly DynamoDbClient $client,
      private readonly string $tableName = 'circuit_breaker_state',
    ) {}

    public function getState(string $serviceName): CircuitBreakerSnapshot
    {
        try {
            $result = $this->client->getItem(new GetItemInput([
              'TableName' => $this->tableName,
              'Key' => [
                'service_name' => new AttributeValue(['S' => $serviceName]),
              ],
              'ConsistentRead' => true,
            ]));

            $item = $result->getItem();
        } catch (\Throwable $e) {
            // Log error in production, return default state.
            return new CircuitBreakerSnapshot();
        }

        if ($item === []) {
            return new CircuitBreakerSnapshot();
        }

        return new CircuitBreakerSnapshot(
          state: CircuitBreakerState::from($item['state']->getS()),
          failureCount: (int) $item['failure_count']->getN(),
          lastFailureAt: $this->timestampToDateTime($item['last_failure_at'] ?? null),
          openedAt: $this->timestampToDateTime($item['opened_at'] ?? null),
        );
    }

    public function saveState(string $serviceName, CircuitBreakerSnapshot $snapshot): void
    {
        $item = [
          'service_name' => new AttributeValue(['S' => $serviceName]),
          'state' => new AttributeValue(['S' => $snapshot->state->value]),
          'failure_count' => new AttributeValue(['N' => (string) $snapshot->failureCount]),
          'updated_at' => new AttributeValue(['N' => (string) time()]),
        ];

        if ($snapshot->lastFailureAt !== null) {
            $item['last_failure_at'] = new AttributeValue(['N' => (string) $snapshot->lastFailureAt->getTimestamp()]);
        }

        if ($snapshot->openedAt !== null) {
            $item['opened_at'] = new AttributeValue(['N' => (string) $snapshot->openedAt->getTimestamp()]);
        }

        try {
            $this->client->putItem(new PutItemInput([
              'TableName' => $this->tableName,
              'Item' => $item,
            ]));
        } catch (\Throwable $e) {
            // In production, log the error.
            // Circuit breaker should degrade gracefully - if we can't save state,
            // worst case is we don't trip the circuit (fail open).
            throw new \RuntimeException(
              sprintf('Failed to save circuit state for "%s": %s', $serviceName, $e->getMessage()),
              0,
              $e,
            );
        }
    }

    public function clearState(string $serviceName): void
    {
        try {
            $this->client->deleteItem(new DeleteItemInput([
              'TableName' => $this->tableName,
              'Key' => [
                'service_name' => new AttributeValue(['S' => $serviceName]),
              ],
            ]));
        } catch (\Throwable $e) {
            // Ignore errors on delete - state will reset naturally.
        }
    }

    /**
     * Convert DynamoDB AttributeValue to DateTimeImmutable.
     */
    private function timestampToDateTime(?AttributeValue $attribute): ?\DateTimeImmutable
    {
        if ($attribute === null) {
            return null;
        }

        $timestamp = (int) $attribute->getN();

        if ($timestamp === 0) {
            return null;
        }

        return new \DateTimeImmutable('@' . $timestamp);
    }

}
