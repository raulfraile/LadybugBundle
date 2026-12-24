<?php

declare(strict_types=1);

namespace RaulFraile\Bundle\LadybugBundle\Tests\App;

use RaulFraile\Bundle\LadybugBundle\RaulFraileLadybugBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Bundle\WebProfilerBundle\WebProfilerBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * Minimal application that uses the bundle.
 */
final class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    /**
     * @param array<string, mixed> $config Configuration of the bundle
     */
    public function __construct(string $environment, bool $debug, private readonly array $config = [], private readonly bool $minimal = false)
    {
        parent::__construct($environment, $debug);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new RaulFraileLadybugBundle();

        if (!$this->minimal) {
            yield new TwigBundle();
            yield new WebProfilerBundle();
        }
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir().'/ladybug-bundle/'.md5(serialize([$this->config, $this->minimal, self::VERSION, PHP_VERSION])).'/'.$this->environment;
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/ladybug-bundle/log';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['secret' => 'test', 'test' => true, 'http_method_override' => false]);
        $container->extension('raul_fraile_ladybug', $this->config);

        if (!$this->minimal) {
            $container->extension('framework', ['profiler' => ['collect' => true], 'router' => ['utf8' => true]]);
            $container->extension('web_profiler', ['toolbar' => true]);
            $container->extension('twig', ['default_path' => __DIR__.'/templates', 'strict_variables' => true]);
        }

        $container->services()->set(TestController::class)->autowire()->autoconfigure()->public();
        $container->services()->set(MoneyInspector::class)->autoconfigure();
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import(TestController::class, 'attribute');

        if (!$this->minimal) {
            $extension = is_file(\dirname((string) new \ReflectionClass(WebProfilerBundle::class)->getFileName()).'/Resources/config/routing/wdt.php') ? 'php' : 'xml';
            $routes->import('@WebProfilerBundle/Resources/config/routing/wdt.'.$extension)->prefix('/_wdt');
            $routes->import('@WebProfilerBundle/Resources/config/routing/profiler.'.$extension)->prefix('/_profiler');
        }
    }
}
