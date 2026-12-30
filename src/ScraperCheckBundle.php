<?php

declare(strict_types=1);

namespace ScraperCheck\Symfony;

use ScraperCheck\ScraperCheck;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * config/packages/scraper_check.yaml holds the settings of scraper-check, by their own names. The ones that are functions, and
 * store and log, are the names of services.
 */
final class ScraperCheckBundle extends AbstractBundle
{
    private const SERVICES = ['store', 'signed_in', 'on_asked', 'on_passed', 'template', 'log'];

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()->useAttributeAsKey('name', false)->normalizeKeys(false)->variablePrototype()->end();
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        foreach (array_intersect(self::SERVICES, array_keys($config)) as $name) {
            $config[$name] = is_string($config[$name]) ? service(ltrim($config[$name], '@')) : $config[$name];
        }
        $config += [
            'lists_file' => '%kernel.project_dir%/var/scraper-check/addresses.bin',
            'signed_in' => service('scraper_check.signed_in'),
            'log' => service('logger')->nullOnInvalid(),
        ];
        $services = $container->services();
        $services->set('scraper_check.signed_in', SignedIn::class)->args([service('security.token_storage')->nullOnInvalid()]);
        $services->set(ScraperCheck::class)->args([$config])->public();
        $services->set('scraper_check.listener', Listener::class)->args([service(ScraperCheck::class)])->tag('kernel.event_subscriber');
        $services->set('scraper_check.command', Command::class)->args([service(ScraperCheck::class)])->tag('console.command');
    }
}
