#!/usr/bin/env bun
/**
 * Plugin Check (PCP) runner.
 *
 * Runs `wp plugin check` against the staged release tree
 * (release/<version>/<slug>/). Errors block the release; the report
 * goes to the gitignored plugin-check.log (never committed, never
 * packed).
 *
 * Usage:
 *   bun run plugin-check      # standalone
 *   (also imported by build.ts as the release gate)
 */

import { existsSync, rmSync, writeFileSync } from "node:fs";
import { cp } from "node:fs/promises";
import { join } from "node:path";

const pkg = JSON.parse(await Bun.file("package.json").text());
const NAME = pkg.name as string;
const VERSION = pkg.version as string;

function log(step: string, detail = "") {
	console.log(`${step}${detail ? `: ${detail}` : ""}`);
}

/**
 * Run Plugin Check (PCP) against the built zip's contents.
 *
 * The skill rule: PCP runs as part of the release pipeline on the shipped
 * artifact, its errors are release blockers, and plugin-check.log is a
 * build artifact that is never committed or packed (it is gitignored).
 *
 * The staged tree is copied into the local WP plugins dir under the plugin
 * slug, checked with `wp plugin check`, then removed.
 */
export async function runPcp() {
	const proc = Bun.spawnSync(["wp", "eval", "echo WP_PLUGIN_DIR;"], {
		stdout: "pipe",
		stderr: "pipe",
	});
	if (proc.exitCode !== 0) {
		throw new Error(`Cannot detect WP_PLUGIN_DIR:\n${proc.stderr.toString()}`);
	}
	const pluginsDir = proc.stdout.toString().trim();
	const target = join(pluginsDir, NAME);
	if (existsSync(target)) {
		throw new Error(
			`PCP target already exists: ${target} — remove it or point WP at a clean install.`
		);
	}
	const source = join("release", VERSION, NAME);
	if (!existsSync(source)) {
		throw new Error(
			`No staged release at ${source} — run \`bun run build\` first.`
		);
	}
	try {
		await cp(source, target, { recursive: true });
		const check = Bun.spawnSync(
			[
				"wp", "plugin", "check", NAME,
				// plugin_updater enforces the WordPress.org rule against
				// third-party updaters; this plugin ships GitHub-only
				// releases, so the check does not apply here.
				"--exclude-checks=plugin_updater",
				"--format=json",
			],
			{ stdout: "pipe", stderr: "pipe" }
		);
		writeFileSync("plugin-check.log", check.stdout.toString());
		const errors = (check.stdout.toString().match(/"type":"ERROR"/g) ?? [])
			.length;
		const warnings = (check.stdout.toString().match(/"type":"WARNING"/g) ?? [])
			.length;
		log("pcp", `${errors} errors, ${warnings} warnings (plugin-check.log)`);
		if (check.exitCode !== 0 || errors > 0) {
			throw new Error(
				`Plugin Check found ${errors} errors (see plugin-check.log) — release blocked.`
			);
		}
	} finally {
		rmSync(target, { recursive: true, force: true });
	}
}

if (import.meta.main) {
	await runPcp();
	log("done");
}
