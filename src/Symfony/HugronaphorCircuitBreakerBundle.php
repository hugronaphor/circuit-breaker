<?php

declare(strict_types=1);

namespace Hugronaphor\CircuitBreaker\Symfony;

use Hugronaphor\CircuitBreaker\Symfony\DependencyInjection\HugronaphorCircuitBreakerExtension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Symfony bundle for circuit breaker integration.
 */
final class HugronaphorCircuitBreakerBundle extends Bundle
{

    public function getContainerExtension(): ExtensionInterface
    {
        if ($this->extension === null) {
            $this->extension = new HugronaphorCircuitBreakerExtension();
        }

        return $this->extension;
    }

    public function getPath(): string
    {
        return \dirname(__DIR__, 2);
    }

}