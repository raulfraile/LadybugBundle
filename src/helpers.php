<?php

declare(strict_types=1);

use RaulFraile\Bundle\LadybugBundle\RaulFraileLadybugBundle;

/**
 * Logs one or more variables to show them in the Symfony profiler. It does nothing if the bundle is not enabled.
 */
function ladybug_log(mixed ...$variables): void
{
    RaulFraileLadybugBundle::collector()?->log(...$variables);
}
