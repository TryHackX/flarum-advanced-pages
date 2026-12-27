# Advanced Pages

![License](https://img.shields.io/badge/license-MIT-blue.svg) [![Latest Stable Version](https://img.shields.io/packagist/v/tryhackx/flarum-advanced-pages.svg)](https://packagist.org/packages/tryhackx/flarum-advanced-pages) [![Donate: XMR · BTC · ETH](https://img.shields.io/badge/donate-XMR%20%C2%B7%20BTC%20%C2%B7%20ETH-f26822.svg)](https://github.com/TryHackX/flarum-advanced-pages#support-the-project)

A [Flarum](https://flarum.org) extension for **pages of your own**: rules, guides, landing pages, small tools and menu links, written in Markdown, BBCode, plain text, HTML or PHP.

![A page with its table of contents](assets/page.webp)

## Support the project

Advanced Pages is free and open source under the MIT license, written and maintained in spare time. If it is useful to you, please consider a donation. Any amount helps. Thank you!

<table>
  <thead>
    <tr><th>Currency</th><th>Network</th></tr>
  </thead>
  <tbody>
    <tr><td><b>Monero</b> (XMR)</td><td>Monero</td></tr>
    <tr><td colspan="2"><code>45hvee4Jv7qeAm6SrBzXb9YVjb8DkHtFtFh7qkDMxS9zYX3NRi1dV27MtSdVC5X8T1YVoiG8XFiJkh4p9UncqWGxHi4tiwk</code></td></tr>
    <tr><td><b>Bitcoin</b> (BTC)</td><td>Bitcoin (on-chain)</td></tr>
    <tr><td colspan="2"><code>bc1qncavcek4kknpvykedxas8kxash9kdng990qed2</code></td></tr>
    <tr><td><b>Ethereum</b> (ETH)</td><td>Ethereum (mainnet)</td></tr>
    <tr><td colspan="2"><code>0xa3d38d5Cf202598dd782C611e9F43f342C967cF5</code></td></tr>
  </tbody>
</table>

Send each coin only over the network named beside it; a transfer made over a different network may
never arrive. The same addresses are on the home page of
[tracker.tryhackx.org](https://tracker.tryhackx.org/), so each one can be checked against a second
source before you send.

## What it does

**For readers**
- Pages live at `/p/address`, also below each other: `/p/docs/getting-started`, with breadcrumbs, a list of pages below, and links to the previous and next one.
- Long Markdown and BBCode pages can have a table of contents, and every heading a link to copy.
- Code blocks are coloured and have *Select* and *Copy* buttons. The buttons can be added to posts too.
- An old address leads to the new one after a page is moved.
- Pages can have a tab in the forum's search.

**For writers**
- One editor in the panel and on the forum: formatting buttons, a preview made by the same code as the page, full screen with the preview beside the text, Ctrl+S.
- A small button by the title of a page opens the editor. In the panel it can be changed to a bar that says who sees the page, or switched off. Readers never see either.
- Unsaved text is kept in the browser. When somebody else saved the page in the meantime, the editor asks before it overwrites anything.
- The last 20 versions of every page.
- An icon, a description and a picture for link previews.

![The editor in full screen](assets/editor.webp)

**For administrators**
- The order and the tree of pages are changed by dragging or with buttons.
- A page can be a draft, hidden, only for signed-in people, or only for chosen groups. All pages below can be set the same at once.
- Pages can be pinned to the menu of the forum.
- Views count people, not robots: one person on one page once in half an hour, administrators not at all. The list shows the last 30 days and the total.

![The list of pages](assets/panel.webp)

## Requirements

- Flarum `^2.1`, PHP `^8.3`
- MySQL, MariaDB, PostgreSQL, or SQLite 3.38 and newer

## Installation and updates

```sh
composer require tryhackx/flarum-advanced-pages     # update: composer update tryhackx/flarum-advanced-pages
php flarum migrate
php flarum cache:clear
```

Then turn the extension on in the administration panel. Old daily view counts are deleted by [Flarum's scheduler](https://docs.flarum.org/scheduler).

## Types of pages

| Type | What it is |
|---|---|
| **Markdown**, **BBCode** | Drawn by the forum's own formatter, like posts. Tables and task lists in Markdown need *PipeTables* and *TaskLists* of [FoF Formatting](https://github.com/FriendsOfFlarum/formatting). |
| **Plain text** | Shown as written; addresses become links. |
| **Redirection** | Leads to a full `https://` address or to a path of the forum such as `/tags`, at once or after a countdown. Pinned to the menu, it is a menu link of your own. |
| **HTML** | Shown exactly as written, **not cleaned**. `<script>` tags run only if you allow it on that page, in the order in which they are written. |
| **PHP** | Runs on your server. See [below](#php-pages). |

A BBCode page can break lines like a post (every new line breaks the text, several empty lines give one gap) or keep every empty line.

## Who can do what

Out of the box only administrators can create and change pages.

| Permission | Where to give it | What it allows |
|---|---|---|
| Create plain text, BBCode, Markdown, redirections | Panel | Write pages of that type and change one's own. |
| Create HTML, PHP | Panel, after a warning | The same, but the author can run code in the browser of every reader (HTML) or on your server (PHP). Only administrators have it until you give it to a group. |
| Manage Advanced Pages | Panel | See, change, order, publish and delete all pages. Changing HTML and PHP pages also needs the permission for that type. |
| View spoiler content | Panel | Read closed `[spoiler]` boxes. Others get a notice; the text is not sent to them. Members have it by default. |

People with these permissions find *New Page* in the menu of their account and *Edit* on their pages. Until you turn off *Pages of authors wait for approval*, what they save stays a draft until somebody who manages pages publishes it.

```sh
php flarum advancedpages:permission list
php flarum advancedpages:permission grant Members markdown
php flarum advancedpages:permission grant "Trusted Authors" html --force
php flarum advancedpages:permission revoke Members markdown
```

Types: `text`, `bbcode`, `markdown`, `html`, `php`, `all`, and also `manage` and `spoilers`. A group is its name or its number. `--force` confirms the types that run code.

A suspended person, or one who has not confirmed the e-mail address, counts as a guest. Hiding a page does not hide the pages below it.

## Settings

| Setting | Default | |
|---|---|---|
| Table of contents | Off | For BBCode and Markdown pages with at least three headings. |
| Pages in the search window | Off | |
| Data for search engines and link previews | On | The main address, the title, the description, the picture and the text of the page in its source. Turn it off if another extension does this. |
| Pages of authors wait for approval | On | |
| `[table]`, `[spoiler]`, `[center]` | On | `[table]` and `[center]` work in posts too. |
| Use the spoiler of this extension in posts | Off | |
| *Select* and *Copy* in posts | Off | |

## PHP pages

A PHP page runs with **all rights of the forum on the server**, through `eval`. This is what the type is for, and it is not a sandbox.

Administrators can write them at once. You can give this right to other groups in the panel: *Advanced Pages*, tab *Permissions*. The panel warns and asks you to confirm it, because whoever writes a PHP page can run any code on your server, as soon as the page is saved.

There is also a lock for those who want one. Nobody can then write or change a PHP page, not even somebody who took over an administrator account. In `config.php`:

```php
'advancedPages' => ['php' => 'locked'],
```

| | Pages run | Code can be written and changed in the panel |
|---|---|---|
| `on` (default) | yes | yes |
| `locked` | yes | no |
| `off` | no | no |

The code sees these variables, and `$_GET`, `$_POST`, `$_FILES` and `$_SERVER`:

- `$page`: the page, with `->title`, `->slug`, `->view_count` and so on;
- `$actor`: the reader. A guest is an object too: `$actor->isGuest()`;
- `$settings`: the settings of the forum;
- `$csrfToken`: needed in forms, see below;
- `$pages`: the other pages that the reader can see.

```php
<h1>Hello, <?= htmlspecialchars($actor->isGuest() ? 'guest' : $actor->display_name) ?></h1>
```

Errors go to the log of the forum, with the line, and are never shown to readers. Output is collected, so `header()` and `exit()` do not work; to lead somewhere, use a *Redirection* page. When a page is opened from inside the forum, `REQUEST_URI` is the address of the API: build links with `$page->slug`.

**Forms.** A form sent with `method="post"` comes back to the same page. It has to carry the token:

```php
<?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
  <p>You wrote: <?= htmlspecialchars($_POST['message'] ?? '') ?></p>
<?php endif; ?>

<form method="post">
  <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken) ?>">
  <input name="message">
  <button>Send</button>
</form>
```

**A menu of pages.** `$pages` gives only what the reader can see, in the order of the panel:

| | |
|---|---|
| `$pages->all()` | All pages. |
| `$pages->roots()` | Pages at the top level. |
| `$pages->children('docs')` | Pages directly below one. |
| `$pages->tree('docs')` | `['page' => …, 'children' => […]]` for everything below; without an address, for all pages. |
| `$pages->find('docs')` | One page, or `null`. |
| `$pages->ancestors($page)` | Pages above, from the top. |

## Moving pages

```sh
php flarum advancedpages:export pages.json            # every page to one file
php flarum advancedpages:import pages.json --dry-run  # show what would be created
php flarum advancedpages:import fof-pages             # take over the pages of FoF Pages
```

Both extensions use `/p/…`, so turn FoF Pages off before importing. A page whose address is taken is skipped, and imported PHP pages are always drafts.

## Breadcrumbs

A page at the top level can have its own CSS for the breadcrumbs of everything below it, for example `.AdvancedPages-breadcrumbs { display: none; }`.

## Development

This part is only for people who change the code. **The tests run on a throw-away database of their own (SQLite, unless you choose another one), never on the database of a forum.** An installed extension uses the database of your forum, and `php flarum migrate` makes its tables there.

```sh
composer install && composer test:setup && composer test
cd js && npm ci && npm test && npm run build
```

- The migration of `parent_id` does not use `Migration::addColumns()`, which cannot make a foreign key.
- `PinnedPages` works without the `icon` column: files of a new version run for a moment before its migrations.
- `~"…"` in LESS keeps `max()` and `min()` for the browser.
- `eval` in `PhpRenderer` is there on purpose: it is the PHP page type. What protects it: the right `advancedPages.create.php`, which only administrators have until they give it to a group after a warning, and the lock in `config.php`.
- The first node of a page on the screen is an empty comment: Mithril remembers it, and the code buttons move the nodes that follow.
- The editor goes full screen with `classList`, because Flarum adds a class of its own to the window and a changed `className()` would remove it.

Libraries in `js/dist` and their licenses: [THIRD-PARTY.md](THIRD-PARTY.md).

## License

[MIT](LICENSE)
