<?php

declare(strict_types=1);

namespace Hugronaphor\CircuitBreaker;

use Hugronaphor\CircuitBreaker\Storage\CircuitBreakerSnapshot;
use Hugronaphor\CircuitBreaker\Storage\CircuitBreakerStorageInterface;

/**
 * Circuit breaker implementation that protects against cascading failures.
 *
 * The circuit breaker monitors external service calls and "trips" (opens)
 * when too many failures occur, preventing further calls until the service
 * has had time to recover.
 *
 * This class only depends on the storage interface (storage-agnostic).
 */
final class CircuitBreaker
{

    public function __construct(
      private readonly CircuitBreakerStorageInterface $storage,
      private readonly string $serviceName,
      private readonly int $failureThreshold = 3,
      private readonly int $recoveryTimeoutSeconds = 60,
    ) {}

    /**
     * Execute an operation with circuit breaker protection.
     *
     * @template T
     * @param callable(): T $operation The main operation to attempt.
     * @param callable(): T $fallback The fallback if circuit is open or operation fails.
     *
     * @return mixed
     */
    public function call(callable $operation, callable $fallback): mixed
    {
        $snapshot = $this->storage->getState($this->serviceName);

        // Check the current state and potentially transition to HALF_OPEN.
        $evaluatedSnapshot = $this->evaluateState($snapshot);

        if ($evaluatedSnapshot->state->isOpen()) {
            // Circuit is in OPEN state - use fallback immediately without trying.
            return $fallback();
        }

        // The Circuit is CLOSED or HALF_OPEN - attempt the operation.
        try {
            $result = $operation();

            // Success - reset the circuit.
            $this->recordSuccess();

            return $result;
        } catch (\Throwable) {
            // Failure - record it and potentially open the circuit.
            $this->recordFailure($evaluatedSnapshot);

            return $fallback();
        }
    }

    /**
     * Execute an operation without fallback - throws on failure.
     *
     * Use when you want the exception to propagate rather than using a fallback.
     *
     * @template T
     * @param callable(): T $operation The operation to attempt.
     *
     * @return mixed
     * @throws \Throwable When the operation fails.
     */
    public function callOrFail(callable $operation): mixed
    {
        $snapshot = $this->storage->getState($this->serviceName);
        $evaluatedSnapshot = $this->evaluateState($snapshot);

        if ($evaluatedSnapshot->state->isOpen()) {
            throw CircuitOpenException::forService(
              $this->serviceName,
              $this->recoveryTimeoutSeconds,
              $evaluatedSnapshot->openedAt,
            );
        }

        try {
            $result = $operation();
            $this->recordSuccess();

            return $result;
        } catch (\Throwable $exception) {
            $this->recordFailure($evaluatedSnapshot);

            throw $exception;
        }
    }

    /**
     * Get the current state of the circuit.
     */
    public function getCurrentState(): CircuitBreakerState
    {
        $snapshot = $this->storage->getState($this->serviceName);

        return $this->evaluateState($snapshot)->state;
    }

    /**
     * Check if the circuit is currently open (blocking requests).
     */
    public function isOpen(): bool
    {
        return $this->getCurrentState()->isOpen();
    }

    /**
     * Check if the circuit is currently closed (allowing requests).
     */
    public function isClosed(): bool
    {
        return $this->getCurrentState()->isClosed();
    }

    /**
     * Check if the circuit is currently half-open (testing recovery).
     */
    public function isHalfOpen(): bool
    {
        return $this->getCurrentState()->isHalfOpen();
    }

    /**
     * Force the circuit to reset to closed state.
     */
    public function reset(): void
    {
        $this->storage->clearState($this->serviceName);
    }

    /**
     * Get the current snapshot for debugging/monitoring.
     */
    public function getSnapshot(): CircuitBreakerSnapshot
    {
        $snapshot = $this->storage->getState($this->serviceName);

        return $this->evaluateState($snapshot);
    }

    /**
     * Evaluate current state and handle OPEN -> HALF_OPEN transition.
     */
    private function evaluateState(CircuitBreakerSnapshot $snapshot): CircuitBreakerSnapshot
    {
        if (!$snapshot->state->isOpen()) {
            return $snapshot;
        }

        // Circuit is OPEN - check if recovery timeout has passed.
        if ($snapshot->hasRecoveryTimeoutPassed($this->recoveryTimeoutSeconds)) {
            // Timeout passed - transition to HALF_OPEN for testing.
            $newSnapshot = $snapshot->withState(CircuitBreakerState::HALF_OPEN);
            $this->storage->saveState($this->serviceName, $newSnapshot);

            return $newSnapshot;
        }

        return $snapshot;
    }

    /**
     * Record a successful operation - reset the circuit to CLOSED.
     */
    private function recordSuccess(): void
    {
        $snapshot = new CircuitBreakerSnapshot();
        $this->storage->saveState($this->serviceName, $snapshot);
    }

    /**
     * Record a failure - potentially OPEN the circuit.
     */
    private function recordFailure(CircuitBreakerSnapshot $currentSnapshot): void
    {
        $now = new \DateTimeImmutable();

        $newSnapshot = $currentSnapshot
          ->withIncrementedFailureCount()
          ->withLastFailureAt($now);

        // If we were in HALF_OPEN and failed, go straight back to OPEN.
        if ($currentSnapshot->state->isHalfOpen()) {
            $newSnapshot = $newSnapshot
              ->withState(CircuitBreakerState::OPEN)
              ->withOpenedAt($now);
        } // If we hit the failure threshold, open the circuit.
        elseif ($newSnapshot->hasReachedThreshold($this->failureThreshold)) {
            $newSnapshot = $newSnapshot
              ->withState(CircuitBreakerState::OPEN)
              ->withOpenedAt($now);
        }

        $this->storage->saveState($this->serviceName, $newSnapshot);
    }

}