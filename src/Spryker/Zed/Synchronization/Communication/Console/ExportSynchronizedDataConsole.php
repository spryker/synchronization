<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Synchronization\Communication\Console;

use Spryker\Zed\Kernel\Communication\Console\Console;
use Spryker\Zed\Synchronization\Business\Export\ExporterPluginResolver;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @method \Spryker\Zed\Synchronization\Business\SynchronizationFacadeInterface getFacade()
 * @method \Spryker\Zed\Synchronization\Communication\SynchronizationCommunicationFactory getFactory()
 */
class ExportSynchronizedDataConsole extends Console
{
    public const string COMMAND_NAME = 'sync:data';

    public const string DESCRIPTION = 'Exports synchronized data into queues';

    public const string RESOURCE = 'resource';

    public const string OPTION_IDS = 'ids';

    public const string OPTION_TARGET = 'target';

    public const string OPTION_TARGET_SHORTCUT = 't';

    protected function configure(): void
    {
        $this->addArgument(static::RESOURCE, InputArgument::OPTIONAL, 'Defines which resource(s) should be exported, if there is more than one, use comma to separate them.
        If not, full export will be executed.');
        $this->addArgument(static::OPTION_IDS, InputArgument::OPTIONAL, 'Defines ids for entities which should be exported, if there is more than one, use comma to separate them.
        If not, full export will be executed.');

        $this->addOption(
            static::OPTION_TARGET,
            static::OPTION_TARGET_SHORTCUT,
            InputOption::VALUE_REQUIRED,
            sprintf('Limits the export to one target: %s. If not, all targets will be exported.', implode(' or ', ExporterPluginResolver::SUPPORTED_TARGETS)),
        );

        $this->setName(static::COMMAND_NAME)
            ->setDescription(static::DESCRIPTION)
            ->addUsage($this->getResourcesUsageText());
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $resources = [];
        $ids = [];

        if ($input->getArgument(static::RESOURCE)) {
            $resources = explode(',', (string)$input->getArgument(static::RESOURCE));
        }

        if ($input->getArgument(static::OPTION_IDS)) {
            $ids = array_map(
                fn (string $id): int => (int)$id,
                explode(',', (string)$input->getArgument(static::OPTION_IDS)),
            );
        }

        $target = $input->getOption(static::OPTION_TARGET);

        if ($target !== null && !in_array($target, ExporterPluginResolver::SUPPORTED_TARGETS, true)) {
            $output->writeln(sprintf(
                '<error>Unknown target "%s". Supported targets: %s.</error>',
                $target,
                implode(', ', ExporterPluginResolver::SUPPORTED_TARGETS),
            ));

            return static::CODE_ERROR;
        }

        $this->getFacade()->executeResolvedPluginsBySourcesWithIds($resources, $ids, $target);

        return static::CODE_SUCCESS;
    }

    protected function getResourcesUsageText(): string
    {
        $availableResourceNames = $this->getFacade()->getAvailableResourceNames();

        return sprintf(
            "[\n\t%s\n]",
            implode(",\n\t", $availableResourceNames),
        );
    }
}
