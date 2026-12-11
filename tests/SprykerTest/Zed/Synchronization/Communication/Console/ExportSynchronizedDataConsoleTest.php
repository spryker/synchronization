<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Synchronization\Communication\Console;

use Codeception\Test\Unit;
use Spryker\Zed\Synchronization\Business\Export\ExporterPluginResolver;
use Spryker\Zed\Synchronization\Business\SynchronizationFacade;
use Spryker\Zed\Synchronization\Communication\Console\ExportSynchronizedDataConsole;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Synchronization
 * @group Communication
 * @group Console
 * @group ExportSynchronizedDataConsoleTest
 * Add your own group annotations below this line
 */
class ExportSynchronizedDataConsoleTest extends Unit
{
    public function testPassesTargetToFacade(): void
    {
        // Arrange
        $facadeMock = $this->createMock(SynchronizationFacade::class);
        $facadeMock->expects($this->once())
            ->method('executeResolvedPluginsBySourcesWithIds')
            ->with(['product_abstract'], [1, 2], ExporterPluginResolver::TARGET_SEARCH);
        $commandTester = $this->createCommandTester($facadeMock);

        // Act
        $commandTester->execute([
            ExportSynchronizedDataConsole::RESOURCE => 'product_abstract',
            ExportSynchronizedDataConsole::OPTION_IDS => '1,2',
            '--' . ExportSynchronizedDataConsole::OPTION_TARGET => ExporterPluginResolver::TARGET_SEARCH,
        ]);

        // Assert
        $this->assertSame(ExportSynchronizedDataConsole::CODE_SUCCESS, $commandTester->getStatusCode());
    }

    public function testReturnsErrorAndDoesNotExportWhenTargetIsUnknown(): void
    {
        // Arrange
        $facadeMock = $this->createMock(SynchronizationFacade::class);
        $facadeMock->expects($this->never())->method('executeResolvedPluginsBySourcesWithIds');
        $commandTester = $this->createCommandTester($facadeMock);

        // Act
        $commandTester->execute(['--' . ExportSynchronizedDataConsole::OPTION_TARGET => 'redis']);

        // Assert
        $this->assertSame(ExportSynchronizedDataConsole::CODE_ERROR, $commandTester->getStatusCode());
        $this->assertStringContainsString('Unknown target "redis"', $commandTester->getDisplay());
    }

    protected function createCommandTester(SynchronizationFacade $facade): CommandTester
    {
        $facade->method('getAvailableResourceNames')->willReturn([]);
        $console = new ExportSynchronizedDataConsole();
        $console->setFacade($facade);

        return new CommandTester($console);
    }
}
