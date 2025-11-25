<?php

namespace cweagans\Composer;

use Composer\Json\JsonFile;
use RuntimeException;

/**
 * Persistently tracks which packages have patches applied in the current vendor directory.
 */
class PatchedPackagesState
{
    protected JsonFile $stateFile;

    /**
     * @var string[]
     */
    protected array $packages = [];

    public function __construct(string $path)
    {
        $this->stateFile = new JsonFile($path);
        $this->packages = $this->loadPackages();
    }

    /**
     * Add a package to the state file.
     */
    public function add(string $package): void
    {
        if (in_array($package, $this->packages, true)) {
            return;
        }

        $this->packages[] = $package;
        $this->persist();
    }

    /**
     * Remove a package from the state file.
     */
    public function remove(string $package): void
    {
        $initialCount = count($this->packages);
        $this->packages = array_values(array_filter(
            $this->packages,
            static fn(string $entry): bool => $entry !== $package
        ));

        if ($initialCount !== count($this->packages)) {
            $this->persist();
        }
    }

    /**
     * Retrieve the list of tracked packages.
     *
     * @return string[]
     */
    public function all(): array
    {
        return $this->packages;
    }

    protected function loadPackages(): array
    {
        if (!$this->stateFile->exists()) {
            return [];
        }

        $contents = $this->stateFile->read();
        if (!isset($contents['packages']) || !is_array($contents['packages'])) {
            throw new RuntimeException('The composer-patches state file is corrupted.');
        }

        $packages = array_filter($contents['packages'], static fn($value): bool => is_string($value));

        return array_values(array_unique($packages));
    }

    protected function persist(): void
    {
        $dir = dirname($this->stateFile->getPath());
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new RuntimeException(sprintf('Unable to create directory for %s', $this->stateFile->getPath()));
        }

        $this->stateFile->write([
            'packages' => array_values($this->packages),
        ]);
    }
}
