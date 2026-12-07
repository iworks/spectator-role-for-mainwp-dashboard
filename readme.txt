=== spectator-role-for-mainwp-dashboard ===
Contributors: iworks
Donate link: https://ko-fi.com/iworks?utm_source=spectator-role-for-mainwp-dashboard&utm_medium=readme-donate
Tags: PLUGIN_TAGS
Requires at least: PLUGIN_REQUIRES_WORDPRESS
Tested up to: PLUGIN_TESTED_WORDPRESS
Stable tag: PLUGIN_VERSION
Requires PHP: PLUGIN_REQUIRES_PHP
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

PLUGIN_TAGLINE

== Description ==

= GitHub =

The spectator-role-for-mainwp-dashboard plugin is available also on [GitHub - spectator-role-for-mainwp-dashboard](https://github.com/iworks/spectator-role-for-mainwp-dashboard).

= See Room for Improvement? =

Awesome! There are several ways you can get involved to help enhance spectator-role-for-mainwp-dashboard:

# **Report Bugs**: If you encounter a bug, error, or any other issue, please report it! Simply [create a new topic in the plugin forum](https://wordpress.org/support/plugin/spectator-role-for-mainwp-dashboard/#new-topic-0). Once a developer verifies the bug, they'll file an official [report on GitHub](https://github.com/iworks/spectator-role-for-mainwp-dashboard/issues/new), where the issue will be addressed.
# **Suggest New Features**: Got a great idea? We'd love to hear it! Start a new topic in the plugin forum to share your suggestion, explaining why the feature would be valuable. This opens up the discussion and helps us prioritize new enhancements.
# **Submit Pull Requests**: If you're a developer, the best way to contribute is by helping with [existing issues on GitHub](https://github.com/iworks/spectator-role-for-mainwp-dashboard/issues). Be sure to check out our [contributing guide for developers](https://github.com/iworks/spectator-role-for-mainwp-dashboard/blob/master/contributing.md) to get started.

Thank you for helping us make **spectator-role-for-mainwp-dashboard** better for everyone!

The plugin is available also on [GitHub - spectator-role-for-mainwp-dashboard](https://github.com/iworks/spectator-role-for-mainwp-dashboard/).

== Installation ==

There are 3 ways to install this plugin:

= The super-easy way =
1. Navigate to WPA > the Plugins and click the `Add New` button.
1. Search for `spectator-role-for-mainwp-dashboard`.
1. Click to install.
1. Activate the plugin.
1. A new menu `spectator-role-for-mainwp-dashboard` will appear in your Admin.

= The easy way =

1. Download the plugin (.zip file) on the right column of this page
1. Navigate to WPA > the Plugins and click the `Add New` button.
1. Select button `Upload Plugin`.
1. Upload the .zip file you just downloaded.
1. Activate the plugin.
1. A new menu `spectator-role-for-mainwp-dashboard` will appear in your Admin.

= The old and reliable way (FTP) =

1. Upload `spectator-role-for-mainwp-dashboard` folder to the `/wp-content/plugins/` directory
1. Activate the plugin through the 'Plugins' menu in WordPress
1. A new menu `spectator-role-for-mainwp-dashboard` will appear in your Admin.

== Frequently Asked Questions ==

= I have a problem with the plugin, or I want to suggest a feature. Where can I do this? =

You can do it on [Support Threads](https://wordpress.org/support/plugin/spectator-role-for-mainwp-dashboard/#new-topic-0), but please add your ticket to [Github Issues](https://github.com/iworks/spectator-role-for-mainwp-dashboard/issues/new).

== Screenshots ==

== Changelog ==

Project maintained on GitHub at [iworks/spectator-role-for-mainwp-dashboard](https://github.com/iworks/spectator-role-for-mainwp-dashboard/).

= 0.0.5 - 2026-12-07 =

* Added WordPress, PHP, and DB version filter dropdowns to the Sites list table, with a Filter button and a "Clear filters" link.
* Version filters are preserved when searching, switching tags, sorting, and exporting CSV.
* Security fix: removed the code that granted the administrator role to spectators on profile update.
* Added a guard against CSV formula injection in the exported site, plugin, and theme names.
* Fixed icon collection registration for WordPress 7.1 (the `public` property requires 7.2+).

= 0.0.3 - 2026-10-30 =

* Renamed the MySQL version column to "DB Version" (column header and CSV export).
* CSV export is now available only to logged-in users who can view the list pages.
* Updated translations.

= 0.0.2 - 2026-10-30 =

* Added WordPress, PHP, and MySQL version columns to the Sites list table.
* Version column headers display icons: the WordPress logo, the PHP logo, and a database icon (WordPress Icons API, WP 7.1+, with graceful fallback on older versions).
* Version data is read from the MainWP site_info option.
* Visible columns can now be chosen via Screen Options on the Sites, Plugins, and Themes list tables.
* CSV export includes the version columns and respects active filters.
* Added SVG icons and updated translation files.

= 0.0.1 - 2026-03-14 =

* Initial Release

== Upgrade Notice ==

