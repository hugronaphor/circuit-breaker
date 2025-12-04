<?php

declare(strict_types=1);

namespace Hugronaphor\CircuitBreaker\Tests\Unit\Storage;

use Hugronaphor\CircuitBreaker\CircuitBreakerState;
use Hugronaphor\CircuitBreaker\Storage\CircuitBreakerSnapshot;
use Hugronaphor\CircuitBreaker\Storage\InMemoryStorage;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class InMemoryStorageTest extends TestCase
{

    #[Test]
    public function getStateReturnsDefaultSnapshotForUnknownService(): void
    {
        $storage = new InMemoryStorage();

        $snapshot = $storage->getState('unknown_service');

        self::assertSame(CircuitBreakerState::CLOSED, $snapshot->state);
        self::assertSame(0, $snapshot->failureCount);
        self::assertNull($snapshot->lastFailureAt);
        self::assertNull($snapshot->openedAt);
    }

    #[Test]
    public function saveStateStoresSnapshot(): void
    {
        $storage = new InMemoryStorage();
        $timestamp = new \DateTimeImmutable();
        $snapshot = new CircuitBreakerSnapshot(
          CircuitBreakerState::OPEN,
          3,
          $timestamp,
          $timestamp,
        );

        $storage->saveState('test_service', $snapshot);

        $retrieved = $storage->getState('test_service');
        self::assertSame(CircuitBreakerState::OPEN, $retrieved->state);
        self::assertSame(3, $retrieved->failureCount);
        self::assertSame($timestamp, $retrieved->lastFailureAt);
        self::assertSame($timestamp, $retrieved->openedAt);
    }

    #[Test]
    public function saveStateOverwritesExistingSnapshot(): void
    {
        $storage = new InMemoryStorage();

        $storage->saveState(
          'test_service',
          new CircuitBreakerSnapshot(
            CircuitBreakerState::OPEN,
            5,
          )
        );

        $storage->saveState(
          'test_service',
          new CircuitBreakerSnapshot(
            CircuitBreakerState::CLOSED,
            0,
          )
        );

        $retrieved = $storage->getState('test_service');
        self::assertSame(CircuitBreakerState::CLOSED, $retrieved->state);
        self::assertSame(0, $retrieved->failureCount);
    }

    #[Test]
    public function clearStateRemovesSnapshot(): void
    {
        $storage = new InMemoryStorage();
        $storage->saveState(
          'test_service',
          new CircuitBreakerSnapshot(
            CircuitBreakerState::OPEN,
            5,
          )
        );

        $storage->clearState('test_service');

        $retrieved = $storage->getState('test_service');
        self::assertSame(CircuitBreakerState::CLOSED, $retrieved->state);
        self::assertSame(0, $retrieved->failureCount);
    }

    #[Test]
    public function clearStateDoesNothingForUnknownService(): void
    {
        $storage = new InMemoryStorage();

        // Should not throw.
        $storage->clearState('unknown_service');

        $retrieved = $storage->getState('unknown_service');
        self::assertSame(CircuitBreakerState::CLOSED, $retrieved->state);
    }

    #[Test]
    public function clearAllRemovesAllSnapshots(): void
    {
        $storage = new InMemoryStorage();
        $storage->saveState('service_1', new CircuitBreakerSnapshot(CircuitBreakerState::OPEN, 3));
        $storage->saveState('service_2', new CircuitBreakerSnapshot(CircuitBreakerState::OPEN, 5));

        $storage->clearAll();

        self::assertSame(CircuitBreakerState::CLOSED, $storage->getState('service_1')->state);
        self::assertSame(CircuitBreakerState::CLOSED, $storage->getState('service_2')->state);
    }

    #[Test]
    public function getServiceNamesReturnsAllStoredServices(): void
    {
        $storage = new InMemoryStorage();
        $storage->saveState('service_a', new CircuitBreakerSnapshot());
        $storage->saveState('service_b', new CircuitBreakerSnapshot());
        $storage->saveState('service_c', new CircuitBreakerSnapshot());

        $serviceNames = $storage->getServiceNames();

        self::assertCount(3, $serviceNames);
        self::assertContains('service_a', $serviceNames);
        self::assertContains('service_b', $serviceNames);
        self::assertContains('service_c', $serviceNames);
    }

    #[Test]
    public function getServiceNamesReturnsEmptyArrayWhenNoServices(): void
    {
        $storage = new InMemoryStorage();

        self::assertSame([], $storage->getServiceNames());
    }

    #[Test]
    public function multipleServicesAreIndependent(): void
    {
        $storage = new InMemoryStorage();

        $storage->saveState(
          'service_1',
          new CircuitBreakerSnapshot(
            CircuitBreakerState::OPEN,
            3,
          )
        );
        $storage->saveState(
          'service_2',
          new CircuitBreakerSnapshot(
            CircuitBreakerState::CLOSED,
            1,
          )
        );

        $retrieved1 = $storage->getState('service_1');
        $retrieved2 = $storage->getState('service_2');

        self::assertSame(CircuitBreakerState::OPEN, $retrieved1->state);
        self::assertSame(3, $retrieved1->failureCount);
        self::assertSame(CircuitBreakerState::CLOSED, $retrieved2->state);
        self::assertSame(1, $retrieved2->failureCount);
    }

}