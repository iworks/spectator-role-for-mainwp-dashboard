# Spectator Role for MainWP Dashboard

## Spectator – Safe, Read-Only Dashboard Access for Clients & Teams for MainWP Dashboard

Want to show your clients or team members how their websites are performing without worrying about accidental updates or setting changes? MainWP Spectator introduces a dedicated "Spectator" role to your self-hosted MainWP Dashboard, giving selected users secure, read-only access.

With this lightweight plugin, your spectators can view active sites, monitor updates, check security statuses, and browse client reports, while all critical actions—like installing plugins, running bulk updates, or altering core configurations—remain strictly locked. It is the perfect tool for transparent agencies and freelancers who want to build client trust without compromising the security of their central network!

The **Sites** list shows each child site with its WordPress, PHP, and DB
version (filterable), and links straight to the site front end and its
wp-admin — no redirects through the MainWP Dashboard.

## How prepare development environment?

1. get this repo: `git clone git@github.com:iworks/spectator-role-for-mainwp-dashboard.git`
2. install [Bun](https://bun.sh) if needed
3. run `bun install` if needed `bun install --force`
4. run `bun run build` to build assets and the release zip

The build produces:

- `release/<version>/spectator-role-for-mainwp-dashboard/` – the plugin tree
- `release/spectator-role-for-mainwp-dashboard.<version>.zip` – the GitHub release zip (named per the WordPress.org downloads convention; old versioned zips are kept)
- `plugin-check.log` – Plugin Check (PCP) report; the build fails if PCP reports errors, and the log is gitignored (never committed or packed)

Plugin Check can also be run standalone against the last build:

```sh
bun run plugin-check
```

Note: PHPUnit is pinned to `^9.6` because the WordPress test library
(`wordpress-tests-lib`) uses `PHPUnit\Util\Test::parseTestMethodAnnotations()`,
which was removed in PHPUnit 11/12. Revisit once the test library supports
newer PHPUnit.

## How to prepare test environment?

1. set environment variable `WP_TESTS_DIR` to path to `wordpress-tests-lib` repo
2. configure `wp-tests-config.php` to use `wordpress-tests-lib` repo
3. install dependencies: `composer install`
4. add some tests in `tests/php/`
5. run `bun run test`

The test suite covers the spectator role (creation, capabilities, no
privilege escalation on profile update), the version filters on the
Sites list (whitelisting, SQL construction, export URLs), the direct
wp-admin links on the Sites, Plugins, and Themes tables, and security
controls (CSV formula-injection guard, nonce enforcement on CSV export).

## Continuous Integration

The GitHub Actions workflow (`.github/workflows/tests.yml`) runs on every
push and pull request:

- **PHPUnit** on PHP 8.3, 8.4, and 8.5 with a MySQL 8.0 service – installs
  the WordPress test library and core automatically, then runs the full
  test suite.
- **Syntax check** (`php -l`) on PHP 8.0, 8.1, 8.2 (EOL branches, lint
  only), and 8.3.

## Release

1. update `CHANGELOG.md` (and `package.json` version) and bump the tag
   version
2. run `bun run build` – the pipeline runs PHPUnit, refreshes
   translations, stages `release/<version>/`, zips it as
   `spectator-role-for-mainwp-dashboard.<version>.zip`, and gates the
   release on Plugin Check (0 errors required)
3. commit, tag (`git tag <version>`), and push
4. attach the built zip to the GitHub release for the tag

Note: the `index.php` "Silence is golden" guard files exist only in the
built release (217 of them) – they are generated during the build, not
kept in the repository.

## Changelog

[CHANGELOG](CHANGELOG.md)
