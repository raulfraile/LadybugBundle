<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use RaulFraile\Bundle\LadybugBundle\Mate\LadybugCollectorFormatter;
use Symfony\AI\Mate\Bridge\Symfony\Profiler\Service\CollectorFormatterInterface;

// Loaded by Symfony AI Mate, not by the application
return static function (ContainerConfigurator $container): void {
    if (interface_exists(CollectorFormatterInterface::class)) {
        $container->services()->set(LadybugCollectorFormatter::class)
            ->args([param('mate.root_dir')])
            ->tag('ai_mate.profiler_collector_formatter');
    }
};
