<?php

declare(strict_types=1);

namespace Hugronaphor\CircuitBreaker\Bridge\Doctrine\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Hugronaphor\CircuitBreaker\CircuitBreakerState;

/**
 * Doctrine entity for persisting circuit breaker state.
 *
 * This entity is used by DoctrineCircuitBreakerStorage to store
 * circuit state in a database.
 */
#[ORM\Entity]
#[ORM\Table(name: 'circuit_breaker_state')]
class CircuitState
{

    #[ORM\Id]
    #[ORM\Column(type: Types::STRING, length: 100)]
    private string $serviceName;

    #[ORM\Column(type: Types::STRING, length: 20, enumType: CircuitBreakerState::class)]
    private CircuitBreakerState $state = CircuitBreakerState::CLOSED;

    #[ORM\Column(type: Types::INTEGER)]
    private int $failureCount = 0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastFailureAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $openedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(string $serviceName)
    {
        $this->serviceName = $serviceName;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getServiceName(): string
    {
        return $this->serviceName;
    }

    public function getState(): CircuitBreakerState
    {
        return $this->state;
    }

    public function setState(CircuitBreakerState $state): self
    {
        $this->state = $state;
        $this->touch();

        return $this;
    }

    public function getFailureCount(): int
    {
        return $this->failureCount;
    }

    public function setFailureCount(int $failureCount): self
    {
        $this->failureCount = $failureCount;
        $this->touch();

        return $this;
    }

    public function getLastFailureAt(): ?\DateTimeImmutable
    {
        return $this->lastFailureAt;
    }

    public function setLastFailureAt(?\DateTimeImmutable $lastFailureAt): self
    {
        $this->lastFailureAt = $lastFailureAt;
        $this->touch();

        return $this;
    }

    public function getOpenedAt(): ?\DateTimeImmutable
    {
        return $this->openedAt;
    }

    public function setOpenedAt(?\DateTimeImmutable $openedAt): self
    {
        $this->openedAt = $openedAt;
        $this->touch();

        return $this;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    private function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

}