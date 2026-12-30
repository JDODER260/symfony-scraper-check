<?php

declare(strict_types=1);

namespace ScraperCheck\Symfony\Tests;

use ScraperCheck\ScraperCheck;
use ScraperCheck\Symfony\ScraperCheckBundle;
use ScraperCheck\Testing;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class Site extends Kernel
{
    use MicroKernelTrait;

    public function __construct(private readonly string $folder, private readonly array $settings = [])
    {
        parent::__construct('test' . substr(md5(serialize($settings)), 0, 8), true);
    }

    public function registerBundles(): iterable
    {
        return [new FrameworkBundle(), new SecurityBundle(), new ScraperCheckBundle()];
    }

    public function getProjectDir(): string
    {
        return $this->folder;
    }

    public function getCacheDir(): string
    {
        return "$this->folder/cache/$this->environment";
    }

    public function getLogDir(): string
    {
        return $this->folder;
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['secret' => 'x', 'test' => true, 'http_method_override' => false, 'handle_all_throwables' => true, 'php_errors' => ['log' => false]]);
        $container->extension('security', [
            'providers' => ['all' => ['memory' => ['users' => ['me' => ['password' => 'pw', 'roles' => ['ROLE_USER']]]]]],
            'password_hashers' => ['Symfony\Component\Security\Core\User\InMemoryUser' => 'plaintext'],
            'firewalls' => ['main' => ['http_basic' => true, 'stateless' => true]],
        ]);
        $container->extension('scraper_check', [...array_diff_key(Testing::settings(), ['store' => 1]), 'store' => '@counts', ...$this->settings]);
        $services = $container->services();
        $services->set('counts', \ScraperCheck\FileStore::class)->args(["$this->folder/counts"]);
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('item', '/item/{n}')->controller([$this, 'page']);
        $routes->add('feed', '/feed')->controller([$this, 'page'])->defaults(['_scraper_check' => false]);
    }

    public function page(): Response
    {
        return new Response('the page');
    }

    protected function initializeContainer(): void
    {
        parent::initializeContainer();
        $this->container->get(ScraperCheck::class);       // a mistake in the settings shows at once
        $this->container->get('event_dispatcher')->addListener('kernel.response', static function (ResponseEvent $event): void {
            $event->getResponse()->headers->set('Content-Security-Policy', "default-src 'self'");
        }, -10);
    }
}
