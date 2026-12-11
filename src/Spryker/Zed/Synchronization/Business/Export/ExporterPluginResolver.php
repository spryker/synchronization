<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Synchronization\Business\Export;

use Spryker\Zed\SynchronizationExtension\Dependency\Plugin\SynchronizationDataBulkRepositoryPluginInterface;
use Spryker\Zed\SynchronizationExtension\Dependency\Plugin\SynchronizationDataPluginInterface;
use Spryker\Zed\SynchronizationExtension\Dependency\Plugin\SynchronizationDataQueryContainerPluginInterface;
use Spryker\Zed\SynchronizationExtension\Dependency\Plugin\SynchronizationDataRepositoryPluginInterface;

class ExporterPluginResolver implements ExporterPluginResolverInterface
{
    public const string REPOSITORY_SYNCHRONIZATION_PLUGINS = 'repository';

    public const string QUERY_CONTAINER_SYNCHRONIZATION_PLUGINS = 'query_container';

    public const string TARGET_STORAGE = 'storage';

    public const string TARGET_SEARCH = 'search';

    /**
     * @var list<string>
     */
    public const array SUPPORTED_TARGETS = [
        self::TARGET_STORAGE,
        self::TARGET_SEARCH,
    ];

    protected const string QUEUE_NAME_PREFIX_PATTERN = 'sync.%s.';

    /**
     * @param array<\Spryker\Zed\SynchronizationExtension\Dependency\Plugin\SynchronizationDataPluginInterface> $synchronizationDataPlugins
     */
    public function __construct(
        protected array $synchronizationDataPlugins,
        protected QueryContainerExporter $queryContainerExporter,
        protected RepositoryExporter $repositoryExporter
    ) {
    }

    /**
     * @deprecated Use {@link \Spryker\Zed\Synchronization\Business\Export\ExporterPluginResolver::executeResolvedPluginsBySourcesWithIds()} instead.
     *
     * @param array<string> $resources
     *
     * @return void
     */
    public function executeResolvedPluginsBySources(array $resources): void
    {
        $pluginsPerExporter = $this->getResolvedPluginsByResources($resources);
        $this->queryContainerExporter->exportSynchronizedData($pluginsPerExporter[static::QUERY_CONTAINER_SYNCHRONIZATION_PLUGINS]);
        $this->repositoryExporter->exportSynchronizedData($pluginsPerExporter[static::REPOSITORY_SYNCHRONIZATION_PLUGINS]);
    }

    /**
     * @param array<string> $resources
     * @param array<int> $ids
     *
     * @return void
     */
    public function executeResolvedPluginsBySourcesWithIds(array $resources, array $ids, ?string $target = null): void
    {
        $pluginsPerExporter = $this->getResolvedPluginsByResources($resources, $target);
        $this->queryContainerExporter->exportSynchronizedData($pluginsPerExporter[static::QUERY_CONTAINER_SYNCHRONIZATION_PLUGINS], $ids);
        $this->repositoryExporter->exportSynchronizedData($pluginsPerExporter[static::REPOSITORY_SYNCHRONIZATION_PLUGINS], $ids);
    }

    /**
     * @return array<string>
     */
    public function getAvailableResourceNames(): array
    {
        $resourceNames = [];
        foreach ($this->synchronizationDataPlugins as $plugin) {
            $resourceNames[] = $plugin->getResourceName();
        }

        sort($resourceNames);

        return array_unique($resourceNames);
    }

    /**
     * @param array<string> $resources
     *
     * @return array<string, array<mixed>>
     */
    protected function getResolvedPluginsByResources(array $resources, ?string $target = null): array
    {
        $mappedPluginsByResourceName = $this->mapPluginsByResourceAndQueueName($this->filterPluginsByTarget($this->synchronizationDataPlugins, $target));
        $effectivePluginsByResource = $this->filterEffectivePlugins($resources, $mappedPluginsByResourceName);
        $pluginsPerExporter = [
            static::REPOSITORY_SYNCHRONIZATION_PLUGINS => [],
            static::QUERY_CONTAINER_SYNCHRONIZATION_PLUGINS => [],
        ];

        foreach ($effectivePluginsByResource as $effectivePlugins) {
            $pluginsPerExporter = $this->extractEffectivePlugins($effectivePlugins, $pluginsPerExporter);
        }

        return $pluginsPerExporter;
    }

    /**
     * @param array<\Spryker\Zed\SynchronizationExtension\Dependency\Plugin\SynchronizationDataPluginInterface> $synchronizationDataPlugins
     *
     * @return array<\Spryker\Zed\SynchronizationExtension\Dependency\Plugin\SynchronizationDataPluginInterface>
     */
    protected function filterPluginsByTarget(array $synchronizationDataPlugins, ?string $target): array
    {
        if ($target === null) {
            return $synchronizationDataPlugins;
        }

        $queueNamePrefix = sprintf(static::QUEUE_NAME_PREFIX_PATTERN, $target);

        return array_filter(
            $synchronizationDataPlugins,
            fn (SynchronizationDataPluginInterface $plugin): bool => str_starts_with($plugin->getQueueName(), $queueNamePrefix),
        );
    }

    /**
     * @param array<string> $resources
     * @param array<array<\Spryker\Zed\SynchronizationExtension\Dependency\Plugin\SynchronizationDataPluginInterface>> $synchronizationDataPlugins
     *
     * @return array<array<\Spryker\Zed\SynchronizationExtension\Dependency\Plugin\SynchronizationDataPluginInterface>>
     */
    protected function filterEffectivePlugins(array $resources, array $synchronizationDataPlugins): array
    {
        if ($resources === []) {
            return $synchronizationDataPlugins;
        }

        $effectivePlugins = [];
        foreach ($resources as $resource) {
            if (isset($synchronizationDataPlugins[$resource])) {
                $effectivePlugins[$resource] = $synchronizationDataPlugins[$resource];
            }
        }

        return $effectivePlugins;
    }

    /**
     * @param array<\Spryker\Zed\SynchronizationExtension\Dependency\Plugin\SynchronizationDataPluginInterface> $synchronizationDataPlugins
     *
     * @return array<array<\Spryker\Zed\SynchronizationExtension\Dependency\Plugin\SynchronizationDataPluginInterface>>
     */
    protected function mapPluginsByResourceAndQueueName(array $synchronizationDataPlugins): array
    {
        $mappedDataPlugins = [];
        foreach ($synchronizationDataPlugins as $plugin) {
            $mappedDataPlugins[$plugin->getResourceName()][$plugin->getQueueName()] = $plugin;
        }

        return $mappedDataPlugins;
    }

    /**
     * @param array<\Spryker\Zed\SynchronizationExtension\Dependency\Plugin\SynchronizationDataPluginInterface|\Spryker\Zed\SynchronizationExtension\Dependency\Plugin\SynchronizationDataBulkRepositoryPluginInterface> $effectivePlugins
     * @param array<string, array<mixed>> $pluginsPerExporter
     *
     * @return array<string, array<mixed>>
     */
    protected function extractEffectivePlugins(array $effectivePlugins, array $pluginsPerExporter): array
    {
        foreach ($effectivePlugins as $effectivePlugin) {
            if ($effectivePlugin instanceof SynchronizationDataRepositoryPluginInterface || $effectivePlugin instanceof SynchronizationDataBulkRepositoryPluginInterface) {
                $pluginsPerExporter[static::REPOSITORY_SYNCHRONIZATION_PLUGINS][] = $effectivePlugin;
            }

            if ($effectivePlugin instanceof SynchronizationDataQueryContainerPluginInterface) {
                $pluginsPerExporter[static::QUERY_CONTAINER_SYNCHRONIZATION_PLUGINS][] = $effectivePlugin;
            }
        }

        return $pluginsPerExporter;
    }
}
