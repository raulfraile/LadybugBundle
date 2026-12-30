<?php

declare(strict_types=1);

namespace RaulFraile\Bundle\LadybugBundle\Tests\App;

use RaulFraile\Bundle\LadybugBundle\DataCollector\LadybugDataCollector;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;
use Twig\Extension\StringLoaderExtension;

final class TestController
{
    public const string HOSTILE = '<script>alert(1)</script>';

    #[Route('/log')]
    public function log(LadybugDataCollector $ladybug, Request $request): Response
    {
        $ladybug->log(['name' => 'Raul'], self::HOSTILE);
        $ladybug->log($request);

        return new Response('<html><body>Hello</body></html>');
    }

    #[Route('/log-helper')]
    public function logHelper(): Response
    {
        ladybug_log(self::HOSTILE, 5);

        return new Response('<html><body>Hello</body></html>');
    }

    #[Route('/log-twig')]
    public function logTwig(Environment $twig): Response
    {
        return new Response($twig->render('log.html.twig', ['value' => self::HOSTILE]));
    }

    #[Route('/limits')]
    public function limits(LadybugDataCollector $ladybug, Environment $twig): Response
    {
        $value = ['password' => 'hunter2', 'text' => 'abcdefghij', 'last' => 'zzz'];
        $ladybug->log($value);

        return new Response($twig->render('test.html.twig', ['value' => $value]));
    }

    #[Route('/date')]
    public function date(LadybugDataCollector $ladybug, Environment $twig): Response
    {
        $value = new \DateTimeImmutable('2026-01-02');
        $ladybug->log($value);

        return new Response($twig->render('test.html.twig', ['value' => $value]));
    }

    #[Route('/log-exception')]
    public function logException(): Response
    {
        ladybug_log('before');

        throw new \RuntimeException('Failed');
    }

    #[Route('/helper')]
    public function helper(): Response
    {
        ob_start();
        ld([1, 2]);

        return new Response('<html><body>'.ob_get_clean().'</body></html>');
    }

    #[Route('/twig')]
    public function twig(Environment $twig): Response
    {
        return new Response($twig->render('test.html.twig', ['value' => self::HOSTILE]));
    }

    #[Route('/nested')]
    public function nested(Environment $twig): Response
    {
        $twig->addExtension(new StringLoaderExtension());

        return new Response($twig->render('nested.html.twig', ['value' => 1]));
    }

    #[Route('/inspector')]
    public function inspector(LadybugDataCollector $ladybug, Environment $twig): Response
    {
        $ladybug->log(new Money(1250));
        ob_start();
        ld(new Money(1250));

        return new Response($twig->render('test.html.twig', ['value' => new Money(1250)]).ob_get_clean());
    }

    #[Route('/nothing')]
    public function nothing(): Response
    {
        return new Response('<html><body>Hello</body></html>');
    }
}
