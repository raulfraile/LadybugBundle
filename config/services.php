<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Ladybug\Dumper;
use RaulFraile\Bundle\LadybugBundle\Command\LoggedCommand;
use RaulFraile\Bundle\LadybugBundle\DataCollector\LadybugDataCollector;
use RaulFraile\Bundle\LadybugBundle\ServiceInspector;
use RaulFraile\Bundle\LadybugBundle\Twig\LadybugExtension;
use Symfony\Component\Console\Command\Command;
use Twig\Extension\AbstractExtension;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set('ladybug.service_inspector', ServiceInspector::class)
        ->args([tagged_iterator('ladybug.inspector')]);

    // Shared with the helpers. The bundle gets it when booting to configure them
    $services->set('ladybug.dumper', Dumper::class)
        ->factory('getLadybug')
        ->call('setOptions', [param('ladybug.options')])
        ->call('setInspectors', [service('ladybug.service_inspector')])
        ->public()
        ->alias(Dumper::class, 'ladybug.dumper');

    // Templates and the profiler need HTML regardless of the format of the helpers
    $services->set('ladybug.html_dumper', Dumper::class)
        ->call('setOptions', [param('ladybug.options')])
        ->call('setFormat', ['html'])
        ->call('setInspectors', [service('ladybug.service_inspector')])
        ->call('registerHelper', [LadybugDataCollector::class.'::log'])
        ->call('registerHelper', [LadybugDataCollector::class.'::logAt'])
        ->call('registerHelper', ['ladybug_log'])
        ->call('registerHelper', [LadybugExtension::class.'::dump'])
        ->call('registerHelper', [LadybugExtension::class.'::log']);

    $services->set('ladybug', LadybugDataCollector::class)
        ->args([service('ladybug.html_dumper')])
        ->public()
        ->tag('data_collector', ['id' => 'ladybug', 'template' => '@RaulFraileLadybug/collector.html.twig'])
        ->alias(LadybugDataCollector::class, 'ladybug');

    if (class_exists(Command::class)) {
        $services->set('ladybug.logged_command', LoggedCommand::class)
            ->args([service('profiler')->nullOnInvalid(), param('kernel.project_dir')])
            ->tag('console.command');
    }

    if (class_exists(AbstractExtension::class)) {
        $services->set('ladybug.twig_extension', LadybugExtension::class)
            ->args([service('ladybug.html_dumper'), service('ladybug')])
            ->tag('twig.extension');
    }
};
