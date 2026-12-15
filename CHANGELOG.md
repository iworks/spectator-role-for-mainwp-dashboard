## 0.0.6 (2026-12-15)
- Added a "WP Admin" column to the Sites list with a direct link to the child site's wp-admin (no MainWP redirect); the "Go to Admin" row action uses the direct link too.
- Fixed a double slash in the wp-admin links on the Plugins and Themes tables when the site URL ends with a slash.
- Replaced the Grunt build with a Bun build script (`build.ts`); releases are published to GitHub only.
- Release zips are versioned (`<slug>.<version>.zip`) and Plugin Check (PCP) runs in the build pipeline; errors block the release.
- Fixed icon collection registration for WordPress 7.1 (the `public` property requires 7.2+, and both icon functions are now feature-guarded).
- Security fix: removed the code that granted the administrator role to spectators on profile update.
- Added WordPress, PHP, and DB version filter dropdowns to the Sites list table, with a Filter button and a "Clear filters" link.
- Version filters are whitelisted against versions actually present in the site data and are preserved when searching, switching tags, sorting, and exporting CSV.
- Added a guard against CSV formula injection in the exported site, plugin, and theme names.

## 0.0.3 (2026-10-30)
- Renamed the MySQL version column to "DB Version" (column header and CSV export).
- CSV export is now available only to logged-in users who can view the list pages.
- Updated translations.
- Readme: added plugin tags.

## 0.0.2 (2026-10-30)
- Added WordPress, PHP, and MySQL version columns to the Sites list table.
- Version column headers display icons: the WordPress logo, the PHP logo, and a database icon, registered via the WordPress Icons API (WP 7.1+), with graceful fallback on older versions.
- Version data is read from the MainWP `site_info` option.
- Visible columns can now be chosen via Screen Options on the Sites, Plugins, and Themes list tables.
- CSV export includes the version columns and respects active filters.
- Version columns use compact styling (like the core comments column).
- Added SVG icons in `assets/images/icons/` and updated translation files.

## 0.0.1 (Initial Release)
- Initial release of spectator-role-for-mainwp-dashboard
