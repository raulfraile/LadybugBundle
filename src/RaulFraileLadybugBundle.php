<?php

declare(strict_types=1);

namespace RaulFraile\Bundle\LadybugBundle;

use Ladybug\Format;
use Ladybug\Inspector\Inspector;
use RaulFraile\Bundle\LadybugBundle\DataCollector\LadybugDataCollector;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * Configuration key: raul_fraile_ladybug.
 */
final class RaulFraileLadybugBundle extends AbstractBundle
{
    /** Bundle of the last kernel that was booted */
    private static ?self $booted = null;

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
                ->booleanNode('hide_secrets')
                    ->info('Hides passwords, tokens, API keys and similar values.')
                    ->defaultTrue()
                ->end()
                ->integerNode('max_string_length')
                    ->info('Characters at which strings are cut. 0 for no limit.')
                    ->min(0)
                    ->defaultValue(10_000)
                ->end()
                ->integerNode('max_items')
                    ->info('Items of each array that are shown. 0 for no limit.')
                    ->min(0)
                    ->defaultValue(1_000)
                ->end()
                ->booleanNode('summaries')
                    ->info('Shows only the relevant data of the classes included in PHP.')
                    ->defaultTrue()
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
     * Configures the helpers: ld(), ldd(), ladybug_log()...
     */
    #[\Override]
    public function boot(): void
    {
        $this->container?->get('ladybug.dumper');
        self::$booted = $this;
    }

    /**
     * Collector used by ladybug_log(), which can't get it injected.
     *
     * @internal
     *
     * @return LadybugDataCollector|null Null if there is no booted kernel with this bundle
     */
    public static function collector(): ?LadybugDataCollector
    {
        // The kernel removes the container from the bundle when it shuts down
        $collector = self::$booted?->container?->get('ladybug');

        return $collector instanceof LadybugDataCollector ? $collector : null;
    }
}
