<?php

declare(strict_types=1);

namespace RaulFraile\Bundle\LadybugBundle;

use Ladybug\Format;
use Ladybug\Inspector\Inspector;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * Configuration key: raul_fraile_ladybug.
 */
final class RaulFraileLadybugBundle extends AbstractBundle
{
    #[\Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->enumNode('format')
                    ->info('Format used by the helpers. By default, it depends on the environment.')
                    ->values([null, ...array_column(Format::cases(), 'value')])
                    ->defaultNull()
                ->end()
                ->booleanNode('expanded')
                    ->info('Whether HTML blocks are open.')
                    ->defaultFalse()
                ->end()
                ->booleanNode('silenced')
                    ->info('Disables all the dumps.')
                    ->defaultFalse()
                ->end()
                ->booleanNode('backtrace')
                    ->info('Shows the calls that led to the dump.')
                    ->defaultFalse()
                ->end()
                ->integerNode('array_max_nesting_level')
                    ->info('Depth at which the contents of arrays are omitted.')
                    ->min(1)
                    ->defaultValue(9)
                ->end()
                ->integerNode('object_max_nesting_level')
                    ->info('Depth at which the contents of objects are omitted.')
                    ->min(1)
                    ->defaultValue(3)
                ->end()
            ->end();
    }

    /**
     * @param array<string, mixed> $config
     */
    #[\Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()->set('ladybug.options', $config);
        $container->import('../config/services.php');
        $builder->registerForAutoconfiguration(Inspector::class)->addTag('ladybug.inspector');
    }

    /**
     * Configures the helpers: ld(), ldd()...
     */
    #[\Override]
    public function boot(): void
    {
        $this->container?->get('ladybug.dumper');
    }
}
