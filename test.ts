#!/usr/bin/env bun
/**
 * Run the PHPUnit test suite.
 *
 * Spawns PHP with the vendored PHPUnit entry script so the command works
 * the same on Linux, macOS, and Windows (no vendor/bin shell wrappers).
 */

const proc = Bun.spawnSync(
	[
		"php",
		"vendor/phpunit/phpunit/phpunit",
		"--configuration",
		"tests/php/phpunit.xml",
		"--testdox",
	],
	{ stdout: "inherit", stderr: "inherit" }
);

process.exit(proc.exitCode ?? 1);
