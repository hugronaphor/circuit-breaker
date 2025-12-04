<?php

declare(strict_types=1);

namespace Hugronaphor\CircuitBreaker;

use Hugronaphor\CircuitBreaker\Storage\CircuitBreakerStorageInterface;

/**
 * Factory for creating configured circuit breaker instances.
 *
 * This factory is designed to be injected as a service, providing
 * a convenient way to create circuit breakers with different
 * configurations for different services.
 */
final class CircuitBreakerFactory
{

    /**
     * Default failure threshold before opening the circuit.
     */
    public const int DEFAULT_FAILURE_THRESHOLD = 3;

    /**
     * Default recovery timeout in seconds.
     */
    public const int DEFAULT_RECOVERY_TIMEOUT_SECONDS = 60;

    public function __construct(
      private readonly CircuitBreakerStorageInterface $storage,
      private readonly int $defaultFailureThreshold = self::DEFAULT_FAILURE_THRESHOLD,
      private readonly int $defaultRecoveryTimeoutSeconds = self::DEFAULT_RECOVERY_TIMEOUT_SECONDS,
    ) {}

    /**
     * Create a circuit breaker for a specific service.
     */
    public function create(
      string $serviceName,
      ?int $failureThreshold = null,
      ?int $recoveryTimeoutSeconds = null,
    ): CircuitBreaker {
        return new CircuitBreaker(
          $this->storage,
          $serviceName,
          $failureThreshold ?? $this->defaultFailureThreshold,
          $recoveryTimeoutSeconds ?? $this->defaultRecoveryTimeoutSeconds,
        );
    }

}