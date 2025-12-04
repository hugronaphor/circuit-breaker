<?php

declare(strict_types=1);

namespace Hugronaphor\CircuitBreaker\Storage;

/**
 * Contract that any storage backend must implement.
 *
 * This interface allows the circuit breaker to be storage-agnostic.
 * Implementations can use databases, DynamoDB, Redis, or any other
 * persistence mechanism.
 */
interface CircuitBreakerStorageInterface
{

    /**
     * Get the current state snapshot for a service.
     *
     * If no state exists for the service, implementations should return
     * a default snapshot (CLOSED state with zero failures).
     */
    public function getState(string $serviceName): CircuitBreakerSnapshot;

    /**
     * Save the state snapshot for a service.
     *
     * This should be an atomic operation - either the entire state is
     * saved or none of it is.
     */
    public function saveState(string $serviceName, CircuitBreakerSnapshot $snapshot): void;

    /**
     * Remove the state for a service.
     *
     * Useful for cleanup or forcing a circuit reset.
     */
    public function clearState(string $serviceName): void;

}