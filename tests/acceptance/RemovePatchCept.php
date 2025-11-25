<?php

/**
 * @var \Codeception\Scenario $scenario
 */

use cweagans\Composer\Tests\AcceptanceTester;

$I = new AcceptanceTester($scenario);
$I->wantTo('remove a patch without manually deleting dependencies');

$I->amInPath(codecept_data_dir('fixtures/commands'));
$originalComposer = file_get_contents('composer.json');

try {
    $I->runComposerCommand('install', ['-vvv']);
    $I->canSeeFileFound('./vendor/cweagans/composer-patches-testrepo/src/OneMoreTest.php');

    $updated = json_decode($originalComposer, true);
    unset($updated['extra']['patches']);
    file_put_contents(
        'composer.json',
        json_encode($updated, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL
    );

    $I->runShellCommand('composer patches-relock');
    $I->runShellCommand('composer patches-repatch 2>&1');
    $I->canSeeInShellOutput('Removing cweagans/composer-patches-testrepo');
    $I->cantSeeFileFound('./vendor/cweagans/composer-patches-testrepo/src/OneMoreTest.php');
} finally {
    file_put_contents('composer.json', $originalComposer);
}
