<?php

declare(strict_types=1);

namespace RaulFraile\Bundle\LadybugBundle\Command;

use RaulFraile\Bundle\LadybugBundle\DataCollector\LadybugDataCollector;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpKernel\Profiler\Profile;
use Symfony\Component\HttpKernel\Profiler\Profiler;

/**
 * Prints the variables that a request logged with ladybug_log(), which the profiler stores.
 *
 * @internal
 */
#[AsCommand('ladybug:logged', 'Show the variables that a request logged with ladybug_log()')]
final class LoggedCommand extends Command
{
    /** Requests where the last one with variables is searched */
    private const int MAX_REQUESTS = 50;

    public function __construct(private readonly ?Profiler $profiler, private readonly string $projectDir)
    {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->addArgument('token', InputArgument::OPTIONAL, 'Token of the profile. By default, the last request that logged something')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'llm (compact, with classes), toon (only the values) or text', 'llm', LadybugDataCollector::FORMATS)
            ->addOption('url', null, InputOption::VALUE_REQUIRED, 'Only requests whose URL contains this text, such as /orders');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $errors = new SymfonyStyle($input, $output)->getErrorStyle();

        $format = $input->getOption('format');
        if (!is_string($format) || !in_array($format, LadybugDataCollector::FORMATS, true)) {
            $errors->error('Unknown format. Available formats: '.implode(', ', LadybugDataCollector::FORMATS));

            return self::INVALID;
        }

        if (null === $this->profiler) {
            $errors->error('The profiler is not enabled in this environment.');

            return self::FAILURE;
        }

        $token = $input->getArgument('token');
        $url = $input->getOption('url');
        $profile = is_string($token)
            ? $this->profiler->loadProfile($token)
            : $this->latest($this->profiler, is_string($url) ? $url : null);
        $logs = $this->logs($profile);
        if (null === $profile || [] === $logs) {
            $errors->error(is_string($token)
                ? 'This profile does not exist, or did not log variables.'
                : 'No request has logged variables. Call ladybug_log($variable) and repeat the request.');

            return self::FAILURE;
        }

        // The values are not styles of the console, such as <error>
        $output->writeln(implode(' ', [
            $profile->getMethod(),
            $profile->getUrl(),
            date('Y-m-d H:i:s', $profile->getTime()),
            $profile->getToken(),
        ]), OutputInterface::OUTPUT_RAW);
        foreach ($logs as $log) {
            $location = str_replace($this->projectDir.DIRECTORY_SEPARATOR, '', $log['location'] ?? '');
            $output->writeln("\n".$location."\n".rtrim($log['formats'][$format] ?? ''), OutputInterface::OUTPUT_RAW);
        }

        return self::SUCCESS;
    }

    private function latest(Profiler $profiler, ?string $url): ?Profile
    {
        foreach ($profiler->find(null, $url, self::MAX_REQUESTS, null, null, null) as $found) {
            $token = is_array($found) ? $found['token'] ?? null : null;
            $profile = is_string($token) ? $profiler->loadProfile($token) : null;
            if ([] !== $this->logs($profile)) {
                return $profile;
            }
        }

        return null;
    }

    /**
     * @return list<array{location: string|null, formats: array<string, string>}>
     */
    private function logs(?Profile $profile): array
    {
        $collector = true === $profile?->hasCollector('ladybug') ? $profile->getCollector('ladybug') : null;

        return $collector instanceof LadybugDataCollector ? $collector->getLogs() : [];
    }
}
