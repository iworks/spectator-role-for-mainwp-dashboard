#!/usr/bin/env bun
/**
 * Release build for Spectator Role for MainWP Dashboard.
 *
 * Replaces the previous Grunt pipeline. Runs on Bun with no external
 * shell utilities — all filesystem work uses node:fs / node:path.
 *
 * Usage:
 *   bun run build          # github release
 *   bun run build:github   # github release
 *   bun run release        # build + notes
 */

import { createWriteStream, existsSync, mkdirSync, readdirSync, readFileSync, rmSync, statSync, writeFileSync } from "node:fs";
import { cp, readFile, writeFile } from "node:fs/promises";
import { join, relative, sep } from "node:path";
import { runPcp } from "./pcp.ts";

const pkg = JSON.parse(readFileSync("package.json", "utf8")) as {
	name: string;
	version: string;
	description: string;
	tagline: string;
	homepage: string;
	tags: string[];
	contributors: Array<{ name: string; uri: string }>;
	repository: { website: string };
	requires: { WordPress: string; PHP: string };
	tested: { WordPress: string };
};

const NAME = pkg.name;
const VERSION = pkg.version;
const NOW = new Date();
const BUILDTIME = NOW.toISOString();
const BUILDTIMESTAMP = String(NOW.getTime());
const BUILDYEAR = String(NOW.getFullYear());

/** Excluded from every target (grunt's excludeCopyFiles). */const EXCLUDE_ALL = [
	/^o$/, // opencode session
	/bitbucket-pipelines\.yml$/,
	/^contributing\.md$/,
	/(^|\/)css\/(less|sass|src)(\/|$)/,
	/^\.editorconfig$/,
	/^\.git/, // .git, .gitignore, .github, ...
	/(^|\/)\.git(\/|$)/,
	/(^|\/)\.git[a-z]/, // .gitignore, .github, .gitattributes
	/(^|\/)Gruntfile\.js$/,
	/(^|\/)img\/src(\/|$)/,
	/(^|\/)js\/src(\/|$)/,
	/(^|\/)LICENSE$/,
	/\.map$/,
	/^node_modules(\/|$)/,
	/^vendor(\/|$)/,
	/^composer\.json$/,
	/^composer\.lock$/,
	/^bun\.lock$/,
	/(^|\/)package\.json$/,
	/^package-lock\.json$/,
	/^postcss\.config\.js$/,
	/(^|\/)README\.md$/,
	/(^|\/)CHANGELOG\.md$/,
	/^release(\/|$)/,
	/^\.sass-cache(\/|$)/,
	/^tests(\/|$)/,
	/^webpack\.config\.js$/,
	/^build\.ts$/,
	/^test\.ts$/,
	/^pcp\.ts$/,
	/^plugin-check\.log$/,
	/\.DS_Store$/,
];

/** Excluded from the release (grunt's excludeCopyFilesGIT). */
const EXCLUDE = [...EXCLUDE_ALL, /^includes\/pro(\/|$)/];

/** Files whose content must never be placeholder-substituted. */
const REPLACE_SKIP = [/\.(gif|jpg|jpeg|png|webp|mo|zip)$/];

const GUARD = `<?php\n// Silence is golden.\n`;

function log(step: string, detail = "") {
	console.log(`${step}${detail ? `: ${detail}` : ""}`);
}

/** Recursively list every directory under root (including root). */
function listDirs(root: string): string[] {
	const out: string[] = [root];
	for (const entry of readdirSync(root)) {
		const p = join(root, entry);
		if (statSync(p).isDirectory()) out.push(...listDirs(p));
	}
	return out;
}

/** Does relPath (always /-separated) match any exclusion? */
function isExcluded(relPath: string, rules: RegExp[]): boolean {
	const p = relPath.split(sep).join("/");
	return rules.some((re) => re.test(p));
}

async function clean() {
	// Only the staging tree is cleaned; versioned zips are kept immutable.
	const targets = [join("release", VERSION)];
	for (const t of targets) {
		rmSync(t, { recursive: true, force: true });
	}
	log("clean", `${targets.length} paths`);
}

/** Generate .pot and .mo files with WP-CLI (replaces grunt makepot/potomo). */
async function i18n() {
	const proc = Bun.spawnSync([
		"wp",
		"i18n",
		"make-pot",
		".",
		join("languages", `${NAME}.pot.new`),
		`--domain=${NAME}`,
		"--exclude=release,node_modules,tests,.git",
	], { stdout: "pipe", stderr: "pipe" });
	if (proc.exitCode !== 0) {
		throw new Error(`make-pot failed:\n${proc.stderr.toString()}`);
	}

	/**
	 * POT hygiene: only overwrite the checked-in POT (and compile .mo
	 * files) when translatable content changed — never for date headers
	 * or line-number reference churn.
	 */
	const potPath = join("languages", `${NAME}.pot`);
	const stripDates = (s: string) =>
		s
			.replace(/^"(POT-Creation-Date|PO-Revision-Date):.*$/gm, "")
			// Reference line-number shifts are pure churn; the skill forbids
			// updating the POT for them (file lists still update when a
			// string actually moves files).
			.replace(/^#: .*$/gm, "");
	const existing = readFileSync(potPath, "utf8");
	const generated = readFileSync(join("languages", `${NAME}.pot.new`), "utf8");
	rmSync(join("languages", `${NAME}.pot.new`), { force: true });
	if (stripDates(existing) === stripDates(generated)) {
		log("i18n", "pot unchanged, skipped");
		return;
	}
	writeFileSync(potPath, generated);

	const mo = Bun.spawnSync([
		"wp",
		"i18n",
		"make-mo",
		"languages",
	], { stdout: "pipe", stderr: "pipe" });
	if (mo.exitCode !== 0) {
		throw new Error(`make-mo failed:\n${mo.stderr.toString()}`);
	}
	log("i18n", "pot + mo updated");
}

/** Copy the plugin into the release tree, honoring exclusion rules. */
async function stage() {
	const dest = join("release", VERSION, NAME);
	mkdirSync(dest, { recursive: true });

	async function walk(dir: string) {
		for (const entry of readdirSync(dir, { withFileTypes: true })) {
			const abs = join(dir, entry.name);
			const rel = relative(".", abs);
			if (isExcluded(rel, EXCLUDE)) continue;
			const target = join(dest, rel);
			if (entry.isDirectory()) {
				mkdirSync(target, { recursive: true });
				await walk(abs);
			} else {
				await cp(abs, target);
			}
		}
	}
	await walk(".");
	log("copy", dest);
}

/** Apply the PLUGIN_* / build placeholders (replaces grunt replace). */
async function replacePlaceholders() {
	const root = join("release", VERSION, NAME);
	const patterns: Array<[RegExp, string]> = [
		[/AUTHOR_NAME/g, pkg.contributors[0].name],
		[/AUTHOR_URI/g, pkg.contributors[0].uri],
		[/AUTHOR_URL/g, pkg.contributors[0].uri],
		[/BUILDTIMESTAMP/g, BUILDTIMESTAMP],
		[/BUILDTIME/g, BUILDTIME],
		[/IWORKS_RATE_TEXTDOMAIN/g, NAME],
		[/IWORKS_OPTIONS_TEXTDOMAIN/g, NAME],
		[/PLUGIN_DESCRIPTION/g, pkg.description],
		[/PLUGIN_GITHUB_WEBSITE/g, pkg.repository.website],
		[/PLUGIN_NAME/g, NAME],
		[/PLUGIN_REQUIRES_PHP/g, pkg.requires.PHP],
		[/PLUGIN_REQUIRES_WORDPRESS/g, pkg.requires.WordPress],
		[/PLUGIN_TESTED_WORDPRESS/g, pkg.tested.WordPress],
		[/PLUGIN_TAGLINE/g, pkg.tagline],
		[/PLUGIN_TAGS/g, pkg.tags.join(", ")],
		[/PLUGIN_TILL_YEAR/g, BUILDYEAR],
		[/PLUGIN_TITLE/g, pkg.title],
		[/PLUGIN_URI/g, pkg.homepage],
		[/PLUGIN_URL/g, pkg.homepage],
		[/PLUGIN_VERSION/g, VERSION],
		[/^Version: .+$/m, `Version: ${VERSION}`],
	];

	let n = 0;
	for (const dir of listDirs(root)) {
		for (const entry of readdirSync(dir, { withFileTypes: true })) {
			if (!entry.isFile() || REPLACE_SKIP.some((re) => re.test(entry.name))) continue;
			const file = join(dir, entry.name);
			const content = await readFile(file, "utf8");
			let changed = content;
			for (const [re, value] of patterns) {
				changed = changed.replace(re, value);
			}
			if (changed !== content) {
				await writeFile(file, changed);
				n++;
			}
		}
	}
	log("replace", `${n} files`);
}

/** Ensure every directory in the release has an index.php guard. */
async function indexGuard() {
	const root = join("release", VERSION, NAME);
	let n = 0;
	for (const d of listDirs(root)) {
		const guard = join(d, "index.php");
		if (!existsSync(guard)) {
			writeFileSync(guard, GUARD);
			n++;
		}
	}
	log("indexGuard", `${n} files`);
}

/** Fail the build if any git/VCS artifacts leaked into the release tree. */
async function verifyNoGitArtifacts() {
	const root = join("release", VERSION, NAME);
	const leaked: string[] = [];
	for (const dir of listDirs(root)) {
		for (const entry of readdirSync(dir, { withFileTypes: true })) {
			if (
				entry.name === ".git" ||
				entry.name === ".github" ||
				entry.name.startsWith(".git") ||
				entry.name.endsWith(".orig") ||
				entry.name.endsWith(".rej")
			) {
				leaked.push(join(relative(root, dir), entry.name));
			}
		}
	}
	if (leaked.length > 0) {
		throw new Error(`git artifacts in release: ${leaked.join(", ")}`);
	}
}

/** Zip the staged release tree with archiver (never the zip binary). */
async function compress() {
	// WordPress.org downloads convention: <slug>.<version>.zip; the inner
	// directory stays slug-only.
	const out = join("release", `${NAME}.${VERSION}.zip`);
	const { ZipArchive } = await import("archiver");
	const archive = new ZipArchive({ zlib: { level: 9 } });
	await new Promise<void>((resolve, reject) => {
		const output = createWriteStream(out);
		output.on("close", resolve);
		output.on("error", reject);
		archive.on("warning", (err: Error) => {
			if ((err as NodeJS.ErrnoException).code !== "ENOENT") reject(err);
		});
		archive.on("error", reject);
		archive.pipe(output);
		archive.glob(`${NAME}/**`, {
			cwd: join("release", VERSION),
			ignore: ["**/.DS_Store"],
			dot: true,
		});
		void archive.finalize();
	});
	log("compress", out);
}

/**
 * Run Plugin Check (PCP) against the built zip's contents.
 *
 * Implementation lives in pcp.ts (also runnable standalone via
 * `bun run plugin-check`); the release gate calls it here.
 */
async function pcp() {
	await runPcp();
}

/** Run the PHPUnit test suite; abort the build on failure. */
async function test() {
	const proc = Bun.spawnSync(
		[
			"php",
			"vendor/phpunit/phpunit/phpunit",
			"--configuration",
			"tests/php/phpunit.xml",
		],
		{ stdout: "inherit", stderr: "inherit" }
	);
	if (proc.exitCode !== 0) {
		throw new Error(`PHPUnit failed with exit code ${proc.exitCode}`);
	}
	log("test", "OK");
}

await test();
await i18n();
await clean();
await stage();
await replacePlaceholders();
await indexGuard();
await verifyNoGitArtifacts();
await compress();
await pcp();
log("done");
