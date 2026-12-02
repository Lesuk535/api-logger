<?php

declare(strict_types=1);

namespace ApiLogger\Core;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class ApiLoggerCoreBundle extends AbstractBundle implements CompilerPassInterface
{
    protected string $extensionAlias = 'api_logger';

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass($this, PassConfig::TYPE_BEFORE_OPTIMIZATION, 1);
    }

    public function process(ContainerBuilder $container): void
    {
        foreach ($container->getDefinitions() as $definition) {
            $class = $definition->getClass() ?? '';

            if ($definition->hasTag('monolog.logger')
                || 1 !== preg_match('/^ApiLogger\\\\Core\\\\(\w+)\\\\/', $class, $match)) {
                continue;
            }

            $channel = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $match[1]));
            $definition->addTag('monolog.logger', ['channel' => $channel]);
        }
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $configurator->import(__DIR__.'/../config/services.yaml');
    }

    public function prependExtension(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $configurator->import(__DIR__.'/*/Infrastructure/Symfony/packages/*.{php,yaml}');

        $configurator->extension('api_platform', [
            'mapping' => ['paths' => glob(__DIR__.'/*/Presentation/Api/Resource', \GLOB_ONLYDIR) ?: []],
        ]);

        $configurator->extension('doctrine', [
            'orm' => [
                'mappings' => [
                    'ApiLoggerAuth' => [
                        'type' => 'attribute',
                        'is_bundle' => false,
                        'dir' => __DIR__.'/Auth/Domain/Entity',
                        'prefix' => 'ApiLogger\Core\Auth\Domain\Entity',
                        'alias' => 'Auth',
                    ],
                ],
            ],
        ]);

        $configurator->extension('doctrine_migrations', [
            'migrations_paths' => [
                'ApiLogger\Core\Auth\Infrastructure\Persistence\Migrations' => __DIR__.'/Auth/Infrastructure/Persistence/Migrations',
            ],
        ]);
    }
}
