<?php

namespace cweagans\Composer\Tests\Unit;

use Codeception\Test\Unit;
use cweagans\Composer\PatchedPackagesState;
use RuntimeException;

class PatchedPackagesStateTest extends Unit
{
    public function testStatePersistsPackages(): void
    {
        $path = codecept_output_dir('patched-packages-state.json');
        @unlink($path);

        $state = new PatchedPackagesState($path);
        $this->assertSame([], $state->all());

        $state->add('vendor/package-a');
        $state->add('vendor/package-b');
        $state->add('vendor/package-a');

        $this->assertSame(
            ['vendor/package-a', 'vendor/package-b'],
            $state->all()
        );

        $state->remove('vendor/package-a');
        $this->assertSame(['vendor/package-b'], $state->all());

        $newState = new PatchedPackagesState($path);
        $this->assertSame(['vendor/package-b'], $newState->all());

        @unlink($path);
    }

    public function testInvalidStateThrows(): void
    {
        $path = codecept_output_dir('patched-packages-state-invalid.json');
        file_put_contents($path, json_encode(['packages' => 'oops']));

        $this->expectException(RuntimeException::class);
        try {
            new PatchedPackagesState($path);
        } finally {
            @unlink($path);
        }
    }
}
