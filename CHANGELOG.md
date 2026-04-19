# Changelog

All notable changes to Easy Profile Mentions will be documented here.

Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). This project uses [semantic versioning](https://semver.org/).

---

## [Unreleased]

### Planned
- Social profile integrations — Slack, Instagram, Twitter/X (pull from user profile fields)
- Support for non-logged-in comment autocomplete via public REST endpoint option
- Mention notifications — email the tagged user when a mention is published

---

## [1.0.0] — 2026-04-18

### Added
- `@` autocomplete in the block editor via `registerFormatType` (`epm/mention`) and the `editor.Autocomplete.completers` filter
- Live `@` autocomplete in WordPress comment forms powered by the Interactivity API (`store('epm/mentions', ...)`)
- REST endpoint `GET /wp-json/epm/v1/users` — searches users by display name, login, or email; requires authentication
- Transient caching of search results (5-minute TTL) with automatic cache flush on `profile_update`, `user_register`, and `deleted_user`
- BuddyPress profile URL resolution via `bp_core_get_user_domain()`
- bbPress profile URL resolution via `bbp_get_user_profile_url()`
- WordPress author archive fallback via `get_author_posts_url()`
- `@username` token → profile link conversion in comment display (`comment_text` filter)
- Interactivity API directives injected into the comment form textarea wrapper
- Keyboard navigation in the mention dropdown (Arrow keys, Enter, Tab, Escape)
- Mention links rendered as `<a class="epm-mention" href="…" data-user-id="…">@Name</a>`
- Developer filters: `epm_profile_url`, `epm_user_query_args`, `epm_user_search_results`, `epm_format_user`
- i18n support — text domain `easy-profile-mentions`, all strings wrapped in translation functions
- Accessibility — dropdown uses `role="listbox"`, `aria-selected`, `aria-label`
- Scripts conditionally enqueued — editor assets only on block editor screens; view script only on singular pages with open comments

[Unreleased]: https://github.com/flexperception/easy-profile-mentions/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/flexperception/easy-profile-mentions/releases/tag/v1.0.0
