=== Speed Up - Translation Cache ===
Contributors: nigro.simone
Donate link: http://paypal.me/snwp
Tags: translation cache, gettext, mo files, l10n, performance
Requires at least: 6.0
Requires PHP: 7.0
Tested up to: 7.0
Stable tag: 1.0.22
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

The translations reduces speed of Wordpress. This plugin offers a caching solution that reduces this effects on performance.

== Description ==

**This plugin is no longer needed on WordPress 6.5 or later.** Version 6.5 introduced performant translations: the core caches parsed translations itself, through `.l10n.php` files, without transients and faster than this plugin can.

**You can safely deactivate it.** On WordPress 6.4 and earlier it still does useful work.

The translations reduces speed of Wordpress.

For localized WordPress the loading time of translation files accounts for 30% of the entire processing time (less or more 40 milliseconds per page).

For each translation file, WordPress unpacks it and then everyone will be converted in an "Translation_Entry" object. This process, repeated at each page view, is a waste time and resource.

You can make this process 3 times faster by just installing this plugin. This plugin offers a caching solution using the WordPress standard cache mechanism that reduces this effects on performance.

Configurations are not required! You just have to install it and after the plugin does it all, none further action it's required.

This plugin is very light: only 5 kB.

== Features ==

* No configuration
* Supports multiple languages
* Supports plugin's translation files caching
* Supports WordPress Network/Multisite installation
* Cache automatically expire when translation file is updated

== Installation ==

1. Upload the complete `speed-up-translation` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress

== Recommended Installation ==

For better performance, verify that `/wp-content/object-cache.php` is installed (see https://codex.wordpress.org/Class_Reference/WP_Object_Cache#Persistent_Cache_Plugins).

== Changelog ==

= 1.0.22 =
* Deprecated on WordPress 6.5 and later: the core caches parsed translations itself, faster than this plugin can. A dashboard notice explains that you can deactivate it. On WordPress 6.4 and earlier the plugin still does useful work

= 1.0.21 =
* Escape the cache statistics comment
* Declare public visibility on print_stats()
* Declare minimum requirements: WordPress 6.0 and PHP 7.0

= 1.0.20 =
* Tested up to Wordpress 7.0

= 1.0.19 =
* Check if override

= 1.0.17 =
* Tested up to Wordpress 6.0

= 1.0.15 =
* Tested up to Wordpress 5.9

= 1.0.14 =
* Tested up to Wordpress 5.7

= 1.0.13 =
* Tested up to Wordpress 5.5

= 1.0.12 =
* Tested up to Wordpress 5.3

= 1.0.11 =
* Just update the name of plugin from "Speed Up - Translation" to "Speed Up - Translation Cache"

= 1.0.10 =
* Tested up to Wordpress 5.2

= 1.0.9 =
* Tested up to Wordpress 4.9

= 1.0.8 =
* Tested up to Wordpress 4.7

= 1.0.7 =
* Little fix

= 1.0.6 =
* Fix readme.txt tag list

= 1.0.5 =
* Added cache statistics in the bottom of page (with html comment)

= 1.0.4 =
* Improve readme.txt

= 1.0.3 =
* Improve readme.txt

= 1.0.2 =
* Fix readme.txt

= 1.0.1 =
* Improve readme.txt

= 1.0.0 =
* Initial release.