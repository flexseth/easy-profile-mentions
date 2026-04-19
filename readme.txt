=== Easy Profile Mentions ===
Contributors: flexperception
Tags: mentions, buddypress, bbpress, block-editor, gutenberg
Requires at least: 6.4
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: easy-profile-mentions

Type @ in the block editor (or in comments) to mention WordPress, BuddyPress, or bbPress user profiles.

== Description ==

Easy Profile Mentions lets authors and commenters tag site members by typing `@` followed by a name. A dropdown shows matching users with their avatars and display names; selecting one inserts a link to that user's profile.

Supported profile sources:

* **WordPress** - links to the user's author archive.
* **BuddyPress** - links to the BuddyPress member profile when BuddyPress is active.
* **bbPress** - links to the bbPress profile when bbPress is active.

Features:

* Native block-editor autocompleter (built with the WordPress rich-text and components packages).
* REST endpoint `/wp-json/epm/v1/users` with capability + nonce checks.
* Transient-based caching of search results (5 minutes) with automatic flushing on user changes.
* `.epm-mention` links rendered with `data-user-id` for easy styling and scripting.
* `@username` parsing in comments so readers can mention users in discussions.
* Fully internationalized and accessible.

== Installation ==

1. Upload the `easy-profile-mentions` folder to `/wp-content/plugins/`.
2. Run `npm install && npm run build` inside the plugin directory to produce the `build/` assets.
3. Activate the plugin through the Plugins menu in WordPress.
4. In any block that supports rich text, type `@` and begin typing a name.

== Frequently Asked Questions ==

= Does this create a database table? =

No. The plugin stores nothing custom; it uses WP_User_Query and the transients API for caching.

= Will cached pages show mentions correctly? =

Yes. Mentions are stored as real `<a>` elements inside post content, so WP Super Cache, W3 Total Cache, and similar full-page caches serve them without additional work. The REST search endpoint is only called inside the editor (authenticated requests), so it is not cached at the page level.

= How do I change how profile URLs are resolved? =

Use the `epm_profile_url` filter:

`add_filter( 'epm_profile_url', function( $url, $user_id ) { return $url; }, 10, 2 );`

== Changelog ==

= 1.0.0 =
* Initial release with WordPress, BuddyPress, and bbPress profile support.
* Block-editor autocompleter on `@`.
* REST endpoint `epm/v1/users`.
* Comment content mention parsing.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
