<?php

declare(strict_types=1);

namespace RaulFraile\Bundle\LadybugBundle\DataCollector;

use Ladybug\Dumper;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\DataCollector\DataCollector;

/**
 * Logs variables to show them in the Symfony profiler.
 */
final class LadybugDataCollector extends DataCollector
{
    public function __construct(private readonly Dumper $ladybug)
    {
        $this->data = [];
    }

    /**
     * Logs one or more variables.
     */
    public function log(mixed ...$variables): void
    {
        $dump = $this->ladybug->dump(...$variables);

        // Empty if Ladybug is silenced
        if ('' !== $dump && is_array($this->data)) {
            $this->data[] = $dump;
        }
    }

    /**
     * @return list<string> HTML of each call to log()
     */
    public function getDumps(): array
    {
        /** @var list<string> */
        return $this->data;
    }

    #[\Override]
    public function collect(Request $request, Response $response, ?\Throwable $exception = null): void
    {
        // Variables are collected by log()
    }

    #[\Override]
    public function getName(): string
    {
        return 'ladybug';
    }
}
