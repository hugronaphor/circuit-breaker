<?php

declare(strict_types=1);

namespace Hugronaphor\CircuitBreaker\Tests\Unit;

use Hugronaphor\CircuitBreaker\CircuitBreakerState;
use Hugronaphor\CircuitBreaker\Storage\CircuitBreakerSnapshot;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CircuitBreakerSnapshotTest extends TestCase
{

    #[Test]
    public function defaultValuesAreClosed(): void
    {
        $snapshot = new CircuitBreakerSnapshot();

        self::assertSame(CircuitBreakerState::CLOSED, $snapshot->state);
        self::assertSame(0, $snapshot->failureCount);
        self::assertNull($snapshot->lastFailureAt);
        self::assertNull($snapshot->openedAt);
    }

    #[Test]
    public function withStateReturnsNewInstanceWithDifferentState(): void
    {
        $original = new CircuitBreakerSnapshot();
        $modified = $original->withState(CircuitBreakerState::OPEN);

        self::assertNotSame($original, $modified);
        self::assertSame(CircuitBreakerState::CLOSED, $original->state);
        self::assertSame(CircuitBreakerState::OPEN, $modified->state);
    }

    #[Test]
    public function withIncrementedFailureCountIncrementsCount(): void
    {
        $snapshot = new CircuitBreakerSnapshot();

        $incremented = $snapshot->withIncrementedFailureCount();

        self::assertSame(0, $snapshot->failureCount);
        self::assertSame(1, $incremented->failureCount);

        $twiceIncremented = $incremented->withIncrementedFailureCount();
        self::assertSame(2, $twiceIncremented->failureCount);
    }

    #[Test]
    public function withFailureCountSetsExactCount(): void
    {
        $snapshot = new CircuitBreakerSnapshot();

        $modified = $snapshot->withFailureCount(5);

        self::assertSame(0, $snapshot->failureCount);
        self::assertSame(5, $modified->failureCount);
    }

    #[Test]
    public function withLastFailureAtSetsTimestamp(): void
    {
        $snapshot = new CircuitBreakerSnapshot();
        $timestamp = new \DateTimeImmutable('2024-01-15 10:30:00');

        $modified = $snapshot->withLastFailureAt($timestamp);

        self::assertNull($snapshot->lastFailureAt);
        self::assertSame($timestamp, $modified->lastFailureAt);
    }

    #[Test]
    public function withOpenedAtSetsTimestamp(): void
    {
        $snapshot = new CircuitBreakerSnapshot();
        $timestamp = new \DateTimeImmutable('2024-01-15 10:30:00');

        $modified = $snapshot->withOpenedAt($timestamp);

        self::assertNull($snapshot->openedAt);
        self::assertSame($timestamp, $modified->openedAt);
    }

    #[Test]
    public function resetClearsAllValues(): void
    {
        $snapshot = new CircuitBreakerSnapshot(
          CircuitBreakerState::OPEN,
          5,
          new \DateTimeImmutable(),
          new \DateTimeImmutable(),
        );

        $reset = $snapshot->reset();

        self::assertSame(CircuitBreakerState::CLOSED, $reset->state);
        self::assertSame(0, $reset->failureCount);
        self::assertNull($reset->lastFailureAt);
        self::assertNull($reset->openedAt);
    }

    #[Test]
    public function hasReachedThresholdReturnsTrueWhenAtOrAboveThreshold(): void
    {
        $belowThreshold = new CircuitBreakerSnapshot(
          CircuitBreakerState::CLOSED,
          2,
        );
        $atThreshold = new CircuitBreakerSnapshot(
          CircuitBreakerState::CLOSED,
          3,
        );
        $aboveThreshold = new CircuitBreakerSnapshot(
          CircuitBreakerState::CLOSED,
          5,
        );

        self::assertFalse($belowThreshold->hasReachedThreshold(3));
        self::assertTrue($atThreshold->hasReachedThreshold(3));
        self::assertTrue($aboveThreshold->hasReachedThreshold(3));
    }

    #[Test]
    public function hasRecoveryTimeoutPassedReturnsFalseWhenNoOpenedAt(): void
    {
        $snapshot = new CircuitBreakerSnapshot();

        self::assertFalse($snapshot->hasRecoveryTimeoutPassed(60));
    }

    #[Test]
    public function hasRecoveryTimeoutPassedReturnsTrueWhenTimeoutPassed(): void
    {
        $snapshot = new CircuitBreakerSnapshot(
          CircuitBreakerState::OPEN,
          3,
          null,
          new \DateTimeImmutable('-120 seconds'),
        );

        self::assertTrue($snapshot->hasRecoveryTimeoutPassed(60));
    }

    #[Test]
    public function hasRecoveryTimeoutPassedReturnsFalseWhenTimeoutNotPassed(): void
    {
        $snapshot = new CircuitBreakerSnapshot(
          CircuitBreakerState::OPEN,
          3,
          null,
          new \DateTimeImmutable('-30 seconds'),
        );

        self::assertFalse($snapshot->hasRecoveryTimeoutPassed(60));
    }

    #[Test]
    public function immutabilityPreservesOtherValues(): void
    {
        $timestamp = new \DateTimeImmutable();
        $original = new CircuitBreakerSnapshot(
          CircuitBreakerState::OPEN,
          5,
          $timestamp,
          $timestamp,
        );

        $modified = $original->withState(CircuitBreakerState::HALF_OPEN);

        // Original unchanged.
        self::assertSame(CircuitBreakerState::OPEN, $original->state);
        self::assertSame(5, $original->failureCount);
        self::assertSame($timestamp, $original->lastFailureAt);
        self::assertSame($timestamp, $original->openedAt);

        // Modified has new state but preserved other values.
        self::assertSame(CircuitBreakerState::HALF_OPEN, $modified->state);
        self::assertSame(5, $modified->failureCount);
        self::assertSame($timestamp, $modified->lastFailureAt);
        self::assertSame($timestamp, $modified->openedAt);
    }

}