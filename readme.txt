=== WebberZone Code Block Highlighting ===
Contributors: webberzone, ajay
Donate link: https://webberzone.com/go/donate-wz
Tags: syntax highlighting, code block, prism, gutenberg, code highlighting
Requires at least: 6.6
Tested up to: 7.2
Stable tag: 1.4.2
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Syntax highlighting for the Gutenberg Code block — Prism.js, 21 themes, 40+ languages, plus an optional server-side highlighting mode.

== Description ==

**WebberZone Code Block Highlighting** is the easiest way to add syntax highlighting to your WordPress site. It extends the native Gutenberg `core/code` block with [Prism.js](https://prismjs.com/) highlighting in the browser, or optional server-side highlighting with [highlight.php](https://github.com/scrivo/highlight.php) — no shortcodes, no block replacement, no risk of breaking existing posts.

Simply activate the plugin and your code blocks will instantly display beautiful, readable syntax highlighting on the frontend. Choose from 40+ programming languages and 21 colour themes, all controlled from the block editor's Inspector Controls sidebar.

### Two highlighting modes

Pick the rendering mode that best fits your site from the settings page:

* **Client-side (default)** — [Prism.js](https://prismjs.com/) highlights your code in the browser. Best for interactive features such as copy-to-clipboard and expand/collapse.
* **Server-side (highlight.php)** — Code is pre-highlighted on the server with [highlight.php](https://github.com/scrivo/highlight.php), so no Prism.js or any other JavaScript is loaded for highlighting, except on pages with a code block too large for the server, which Prism.js highlights in the browser. Ideal for performance, Core Web Vitals, AMP-style setups, and strict content-security policies.

Both modes use the same 21 Prism themes and produce visually identical output, so you can switch between client-side and server-side rendering at any time without changing how your code blocks look.

### Why use this plugin?

* **Safe by design** — Works as a filter on top of `core/code` and saves blocks with core's own markup. Existing posts are never invalidated. Deactivate the plugin and your blocks are still valid standard WordPress code blocks.
* **Zero configuration** — Activate and start writing. No setup wizard, no shortcodes.
* **No highlighting JavaScript in server mode** — Server-side mode pre-renders syntax colours on the server. No Prism.js or any other JavaScript is enqueued for highlighting, except on pages with a block too large for the server.
* **Smart asset loading** — Theme CSS (and, in client mode, Prism JS) only load on pages that actually contain code blocks. Pages without code stay fast.
* **Per-block controls** — Set language, theme, line numbers, word wrap, title, highlighted lines, and max height individually for each block.
* **Developer-friendly** — Filters to add languages, override themes, and force asset loading.

### Supported languages

42 languages including: Apache Config, Bash, C, C++, C#, CSS, Dart, Diff, Docker, F#, Go, GraphQL, Groovy, Haskell, HTML, Java, JavaScript, JSON, JSX, Kotlin, Kujo, Lua, Markdown, Nginx, Objective-C, Perl, PHP, PowerShell, Python, R, Ruby, Rust, Sass, Scala, SQL, Swift, TOML, TSX, TypeScript, Vim, XML, YAML. Use the `wzcbh_languages` filter to add or remove entries from the language picker.

### Included themes (21)

A11y Dark, Coldark Cold (Light), Coldark Dark, Dracula, Duotone Dark, Duotone Light, GitHub (Light), Gruvbox Dark, Gruvbox Light, Lucario, Material Dark, Material Light, Night Owl, Nord, One Dark, One Light, Shades of Purple, Solarized Dark, Synthwave '84, VS Code Dark+, Xonokai (Monokai).

### Per-block features

* **Language selector** — Choose the programming language from the sidebar; applies the correct Prism grammar automatically.
* **Line numbers** — Toggle line numbers per block, with a configurable start line.
* **File title / label** — Add an optional filename or label displayed in the code block toolbar.
* **Highlight lines** — Specify lines or ranges (e.g. `1,3-5`) to visually highlight using Prism's line-highlight plugin.
* **Max height with expand/collapse** — Set a maximum height in pixels; an expand/collapse toolbar button appears automatically.
* **Word wrap** — Toggle soft word wrapping per block.

### Global settings

* Highlighting mode — client-side (Prism.js) or server-side (highlight.php)
* Default colour scheme (theme)
* Default language
* Default line numbers toggle and start value
* Default word wrap
* Copy-to-clipboard button
* Show language label in toolbar
* Font size

### Developer filters

* `wzcbh_languages` — Filter the language list array (`slug => label`)
* `wzcbh_color_scheme_css_url` — Override the Prism theme CSS URL
* `wzcbh_force_load_assets` — Force Prism assets to load on every page

### GDPR

WebberZone Code Block Highlighting does not collect personal data, set cookies, or communicate with any external services.

### Contribute

The plugin is open source and available on [GitHub](https://github.com/WebberZone/webberzone-code-block-highlighting). Pull requests for bug fixes and new features are welcome. Please use the [WordPress.org support forum](https://wordpress.org/support/plugin/webberzone-code-block-highlighting/) for support and [GitHub Issues](https://github.com/WebberZone/webberzone-code-block-highlighting/issues) for confirmed bug reports.

### Translations

Help translate WebberZone Code Block Highlighting into your language on [WordPress.org](https://translate.wordpress.org/projects/wp-plugins/webberzone-code-block-highlighting). See the [Translator Handbook](https://make.wordpress.org/polyglots/handbook/rosetta/theme-plugin-directories/) for guidance.

### Other plugins by WebberZone

* [Contextual Related Posts](https://wordpress.org/plugins/contextual-related-posts/) — Display fast, intelligent related posts to keep visitors on your site longer
* [Top 10](https://wordpress.org/plugins/top-10/) — Track daily and total visits and display popular and trending posts
* [WebberZone Snippetz](https://wordpress.org/plugins/add-to-all/) — Manage custom HTML, CSS and JS snippets across your site
* [Knowledge Base](https://wordpress.org/plugins/knowledgebase/) — Create a knowledge base or FAQ section on your WordPress site
* [Better Search](https://wordpress.org/plugins/better-search/) — Contextual search results sorted by relevance
* [Auto-Close](https://wordpress.org/plugins/autoclose/) — Automatically close comments, pingbacks, trackbacks and manage revisions
* [Popular Authors](https://wordpress.org/plugins/popular-authors/) — Display popular authors in a WordPress widget
* [Followed Posts](https://wordpress.org/plugins/where-did-they-go-from-here/) — Show related posts based on what your visitors have already read
* [WebberZone Link Warnings](https://wordpress.org/plugins/webberzone-link-warnings/) — Add accessible warnings for external links and target="_blank" links

== Installation ==

= WordPress admin (recommended) =

1. Go to **Plugins > Add New** in your WordPress admin.
2. Search for **WebberZone Code Block Highlighting**.
3. Click **Install Now**, then **Activate**.

= Manual installation =

1. Download the plugin zip file.
2. Extract it to your `wp-content/plugins/` directory. You should end up with a `webberzone-code-block-highlighting/` folder.
3. Go to **Plugins** in your WordPress admin and activate **WebberZone Code Block Highlighting**.

After activation, open any post or page in the block editor, add or select a Code block, and the **Code Highlighting** panel will appear in the Inspector Controls sidebar.

== Screenshots ==

1. Block editor — language picker, line numbers toggle, title field, and more in the Inspector Controls sidebar.
2. Frontend code block with Prism.js syntax highlighting, line numbers, and toolbar.
3. Plugin settings page — choose a global colour scheme, default language, and more.

== Frequently Asked Questions ==

= Does this plugin replace the core Code block? =

No. WebberZone Code Block Highlighting uses JavaScript and PHP filters to extend the native `core/code` block. It never swaps the block for a custom one: the block is saved with the same markup as the core Code block, the highlighting options are stored as block attributes, and the language classes, file name, line numbers and max height are added when the page is rendered.

= Will my code blocks break if I deactivate the plugin? =

No. Code blocks are saved with the core Code block's own markup, so deactivating simply removes the highlighting and the blocks stay valid.

Blocks last saved with version 1.2.3 or earlier carry extra markup that the core block does not recognize, and show "This block contains unexpected or invalid content" if you deactivate the plugin before they are converted. To convert them, either open and update each post with the plugin active, or convert every post at once from the **Convert Code Blocks** link in the banner at the top of Settings > Code Block Highlighting, or with the WP-CLI command `wp wzcbh migrate-code-blocks`. Back up your database first: posts are updated in place without creating revisions.

= Which programming languages are supported? =

42 languages out of the box: Apache Config, Bash, C, C++, C#, CSS, Dart, Diff, Docker, F#, Go, GraphQL, Groovy, Haskell, HTML, Java, JavaScript, JSON, JSX, Kotlin, Kujo, Lua, Markdown, Nginx, Objective-C, Perl, PHP, PowerShell, Python, R, Ruby, Rust, Sass, Scala, SQL, Swift, TOML, TSX, TypeScript, Vim, XML, and YAML.

Use the `wzcbh_languages` filter to add or remove entries from the language picker. Note: adding a language to the filter only affects the UI dropdown — the corresponding Prism.js grammar must also be available on the frontend (either bundled in `frontend.js` or loaded separately).

= How do I add a custom or additional Prism theme? =

1. Add the theme mapping in `build-prism.js`.
2. Copy the generated CSS to `includes/assets/`.
3. Register the slug in `includes/admin/class-settings.php`.
4. Run `npm run build:prism`.

You can also use the `wzcbh_color_scheme_css_url` filter to point to any CSS file without touching the plugin source.

= What is the difference between client-side and server-side highlighting? =

In **client-side** mode (the default), [Prism.js](https://prismjs.com/) runs in the visitor's browser and highlights your code on page load. This mode enables interactive toolbar features such as copy-to-clipboard and expand/collapse.

In **server-side** mode, the plugin uses [highlight.php](https://github.com/scrivo/highlight.php) to pre-render the highlighted markup on the server. No JavaScript is loaded for highlighting, except on pages with a block too large for the server, which is great for performance, Core Web Vitals, and sites with strict content-security policies. Both modes share the same 21 Prism themes and produce visually identical results, so you can switch freely from **Settings > Code Block Highlighting**.

= Does server-side highlighting work without JavaScript? =

Yes. When server-side mode is enabled, syntax colours are baked into the HTML on the server — no Prism.js or any other JavaScript is enqueued for highlighting, except on pages with a block too large for the server, which Prism.js highlights in the browser. You can turn that fallback off with the `wzcbh_server_prism_fallback` filter.

= Does Prism.js load on every page? =

No. Theme CSS and (in client-side mode) Prism JS are only enqueued on pages that contain at least one code block. All other pages are unaffected. Use the `wzcbh_force_load_assets` filter to override this behaviour if needed.

= How do I highlight specific lines in a code block? =

Enter a comma-separated list of lines or ranges in the **Highlight Lines** field in the Inspector Controls sidebar (e.g. `1,3-5,8`). This maps to the `data-line` attribute consumed by the Prism line-highlight plugin.

= Can I show a filename or label on the code block? =

Yes. Use the **Title** field in the Inspector Controls sidebar. The label is displayed in the Prism toolbar above the code block.

= Does the plugin support dark mode or multiple themes? =

The plugin ships with 21 Prism themes. The active theme is selected globally on the settings page (**Settings > Code Block Highlighting**), and each block can use its own theme. To switch themes automatically in dark mode, choose a **Dark Mode Color Scheme**; it follows the visitor's device setting or your site's dark mode switch.

= Is this plugin compatible with the WordPress block editor (Gutenberg)? =

Yes. The plugin is built specifically for the Gutenberg block editor (WordPress 6.6+) and uses the native block filter APIs. It does not support the Classic Editor.

= Where do I report security bugs found in this plugin? =

Please report security bugs found in the source code of the WebberZone Code Block Highlighting plugin through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/vdp/d9673655-4a25-4c42-8908-9737ab36602a). The Patchstack team will assist you with verification, CVE assignment, and notify the developers of this plugin.

== Changelog ==

= 1.5.0 =

**Added**

* Shareable line-number links on code blocks with line numbers on. Each numbered block on a page gets its own id so several blocks can be linked independently. Click a line number to copy a URL and show a Copied! confirmation; opening the link scrolls to the line, highlights the gutter and code, and expands a collapsed max-height block first. Shift-click a second line for a range link. Works in client-side and server-side highlighting.
* Line numbers are keyboard-focusable links with names such as "Line 12" for screen readers.
* Optional inline code syntax highlighting in rich text, with an Inline Code Highlighting setting on the settings page. Uses the active color scheme in client-side and server-side modes.
* Inline code language in the block toolbar (under More): set a language after core Inline code is applied, clear it with No language, and see the active language on the control while that snippet is selected.

**Changed**

* The setup wizard uses the same highlighting mode, color scheme, and default language options as Settings, including the One Dark default and language autocomplete. Start the wizard from Settings at any time.

**Fixed**

* The first-run setup prompt now appears after activation without resetting existing settings.
* One Dark theme colours that failed WCAG AA contrast on the code block background, including comments, tags, toolbar labels, and template-string punctuation.

= 1.4.3 =

**Added**

* Expiration dates and dismissal scopes for admin notices.

**Changed**

* Admin notices can now appear on network admin screens.

* Settings reset confirmations now use accessible dialogs.

= 1.4.2 =

Release date: 28 November 2026

**Fixed**

* In the block editor, code blocks with no language selected did not use the active color scheme, because editor styling is scoped to `language-*` classes. The canvas preview now adds `language-none`, matching front-end output.

= 1.4.1 =

Release date: 26 November 2026

**Fixed**

* Code blocks with no language set did not receive the active colour scheme, because theme CSS is scoped to `language-*` classes. They now get `language-none`, same as Plain text blocks.
* The per-request limits on server-side highlighting and language detection now also apply to feeds, the REST API, AJAX, admin and WP-CLI, not just front-end pages.
* The downloaded file name now uses the block language's extension when the block's file name ends in a different one. For example, `x.jse` on a plain-text block downloads as `x.txt`.

= 1.4.0 =

Release date: 22 November 2026
Release post: https://webberzone.com/announcements/code-block-highlighting-v1-4/

**Added**

* Dark mode color scheme. Pick a second theme for dark mode and it switches automatically, following the visitor's device setting or your site's dark mode switch. A block's own color scheme still wins. Use the new `wzcbh_dark_mode_selector` filter to set the selector from code.
* Diff highlighting. A new Show as diff toggle colors lines starting with + and - as added and removed while keeping the block's language highlighting, in both client-side and server-side modes. Diff is also available as a language for whole patches, and diff snippets download as `.diff`.
* Kujo language support in the language picker, with `.kujo` snippet downloads, in both client-side and server-side modes.
* In server-side mode, code blocks too large to highlight on the server now fall back to Prism.js highlighting in the browser instead of plain text. Prism.js loads only on pages that need it. Turn this off with the new `wzcbh_server_prism_fallback` filter; blocks larger than `wzcbh_prism_fallback_max_bytes` (default 512KB) stay plain text.
* Per-page limit on the code sent to the browser fallback, filterable with the new `wzcbh_prism_fallback_page_budget` (default 1MB; 0 turns it off). Blocks beyond it stay plain text.
* Per-page limit on the amount of code highlighted on the server, so pages with many large code blocks no longer slow down. Blocks beyond the limit use the browser fallback. The limit and the fallback apply to front-end pages only; feeds, the REST API, AJAX, WP-CLI and admin screens keep the previous behavior. The limit is filterable with the new `wzcbh_server_highlight_request_budget` (default 256KB; 0 turns it off).
* Per-page limit on server-side language detection, so pages with many untagged code blocks no longer slow down when uncached. Blocks beyond the limit show as plain text and are detected on a later visit. Front-end pages only; filterable with the new `wzcbh_auto_detect_request_limit` (default 25; 0 turns it off).

**Changed**

* Uninstalling the plugin now also removes cached language detection results and Convert Code Blocks results on every site.
* Settings passed to the frontend scripts are now encoded with stricter JSON escaping.
* On front-end pages, setting `wzcbh_server_highlight_max_bytes` to 0 now sends every server-side block with a language to the browser fallback instead of showing it as plain text. Also return `false` from `wzcbh_server_prism_fallback` to keep plain text.

**Fixed**

* A very large custom start line number caused a fatal error in server-side mode when line numbers were on. The start line is now limited to 1,000,000 and the max height to 100,000 pixels.
* In server-side mode, HTML entities typed as code text, such as `&lt;`, showed as the character they stand for in blocks that were not highlighted.
* The download button kept an executable extension such as `.exe` or `.bat` from the block's file name. Such an extension is now replaced with the language's extension, and other file names download as before. The list is filterable with the new `wzcbh_download_blocked_extensions`.
* A malformed `lang` attribute on a code element could stop Prism.js highlighting every code block on the page.
* Code containing the text `language-text` was changed in blocks set to Plain text.
* Crafted code block markup saved by a user allowed to post unfiltered HTML could turn part of one attribute into a new one, such as an event handler, when the plugin added its own attributes. The code block's tags are now parsed per the HTML standard, and event handler attributes are removed from them.
* In server-side mode, a closing code tag inside an HTML comment or other raw text in the saved markup ended the code block early, and the rest of that markup was output unescaped.
* Converting code blocks from the Convert Code Blocks screen or with WP-CLI could turn malformed attribute markup into a different attribute. Such markup is now left as it is.
* Draft, private and password-protected synced patterns made the plugin's styles and scripts load on pages that did not need them.
* Backslashes were stripped from settings values when they were saved from the settings page or setup wizard.
* A single-value setting that received an array, for example from a modified form submission, could trigger a PHP warning on save.

= Earlier versions =

For the changelog of earlier versions, please refer to the [releases page on GitHub](https://github.com/WebberZone/webberzone-code-block-highlighting/releases).

== Upgrade Notice ==

= 1.5.0 =
Adds shareable line-number links and optional inline code highlighting with a per-snippet language control. Turn on Inline Code Highlighting under Settings only if you want it.
