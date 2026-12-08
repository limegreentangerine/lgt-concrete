<?php

namespace Deployer;

use Deployer\Exception\Exception;
use Deployer\Exception\GracefulShutdownException;

import('recipe/composer.php');

/** GET CONFIG FILE */
$config = json_decode(file_get_contents('./deployment_config.json'));

/** SET CONFIG OPTIONS */
set('keep_releases', $config->keepReleases ?? 2);
set('application', $config->applicationName);
set('repository', $config->repository);
set('ssh_multiplexing', $config->sshMultiplexing ?? false);

/** CLEANUP SETTINGS */
set('dirs_to_clean', [
    '.github',
    '.vscode',
    '.claude',
    '.codegraph',
    'bin',
    'node_modules',
    'tests',
    'tools',
]);
set('files_to_clean', [
    'public/mix-manifest.json',
    '.env.dist',
    '.env.staging',
    '.gitignore',
    '.php-cs-fixer.dist.php',
    '.prettierignore',
    '.prettierrc',
    'CLAUDE.md',
    'codegraph.json',
    'deploy.php',
    'host_inventory.yaml',
    'LICENSE.txt',
    'package.json',
    'package-lock.json',
    'phpstan-bootstrap.php',
    'phpstan-packages.php',
    'phpstan.neon',
    'phpunit.xml.dist',
    'README.md',
    'svelte-components.json',
    'svelte.config.js',
    'svelte.d.ts',
    'tsconfig.json',
    'webpack.mix.js',
]);

/** SET SHARED FILES */
add('shared_files', [
    '.env',
    'public/sitemap.xml',
]);
add('shared_dirs', [
    'public/application/config/generated_overrides',
    'public/application/files',
    'public/application/languages/site',
]);
add('writable_dirs', []);

/** HOSTS */
import('host_inventory.yaml');

/** CONFIG CHECKS */
task('config:confirm', function () {
    if (!askConfirmation('Are you sure you want to run on production environment?')) {
        throw new GracefulShutdownException('OK, quitting');
    }
})
->select('production')
->desc('Confirm action if running on production');

task('config:display', function () {
    $host = currentHost();
    $hostname = $host->get('hostname');
    $stage = $host->get('stage');
    $branch = $host->get('branch');
    $path = $host->get('deploy_path');
    $slackNotify = $host->get('slack_notify');
    $sshFile = $host->get('config_file');
    $composerPath = $host->get('composer_path');
    $npmPath = $host->get('npm_path');

    info('Checking configuration settings...');
    info('Application => ' . get('application'));
    info('Repository => ' . get('repository'));
    info('Hostname => ' . $hostname);
    info('Stage => ' . $stage);
    info('Branch => ' . $branch);
    info('Path => ' . $path);
    info('Slack Notify => ' . (($slackNotify) ? 'true' : 'false'));
    info('SSH Config => ' . $sshFile);
    info('Composer Path: ' . $composerPath);
    info('NPM Path: ' . $npmPath);
})
->desc('Display configuration file settings');

task('config:check', [
    'config:confirm',
    'config:display',
])
->desc('Chained config check tasks');

/** CHECKS */
task('config:check:composer', function () {
    $hasReleases = get('has_releases');
    $host = currentHost();
    set('bin/composer', $host->get('composer_path'));
    $composer = get('bin/composer');

    if ($hasReleases) {
        if (!test('[ -x ' . escapeshellarg($composer) . ' ] || command -v ' . escapeshellarg($composer) . ' >/dev/null 2>&1')) {
            throw new GracefulShutdownException("Composer not found at '$composer'.");
        }
    }
})->desc('Check if composer available');

task('config:check:npm', function () {
    $hasReleases = get('has_releases');
    $host = currentHost();
    set('bin/npm', $host->get('npm_path'));
    $npmPath = get('bin/npm');

    if ($hasReleases) {
        if (empty($npmPath) || !test('[ -x ' . escapeshellarg(rtrim($npmPath, '/') . '/npm') . ' ]')) {
            throw new GracefulShutdownException("npm not found in '$npmPath'.");
        }
    }
})->desc('Check if npm available');

task('check:remote', function () {
    $repository = get('repository');
    if (empty($repository)) {
        throw new Exception('You need to specify a repository.');
    }

    if (!test('[ -d {{current_path}} ]')) {
        info('No current deployment found. This appears to be a fresh deployment.');
        return;
    }

    if (!test('[ -f {{current_path}}/REVISION ]')) {
        throw new Exception('Cannot compare revisions: the current release has no REVISION file.');
    }

    // Determine the hash of the remote revision about to be deployed
    $targetRevision = input()->getOption('revision');

    if (!$targetRevision) {
        $ref = 'HEAD';
        $opt = '';

        if ($tag = input()->getOption('tag')) {
            $ref = 'refs/tags/' . $tag;
            $opt = '--tags';
        } elseif (($branch = input()->getOption('branch') ?: get('branch')) && $branch !== 'HEAD') {
            $ref = 'refs/heads/' . $branch;
            $opt = '--heads';
        }

        $patterns = quote($ref);
        if ($opt === '--tags') {
            $patterns .= ' ' . quote($ref . '^{}');
        }
        $remoteLs = run(sprintf('%s ls-remote %s %s %s', get('bin/git'), $opt, quote($repository), $patterns), env: [
            'GIT_TERMINAL_PROMPT' => '0',
            'GIT_SSH_COMMAND' => get('git_ssh_command'),
        ]);
        if (!$remoteLs) {
            throw new Exception("Could not resolve a revision from '$ref'.");
        }

        $refs = [];
        foreach (explode("\n", $remoteLs) as $line) {
            $parts = explode("\t", $line, 2);
            if (count($parts) !== 2) {
                throw new Exception("Unexpected response while resolving '$ref'.");
            }
            $refs[$parts[1]] = $parts[0];
        }
        $targetRevision = $refs[$ref . '^{}'] ?? $refs[$ref] ?? null;
        if (!$targetRevision) {
            throw new Exception("Could not resolve a revision from '$ref'.");
        }
    }

    // Compare commit hashes. We use strpos to support short versions.
    $targetRevision = trim($targetRevision);
    $lastDeployedRevision = trim(run('cat {{current_path}}/REVISION'));
    if (!preg_match('/^[0-9a-f]{40,64}$/i', $lastDeployedRevision)) {
        throw new Exception('Cannot compare revisions: the current release has an invalid REVISION file.');
    }

    if ($targetRevision && strpos($lastDeployedRevision, $targetRevision) === 0) {
        throw new GracefulShutdownException('Already up-to-date.');
    }

    // Show what will be deployed
    info(sprintf('Deploying revision: %s', substr($targetRevision, 0, 7)));
    info(sprintf('Current revision: %s', substr($lastDeployedRevision, 0, 7)));

    info('Changes detected; deployment will continue.');
})
->desc('Compare deployed and target revisions');

task('check:releases', function () {
    // No releases folder (or deploy_path itself doesn't exist yet): nothing deployed.
    if (!test('[ -d {{deploy_path}}/releases ] && [ "$(ls -A {{deploy_path}}/releases)" ]')) {
        set('has_releases', false);
        return;
    }

    // Will list only dirs in releases (no output if there are none).
    $list = explode("\n", run('cd {{deploy_path}}/releases && ls -t -1 -d */ 2>/dev/null || true'));

    // Prepare list.
    $list = array_map(function ($release) {
        return basename(rtrim(trim($release), '/'));
    }, $list);
    $releases = array_filter($list);

    set('has_releases', !empty($releases));
})
->desc('Check number of releases');

task('run:checks', [
    'config:confirm',
    'check:remote',
    'check:releases',
    'config:check:composer',
    'config:check:npm',
])
->desc('Run system checks before attemping deployment');

/** NPM */
task('deploy:npm', function () {
    cd('{{release_path}}');
    run('export PATH={{bin/npm}}:$PATH && npm ci --include=dev --no-audit --no-fund');
    run('export PATH={{bin/npm}}:$PATH && npm run prod');
})
->desc('Clean install npm packages and run prod build regradless of env');

/** CONCRETE ACTIONS */
task('concrete:package:update', function () {
    if (!get('has_releases')) {
        info('New installation, concrete:package:update skipped.');
        return;
    }

    cd('{{release_or_current_path}}');
    run('./vendor/bin/concrete c5:package:update --all --quiet');
})
->desc('Update concrete packages');

task('concrete:proxies:update', function () {
    if (!get('has_releases')) {
        info('New installation, concrete:proxies:update skipped.');
        return;
    }

    cd('{{release_or_current_path}}');
    run('./vendor/bin/concrete orm:generate-proxies --quiet');
})
->desc('Update concrete packages');

task('concrete:cache:clear', function () {
    if (!get('has_releases')) {
        info('New installation, concrete:cache:clear skipped.');
        return;
    }

    cd('{{release_or_current_path}}');
    run('./vendor/bin/concrete c5:clear-cache --quiet');
})
->desc('Update concrete packages');

task('deploy:concrete:actions', [
    'concrete:package:update',
    'concrete:proxies:update',
    'concrete:cache:clear',
])->desc('Chained concrete actions');

/** CLEANUP ACTIONS */
task('deploy:cleanup:dirs', function () {
    $dirs = get('dirs_to_clean');
    cd('{{release_or_current_path}}');

    foreach ($dirs as $dir) {
        run("rm -rf {$dir}/");
    }
})
->desc('Cleanup dirs');

task('deploy:cleanup:files', function () {
    $files = get('files_to_clean');
    cd('{{release_or_current_path}}');

    foreach ($files as $file) {
        run("rm -rf {$file}");
    }
})
->desc('Cleanup files');

task('deploy:cleanup:actions', [
    'deploy:cleanup:dirs',
    'deploy:cleanup:files',
])->desc('Chained cleanup actions');

/** NOTIFICATION */
task('deploy:success:notification', function () {
    $host = get('hostname');
    $branch = get('branch');
    shell_exec("osascript -e 'display notification \"{$branch} branch deployed to {$host}\" with title \"Deployment Completed\"'");
    shell_exec('say --rate 200 deployment completed');
})
->desc('Display MacOS notification on success');

task('deploy:cleanup:post', [
    'deploy:concrete:actions',
    'deploy:cleanup:actions',
    'deploy:success:notification',
])
->desc('Chained post cleanup actions');

/** SLACK */
task('slack:notify:success', function () {
    // TODO: for CI/CD use
});

task('slack:notify:failed', function () {
    // TODO: for CI/CD use
});

/** BEFORE HOOKS */
before('deploy:prepare', 'run:checks');
before('deploy:env', function () {
    $host = currentHost();
    $envExample = $host->get('env_example');
    set('dotenv_example', $envExample);
});

/** AFTER HOOKS */
after('deploy:vendors', 'deploy:npm');
after('deploy:cleanup', 'deploy:cleanup:post');
after('deploy:success', 'slack:notify:success');
after('deploy:failed', 'deploy:unlock');
after('deploy:failed', 'slack:notify:failed');
