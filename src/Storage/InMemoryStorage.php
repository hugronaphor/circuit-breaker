<?php

declare(strict_types=1);

namespace Hugronaphor\CircuitBreaker\Storage;

/**
 * In-memory storage implementation for testing and simple use cases.
 *
 * This storage is ephemeral - state is lost when the process ends.
 * Useful for:
 * - Unit tests (fast, no external dependencies)
 * - Single-request applications
 * - Development and debugging
 *
 * NOT suitable for:
 * - Production with multiple workers/processes
 * - AWS Lambda (containers restart frequently)
 */
final class InMemoryStorage implements CircuitBreakerStorageInterface
{

    /**
     * @var array<string, CircuitBreakerSnapshot>
     */
    private array $states = [];

    public function getState(string $serviceName): CircuitBreakerSnapshot
    {
        return $this->states[$serviceName] ?? new CircuitBreakerSnapshot();
    }

    public function saveState(string $serviceName, CircuitBreakerSnapshot $snapshot): void
    {
        $this->states[$serviceName] = $snapshot;
    }

    public function clearState(string $serviceName): void
    {
        unset($this->states[$serviceName]);
    }

    /**
     * Clear all states.
     */
    public function clearAll(): void
    {
        $this->states = [];
    }

    /**
     * Get all stored service names.
     *
     * @return list<string>
     */
    public function getServiceNames(): array
    {
        return array_keys($this->states);
    }

}