<?php
namespace Deployer;

import('recipe/composer.php');

/** GET CONFIG FILE */
$config = json_decode(file_get_contents('./deployment_config.json'));

/** SET CONFIG OPTIONS */
set('start_time', microtime(true));
set('keep_releases', 2);
set('application', $config->applicationName);
set('repository', $config->repository);
set('system_user', get_current_user());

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
})
->desc('Display configuration file settings');

task('config:check', [
    'config:confirm',
    'config:display'
])
->desc('Chained config check tasks');

/** BEFORE HOOKS */
before('deploy:env', function() {
    $host = currentHost();
    $envExample = $host->get('env_example');
    set('dotenv_example', $envExample);
});

/** AFTER HOOKS */
after('deploy:failed', 'deploy:unlock');
