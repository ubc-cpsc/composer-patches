<?php

declare(strict_types=1);

namespace cweagans\Composer\Command;

use Composer\DependencyResolver\Operation\UninstallOperation;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class RepatchCommand extends PatchesCommandBase
{
    protected function configure(): void
    {
        $this->setName('patches-repatch');
        $this->setDescription('Delete, re-download, and re-patch each dependency with any patches defined.');
        $this->setAliases(['prp']);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $plugin = $this->getPatchesPluginInstance();
        if (is_null($plugin)) {
            return 1;
        }

        $plugin->loadLockedPatches();
        $patchCollection = $plugin->getPatchCollection();
        if (is_null($patchCollection)) {
            return 1;
        }

        $localRepository = $this->requireComposer()
            ->getRepositoryManager()
            ->getLocalRepository();

        $statePackages = $plugin->getPatchedPackagesState()->all();
        $patched_packages = array_unique(array_merge($patchCollection->getPatchedPackages(), $statePackages));
        $packages = array_values(array_filter($localRepository->getPackages(), function ($val) use ($patched_packages) {
            return in_array($val->getName(), $patched_packages, true);
        }));

        $packageNames = array_map(static fn($package) => $package->getName(), $packages);
        $stalePackages = array_diff($statePackages, $packageNames);
        foreach ($stalePackages as $packageName) {
            $plugin->getPatchedPackagesState()->remove($packageName);
        }

        // Remove patched packages so that we can re-install/re-patch.
        $promises = [];
        foreach ($packages as $package) {
            $uninstallOperation = new UninstallOperation($package);
            $promises[] = $this->requireComposer()
                ->getInstallationManager()
                ->uninstall($localRepository, $uninstallOperation);
        }
        // Wait for uninstalls to finish.
        $promises = array_filter($promises);
        if (!empty($promises)) {
            $this->requireComposer()->getLoop()->wait($promises);
        }
        foreach ($packages as $package) {
            $plugin->getPatchedPackagesState()->remove($package->getName());
        }

        $input = new ArrayInput(['command' => 'install']);
        $application = $this->getApplication();
        $application->setAutoExit(false);
        $application->run($input, $output);

        return 0;
    }
}
