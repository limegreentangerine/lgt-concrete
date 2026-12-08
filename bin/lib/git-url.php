<?php

declare(strict_types=1);

/**
 * Git remote helpers used by bin/setup-deployer.php to build the authenticated
 * repository URL written to deployment_config.json.
 */

if (!function_exists('getOriginHttpsUrl')) {
    function getOriginHttpsUrl(string $dir, bool $stripDotGit = false): ?string
    {
        $url = trim((string) shell_exec(
            'git -C ' . escapeshellarg($dir) . ' config --get remote.origin.url 2>/dev/null'
        ));

        if ($url === '') {
            return null;
        }

        return toHttpsUrl($url, $stripDotGit);
    }
}

if (!function_exists('toHttpsUrl')) {
    function toHttpsUrl(string $url, bool $stripDotGit = false): ?string
    {
        // SCP-style: git@github.com:user/repo.git
        if (preg_match('#^(?:[^@/]+@)?([^:/]+):(?!//)(.+)$#', $url, $m)) {
            $host = $m[1];
            $path = $m[2];
        }
        // URL-style: ssh://, git://, http://, https://, git+ssh://
        elseif (preg_match('#^[a-z+]+://(?:[^@/]+@)?([^/:]+)(?::\d+)?/(.+)$#i', $url, $m)) {
            $host = $m[1];
            $path = $m[2];
        } else {
            return null; // local path or unrecognised format
        }

        $path = ltrim($path, '/');

        if ($stripDotGit) {
            $path = preg_replace('#\.git$#', '', $path);
        }

        $username = $_ENV['GIT_USERNAME'] ?? null;
        $token = $_ENV['GIT_TOKEN'] ?? null;

        if (empty($username) || empty($token)) {
            fwrite(STDERR, "\nGIT USERNAME AND/OR TOKEN MISSING FROM .env FILE.\n");
            exit(1);
        }

        return "https://{$username}:{$token}@{$host}/{$path}";
    }
}
