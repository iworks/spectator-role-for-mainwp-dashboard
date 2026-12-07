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
- `release/spectator-role-for-mainwp-dashboard.zip` – the GitHub release zip

## How to prepare test environment?

1. set environment variable `WP_TESTS_DIR` to path to `wordpress-tests-lib` repo
2. configure `wp-tests-config.php` to use `wordpress-tests-lib` repo
3. install dependencies: `composer install`
4. add some tests in `tests/php/`
5. run `bun run test`

The test suite covers the spectator role (creation, capabilities, no
privilege escalation on profile update), the version filters on the Sites
list (whitelisting, SQL construction, export URLs), and security controls
(CSV formula-injection guard, nonce enforcement on CSV export).

## Continuous Integration

The GitHub Actions workflow (`.github/workflows/tests.yml`) runs on every
push and pull request:

- **PHPUnit** on PHP 8.3, 8.4, and 8.5 with a MySQL 8.0 service – installs
  the WordPress test library and core automatically, then runs the full
  test suite.
- **Syntax check** (`php -l`) on PHP 8.1 (the declared minimum) and 8.3.


## Changelog

[CHANGELOG](CHANGELOG.md)
