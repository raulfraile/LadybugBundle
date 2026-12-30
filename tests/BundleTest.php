<?php

declare(strict_types=1);

namespace RaulFraile\Bundle\LadybugBundle\Tests;

use Ladybug\Dumper;
use Ladybug\Format;
use Ladybug\Location;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use RaulFraile\Bundle\LadybugBundle\DataCollector\LadybugDataCollector;
use RaulFraile\Bundle\LadybugBundle\Mate\LadybugCollectorFormatter;
use RaulFraile\Bundle\LadybugBundle\Tests\App\Kernel;
use RaulFraile\Bundle\LadybugBundle\Tests\App\MoneyInspector;
use RaulFraile\Bundle\LadybugBundle\Tests\App\TestController;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpKernel\DataCollector\DataCollector;
use Symfony\Component\HttpKernel\Profiler\Profile;

final class BundleTest extends WebTestCase
{
    /**
     * @param array{config?: array<string, mixed>, minimal?: bool} $options
     */
    protected static function createKernel(array $options = []): Kernel
    {
        return new Kernel('test', true, $options['config'] ?? [], $options['minimal'] ?? false);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        getLadybug()->setOptions([]);
        getLadybug()->setInspectors();
    }

    public function testDefaultOptions(): void
    {
        self::bootKernel();

        self::assertSame(new Dumper()->getOptions(), getLadybug()->getOptions());
    }

    public function testOptionsApplyToHelpersAndServices(): void
    {
        $config = ['format' => 'json', 'expanded' => true, 'array_max_nesting_level' => 5, 'object_max_nesting_level' => 2];
        self::bootKernel(['config' => $config]);
        $dumper = self::getContainer()->get(Dumper::class);

        self::assertSame(getLadybug(), $dumper);
        self::assertSame(Format::Json, $dumper->getFormat());
        self::assertTrue($dumper->getOption('expanded'));
        self::assertSame(5, $dumper->getOption('array_max_nesting_level'));
        self::assertSame(2, $dumper->getOption('object_max_nesting_level'));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidConfigurations(): iterable
    {
        yield 'removed option' => [['theme' => 'modern']];
        yield 'format' => [['format' => 'foo']];
        yield 'level' => [['array_max_nesting_level' => 0]];
        yield 'string length' => [['max_string_length' => -1]];
        yield 'items' => [['max_items' => -1]];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('invalidConfigurations')]
    public function testInvalidConfiguration(array $config): void
    {
        $this->expectException(InvalidConfigurationException::class);

        self::bootKernel(['config' => $config]);
    }

    public function testHelperInController(): void
    {
        $client = self::createClient(['config' => ['format' => 'html']]);
        $client->request('GET', '/helper');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('div.ladybug', 'array(2)');
        self::assertSelectorTextContains('.lb-footer', 'TestController.php:');
    }

    public function testTwig(): void
    {
        $client = self::createClient(['config' => ['format' => 'text']]);
        $client->request('GET', '/twig');

        self::assertResponseIsSuccessful();
        foreach (['function', 'long-function', 'filter', 'long-filter'] as $id) {
            // The hostile value would not be shown as text if it was not escaped
            self::assertSelectorTextContains('#'.$id.' .lb-string', TestController::HOSTILE);
        }
        self::assertSelectorTextContains('#function .lb-int', '5');
    }

    public function testTwigLocation(): void
    {
        $client = self::createClient();
        $client->request('GET', '/twig');
        self::assertSelectorTextSame('#function .lb-footer', __DIR__.'/App/templates/test.html.twig:2');
        self::assertSelectorTextSame('#long-filter .lb-footer', __DIR__.'/App/templates/test.html.twig:5');

        $client->request('GET', '/nested');
        self::assertResponseIsSuccessful();
        foreach (['macro' => 'nested.html.twig:4', 'block' => 'nested.html.twig:8', 'include' => 'included.html.twig:2', 'arrow' => 'nested.html.twig:12'] as $id => $location) {
            self::assertSelectorTextSame('#'.$id.' .lb-footer', __DIR__.'/App/templates/'.$location);
        }

        // Without file
        self::assertSelectorExists('#string div.ladybug');
        self::assertSelectorNotExists('#string .lb-footer');
    }

    public function testBacktrace(): void
    {
        $client = self::createClient(['config' => ['format' => 'html', 'backtrace' => true]]);

        $client->request('GET', '/helper');
        self::assertStringContainsString('Backtrace', $client->getResponse()->getContent() ?: '');
        self::assertAnySelectorTextContains('div.ladybug .lb-body > div', 'TestController->helper');

        $client->enableProfiler();
        $client->request('GET', '/log');
        $dump = $this->collector($this->profile($client))->getDumps()[0];
        self::assertStringContainsString('TestController-&gt;log', $dump);
        self::assertStringNotContainsString('LadybugDataCollector', $dump);

        $client->request('GET', '/twig');
        $twig = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('TestController-&gt;twig', $twig);
        self::assertStringNotContainsString('LadybugExtension', $twig);
    }

    public function testInspectors(): void
    {
        $client = self::createClient(['config' => ['format' => 'llm']]);
        $client->enableProfiler();
        $client->request('GET', '/inspector');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#function .lb-string', '12.50 EUR');
        self::assertStringEndsWith('Money("12.50 EUR")', (string) $client->getResponse()->getContent());
        self::assertStringContainsString('12.50 EUR', $this->collector($this->profile($client))->getDumps()[0]);
    }

    public function testInspectorsAreCreatedOnlyWhenNeeded(): void
    {
        $client = self::createClient();
        MoneyInspector::$instances = 0;
        $client->request('GET', '/nothing');

        self::assertSame(0, MoneyInspector::$instances);
    }

    public function testProfiler(): void
    {
        $client = self::createClient();
        $client->enableProfiler();
        $client->request('GET', '/log');
        self::assertResponseIsSuccessful();

        $token = $this->profile($client)->getToken();
        $crawler = $client->request('GET', '/_profiler/'.$token.'?panel=ladybug');

        self::assertResponseIsSuccessful();
        self::assertSame(2, $crawler->filter('div.ladybug')->count());
        self::assertSelectorTextContains('div.ladybug .lb-footer', 'TestController.php:'.(new \ReflectionMethod(TestController::class, 'log')->getStartLine() + 2));
        self::assertAnySelectorTextContains('div.ladybug .lb-string', TestController::HOSTILE);
        self::assertAnySelectorTextContains('div.ladybug', 'object (Symfony\Component\HttpFoundation\Request)');

        $client->request('GET', '/_wdt/'.$token);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.sf-toolbar-block-ladybug .sf-toolbar-value', '2');
    }

    /**
     * @return iterable<string, array{array<string, mixed>, bool, bool, bool}>
     */
    public static function limits(): iterable
    {
        yield 'default' => [[], false, true, true];
        yield 'secrets' => [['hide_secrets' => false], true, true, true];
        yield 'string length' => [['max_string_length' => 5], false, false, true];
        yield 'items' => [['max_items' => 2], false, true, false];
        yield 'no limits' => [['hide_secrets' => false, 'max_string_length' => 0, 'max_items' => 0], true, true, true];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('limits')]
    public function testLimitsApplyToTwigAndProfiler(array $config, bool $secret, bool $wholeText, bool $lastItem): void
    {
        $client = self::createClient(['config' => $config]);
        $client->enableProfiler();
        $client->request('GET', '/limits');
        self::assertResponseIsSuccessful();

        $twig = $client->getCrawler()->filter('#function')->html();
        foreach ([$twig, $this->collector($this->profile($client))->getDumps()[0]] as $dump) {
            self::assertSame($secret, str_contains($dump, 'hunter2'));
            self::assertSame($wholeText, str_contains($dump, 'abcdefghij'));
            self::assertSame($lastItem, str_contains($dump, 'zzz'));
        }
    }

    /**
     * @param array<string, mixed> $config
     */
    #[TestWith([[], false])]
    #[TestWith([['summaries' => false], true])]
    public function testSummariesApplyToTwigAndProfiler(array $config, bool $methods): void
    {
        $client = self::createClient(['config' => $config]);
        $client->enableProfiler();
        $client->request('GET', '/date');
        self::assertResponseIsSuccessful();

        $twig = $client->getCrawler()->filter('#function')->html();
        foreach ([$twig, $this->collector($this->profile($client))->getDumps()[0]] as $dump) {
            self::assertStringContainsString('2026-01-02', $dump);
            self::assertSame($methods, str_contains($dump, 'getTimestamp'));
        }
    }

    public function testLogHelper(): void
    {
        $client = self::createClient();
        $client->enableProfiler();
        $client->request('GET', '/log-helper');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('div.ladybug');
        $dumps = $this->collector($this->profile($client))->getDumps();
        self::assertCount(1, $dumps);
        self::assertStringContainsString(htmlspecialchars(TestController::HOSTILE), $dumps[0]);
        self::assertStringContainsString('TestController.php:'.(new \ReflectionMethod(TestController::class, 'logHelper')->getStartLine() + 2), $dumps[0]);
    }

    public function testLogHelperWithoutKernel(): void
    {
        self::bootKernel();
        self::ensureKernelShutdown();

        $this->expectOutputString('');
        ladybug_log('foo');
    }

    public function testLogInTwig(): void
    {
        $client = self::createClient(['config' => ['backtrace' => true]]);
        $client->enableProfiler();
        $client->request('GET', '/log-twig');

        self::assertSame("<p></p>\n<p></p>\n", $client->getResponse()->getContent());
        $dumps = $this->collector($this->profile($client))->getDumps();
        self::assertCount(2, $dumps);
        foreach ($dumps as $i => $dump) {
            self::assertStringContainsString(htmlspecialchars(TestController::HOSTILE), $dump);
            self::assertStringContainsString('log.html.twig:'.($i + 1), $dump);
            self::assertStringNotContainsString('LadybugExtension', $dump);
            self::assertStringNotContainsString('LadybugDataCollector', $dump);
        }
    }

    public function testLogsAreKeptIfThereIsAnException(): void
    {
        $client = self::createClient();
        $client->enableProfiler();
        $client->request('GET', '/log-exception');

        self::assertResponseStatusCodeSame(500);
        self::assertStringContainsString('before', $this->collector($this->profile($client))->getDumps()[0]);
    }

    public function testDumpsOfOtherRequestsAreNotShown(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        foreach (['/log' => 2, '/nothing' => 0] as $url => $count) {
            $client->enableProfiler();
            $client->request('GET', $url);
            self::assertCount($count, $this->collector($this->profile($client))->getDumps());
        }

        $client->request('GET', '/_profiler/'.$this->profile($client)->getToken().'?panel=ladybug');
        self::assertSelectorTextContains('.empty', 'No variables were logged');
    }

    public function testSilenced(): void
    {
        $client = self::createClient(['config' => ['silenced' => true]]);
        $client->enableProfiler();
        $client->request('GET', '/log');

        self::assertSame([], $this->collector($this->profile($client))->getDumps());
    }

    public function testLoggedCommand(): void
    {
        $client = self::createClient();
        $client->enableProfiler();
        $client->request('GET', '/limits');
        $client->request('GET', '/log-helper');
        $token = $client->getResponse()->headers->get('X-Debug-Token');
        $client->request('GET', '/nothing');
        $kernel = self::$kernel;
        self::assertNotNull($kernel);
        $command = new CommandTester(new Application($kernel)->find('ladybug:logged'));

        // The last one did not log anything
        self::assertSame(0, $command->execute([]));
        self::assertMatchesRegularExpression(
            '~^GET http://localhost/log-helper [\d-]+ [\d:]+ '.$token."\n\nTestController\.php:\d+\n\"<script>alert\(1\)</script>\"\n5\n$~",
            $command->getDisplay(),
        );

        self::assertSame(0, $command->execute(['--url' => '/limits']));
        self::assertStringContainsString('{password:(hidden),text:"abcdefghij",last:"zzz"}', $command->getDisplay());
        $command->execute(['--url' => '/limits', '--format' => 'text']);
        self::assertStringContainsString('[last]: string(3) "zzz"', $command->getDisplay());
        self::assertStringNotContainsString('hunter2', $command->getDisplay());

        self::assertSame(0, $command->execute(['token' => $token, '--format' => 'toon']));
        self::assertSame(1, $command->execute(['token' => 'unknown']));
        self::assertSame(1, $command->execute(['--url' => '/unknown']));
        self::assertSame(2, $command->execute(['--format' => 'html']));
        self::assertStringContainsString('llm, toon, text', $command->getDisplay());
    }

    public function testLoggedCommandWithoutProfiler(): void
    {
        $command = new CommandTester(new Application(self::bootKernel(['minimal' => true]))->find('ladybug:logged'));

        self::assertSame(1, $command->execute([]));
        self::assertStringContainsString('profiler is not enabled', $command->getDisplay());
    }

    public function testMateFormatter(): void
    {
        $collector = new LadybugDataCollector(new Dumper());
        $collector->logAt(new Location('/app/src/Foo.php', 7), ['password' => 'hunter2', 'id' => 1], null);
        $formatter = new LadybugCollectorFormatter('/app');

        self::assertSame('ladybug', $formatter->getName());
        self::assertSame(
            ['logs' => [['location' => 'src/Foo.php:7', 'variables' => "{password:(hidden),id:1}\nnull"]]],
            $formatter->format($collector),
        );
        self::assertSame(['log_count' => 1], $formatter->getSummary($collector));
    }

    public function testProfilesOfPreviousVersions(): void
    {
        $collector = new LadybugDataCollector(new Dumper());
        new \ReflectionProperty(DataCollector::class, 'data')->setValue($collector, ['<div>old</div>']);

        self::assertSame(['<div>old</div>'], $collector->getDumps());
        self::assertSame([['location' => null, 'formats' => []]], $collector->getLogs());
    }

    public function testWithoutTwigNorProfiler(): void
    {
        $client = self::createClient(['minimal' => true]);
        $client->request('GET', '/log');

        self::assertResponseIsSuccessful();
        self::assertInstanceOf(LadybugDataCollector::class, self::getContainer()->get('ladybug'));
    }

    private function profile(KernelBrowser $client): Profile
    {
        $profile = $client->getProfile();
        self::assertInstanceOf(Profile::class, $profile);

        return $profile;
    }

    private function collector(Profile $profile): LadybugDataCollector
    {
        $collector = $profile->getCollector('ladybug');
        self::assertInstanceOf(LadybugDataCollector::class, $collector);

        return $collector;
    }
}
