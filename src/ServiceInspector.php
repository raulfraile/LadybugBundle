<?php

declare(strict_types=1);

namespace RaulFraile\Bundle\LadybugBundle;

use Ladybug\Inspector\Inspector;
use Ladybug\Node\Node;

/**
 * Inspectors registered as services, which are created only when something is dumped.
 *
 * @internal
 */
final readonly class ServiceInspector implements Inspector
{
    /**
     * @param iterable<Inspector> $inspectors
     */
    public function __construct(private iterable $inspectors) {}

    #[\Override]
    public function inspect(mixed $value, \Closure $analyze): ?Node
    {
        foreach ($this->inspectors as $inspector) {
            $node = $inspector->inspect($value, $analyze);

            if (null !== $node) {
                return $node;
            }
        }

        return null;
    }
}
