# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.8.4] - 2026-12-28

### Fixed
- **Icons are back in the preview of the editor.** Font Awesome icons in the text of a page were empty in the preview, although the finished page had them: the browser refused the font, because the preview was cut off from the address of the forum. This works with the icons that come with Flarum and with those from a CDN. A Font Awesome Kit is a script, so its icons still show only on the finished page. As before, scripts do not run in the preview, and links and forms in it lead nowhere.

### Changed
- **Moving a page under another one reads fewer pages.** To make sure that a page does not end up below itself, the forum read the whole tree of pages. Now it reads only the pages above the new place. Nothing changes in what is allowed.

## [2.8.3] - 2026-12-28

### Changed
- **Breadcrumbs and pinned pages need fewer queries in a deep tree.** One query reads up to five levels of pages at once. Until now every level was a separate query: with six pages above the open one it took six of them, now it takes two. The breadcrumbs, the order of pinned pages and the rights are the same as before, however deep the tree is.

### For developers
- `HtmlRenderer` now says in the code why the HTML of a page is not cleaned. Raw HTML is what this type of page is for. Only administrators write such pages until they give the right to a group in the panel, which warns them first. Everybody else has Markdown and BBCode, which are safe.

## [2.8.2] - 2026-12-27

### Changed
- **Pinned pages no longer read the list of all pages.** To put several pinned pages in order, the forum read the place of every page there is, each time somebody opened it. Now it reads only the pages above the pinned ones, and nothing more when the pinned pages are at the top level. The order is the same as before.

## [2.8.1] - 2026-12-27

### Changed
- **Pinned pages cost one small query.** A page pinned for one group no longer makes the forum read the whole list of pages for everybody else, only to show them nothing.
- Breadcrumbs read only the pages above the open one. Until now they read the parents of all pages.
- The text for search engines and for readers without JavaScript comes from the page that is already drawn. HTML pages are not read from the database and drawn a second time.
- PHP pages give this text too. Their code still runs once.

## [2.8.0] - 2026-12-27

### New
- **The panel decides which groups create which pages, HTML and PHP too.** Both are now in the *Permissions* tab next to the other types. Before you give one of them to a group, the panel says what its members will be able to do and asks you to confirm. Until now only a command on the server could do this.

### Changed
- The panel no longer asks anybody to edit `config.php`. Administrators write PHP pages from the start; the lock in that file stays for those who want it.
- When PHP pages are closed in `config.php`, the list of types says so instead of showing PHP in grey without a word.

## [2.7.3] - 2026-12-27

### Fixed
- README: the command that lets a group write PHP pages is `php flarum advancedpages:permission grant GROUP php --force`. Version 2.7.2 showed a wrong name.
- Nothing in the code has changed.

## [2.7.2] - 2026-12-27

### Changed
- The texts of the editor (`/api/advanced-pages-texts`) are given only to people who may open the editor.
- When the views of the last 30 days cannot be counted, the log of the forum says why. The list of pages works as before.
- The newest CodeMirror (the code editor) and highlight.js 11.13 (colours of code).
- The package from Packagist contains the sources of the scripts (`js/src`), not only the built files.
- The tools that build the scripts are up to date, `npm audit` reports nothing.
- `composer.json` names the extensions that this one works with when they are there: BBCode, Markdown, Emoji, FoF Formatting, FoF SEO and Magnet Link.
- A comment at `eval()` says again that it is there on purpose, that it is not a sandbox, and what protects it.
- README: who can write PHP pages. The right is not in the panel, only the console of the server gives it to a group other than administrators.

## [2.7.1] - 2026-12-26

### Changed
- README: a button at the top leads to *Support the project*. It also says plainly that the SQLite database is only for the tests, and that the extension uses the database of your forum.
- Nothing in the code has changed.

## [2.7.0] - 2026-12-26

### Added
- *Settings → Editing from the page*: what the people who can edit a page see on it. It can be a small button by the title, the bar above the page that says who sees it, or nothing.

### Changed
- **The small button is the default, so the bar above pages is gone** until you choose it. A page that is a draft, hidden or only for some people shows a small icon beside the button.

### Fixed
- The icons on the tabs of the panel are in line with their names.

## [2.6.0] - 2026-12-26

Needs Flarum 2.1.

### Security
- **PHP pages can be locked in `config.php`**: `'advancedPages' => ['php' => 'locked']` lets them run, but nobody can write or change their code in the panel. `off` stops them.
- The preview is a frame where no script runs, and its styles stay inside.
- Breadcrumbs no longer tell readers the titles of draft, hidden or restricted pages above.
- A person who may only create pages can no longer pin them to the menu, change their order or add CSS, and what they save waits for approval (can be turned off).

### Added
- **The editor on the forum.** People with permission find *New Page* in the menu of their account and *Edit* on their pages.
- **Full screen** with the preview beside the text, *Save and stay*, and Ctrl+S. Tab indents code.
- **The last 20 versions** of every page.
- Unsaved text is kept in the browser and offered again.
- When a page was saved by somebody else in the meantime, the editor asks instead of overwriting it.
- **A changed address of a published page leads to the new one.** The old addresses are listed in the editor and can be removed.
- Pages below a page, and links to the previous and next one. On for new pages; for the ones you have, turn it on in the editor.
- Table of contents and links to headings on Markdown and BBCode pages (off by default).
- Pages in the forum's search (off by default).
- The main address, a picture for link previews, the text of the page for search engines, and *Do not show this page in search engines*.
- Icons are chosen from a list.
- *Only the chosen groups* or everyone, and *Set the same for pages below*.
- Order of pages with buttons, so also on a phone and with the keyboard.
- Commands: `advancedpages:export`, `advancedpages:import` (also from FoF Pages) and `advancedpages:tidy`.

### Changed
- **Views count people**: no robots, no administrators, no forms, one person on one page once in half an hour. The numbers will grow more slowly than before. The list shows the last 30 days and the total.
- The preview is made by the server with the same code as the page.
- Formatting buttons show only what works on your forum, in your language. Markdown tables and task lists need *PipeTables* and *TaskLists* of FoF Formatting.
- The list of pages no longer downloads their content, and a new order is saved with one request.
- The code editor and the colouring of code are downloaded only when they are needed: the panel loads 17 KB instead of 816 KB, a reader 20 KB less.
- Colours of code no longer change posts.
- People who manage pages also see drafts and hidden pages.
- A new page stands at the end of its level.
- The donation window is replaced by a link to the README.

### Fixed
- Scripts of HTML and PHP pages run in the order in which they are written.
- A PHP page opened with the Back button keeps the parameters of its address.
- A redirect with a countdown no longer takes away a reader who has already left.
- A page that does not exist and a lost connection each have their own message.
- Wide tables can be scrolled on a phone, and the code buttons can be read there.
- Links on plain text pages keep `&` and leave out the full stop at the end of a sentence.
- An edited post that starts with a code block shows its new text at once.
- Suggested addresses keep Polish, German, Nordic and Cyrillic letters (`zasady-spolecznosci`).
- A wrong field is named, and its tab is opened.
- `[spoiler]` on pages is a proper box also when posts keep the forum's own spoiler.
- Smaller gaps in quotes and tables.
- `$pages->tree()` of an unknown page gives an empty list.
- Warnings silenced with `@` in PHP pages no longer fill the log.
- A redirection to `/tags` works on a forum in a subfolder.

### Removed
- The extended `[url]` tag. Flarum's own `[url]` accepts every address that is safe.

### Upgrade notes
- Run `php flarum migrate`.
- Permissions given to groups before work as they did; check who can *create* pages, because these people now get the editor on the forum.

## [2.5.0] - 2026-12-24

### Added
- **An icon next to the page title** ([#3](https://github.com/TryHackX/flarum-advanced-pages/issues/3), asked for by
  @JoZ3). A page can have a FontAwesome icon, shown before the title in the page header the way a tag's page or
  Messages show theirs. The field *Title icon* is in the page editor, with a preview; left blank, the header looks
  as before. The admin page list shows the icon too, and a page pinned to the navigation menu uses it for its link
  unless the link has an icon of its own.

### Upgrade notes
- Run `php flarum migrate`: the pages table gets a new column, `icon`.

## [2.4.4] - 2026-12-23

### Fixed
- **A page that does not exist, or that the visitor may not see, answers 404 again on Flarum 2.1.** Flarum 2.1
  returns errors of its internal API client as a response instead of an exception, so `/p/{slug}` sent an empty
  forum page with status 200. The content of a hidden page was not sent. Flarum 2.0 behaves as before.

## [2.4.3] - 2026-10-28

### Added
- **German, Russian, Vietnamese and Simplified Chinese translations** (`de`, `ru`, `vi`, `zh-Hans`) from Weblate,
  by Claudius Henrichs (German), Arseny (Russian), Ngô Quốc Đạt (Vietnamese) and Golden, tuboshu and yannisme
  (Simplified Chinese): all 92 texts in each. Checked against the English ones like the Spanish one: the same
  placeholders, no markup, no links and nothing that runs; the longest labels wrap in the admin table and fit the
  code-block toolbar.

## [2.4.2] - 2026-10-28

### Added
- **Spanish translation** (`es`), by @JoZ3 on Weblate: all 92 texts of the admin panel and the forum. Checked
  against the English ones before inclusion: the same placeholders (`{seconds}`), no markup, no links and nothing
  that runs; the longer Spanish labels wrap in the admin table and fit the code-block toolbar.

## [2.4.1] - 2026-10-20

### Security
- **The admin editor's Preview no longer runs code from BBCode / Markdown
  pages.** The preview is rendered in the browser — a light BBCode converter
  and `marked`, which passes raw HTML through — while the forum renders the same
  pages with Flarum's formatter, which escapes everything. A page written by a
  non-admin author (e.g. `[img]x" onerror="…[/img]`, or raw HTML in Markdown)
  ran JavaScript in the session of whoever opened its preview, an administrator
  included. The preview is now parsed in an inert document and stripped of
  scripts, `on*` handlers and non-http(s) URLs. HTML pages keep their raw
  preview — they are executable by design and run the same way on the forum.
- **Group-restricted pages follow Flarum's permission groups.** A suspended
  user (flarum/suspend) or an account whose e-mail is not confirmed yet now
  counts as a guest for per-group visibility, exactly like for every other
  permission; before, they kept access to their groups' pages. "Guest" in a
  page's groups still means "not logged in". Login-required pages are unchanged.

### Fixed
- A parent page that does not exist is reported on the *Parent* field (422)
  instead of failing at the database foreign key with a server error.
- Visible groups are stored as unique group ids; a value that is not a group id
  is rejected. A string such as `"3"` used to be stored as-is — the listing
  (JSON match on the number) then hid the page while a direct view allowed it.
- Breadcrumb and pinned-navigation links include the forum's base path, so they
  work for a forum installed in a subfolder (`example.com/forum/p/…`).

## [2.4.0] - 2026-10-20

### Security
- **Extended `[url]` parser: allow-list instead of a scheme deny-list.** With the
  *Extended URL parser* setting on, a literal `[url]` left by s9e became a link
  unless it started with exactly `javascript:` / `data:` / `vbscript:`. Browsers
  strip leading spaces and ASCII tabs/newlines inside URLs, so
  `[url= javascript:…]` still produced a clickable script link. Now only
  `http(s)://`, `mailto:` and same-site links (`/path`, `#anchor`, `?query`)
  become links; whitespace, control characters or a backslash leave the tag as
  plain text. The target is also decoded once before escaping, so links with
  `&` in the query string are no longer double-escaped (`&amp;amp;`).
- **Redirect targets reject backslashes.** Browsers read `\` as `/` in http(s)
  URLs, so a "root-relative" target like `/\example.com` left the site exactly
  like the refused protocol-relative `//example.com`.
- `PageTree` / `PinnedPages` without an actor now scope to a guest instead of
  returning every page (hidden, unpublished and group-restricted included). No
  current caller passes `null`; this closes the trap for PHP pages and future code.

### Fixed
- `advancedpages:permission grant <group> all` now also grants the
  `redirect` type — "all" covered every create type except that one.

### Changed
- Requires Flarum `^2.0.2` and PHP `^8.3` (as Flarum 2.0.2 itself).

## [2.3.1] - 2026-07-06

### Changed
- **The PHP renderer's exec method is renamed to tell the truth.**
  `PhpRenderer::executeInSandbox()` → `executeUnsandboxed()`, with a docblock
  spelling out that a PHP page runs `eval` with the **full privileges of the
  web-server process** (`exec`/`system`, filesystem, env vars, DB, network) — there
  is no sandbox and never was. This is by design: `advancedPages.create.php` stays
  console-only behind `--force`, and the editor already shows a warning for the PHP
  type. Pure naming/documentation change — the old name implied an isolation the
  code never provided; no behaviour change.

### Removed
- **Dead `marked` highlight-option block in the admin editor.**
  `marked.setOptions({ highlight })` had no effect — `marked` dropped that option in
  v5 and the project is on v17, so the call was silently ignored. Admin preview code
  highlighting is (and stays) handled by `highlightPreview()` via
  `hljs.highlightElement`, so removing the block changes nothing on screen; it just
  deletes code that never ran.

*This release rebuilds the JS bundle; no CSS changes and no new migrations. Run
`php flarum cache:clear` after updating (`composer` installs the prebuilt
`js/dist`, so no Node build is needed on the server). Fully backward compatible.*

## [2.3.0] - 2026-07-06

### Added
- **Pin pages to the navigation menu.** A new **“Pin to navigation menu”** toggle
  in the page editor surfaces a page as a link in the forum's index-sidebar
  navigation — the same *Dropdown-menu* list that holds *All Discussions* and links
  added by other extensions (*Members*, *Badges*, …). When pinned, two optional
  fields appear: a **Menu icon** (a FontAwesome class, e.g. `fas fa-book`; blank
  falls back to a default icon) and a **Short Name** (a shorter menu label for when
  the page title is too long; blank uses the title). Each pinned link is a plain
  full-page-load link (not an in-app SPA route), so a pinned redirect forwards on
  the server straight away — no "Loading…" step — and clicking behaves the same as
  the page-list "open" link (including ⌘/Ctrl-click into a new tab). Pinned links
  are ordered exactly like the admin page list
  (parent/child tree, then per-level order) and honour every visibility rule — a
  draft, hidden, restricted or group-limited page appears in the menu only for
  viewers allowed to open it. The set rides along on the forum payload
  (`advancedPagesPinned`), computed in a single lightweight, content-free query, so
  the menu renders with no extra request. Nothing is pinned by default. *(Adds an
  `is_pinned` / `pinned_icon` / `pinned_label` migration.)*
- **New "Redirection" content type.** A redirect page stores a destination URL and
  forwards visitors there, counting the visit first. A per-page **Redirect
  immediately** toggle chooses the behaviour: on (default) issues a real HTTP 302 at
  `/p/{slug}` (handled by a dedicated `PageViewController` before the SPA loads);
  off shows the page with a live **5-second countdown** ("You will be redirected in
  N s…") above the destination link, then forwards automatically (no click required,
  via a delayed meta-refresh plus a client-side timer). The target is validated on save and wherever it is
  rendered: only an `https://`/`http://` address or a root-relative `/path` is
  accepted, so it can never carry a `javascript:`/`data:` scheme into a redirect or
  a bare href. It pairs with pinning to give **custom menu links** (internal or
  external); the pinned link points at the page's own `/p/{slug}` (not straight at
  the destination) so those clicks are counted before forwarding. Creation is gated
  by a new, grid-grantable `advancedPages.create.redirect` permission. *(Adds a
  `redirect_immediate` migration; the URL itself lives in the existing `content`.)*
- **Per-page view counter.** Every page now tracks how many times it has been
  viewed, incremented once per visit with a single atomic `view_count = view_count
  + 1` update that never touches `updated_at`. It is shown in a new **Views** column
  in the admin list (after *Groups*) and exposed to PHP pages as `$page->view_count`
  (and on every page in the `$pages` tree helper), so a page can build e.g. a
  "most viewed" list. *(Adds a `view_count` migration.)*

### Fixed
- **Saving a page no longer renders (executes) its content.** The API used to
  render `contentHtml` on every non-list response, including create/update — so
  saving a PHP page ran it, and a page that called `exit()`/`header()` aborted the
  save response with an "Oops! Something went wrong" error (the page saved anyway).
  `contentHtml` is now rendered only on reads (GET); a save just persists. (For
  redirects, use the Redirection content type rather than a PHP `header()` page —
  PHP pages are rendered inline and cannot emit HTTP headers or `exit`.)
- **The admin page list is horizontally scrollable on mobile.** On narrow screens
  the table (type, status, groups, views and action columns) overflowed the viewport
  and clipped, hiding values; it now scrolls horizontally so every column stays
  readable.
- **Action buttons in the admin list are vertically aligned.** The drag-to-reorder
  handle sat on the text baseline, a few pixels below the Edit/open buttons; the
  actions cell is now `inline-flex` + `align-items: center`, so the handle lines up
  with the rest.
- **A page with an empty `visibleGroups` array is no longer hidden from everyone.**
  The `array` cast persists `[]` as the JSON string `'[]'`, which the visibility
  scope's `whereNull` / `whereJsonContains` checks all miss — silently hiding the
  page. Saving now normalises an empty array to `NULL` (the single “no restriction”
  sentinel), and the scope additionally treats a literal `'[]'` as unrestricted so
  any legacy row stays visible (plain string equality, kept cross-database).

### Changed
- **The POST form-submission route no longer hardcodes an internal Flarum container
  binding.** `POST /p/{slug}` now resolves through Flarum's own
  `RouteHandlerFactory::toForum()` — the documented factory `Extend\Frontend` uses
  for the GET route — via a small `PageFormController`, instead of reaching for the
  `flarum.frontend.forum` binding by name. Behaviour is identical (verified: PHP
  pages still receive `$_POST` / `$_FILES` and the CSRF token); the route is now
  resilient to core refactors of that binding and is unit-testable.
- **highlight.js language registration is shared.** The forum `PageView` and the
  admin editor preview now import one `common/hljs` module instead of each
  registering the same nine languages, so the set can never drift between them.
- **The PHP page sandbox resolves its `$pages` tree helper through the container.**
  `PhpRenderer` now builds `PageTree` via `container->make(…, ['actor' => …])`
  rather than `new`, so any future `PageTree` dependencies are auto-wired and it can
  be substituted in tests.
- Documented in the `parent_id` migration why it must use raw closures rather than
  the `Migration::addColumns()` helper (self-referencing foreign key).

*This release rebuilds the JS bundle, changes CSS and adds migrations — run
`php flarum migrate && php flarum cache:clear` after updating (`composer` installs
the prebuilt `js/dist`, so no Node build is needed on the server). Backward
compatible; nothing is pinned and no page redirects until you opt a page in.*

## [2.2.0] - 2026-06-22

### Added
- **“Select / Copy” buttons on code blocks.** Every code block on an Advanced
  Page now gets a small toolbar in its top-right corner: *Select* highlights the
  whole block, *Copy* copies the current selection — or the entire block when
  nothing is selected — to the clipboard (with a brief “Copied!” confirmation). A
  new admin setting, **“Show Select / Copy buttons on code blocks in forum posts”**
  (Forum Integration, off by default), extends the same toolbar to the code blocks
  of regular forum posts.

### Changed
- **Code blocks are now height-capped and scroll internally.** A tall code block
  on a page is limited to `max(50vh, 250px)` and scrolls inside, instead of
  stretching the page to its full height — mirroring how forum posts render code.
- **The page editor modal keeps its header pinned while the body scrolls.** The
  modal's flex chain targeted the wrong level — Flarum's `FormModal` nests the
  content as `.Modal-content > form > .Modal-header + .Modal-body`, so on tall
  content the header scrolled away with the form. The form is now the flex column
  and the body scrolls under a fixed header.
- **Hardened the editor modal's desktop height against stricter LESS compilers.**
  The `max-height: calc(100vh - 60px)` rules are now wrapped in LESS
  string-escaping (`~"…"`). Some `less.php` builds pre-evaluate mixed-unit
  `calc()` (`vh` combined with `px`) down to a bogus `calc(40vh)`, which renders
  the modal far too short; the escape forces the expression through untouched.

### Fixed
- **Code blocks on preserve-newline BBCode pages no longer collapse onto a single
  line.** In `preserve` newline mode the renderer turns line breaks into `<br>`,
  including inside `[code]` blocks; the pass that converts those back to real
  newlines required `</code></pre>` to be adjacent, but s9e TextFormatter inserts
  its highlight.js loader `<script>` tags between `</code>` and `</pre>`, so it
  never matched. The surviving `<br>`s were then flattened by the frontend's
  highlight.js (which reads `textContent`, where a `<br>` contributes nothing),
  dropping the whole block onto one line. The repair now matches up to `</code>`
  regardless of trailing scripts, so code renders multi-line exactly as it does in
  forum posts. Flarum-mode pages were never affected.
- **Oversized empty gap above page content, most visible under breadcrumbs.** A
  leading heading applied its `margin-top` (1.5em) on top of the content's own top
  padding, and breadcrumbs stacked their bottom margin on as well — together a
  ~110px empty band under the hero. The first child's top margin is now zeroed and
  the content's top padding is trimmed when breadcrumbs precede it. Measured
  hero→first-line gap dropped from 112px to 45px with breadcrumbs and 75px to 30px
  without; spacing between subsequent elements is unchanged.

*This release rebuilds the JS bundle and changes CSS — run `php flarum cache:clear`
after updating (`composer` installs the prebuilt `js/dist`, so no Node build is
needed on the server). No new migrations; fully backward compatible.*

## [2.1.5] - 2026-06-21

### Changed
- **Ancestor chain now resolves in a fixed two queries regardless of nesting
  depth.** Building on 2.1.3's per-request memoisation, the parent walk no longer
  lazy-loads one `SELECT` per level: it reads the whole `(id → parent_id)` forest
  in a single lightweight query, walks it in memory, then hydrates the ancestor
  rows in one more query. A page N levels deep now issues 2 queries instead of N.
  Pure query-builder, so it stays cross-database (MySQL/MariaDB, SQLite,
  PostgreSQL); breadcrumb output is byte-identical.
- **Parent-cycle check is skipped when the parent isn't changing, and otherwise
  runs in a single query.** Editing a page without touching its `parentId` (e.g. a
  content-only edit) no longer walks the ancestry at all; when the parent *does*
  change, the check reads one prefetched `(id → parent_id)` map instead of one
  `Page::find()` per level. The 422-on-cycle behaviour is unchanged.
- **Formatter configuration now uses constructor injection.** The custom BBCode
  setup (`[table]`, `[spoiler]`, `[center]`) moved from a `resolve()` call inside a
  `configure()` closure to an injected, invokable `FormatterConfigurator` class.
  Internal cleanup only — the compiled formatter output is byte-identical, verified
  across this extension's tags and unaffected third-party tags.
- The *Allow script execution* checkbox **label** now reads “Allow script tags to
  run on this page”, matching the help text that already (since 2.1.1) spells out
  that the toggle gates `<script>` tags only and is **not** a sandbox.
- Internal tidy-ups: the PHP renderer balances its error handler with
  `restore_error_handler()` instead of re-setting the previous one, and
  content-type validation references the `CONTENT_TYPES` constant instead of a
  duplicated literal list.

### Fixed
- **The extended `[url]` parser no longer rewrites `[url]` inside code blocks.**
  With the optional `bbcode_url` setting enabled, a literal `[url]…[/url]` written
  inside a `[code]` block (or any `<pre>`/`<code>`) was turned into a link; those
  regions are now shielded before the post-render pass, so code samples render
  verbatim. The setting is off by default, so only forums that enabled it were
  affected.

*No new migrations and no JS/asset changes (`js/dist/*` unchanged); fully backward
compatible. Run `php flarum cache:clear` after updating — the formatter
configuration and a UI label changed.*

## [2.1.4] - 2026-06-12

### Changed
- `PageResource` now resolves the `PageRenderer` once when the resource boots —
  via the framework's `boot()`/container, the same way it injects events and
  validation (the `Bootable` concern) — instead of calling the global `resolve()`
  helper inside the `contentHtml` getter on every single-page request. Purely an
  internal dependency-resolution cleanup; no behaviour change, no migrations, no
  JS changes.

## [2.1.3] - 2026-06-12

### Changed
- **Ancestor chain is now walked once per request and memoised.** A nested
  page's breadcrumbs read both its ancestor list (`ancestors()`) and its tree
  root (`rootPage()`); these previously triggered two independent parent-chain
  walks, each lazy-loading every level — an extra query per level, doubled. The
  chain is now traversed a single time and cached on the model, so a page N
  levels deep no longer issues ~2N parent queries on every single-page view.
  Behaviour is unchanged: the full chain is still followed regardless of
  per-page visibility, so breadcrumbs render identically.

### Fixed
- **Parent-cycle rejection now returns a 422 validation error, not a 403.**
  Assigning a parent that would make a page its own ancestor is invalid input,
  not a permission failure. It now raises a `ValidationException` pointing at the
  `parentId` field (`/data/attributes/parentId`) instead of a
  `PermissionDeniedException`, so API clients and the admin UI receive a correct,
  field-level error message.
- README *Requirements* now states PHP `^8.2`, matching `composer.json` (it was
  an outdated `^8.1`).

## [2.1.2] - 2026-06-11

### Changed
- `composer.json` metadata: expanded the description and keywords (nested pages,
  breadcrumbs, permissions), raised the PHP floor to `^8.2`, pinned
  `flarum/core` to `^2.0.0-rc.1`, and normalised the extension icon colour. No
  runtime behaviour change.

### Chore
- Removed `.editorconfig` and tidied `.gitignore`.

## [2.1.1] - 2026-06-10

### Added
- **Render cache for Markdown and BBCode pages.** The expensive s9e
  parse+render step is now memoised in Flarum's file cache. Cache keys derive
  from the page content, so editing a page produces a fresh render
  automatically, and `php flarum cache:clear` (already required after changing
  BBCode/formatter settings) wipes the entries. PHP pages are never cached
  (their output is request-dependent); the actor-dependent spoiler gating and
  the `[url]` post-processing still run per request, outside the cache.

### Changed
- The raw `content` field is now also exposed to holders of
  `advancedPages.manage` (page managers), not only administrators — so an
  API-driven edit can read the current content instead of unintentionally
  blanking it. Everyone else still receives only the rendered output.
- The *Allow script execution* help text and the README *Security* section now
  state plainly that the toggle gates `<script>` tags only and is **not** a
  sandbox: raw HTML can still run JavaScript via other vectors (inline
  event-handler attributes such as `onerror`), so HTML-page creators should be
  treated as able to run JS regardless of the toggle.

### Fixed
- **Nested spoilers no longer leak.** `hideSpoilerContent()` now finds the
  matching close of each outermost spoiler with a depth-aware scan instead of a
  non-greedy regex, which previously stopped at the first `</details>` and
  leaked the remainder of an outer spoiler that contained a nested one (and
  produced malformed markup). Non-spoiler HTML is left byte-for-byte untouched.
- A page whose slug is all digits (e.g. `2024`) is now reachable through the
  Show endpoint: `find()` falls back to a slug lookup when no page has that id.
- The editor's `<select>` menus (Parent Page, Content Type, Newline Mode) no
  longer clip the descenders of letters — Flarum's fixed `.FormControl`
  `height: 36px` is relaxed to `height: auto` (with a `min-height`) for selects
  inside the modal.

### Chore
- Deduplicated `.gitignore` (doubled `vendor/` and `node_modules/`, redundant
  `.DS_Store`, and the self-referential `.gitignore` entry that kept the file
  itself untracked).

## [2.1.0] - 2026-06-10

### Added
- **Nested / child pages.** Pages can have a parent, forming a tree. The editor
  has a *Parent Page* selector, the admin list shows the hierarchy as an indented
  tree, and pages render breadcrumbs from the parent chain. The hierarchy is the
  organisation (tree / order / breadcrumbs); the slug is the independent URL and
  may still be a slash path (e.g. `/p/docs/getting-started`).
- **Drag-and-drop ordering & nesting.** Each admin row has a grip handle (`⋮⋮`)
  at the end of the Actions column. Drag a page **onto** another to nest it under
  that page, or **between** rows to reorder — with live drop indicators and
  animations. Order persists (`position`) per parent. A page can't be dropped
  into its own subtree.
- **Per-tree breadcrumb CSS.** On a root page (no parent), tick *Custom
  breadcrumbs CSS?* to style — or hide (`display:none`) — the breadcrumbs for
  that whole tree (targets `.AdvancedPages-breadcrumbs`).
- **Per-content-type creation permissions** — `advancedPages.create.text`,
  `.bbcode`, `.markdown`, `.html`, `.php` (admins always bypass). The safe
  types (text / BBCode / Markdown) are toggleable in the admin permission grid;
  the code/script-capable types (HTML, PHP) are intentionally *not* in the grid.
- **`php flarum advancedpages:permission` console command** — grant / revoke /
  list these permissions per group from the CLI. Granting the sensitive
  `html` / `php` / `all` permissions requires an explicit `--force` flag. This
  is the only way to delegate HTML/PHP page creation, so it can never be enabled
  by an accidental click in the admin panel.
- **Per-page "Allow script execution" toggle.** `<script>` tags embedded in page
  content now run only when this is enabled (off by default for new pages).
  Existing HTML/PHP pages are migrated with it enabled so they keep working.
- **`$actor` now works inside PHP pages** — it is the real current user (a guest
  object for guests), passed straight from the request rather than always `null`.
- **PHP pages can handle POST and file uploads.** `/p/{slug}` now also accepts
  POST, so PHP pages receive `$_POST` / `$_FILES` from forms that submit back to
  themselves (e.g. contact forms, uploaders). `$_GET` already worked. CSRF stays
  enforced: forms must submit the session token, exposed to PHP pages as the new
  `$csrfToken` variable. A live demo ships at `/p/php-request-test`.
- **`$pages` tree helper in PHP pages** — a read-only, visibility-scoped
  navigator over the page tree (`->all()`, `->roots()`, `->children()`,
  `->tree($slug)`, `->find()`, `->ancestors()`) for building nav menus, sidebars
  or sitemaps without leaking pages the viewer can't see.

### Changed
- Per-group page visibility now uses Laravel's cross-database
  `whereJsonContains()` instead of the MySQL-only `JSON_CONTAINS()`, so it works
  on SQLite 3.38+ and PostgreSQL as well as MySQL/MariaDB.
- Migrations standardised on `Flarum\Database\Migration` helpers; removed the
  MySQL-only `->after()` column modifiers.
- The admin page list now loads every page (previously only the first 20 were
  shown) and renders from the store.
- The "Reset extension settings" cancel-button styling is now pure CSS instead
  of a document-wide `MutationObserver`.

### Fixed
- **Spoiler permission gating** now works regardless of the *Replace Forum
  Spoiler* setting and no longer leaks spoiler content that contains nested
  `<div>`s. The locked-spoiler message is now translatable.
- Embedded page scripts no longer execute twice; removed the global
  `DOMContentLoaded` re-dispatch that could disrupt other extensions.
- `PagePolicy::view()` now enforces per-group visibility, matching the list scope.
- PHP render errors are logged with the real page id.

### Security
- HTML and PHP page creation are admin-only by default and can only be delegated
  through the `advancedpages:permission` console command. HTML is still rendered
  **raw** by design (see *Security* in the README) — it is not sanitised.

### Removed
- Dead code: unused `PageValidator`, `PageRepository`, and `FormattedEditor.js`.

## [2.0.4] - 2026-05-30

### Added
- **`advancedPages.viewSpoilers` default grant** — new migration
  (`2026_05_29_000000_grant_view_spoilers_to_members.php`) that grants
  *View spoiler content* to the Members group on install / enable. Uses
  `Migration::addPermissions()` so it only inserts when the grant
  doesn't already exist — it never overrides an admin's manual change.
- **Reset Settings button in the admin panel** — `AdvancedPagesPage`
  is a custom admin page (extends `ExtensionPage`), so Flarum didn't
  auto-add the standard *Reset Settings* button next to *Submit*. We
  now render it via `this.resetButton()`, matching the experience of
  the other TryHackX extensions and letting admins revert this
  extension's settings to defaults from the same place.

### Fixed
- **Cancel button in core's "Reset extension settings" modal** now
  uses Flarum's standard `Button--inverted` style so it doesn't render
  as a plain borderless button. Implemented with a small
  `MutationObserver` that adds the `Button--inverted` class to the
  Cancel button when the modal appears in the DOM (the modal class
  is lazy-loaded by core and not statically importable, so we can't
  extend its prototype directly). Each TryHackX extension registers
  this independently; repeated `classList.add` of the same class is
  a no-op.

## [2.0.2] - 2026-04-09

### Added
- *Replace Forum Spoiler* setting — replaces Flarum's default inline
  spoiler with the Advanced Pages `details/summary` style across all
  forum posts.
- *Forum Integration* settings section in the admin panel.

### Changed
- Moved support button to the top of the admin settings page.
- Removed margin-top / padding-top / border-top CSS from the support
  button section.

## [2.0.1] - Initial tracked release

### Added
- 5 content types: HTML, BBCode, Markdown, PHP, Plain Text.
- Formatting toolbars for BBCode and Markdown editors.
- Live preview with syntax highlighting.
- CodeMirror-powered editor for HTML and PHP.
- BBCode extensions: table, spoiler, center, extended URL parser.
- Configurable newline modes for BBCode pages.
- Spoiler system with permission-based visibility.
- Admin panel with full CRUD, pagination, and inline settings.
- SEO support with meta descriptions and `<title>` tags.
- Access control: publish, hide, restrict, per-group visibility.
- Custom permissions for page management and spoiler viewing.
- Clean URLs at `/p/{slug}`.
