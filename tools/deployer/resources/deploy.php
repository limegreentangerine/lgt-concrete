<?php
namespace Deployer;

import('recipe/composer.php');

/** GET CONFIG FILE */
$config = json_decode(file_get_contents('./deployment_config.json'));

/** SET CONFIG OPTIONS */
set('keep_releases', 1);
set('application', $config->applicationName);
set('repository', $config->repository);
set('system_user', get_current_user());
set('ssh_multiplexing', false);
set('bin/composer', '/usr/local/psa/var/modules/composer/composer.phar');
set('bin/npm', '/opt/plesk/node/26/bin');

/** SET SHARED FILES */
add('shared_files', [
    '.env'
]);
add('shared_dirs', []);
add('writable_dirs', []);

/** HOSTS */
import('host_inventory.yaml');

/** CONFIG CHECKS */
task('config:confirm', function() {
    if (!askConfirmation('Are you sure you want to run on production environment?')) {
        info('OK, quitting');
        die;
    }
})
->select('production')
->desc('Confirm action if running on production');

task('config:display', function() {
    $host = currentHost();
    $hostname = $host->get('hostname');
    $stage = $host->get('stage');
    $branch = $host->get('branch');
    $path = $host->get('deploy_path');
    $sshFile = $host->get('config_file');

    info("Checking configuration settings...");
    info("User => " . get('system_user'));
    info("Application => " . get('application'));
    info("Repository => " . get('repository'));
    info("Hostname => " . $hostname);
    info("Stage => " . $stage);
    info("Branch => " . $branch);
    info("Path => " . $path);
    info("SSH Config => " . $sshFile);
    info("Composer Path: " . which('composer'));
    info("NPM Path: " . which('npm'));
})
->desc('Display configuration file settings');

task('config:check', [
    'config:confirm',
    'config:display'
])
->desc('Chained config check tasks');

/** NPM */
task('deploy:npm:install', function () {
    cd('{{release_path}}');
    run('export PATH={{bin/npm}}:$PATH && npm ci --include=dev --no-audit --no-fund');
})
->desc('Clean install npm packages');

task('deploy:npm:build', function () {
    cd('{{release_path}}');
    run('export PATH={{bin/npm}}:$PATH && npm run prod');
})
->desc('Run a production build even on staging');

task('deploy:npm', [
    'deploy:npm:install',
    'deploy:npm:build',
])
->desc('Chained npm actions');

/** CONCRETE ACTIONS */
task('concrete:package:update', function() {
    cd('{{release_or_current_path}}');
    run('./vendor/bin/concrete c5:package:update --all --quiet');
})
->desc('Update concrete packages');

task('concrete:proxies:update', function() {
    cd('{{release_or_current_path}}');
    run('./vendor/bin/concrete orm:generate-proxies --quiet');
})
->desc('Update concrete packages');

task('concrete:cache:clear', function() {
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
task('deploy:cleanup:actions', function() {
    info('File and Dir cleanup will go here as chained actions...'); //TODO:
})->desc('Chained cleanup actions');

/** NOTIFICATION */
task('deploy:success:notification', function() {
    $seconds = intval(microtime(true) - get('start_time'));
    $minutes = substr('0' . intval($seconds / 60), - 2);
    $seconds %= 60;
    $seconds = substr('0' . $seconds, - 2);

    shell_exec("osascript -e 'display notification \"Total time: $minutes:$seconds\" with title \"Deployment Complete\"'");
    shell_exec('say --rate 200 deployment completed');
})
->desc('Display MacOS notification on success');

task('deploy:cleanup:post', [
    'deploy:concrete:actions',
    'deploy:cleanup:actions',
    'deploy:success:notification'
])
->desc('Chained post cleanup actions');

/** BEFORE HOOKS */
before('deploy:prepare', function() {
    set('start_time', microtime(true));
});
before('deploy:info', function() {
    info('Should we check the repo here like we did before? That way it we wont duplicate code'); //TODO:
});
before('deploy:env', function() {
    $host = currentHost();
    $envExample = $host->get('env_example');
    set('dotenv_example', $envExample);
});

/** AFTER HOOKS */
after('deploy:vendors', 'deploy:npm');
after('deploy:cleanup', 'deploy:cleanup:post');
after('deploy:failed', 'deploy:unlock');
