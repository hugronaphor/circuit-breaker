<?php

declare(strict_types=1);

namespace Hugronaphor\CircuitBreaker\Tests\Unit;

use Hugronaphor\CircuitBreaker\CircuitBreaker;
use Hugronaphor\CircuitBreaker\CircuitBreakerState;
use Hugronaphor\CircuitBreaker\CircuitOpenException;
use Hugronaphor\CircuitBreaker\Storage\InMemoryStorage;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CircuitBreakerTest extends TestCase
{

    private InMemoryStorage $storage;

    protected function setUp(): void
    {
        $this->storage = new InMemoryStorage();
    }

    #[Test]
    public function circuitStartsClosed(): void
    {
        $breaker = new CircuitBreaker($this->storage, 'test_service');

        self::assertSame(CircuitBreakerState::CLOSED, $breaker->getCurrentState());
        self::assertTrue($breaker->isClosed());
        self::assertFalse($breaker->isOpen());
        self::assertFalse($breaker->isHalfOpen());
    }

    #[Test]
    public function successfulOperationKeepsCircuitClosed(): void
    {
        $breaker = new CircuitBreaker($this->storage, 'test_service');

        $result = $breaker->call(
          fn() => 'success',
          fn() => 'fallback',
        );

        self::assertSame('success', $result);
        self::assertTrue($breaker->isClosed());
    }

    #[Test]
    public function singleFailureDoesNotOpenCircuit(): void
    {
        $breaker = new CircuitBreaker(
          $this->storage,
          'test_service',
          failureThreshold: 3,
        );

        $result = $breaker->call(
          fn() => throw new \RuntimeException('API down'),
          fn() => 'fallback',
        );

        self::assertSame('fallback', $result);
        self::assertTrue($breaker->isClosed());
    }

    #[Test]
    public function circuitOpensAfterReachingFailureThreshold(): void
    {
        $breaker = new CircuitBreaker(
          $this->storage,
          'test_service',
          failureThreshold: 3,
        );

        $failingOperation = fn() => throw new \RuntimeException('API down');
        $fallback = fn() => 'fallback';

        // Three failures should open the circuit.
        $breaker->call($failingOperation, $fallback);
        $breaker->call($failingOperation, $fallback);
        $breaker->call($failingOperation, $fallback);

        self::assertTrue($breaker->isOpen());
    }

    #[Test]
    public function openCircuitSkipsOperationAndUsesFallbackImmediately(): void
    {
        $breaker = new CircuitBreaker(
          $this->storage,
          'test_service',
          failureThreshold: 1,
        );

        $callCount = 0;
        $failingOperation = function () use (&$callCount): string {
            $callCount++;
            throw new \RuntimeException('API down');
        };
        $fallback = fn () => 'fallback';

        $breaker->call($failingOperation, $fallback);
        self::assertSame(1, $callCount);

        $result = $breaker->call($failingOperation, $fallback);

        self::assertSame(1, $callCount);
        self::assertSame('fallback', $result);
    }

    #[Test]
    public function successfulOperationResetsCircuit(): void
    {
        $breaker = new CircuitBreaker(
          $this->storage,
          'test_service',
          failureThreshold: 3,
        );

        $failingOperation = fn() => throw new \RuntimeException('API down');
        $successOperation = fn() => 'success';
        $fallback = fn() => 'fallback';

        // Two failures.
        $breaker->call($failingOperation, $fallback);
        $breaker->call($failingOperation, $fallback);

        // One success should reset.
        $breaker->call($successOperation, $fallback);

        // Verify reset by checking we can have two more failures without opening.
        $breaker->call($failingOperation, $fallback);
        $breaker->call($failingOperation, $fallback);

        self::assertTrue($breaker->isClosed());
    }

    #[Test]
    public function callOrFailThrowsCircuitOpenExceptionWhenOpen(): void
    {
        $breaker = new CircuitBreaker(
          $this->storage,
          'test_service',
          failureThreshold: 1,
        );

        // Open the circuit.
        try {
            $breaker->callOrFail(fn() => throw new \RuntimeException('API down'));
        } catch (\RuntimeException) {
            // Expected.
        }

        // Now it should throw CircuitOpenException.
        $this->expectException(CircuitOpenException::class);
        $breaker->callOrFail(fn() => 'success');
    }

    #[Test]
    public function callOrFailReturnsResultOnSuccess(): void
    {
        $breaker = new CircuitBreaker($this->storage, 'test_service');

        $result = $breaker->callOrFail(fn() => 'success');

        self::assertSame('success', $result);
    }

    #[Test]
    public function callOrFailPropagatesExceptionOnFailure(): void
    {
        $breaker = new CircuitBreaker(
          $this->storage,
          'test_service',
          failureThreshold: 10,
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Specific error');

        $breaker->callOrFail(fn() => throw new \RuntimeException('Specific error'));
    }

    #[Test]
    public function resetForcesCircuitToClosed(): void
    {
        $breaker = new CircuitBreaker(
          $this->storage,
          'test_service',
          failureThreshold: 1,
        );

        // Open the circuit.
        $breaker->call(
          fn() => throw new \RuntimeException('API down'),
          fn() => 'fallback',
        );
        self::assertTrue($breaker->isOpen());

        // Reset.
        $breaker->reset();

        self::assertTrue($breaker->isClosed());
    }

    #[Test]
    public function getSnapshotReturnsCurrentState(): void
    {
        $breaker = new CircuitBreaker(
          $this->storage,
          'test_service',
          failureThreshold: 3,
        );

        // Record some failures.
        $breaker->call(
          fn() => throw new \RuntimeException('API down'),
          fn() => 'fallback',
        );
        $breaker->call(
          fn() => throw new \RuntimeException('API down'),
          fn() => 'fallback',
        );

        $snapshot = $breaker->getSnapshot();

        self::assertSame(CircuitBreakerState::CLOSED, $snapshot->state);
        self::assertSame(2, $snapshot->failureCount);
        self::assertNotNull($snapshot->lastFailureAt);
    }

    #[Test]
    public function multipleServicesHaveIndependentCircuits(): void
    {
        $breaker1 = new CircuitBreaker(
          $this->storage,
          'service_1',
          failureThreshold: 1,
        );
        $breaker2 = new CircuitBreaker(
          $this->storage,
          'service_2',
          failureThreshold: 1,
        );

        // Open circuit for service 1.
        $breaker1->call(
          fn() => throw new \RuntimeException('API down'),
          fn() => 'fallback',
        );

        self::assertTrue($breaker1->isOpen());
        self::assertTrue($breaker2->isClosed());
    }

    #[Test]
    public function circuitOpenExceptionContainsServiceInfo(): void
    {
        $breaker = new CircuitBreaker(
          $this->storage,
          'my_api_service',
          failureThreshold: 1,
          recoveryTimeoutSeconds: 120,
        );

        // Open the circuit.
        try {
            $breaker->callOrFail(fn() => throw new \RuntimeException('API down'));
        } catch (\RuntimeException) {
            // Expected.
        }

        try {
            $breaker->callOrFail(fn() => 'success');
            self::fail('Expected CircuitOpenException');
        } catch (CircuitOpenException $e) {
            self::assertSame('my_api_service', $e->serviceName);
            self::assertSame(120, $e->recoveryTimeoutSeconds);
            self::assertNotNull($e->openedAt);
            self::assertStringContainsString('my_api_service', $e->getMessage());
            self::assertStringContainsString('120', $e->getMessage());
        }
    }

}