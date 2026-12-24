<?php

declare(strict_types=1);

namespace RaulFraile\Bundle\LadybugBundle\Tests\App;

use Ladybug\Inspector\Inspector;
use Ladybug\Node\Node;

final class MoneyInspector implements Inspector
{
    public static int $instances = 0;

    public function __construct()
    {
        ++self::$instances;
    }

    public function inspect(mixed $value, \Closure $analyze): ?Node
    {
        return $value instanceof Money ? $analyze(sprintf('%.2f EUR', $value->cents / 100)) : null;
    }
}
