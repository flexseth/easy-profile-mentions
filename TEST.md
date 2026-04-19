# Easy Profile Mentions — Test Plan

Manual acceptance tests verifying the plugin works against its full spec.

**Legend:** `[ ]` not yet tested · `[x]` pass · `[~]` partial · `[!]` fail

---

## 1. Setup

### 1.1 Prerequisites

Before running any test, confirm:

- [ ] WordPress 6.4+ is installed and running
- [ ] PHP 7.4+ is active (`php -v`)
- [ ] Plugin folder is at `wp-content/plugins/easy-profile-mentions/`
- [ ] `build/` directory exists (run `npm install && npm run build` if not)
- [ ] At least **3 test user accounts** exist with different display names (e.g. `Alice Admin`, `Bob Editor`, `Carol Subscriber`)

### 1.2 Activation

| # | Test | Expected |
|---|---|---|
| 1.2.1 | Activate the plugin via **Admin → Plugins** | No PHP errors or warnings; plugin shows as active |
| 1.2.2 | Deactivate and reactivate | No errors; no duplicate hooks |
| 1.2.3 | Check **Admin → Tools → Site Health** after activation | No new critical errors introduced |

---

## 2. REST API endpoint

Base URL: `/wp-json/epm/v1/users`

### 2.1 Authentication

| # | Test | Expected |
|---|---|---|
| 2.1.1 | Request endpoint while **logged out** | `401` response with `epm_rest_forbidden` code |
| 2.1.2 | Request with a valid logged-in session and `X-WP-Nonce` | `200` response with a JSON array |
| 2.1.3 | Request with an **invalid nonce** | `403` response |

### 2.2 Search behaviour

| # | Test | Steps | Expected |
|---|---|---|---|
| 2.2.1 | Empty search | `GET /epm/v1/users` (no `search` param) | Returns up to 8 users |
| 2.2.2 | Partial display name | `GET /epm/v1/users?search=ali` | Returns users whose name contains "ali" |
| 2.2.3 | Partial login | `GET /epm/v1/users?search=bob` | Matches on `user_login` field |
| 2.2.4 | No match | `GET /epm/v1/users?search=zzznomatch` | Returns empty array `[]` |
| 2.2.5 | `per_page` respected | `GET /epm/v1/users?per_page=2` | Returns at most 2 results |
| 2.2.6 | `per_page` capped | `GET /epm/v1/users?per_page=99` | Returns at most 20 results |

### 2.3 Response shape

For each result object confirm:

| # | Field | Expected |
|---|---|---|
| 2.3.1 | `id` | Integer, matches WP user ID |
| 2.3.2 | `slug` | Matches `user_nicename` |
| 2.3.3 | `login` | Matches `user_login` |
| 2.3.4 | `displayName` | Matches `display_name` |
| 2.3.5 | `profileUrl` | Valid URL, non-empty |
| 2.3.6 | `avatar` | Gravatar URL or empty string |

### 2.4 Caching

| # | Test | Expected |
|---|---|---|
| 2.4.1 | Make the same search twice within 5 minutes | Second response is served from transient (check with Query Monitor — no repeated `WP_User_Query`) |
| 2.4.2 | Update a user's profile, then search again | Cache is flushed; fresh results returned |
| 2.4.3 | Delete a user, then search by their name | Deleted user no longer appears |

---

## 3. Block editor — `@` autocomplete

### 3.1 Trigger

| # | Test | Steps | Expected |
|---|---|---|---|
| 3.1.1 | Trigger in Paragraph block | Open editor → add Paragraph → type `@a` | Dropdown appears |
| 3.1.2 | Trigger in Heading block | Add Heading block → type `@b` | Dropdown appears |
| 3.1.3 | Trigger in Quote block | Add Quote block → type `@c` | Dropdown appears |
| 3.1.4 | No trigger without `@` | Type a name with no `@` prefix | No dropdown appears |
| 3.1.5 | `@` alone (no following character) | Type `@` then stop | Dropdown does not appear (query too short) |

### 3.2 Dropdown contents

| # | Test | Expected |
|---|---|---|
| 3.2.1 | Results show avatar image | Each item has a round avatar |
| 3.2.2 | Results show display name | Display name visible in each row |
| 3.2.3 | Results show login handle | `@login` shown in muted text beside display name |
| 3.2.4 | Results filter as you type | Typing more characters narrows the list |
| 3.2.5 | Up to 8 results shown | Never more than 8 items in the list |

### 3.3 Insertion via mouse

| # | Test | Steps | Expected |
|---|---|---|---|
| 3.3.1 | Click a result | Click any item in the dropdown | Dropdown closes; mention inserted at cursor |
| 3.3.2 | Inserted HTML class | Inspect inserted element in Code Editor | `class="epm-mention"` present |
| 3.3.3 | Inserted `href` | Inspect inserted element | `href` matches the user's profile URL |
| 3.3.4 | Inserted `data-user-id` | Inspect inserted element | `data-user-id` matches the user's WP ID |
| 3.3.5 | Mention text | Inspect inserted element | Text is `@Display Name` |

### 3.4 Insertion via keyboard

| # | Test | Steps | Expected |
|---|---|---|---|
| 3.4.1 | Arrow Down | Open dropdown → press `↓` | Second item becomes selected |
| 3.4.2 | Arrow Up wraps | First item selected → press `↑` | Last item becomes selected |
| 3.4.3 | Enter to select | Navigate to a result → press `Enter` | Mention inserted; dropdown closes |
| 3.4.4 | Tab to select | Navigate to a result → press `Tab` | Mention inserted; dropdown closes |
| 3.4.5 | Escape to dismiss | Open dropdown → press `Escape` | Dropdown closes; nothing inserted |

### 3.5 Save and re-open

| # | Test | Expected |
|---|---|---|
| 3.5.1 | Save post with a mention, reload editor | Mention still present and correct |
| 3.5.2 | Mention survives block validation | No block validation error on reload |

---

## 4. Comment form — `@` autocomplete

### 4.1 Setup

- [ ] Navigate to a published post with comments enabled
- [ ] Log in as a user with the `read` capability (Subscriber or above)

### 4.2 Trigger

| # | Test | Steps | Expected |
|---|---|---|---|
| 4.2.1 | Trigger in comment textarea | Click comment box → type `@a` | Dropdown appears below textarea |
| 4.2.2 | No trigger when logged out | Log out → visit post → type `@a` in comment box | No dropdown (REST returns 401) |
| 4.2.3 | Dropdown positioned correctly | Open dropdown | Appears directly below the textarea, not off-screen |

### 4.3 Insertion

| # | Test | Steps | Expected |
|---|---|---|---|
| 4.3.1 | Click to insert | Select a user from dropdown | `@Display Name` inserted at cursor; dropdown closes |
| 4.3.2 | Keyboard insert | Navigate with arrows → press `Enter` | Same as above |
| 4.3.3 | Escape dismisses | Open dropdown → press `Escape` | Dropdown closes; textarea unchanged |
| 4.3.4 | Submitted comment renders link | Submit comment with a mention | `@Display Name` rendered as `<a class="epm-mention">` in comment |

### 4.4 Non-logged-in `@username` fallback

| # | Test | Steps | Expected |
|---|---|---|---|
| 4.4.1 | Raw token resolves on display | Submit comment containing `@alice` (exact `user_nicename`) as any user | Displayed comment shows `<a class="epm-mention">@Alice Admin</a>` |
| 4.4.2 | Unknown username left alone | Submit comment with `@nobody` (no matching user) | Token left as plain text — not wrapped in `<a>` |

---

## 5. Profile URL resolution

For each integration, activate the relevant plugin first.

| # | Integration | Test | Expected |
|---|---|---|---|
| 5.1 | WordPress only | No BuddyPress/bbPress active → insert mention | `href` = `/author/username/` (author archive) |
| 5.2 | BuddyPress active | Activate BuddyPress → insert mention | `href` = BuddyPress member URL (`/members/username/`) |
| 5.3 | bbPress active | Activate bbPress (no BuddyPress) → insert mention | `href` = bbPress profile URL |
| 5.4 | Both active | Activate both → insert mention | BuddyPress URL takes priority over bbPress |
| 5.5 | `epm_profile_url` filter | Add filter returning custom URL → insert mention | Custom URL used in the inserted `href` |

---

## 6. Front-end rendering

| # | Test | Expected |
|---|---|---|
| 6.1 | Mention link visible on front end | View published post | `@Display Name` appears as a styled link |
| 6.2 | Link goes to correct profile | Click a mention link | Navigates to the user's profile page |
| 6.3 | `.epm-mention` class present | Inspect the `<a>` element | Class `epm-mention` applied |
| 6.4 | `data-user-id` present | Inspect the `<a>` element | Correct WP user ID in attribute |
| 6.5 | Default styles load | View page source / DevTools | `epm-mention-style` stylesheet enqueued |
| 6.6 | Hover state | Hover over a mention | Underline appears (per stylesheet) |

---

## 7. Security

| # | Test | Expected |
|---|---|---|
| 7.1 | XSS in search param | `GET /epm/v1/users?search=<script>alert(1)</script>` | Input sanitized; no script in response |
| 7.2 | Nonce required | Remove `X-WP-Nonce` header from AJAX call | `403` response |
| 7.3 | Mention `href` escaped | Insert mention, view page source | `href` value is properly escaped — no raw `"` injection |
| 7.4 | Comment token injection | Submit comment with `@<script>alert(1)</script>` | Token not matched; plain text in output |
| 7.5 | `data-user-id` is integer | Inspect inserted element | Attribute value is a plain integer, not user-supplied string |

---

## 8. Performance

| # | Test | Expected |
|---|---|---|
| 8.1 | Editor script not on front end | View a post (logged in, not in editor) | `epm-mention-format` script **not** in page source |
| 8.2 | View script only on comment pages | View a page with comments closed | `epm/mentions-view` module **not** enqueued |
| 8.3 | View script present on comment pages | View a post with comments open (logged in) | `epm/mentions-view` module enqueued |
| 8.4 | Transient present after search | After first search, check `wp_options` for `_transient_epm_users_*` | Row exists with 5-minute expiry |
| 8.5 | No extra DB queries on cached request | Second identical search (within 5 min) with Query Monitor | `WP_User_Query` not executed |

---

## 9. Accessibility

| # | Test | Expected |
|---|---|---|
| 9.1 | Dropdown has `role="listbox"` | Inspect dropdown `<ul>` | `role="listbox"` attribute present |
| 9.2 | Dropdown has `aria-label` | Inspect dropdown `<ul>` | `aria-label="Mention suggestions"` present |
| 9.3 | Keyboard-only navigation | Use only keyboard in block editor | Can open, navigate, select, and dismiss dropdown without a mouse |
| 9.4 | Screen reader test | Use VoiceOver or NVDA to interact with the dropdown | Role and label announced correctly |

---

## 10. Compatibility

| # | Test | Expected |
|---|---|---|
| 10.1 | Twenty Twenty-Four theme | Activate TT4, insert and view a mention | Mention renders correctly; no style conflicts |
| 10.2 | Astra theme | Activate Astra, insert and view a mention | Mention renders correctly |
| 10.3 | WooCommerce active | Activate WooCommerce alongside EPM | No PHP errors; no JS console errors |
| 10.4 | Plugin Check Plugin | Run PCP against easy-profile-mentions | No errors or warnings |
| 10.5 | PHP 7.4 | Run on PHP 7.4 | No deprecation warnings or errors |
| 10.6 | PHP 8.3 | Run on PHP 8.3 | No deprecation warnings or errors |

---

## 11. i18n

| # | Test | Expected |
|---|---|---|
| 11.1 | Text domain loads | Check `load_plugin_textdomain` fires on `init` | No "text domain not loaded" notice |
| 11.2 | Translatable strings wrapped | Grep source for bare English strings | All user-facing strings use `__()` / `esc_html__()` |

---

## Notes

- Use **Query Monitor** (free plugin) for tests 2.4.1, 8.1–8.5
- Use **browser DevTools → Network tab** to inspect REST requests and responses
- Use **Code Editor** (⋮ menu in block editor) to inspect raw block HTML after insertion
- Record any failures with the browser console output and the exact reproduction steps
