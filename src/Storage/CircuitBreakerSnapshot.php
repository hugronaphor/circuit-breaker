<?php

declare(strict_types=1);

namespace Hugronaphor\CircuitBreaker\Storage;

use Hugronaphor\CircuitBreaker\CircuitBreakerState;

/**
 * Immutable snapshot of a circuit breaker's state at a point in time.
 */
final readonly class CircuitBreakerSnapshot
{

    public function __construct(
      public CircuitBreakerState $state = CircuitBreakerState::CLOSED,
      public int $failureCount = 0,
      public ?\DateTimeImmutable $lastFailureAt = null,
      public ?\DateTimeImmutable $openedAt = null,
    ) {}

    public function withState(CircuitBreakerState $state): self
    {
        return new self(
          $state,
          $this->failureCount,
          $this->lastFailureAt,
          $this->openedAt,
        );
    }

    public function withFailureCount(int $count): self
    {
        return new self(
          $this->state,
          $count,
          $this->lastFailureAt,
          $this->openedAt,
        );
    }

    public function withIncrementedFailureCount(): self
    {
        return new self(
          $this->state,
          $this->failureCount + 1,
          $this->lastFailureAt,
          $this->openedAt,
        );
    }

    public function withLastFailureAt(\DateTimeImmutable $timestamp): self
    {
        return new self(
          $this->state,
          $this->failureCount,
          $timestamp,
          $this->openedAt,
        );
    }

    public function withOpenedAt(\DateTimeImmutable $timestamp): self
    {
        return new self(
          $this->state,
          $this->failureCount,
          $this->lastFailureAt,
          $timestamp,
        );
    }

    /**
     * Reset to initial closed state with no recorded failures.
     */
    public function reset(): self
    {
        return new self();
    }

    /**
     * Check if the circuit has reached the failure threshold.
     */
    public function hasReachedThreshold(int $threshold): bool
    {
        return $this->failureCount >= $threshold;
    }

    /**
     * Check if recovery timeout has passed since circuit opened.
     */
    public function hasRecoveryTimeoutPassed(int $recoveryTimeoutSeconds): bool
    {
        if ($this->openedAt === null) {
            return false;
        }

        $secondsSinceOpened = time() - $this->openedAt->getTimestamp();

        return $secondsSinceOpened >= $recoveryTimeoutSeconds;
    }

}