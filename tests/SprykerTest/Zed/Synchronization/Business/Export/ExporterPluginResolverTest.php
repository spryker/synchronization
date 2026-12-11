<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Synchronization\Business\Export;

use Codeception\Test\Unit;
use Spryker\Zed\Synchronization\Business\Export\ExporterPluginResolver;
use Spryker\Zed\Synchronization\Business\Export\QueryContainerExporter;
use Spryker\Zed\Synchronization\Business\Export\RepositoryExporter;
use Spryker\Zed\SynchronizationExtension\Dependency\Plugin\SynchronizationDataPluginInterface;
use Spryker\Zed\SynchronizationExtension\Dependency\Plugin\SynchronizationDataQueryContainerPluginInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Synchronization
 * @group Business
 * @group Export
 * @group ExporterPluginResolverTest
 * Add your own group annotations below this line
 */
class ExporterPluginResolverTest extends Unit
{
    protected const string RESOURCE_PRODUCT = 'product_abstract';

    protected const string RESOURCE_CATEGORY = 'category';

    protected const string QUEUE_PRODUCT_STORAGE = 'sync.storage.product';

    protected const string QUEUE_PRODUCT_SEARCH = 'sync.search.product';

    protected const string QUEUE_CATEGORY_SEARCH = 'sync.search.category';

    /**
     * @dataProvider targetDataProvider
     *
     * @param array<string> $resources
     * @param array<string> $expectedQueueNames
     */
    public function testExportsOnlyPluginsMatchingTargetAndResources(?string $target, array $resources, array $expectedQueueNames): void
    {
        // Arrange
        $plugins = [
            $this->createPluginStub(static::RESOURCE_PRODUCT, static::QUEUE_PRODUCT_STORAGE),
            $this->createPluginStub(static::RESOURCE_PRODUCT, static::QUEUE_PRODUCT_SEARCH),
            $this->createPluginStub(static::RESOURCE_CATEGORY, static::QUEUE_CATEGORY_SEARCH),
        ];
        $exportedQueueNames = [];
        $queryContainerExporterMock = $this->createMock(QueryContainerExporter::class);
        $queryContainerExporterMock->method('exportSynchronizedData')->willReturnCallback(
            function (array $exportedPlugins) use (&$exportedQueueNames): void {
                $exportedQueueNames = array_map(fn (SynchronizationDataPluginInterface $plugin): string => $plugin->getQueueName(), $exportedPlugins);
            },
        );
        $exporterPluginResolver = new ExporterPluginResolver($plugins, $queryContainerExporterMock, $this->createMock(RepositoryExporter::class));

        // Act
        $exporterPluginResolver->executeResolvedPluginsBySourcesWithIds($resources, [], $target);

        // Assert
        $this->assertEqualsCanonicalizing($expectedQueueNames, $exportedQueueNames);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public static function targetDataProvider(): array
    {
        return [
            'no target exports every target' => [null, [], [static::QUEUE_PRODUCT_STORAGE, static::QUEUE_PRODUCT_SEARCH, static::QUEUE_CATEGORY_SEARCH]],
            'storage target' => [ExporterPluginResolver::TARGET_STORAGE, [], [static::QUEUE_PRODUCT_STORAGE]],
            'search target' => [ExporterPluginResolver::TARGET_SEARCH, [], [static::QUEUE_PRODUCT_SEARCH, static::QUEUE_CATEGORY_SEARCH]],
            'search target and resource' => [ExporterPluginResolver::TARGET_SEARCH, [static::RESOURCE_PRODUCT], [static::QUEUE_PRODUCT_SEARCH]],
            'storage target and resource without storage plugin' => [ExporterPluginResolver::TARGET_STORAGE, [static::RESOURCE_CATEGORY], []],
        ];
    }

    protected function createPluginStub(string $resourceName, string $queueName): SynchronizationDataQueryContainerPluginInterface
    {
        $pluginStub = $this->createStub(SynchronizationDataQueryContainerPluginInterface::class);
        $pluginStub->method('getResourceName')->willReturn($resourceName);
        $pluginStub->method('getQueueName')->willReturn($queueName);

        return $pluginStub;
    }
}
