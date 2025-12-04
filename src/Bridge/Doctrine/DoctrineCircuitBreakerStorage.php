<?php

declare(strict_types=1);

namespace Hugronaphor\CircuitBreaker\Bridge\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Hugronaphor\CircuitBreaker\Bridge\Doctrine\Entity\CircuitState;
use Hugronaphor\CircuitBreaker\Storage\CircuitBreakerSnapshot;
use Hugronaphor\CircuitBreaker\Storage\CircuitBreakerStorageInterface;

/**
 * Doctrine ORM implementation of circuit breaker storage.
 *
 * Persists circuit state in a database using Doctrine ORM.
 * Suitable for:
 * - Multi-process applications
 * - Distributed systems where state needs to be shared
 * - AWS Lambda with database persistence
 */
final class DoctrineCircuitBreakerStorage implements CircuitBreakerStorageInterface
{
    public function __construct(
      private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function getState(string $serviceName): CircuitBreakerSnapshot
    {
        $entity = $this->entityManager->find(CircuitState::class, $serviceName);

        if ($entity === null) {
            return new CircuitBreakerSnapshot();
        }

        return new CircuitBreakerSnapshot(
          $entity->getState(),
          $entity->getFailureCount(),
          $entity->getLastFailureAt(),
          $entity->getOpenedAt(),
        );
    }

    public function saveState(string $serviceName, CircuitBreakerSnapshot $snapshot): void
    {
        $entity = $this->entityManager->find(CircuitState::class, $serviceName);

        if ($entity === null) {
            $entity = new CircuitState($serviceName);
            $this->entityManager->persist($entity);
        }

        $entity
          ->setState($snapshot->state)
          ->setFailureCount($snapshot->failureCount)
          ->setLastFailureAt($snapshot->lastFailureAt)
          ->setOpenedAt($snapshot->openedAt);

        $this->entityManager->flush();
    }

    public function clearState(string $serviceName): void
    {
        $entity = $this->entityManager->find(CircuitState::class, $serviceName);

        if ($entity !== null) {
            $this->entityManager->remove($entity);
            $this->entityManager->flush();
        }
    }

    /**
     * Get all circuit states.
     *
     * @return array<string, CircuitBreakerSnapshot>
     */
    public function getAllStates(): array
    {
        $entities = $this->entityManager
          ->getRepository(CircuitState::class)
          ->findAll();

        $states = [];
        foreach ($entities as $entity) {
            $states[$entity->getServiceName()] = new CircuitBreakerSnapshot(
              $entity->getState(),
              $entity->getFailureCount(),
              $entity->getLastFailureAt(),
              $entity->getOpenedAt(),
            );
        }

        return $states;
    }

    /**
     * Clear all circuit states.
     */
    public function clearAllStates(): void
    {
        $this->entityManager
          ->createQuery('DELETE FROM ' . CircuitState::class)
          ->execute();
    }
}