<?php

declare(strict_types=1);

namespace RaulFraile\Bundle\LadybugBundle\DataCollector;

use Ladybug\Dumper;
use Ladybug\Location;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\DataCollector\DataCollector;

/**
 * Logs variables to show them in the Symfony profiler.
 */
final class LadybugDataCollector extends DataCollector
{
    /** Those of the command ladybug:logged. The others take much more space in the profile */
    public const array FORMATS = ['llm', 'toon', 'text'];

    public function __construct(private readonly Dumper $ladybug)
    {
        $this->data = [];
    }

    /**
     * Logs one or more variables.
     */
    public function log(mixed ...$variables): void
    {
        $this->logAt(Location::detect([strtolower(self::class.'::log'), 'ladybug_log']), ...$variables);
    }

    /**
     * Like log(), but shows the given location instead of detecting it.
     *
     * @param Location|null $location Null to not show any location
     */
    public function logAt(?Location $location, mixed ...$variables): void
    {
        $html = $this->ladybug->dumpAt($location, ...$variables);
        // Empty if Ladybug is silenced
        if ('' === $html || !is_array($this->data)) {
            return;
        }

        $ladybug = clone $this->ladybug;
        $formats = [];
        foreach (self::FORMATS as $format) {
            $ladybug->setFormat($format);
            $formats[$format] = $ladybug->dumpAt(null, ...$variables);
        }
        $this->data[] = ['html' => $html, 'location' => null !== $location ? (string) $location : null, 'formats' => $formats];
    }

    /**
     * @return list<string> HTML of each call to log()
     */
    public function getDumps(): array
    {
        return array_column($this->entries(), 'html');
    }

    /**
     * The same as getDumps(), in the formats of FORMATS.
     *
     * @return list<array{location: string|null, formats: array<string, string>}>
     */
    public function getLogs(): array
    {
        return array_map(
            static fn(array $entry): array => ['location' => $entry['location'], 'formats' => $entry['formats']],
            $this->entries(),
        );
    }

    /**
     * @return list<array{html: string, location: string|null, formats: array<string, string>}>
     */
    private function entries(): array
    {
        /** @var list<string|array{html: string, location: string|null, formats: array<string, string>}> $data */
        $data = $this->data;

        // Profiles saved before 2.4 only have the HTML
        return array_map(
            static fn(string|array $entry): array => is_string($entry) ? ['html' => $entry, 'location' => null, 'formats' => []] : $entry,
            $data,
        );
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
