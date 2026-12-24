<?php

declare(strict_types=1);

namespace RaulFraile\Bundle\LadybugBundle\Twig;

use Ladybug\Dumper;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Functions and filters "ladybug_dump" and "ld".
 */
final class LadybugExtension extends AbstractExtension
{
    private const array NAMES = ['ladybug_dump', 'ld'];

    /**
     * @param Dumper $ladybug Must be configured to return HTML, as the output is not escaped
     */
    public function __construct(private readonly Dumper $ladybug)
    {
    }

    public function getFilters(): array
    {
        return array_map(fn (string $name): TwigFilter => new TwigFilter(
            $name,
            $this->ladybug->dump(...),
            ['is_safe' => ['html']],
        ), self::NAMES);
    }

    public function getFunctions(): array
    {
        return array_map(fn (string $name): TwigFunction => new TwigFunction(
            $name,
            $this->ladybug->dump(...),
            ['is_safe' => ['html']],
        ), self::NAMES);
    }
}
