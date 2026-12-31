---
slug: code-block-highlighting-settings-reference
title: "Code Block Highlighting Settings Reference"
products: [code-block-highlighting]
sections: ["01-wzcbh-getting-started"]
tags: [code-block-highlighting, settings]
status: publish
order: 0
toc: true
---

[toc]

All [WebberZone Code Block Highlighting](https://webberzone.com/plugins/webberzone-code-block-highlighting/) settings are available at **Settings > Code Block Highlighting**. Settings are stored in a single WordPress option: `wzcbh_settings`.

## Highlighting Mode

Controls whether syntax highlighting runs in the browser or on the server. Setting key: `highlighting-mode`.

- **Client-side (Prism.js)** *(default)*: Prism.js runs in the browser. This mode supports interactive features such as copy-to-clipboard and expand/collapse.
- **Server-side (highlight.php)**: highlight.php pre-renders syntax token spans on the server before the page is sent to the browser. No JavaScript is loaded for highlighting in this mode, except on pages with a block too large for the server, which is highlighted in the browser instead. See [Client-Side vs Server-Side Highlighting](https://webberzone.com/support/knowledgebase/client-side-vs-server-side-highlighting/) for the limits.

Both modes use the same 21 Prism themes.

## Detect Language

Server-side mode only. When enabled, code blocks with no language set are highlighted in the language highlight.php detects. Setting key: `auto-detect-language`. Default: disabled.

- Blocks set to **Plain Text** are never detected.
- A block stays plain when no language matches clearly, so command output and prose are not colored as code.
- Detection runs the first time a block is shown and the result is cached, so later page views do not repeat it.
- The language label and the download file extension follow the detected language.
- Blocks larger than 16KB are not detected. See [Client-Side vs Server-Side Highlighting](https://webberzone.com/support/knowledgebase/client-side-vs-server-side-highlighting/) for the developer filters.

## Inline Code Highlighting

Available from version 1.5. Enable this setting to highlight inline code in paragraphs, lists and other rich-text blocks. Setting key: `inline-code-highlighting`. Default: disabled.

1. Apply the WordPress **Inline code** format to the text in the block editor.
2. With the inline snippet selected, open **More** in the formatting toolbar and choose **Inline code language**.
3. Select a language. The control shows the active language when the snippet is selected. Choose **No language** to remove syntax highlighting without removing the inline code format.

The active color scheme applies in both highlighting modes. Existing inline code without a selected language remains unchanged, even when the setting is enabled.

## Color Scheme

Selects the syntax highlighting theme applied to all code blocks. The same Prism theme is used in both client-side and server-side modes. Setting key: `color-scheme`. Default: **One Dark**.

## Dark Mode Color Scheme

Optional. Pick a second theme to show when your site or the visitor's device is in dark mode. The **Color Scheme** above is then used in light mode. Leave it on **None** to use one theme everywhere. A block's own color scheme overrides both. Setting key: `dark-color-scheme`. Default: none.

## Dark Mode Detection

How dark mode is detected. Setting key: `dark-mode-method`. Default: **Visitor's device or browser setting**.

- **Visitor's device or browser setting** follows the `prefers-color-scheme` media query.
- **Your site's dark mode switch** applies the dark theme while the **Dark Mode Selector** matches a parent of the code block, for themes and plugins that add a class or attribute to the `html` or `body` element when dark mode is on.

## Dark Mode Selector

The CSS selector your site adds in dark mode, such as `[data-theme="dark"]` or `.dark`. Used only when **Dark Mode Detection** is set to your site's dark mode switch. Setting key: `dark-mode-selector`. Default: `[data-theme="dark"]`. Developers can also change it with the [`wzcbh_dark_mode_selector`](https://webberzone.dev/webberzone-code-block-highlighting/hooks/wzcbh_dark_mode_selector/) filter.

## Copy to Clipboard

When enabled, a **Copy** button appears in the code block toolbar. Visitors can copy the entire code snippet with one click. Setting key: `copy-to-clipboard`. Default: enabled.

## Download Snippet

When enabled, a **Download** button appears next to **Copy** in the code block toolbar. Clicking it saves the snippet as a file. Setting key: `download-button`. Default: enabled.

The file is named after the block's **File name or title** when one is set; otherwise it falls back to `snippet.{ext}`, where the extension comes from the block's language (`snippet.js`, `snippet.py`, `snippet.txt` for plain text). Docker blocks download as `Dockerfile`. A title keeps its extension only when it matches the block language's extension (or a close variant such as `.yaml` for YAML or `.mjs` for JavaScript) or is `txt`, `md` or `log`; other extensions are replaced with the language's, or `.txt` for plain text, so `notes.exe` on a PHP block downloads as `notes.php` and `x.jse` on a plain-text block downloads as `x.txt`. A title whose last dot is not followed by an extension, such as `release-1.4.0`, is kept as written. Developers can change the blocked extensions with the [`wzcbh_download_blocked_extensions`](https://webberzone.dev/webberzone-code-block-highlighting/hooks/wzcbh_download_blocked_extensions/) filter.

Individual blocks can override this setting from the **Download button** control in the block sidebar.

## Show Language Label

When enabled, the programming language name is displayed in the toolbar above each code block. Setting key: `show-language-label`. Default: enabled.

## Show File Name

When enabled, the file name or title is displayed above each code block, provided a title has been set on the block. Setting key: `show-file-name`. Default: enabled.

## File Name Style

Controls how the file name is displayed when **Show File Name** is enabled. Setting key: `file-name-style`. Default: `tab`.

- **Tab above the code block** (`tab`): an editor-style tab sits flush on top of the block. Its background and text color are taken from the active Prism theme, so the tab matches the block below it across all 21 themes. The markup is rendered by PHP in both highlighting modes.
- **Toolbar label** (`toolbar`): the file name appears as a label in the hover toolbar, next to the language label and copy button.

## Default Language

The language pre-selected when a new code block is inserted in the editor. Leave this field blank to insert new code blocks with no language pre-selected. Setting key: `default-lang`. Search the dropdown to find a language.

## Font Size (px)

Font size in pixels for code blocks. Set to `0` to inherit the font size from the active theme. Setting key: `font-size`.
