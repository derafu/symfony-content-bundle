<?php

declare(strict_types=1);

namespace Derafu\TestsContentBundle\Fixture;

use Composer\InstalledVersions;
use Derafu\ContentBundle\DerafuContentBundle;
use Derafu\TranslationBundle\DerafuTranslationBundle;
use Derafu\TwigComponentsBundle\DerafuTwigComponentsBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\HttpKernel\Bundle\BundleInterface;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\UX\TwigComponent\TwigComponentBundle;

final class Kernel extends BaseKernel
{
    /** @param array<string, mixed> $options */
    public function __construct(
        private readonly string $project,
        private readonly array $options = [],
        bool $debug = true,
        private readonly bool $applicationRenderer = false,
        private readonly bool $assetMapper = false,
    ) {
        parent::__construct('test', $debug);
    }

    /**
     * {@inheritDoc}
     *
     * @return iterable<BundleInterface>
     */
    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new TwigComponentBundle();
        yield new DerafuTranslationBundle();
        yield new DerafuTwigComponentsBundle();
        yield new DerafuContentBundle();
    }

    /**
     * {@inheritDoc}
     */
    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(function (ContainerBuilder $container): void {
            $container->loadFromExtension('framework', [
                'secret' => 'content-test',
                'test' => true,
                'router' => ['resource' => $this->project . '/routes.yaml', 'utf8' => true],
                'translator' => ['fallbacks' => ['en']],
                'default_locale' => 'en',
                'http_method_override' => false,
                'handle_all_throwables' => true,
                'php_errors' => ['log' => false],
                'assets' => $this->assetMapper,
                'asset_mapper' => $this->assetMapper ? [
                    'paths' => [$this->project . '/assets' => ''],
                    'importmap_polyfill' => false,
                ] : false,
            ]);
            $container->loadFromExtension('twig', ['default_path' => $this->project . '/templates', 'strict_variables' => true]);
            $container->loadFromExtension('derafu_content', $this->options);
            $services = new YamlFileLoader($container, new FileLocator(dirname(__DIR__, 2) . '/fixtures/config'));
            $services->load('test-services.yaml');
            if ($this->assetMapper) {
                // TwigBundle omits optional integrations installed only for development.
                // Load its native importmap wiring for this AssetMapper-enabled test app.
                (new PhpFileLoader($container, new FileLocator()))->load(
                    InstalledVersions::getInstallPath('symfony/twig-bundle') . '/Resources/config/importmap.php'
                );
                $container->setAlias('test.asset_mapper', 'asset_mapper')->setPublic(true);
            }
            if ($this->applicationRenderer) {
                $services->load('application-renderer-services.yaml');
            }
        });
    }

    /**
     * {@inheritDoc}
     */
    public function getProjectDir(): string
    {
        return $this->project;
    }

    /**
     * {@inheritDoc}
     */
    public function getCacheDir(): string
    {
        return $this->project . '/var/cache';
    }

    /**
     * {@inheritDoc}
     */
    public function getLogDir(): string
    {
        return $this->project . '/var/log';
    }
}
