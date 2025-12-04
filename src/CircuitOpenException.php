<?php

declare(strict_types=1);

namespace Hugronaphor\CircuitBreaker;

/**
 * Exception thrown when attempting to call a service while its circuit is open.
 */
final class CircuitOpenException extends \RuntimeException
{

    public function __construct(
      public readonly string $serviceName,
      public readonly int $recoveryTimeoutSeconds,
      public readonly ?\DateTimeImmutable $openedAt,
      string $message = '',
      int $code = 0,
      ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    public static function forService(
      string $serviceName,
      int $recoveryTimeoutSeconds,
      ?\DateTimeImmutable $openedAt,
    ): self {
        $message = sprintf(
          'Circuit breaker for service "%s" is open. Recovery timeout: %d seconds.',
          $serviceName,
          $recoveryTimeoutSeconds,
        );

        if ($openedAt !== null) {
            $secondsRemaining = $recoveryTimeoutSeconds - (time() - $openedAt->getTimestamp());
            if ($secondsRemaining > 0) {
                $message .= sprintf(' Approximately %d seconds until retry.', $secondsRemaining);
            }
        }

        return new self(
          $serviceName,
          $recoveryTimeoutSeconds,
          $openedAt,
          $message,
        );
    }

    /**
     * Get the estimated time remaining until the circuit might close.
     */
    public function getEstimatedSecondsUntilRetry(): ?int
    {
        if ($this->openedAt === null) {
            return null;
        }

        $secondsRemaining = $this->recoveryTimeoutSeconds - (time() - $this->openedAt->getTimestamp());

        return max(0, $secondsRemaining);
    }

}