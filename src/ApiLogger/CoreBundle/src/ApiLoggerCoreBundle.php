<?php

declare(strict_types=1);

namespace ApiLogger\Core;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * Composition root of the core package.
 *
 * Unlike the modules under src/Modules, a bundle carries its own wiring: nothing in the
 * host application globs for it. Everything this package needs from the container is
 * declared here, so `composer require` + one line in bundles.php is the whole install.
 */
final class ApiLoggerCoreBundle extends AbstractBundle
{
    /** Config key under which an application configures this bundle (config/packages/api_logger.yaml). */
    protected string $extensionAlias = 'api_logger';

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $configurator->import(__DIR__.'/../config/services.yaml');
    }

    /**
     * Defaults this package needs from *other* bundles. The application's config/packages
     * stays untouched: a module owns its schema, so it registers its own ORM mapping and
     * migration path here. Messenger routing and the Elasticsearch client will land here too.
     *
     * Everything set here is *prepended*, so the application can still override it.
     */
    public function prependExtension(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        // A module configures the third-party bundles it needs in its own packages/ directory,
        // exactly like an application does in config/packages. The glob picks up new modules.
        $configurator->import(__DIR__.'/*/Infrastructure/Symfony/packages/*.{php,yaml}');

        $configurator->extension('doctrine', [
            'orm' => [
                'mappings' => [
                    'ApiLoggerExample' => [
                        'type' => 'attribute',
                        'is_bundle' => false,
                        'dir' => __DIR__.'/Example/Domain/Entity',
                        'prefix' => 'ApiLogger\Core\Example\Domain\Entity',
                        'alias' => 'Example',
                    ],
                ],
            ],
        ]);

        $configurator->extension('doctrine_migrations', [
            'migrations_paths' => [
                'ApiLogger\Core\Example\Infrastructure\Persistence\Migrations' => __DIR__.'/Example/Infrastructure/Persistence/Migrations',
            ],
        ]);
    }
}
