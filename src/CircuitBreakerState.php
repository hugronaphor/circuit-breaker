<?php

declare(strict_types=1);

namespace Hugronaphor\CircuitBreaker;

/**
 * Represents the three possible states of a circuit breaker.
 */
enum CircuitBreakerState: string
{

    /**
     * Normal operation - requests flow through, failures are counted.
     */
    case CLOSED = 'closed';

    /**
     * Circuit is tripped - all requests fail immediately without trying.
     */
    case OPEN = 'open';

    /**
     * Testing recovery - allow one request to test if service is back.
     */
    case HALF_OPEN = 'half_open';

    public function isClosed(): bool
    {
        return $this === self::CLOSED;
    }

    public function isOpen(): bool
    {
        return $this === self::OPEN;
    }

    public function isHalfOpen(): bool
    {
        return $this === self::HALF_OPEN;
    }

    /**
     * Check if the circuit allows requests to pass through.
     */
    public function allowsRequests(): bool
    {
        return $this !== self::OPEN;
    }

}