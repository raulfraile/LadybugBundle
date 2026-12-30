<?php

declare(strict_types=1);

namespace RaulFraile\Bundle\LadybugBundle\Mate;

use RaulFraile\Bundle\LadybugBundle\DataCollector\LadybugDataCollector;
use Symfony\AI\Mate\Bridge\Symfony\Profiler\Service\CollectorFormatterInterface;
use Symfony\Component\HttpKernel\DataCollector\DataCollectorInterface;

/**
 * Logged variables for AI assistants, through Symfony AI Mate.
 *
 * @internal
 *
 * @implements CollectorFormatterInterface<LadybugDataCollector>
 */
final readonly class LadybugCollectorFormatter implements CollectorFormatterInterface
{
    public function __construct(private string $projectDir) {}

    #[\Override]
    public function getName(): string
    {
        return 'ladybug';
    }

    #[\Override]
    public function format(DataCollectorInterface $collector): array
    {
        return ['logs' => array_map(fn(array $log): array => [
            'location' => $this->relative($log['location']),
            'variables' => $log['formats']['llm'] ?? '',
        ], $collector->getLogs())];
    }

    #[\Override]
    public function getSummary(DataCollectorInterface $collector): array
    {
        return ['log_count' => count($collector->getLogs())];
    }

    private function relative(?string $location): ?string
    {
        return null !== $location ? str_replace($this->projectDir.DIRECTORY_SEPARATOR, '', $location) : null;
    }
}
