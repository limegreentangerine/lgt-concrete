#!/usr/bin/env node
/**
 * Type-checks the site's TypeScript and Svelte code with tsc and svelte-check.
 *
 * Composer-installed packages (listed in public/packages/.gitignore) and
 * Concrete core are excluded, mirroring bin/site-packages.php, by generating a
 * tsconfig that extends the project tsconfig.json.
 */
import { execFileSync } from 'node:child_process';
import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join, relative, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const gitignore = join(root, 'public/packages/.gitignore');

const composerPackages = existsSync(gitignore)
	? readFileSync(gitignore, 'utf8')
			.split(/\r?\n/)
			.map((line) => line.trim())
			.filter((line) => line !== '' && !line.startsWith('#'))
			.map((line) => line.replace(/^\/+|\/+$/g, ''))
	: [];

const cacheDir = join(root, 'node_modules/.cache/typecheck');
mkdirSync(cacheDir, { recursive: true });
const fromCache = (path) => relative(cacheDir, join(root, path));

const base = JSON.parse(readFileSync(join(root, 'tsconfig.json'), 'utf8'));
const tsconfig = join(cacheDir, 'tsconfig.json');
writeFileSync(
	tsconfig,
	JSON.stringify(
		{
			extends: fromCache('tsconfig.json'),
			include: [
				...(base.include ?? []),
				'resources/**/*.ts',
				'public/**/*.svelte',
				'src/**/*.svelte'
			].map(fromCache),
			exclude: [
				...(base.exclude ?? []),
				'public/concrete',
				...composerPackages.map((name) => `public/packages/${name}`)
			].map(fromCache)
		},
		null,
		2
	)
);

const run = (bin, args) =>
	execFileSync(join(root, 'node_modules/.bin', bin), args, { cwd: root, stdio: 'inherit' });

try {
	run('tsc', ['--noEmit', '-p', tsconfig]);
	// Warnings (e.g. a11y) are reported but only errors fail the check.
	run('svelte-check', ['--tsconfig', tsconfig]);
} catch (error) {
	process.exit(error.status ?? 1);
}
