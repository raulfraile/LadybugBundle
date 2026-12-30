<?php

declare(strict_types=1);

namespace RaulFraile\Bundle\LadybugBundle\Twig;

use Ladybug\Dumper;
use Ladybug\Location;
use RaulFraile\Bundle\LadybugBundle\DataCollector\LadybugDataCollector;
use Twig\Extension\AbstractExtension;
use Twig\Template;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Functions and filters "ladybug_dump", "ld" and "ladybug_log".
 */
final class LadybugExtension extends AbstractExtension
{
    private const array METHODS = ['ladybug_dump' => 'dump', 'ld' => 'dump', 'ladybug_log' => 'log'];

    /**
     * @param Dumper $ladybug Must be configured to return HTML, as the output is not escaped
     */
    public function __construct(private readonly Dumper $ladybug, private readonly LadybugDataCollector $collector) {}

    #[\Override]
    public function getFilters(): array
    {
        return array_map(fn(string $name, string $method): TwigFilter => new TwigFilter(
            $name,
            [$this, $method],
            ['is_safe' => ['html']],
        ), array_keys(self::METHODS), self::METHODS);
    }

    #[\Override]
    public function getFunctions(): array
    {
        return array_map(fn(string $name, string $method): TwigFunction => new TwigFunction(
            $name,
            [$this, $method],
            ['is_safe' => ['html']],
        ), array_keys(self::METHODS), self::METHODS);
    }

    /**
     * Shows the variables in the profiler instead of in the page.
     */
    public function log(mixed ...$variables): void
    {
        $this->collector->logAt($this->location(), ...$variables);
    }

    public function dump(mixed ...$variables): string
    {
        return $this->ladybug->dumpAt($this->location(), ...$variables);
    }

    /**
     * Place in the template being rendered, instead of in its compiled PHP file.
     *
     * @return Location|null Null if the template does not come from a file
     */
    private function location(): ?Location
    {
        $line = 0;

        foreach (debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT | DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
            $template = $frame['object'] ?? null;

            if ($template instanceof Template) {
                $path = $template->getSourceContext()->getPath();

                return '' !== $path ? new Location($path, $this->templateLine($template, $line)) : null;
            }

            // Line of the compiled template, if the next frame is the template
            $line = $frame['line'] ?? $line;
        }

        return null;
    }

    private function templateLine(Template $template, int $compiledLine): int
    {
        // Sorted from last to first
        foreach ($template->getDebugInfo() as $start => $templateLine) {
            if ($start <= $compiledLine) {
                return $templateLine;
            }
        }

        return 1;
    }
}
