---
slug: getting-started-with-webberzone-code-block-highlighting
title: "Getting Started with WebberZone Code Block Highlighting"
products: [code-block-highlighting]
sections: ["01-wzcbh-getting-started"]
tags: [code-block-highlighting, installation]
status: publish
order: 0
toc: true
---

[toc]

WebberZone Code Block Highlighting extends the native WordPress Gutenberg `core/code` block with syntax highlighting, and is available for free on WordPress.org.

## WordPress install (The easy way)

1. Go to **Plugins > Add New**.
2. Search for **WebberZone Code Block Highlighting**.
3. Click **Install Now**, then **Activate**.

## Manual install

1. Download the latest release from [WordPress.org](https://wordpress.org/plugins/webberzone-code-block-highlighting/) or from [GitHub Releases](https://github.com/WebberZone/webberzone-code-block-highlighting/releases).
2. Unzip the archive and upload the `webberzone-code-block-highlighting` folder to `/wp-content/plugins/`.
3. Go to **Plugins** in your WordPress admin and activate **WebberZone Code Block Highlighting**.

## Installing via WP CLI

```bash
wp plugin install webberzone-code-block-highlighting --activate
```

On a Multisite network, use `--activate-network` to network-activate the plugin:

```bash
wp plugin install webberzone-code-block-highlighting --activate-network
```

## Configure Code Block Highlighting

After activation, open **Run Setup Wizard** from the setup prompt. You can also click **Start Settings Wizard** from **Settings > Code Block Highlighting** to run it again.

1. In **Choose Highlighting Mode**, choose client-side highlighting with Prism.js (the default) or server-side highlighting with highlight.php. The choice applies to existing code blocks as well as new ones.
2. In **Choose a Color Scheme**, select the default theme. One Dark is the default, and individual blocks can override it.
3. In **Choose an Optional Default Language**, search the language dropdown for the language you use most often. Leave it blank to choose a language individually when you insert code blocks. Existing block languages are not changed.

Finish or skip the wizard. You can change these settings at any time; optional dark mode, language detection, file-name styling, font size, and other advanced settings are available on the settings page.

## Using WebberZone Code Block Highlighting

After activation, open the block editor and add a **Code** block (or select an existing one). A **Syntax Highlighting** panel appears in the Inspector Controls sidebar on the right. Use that panel to choose the language, color scheme, and other display options for that block.

The plugin works as a filter on top of `core/code`: it never replaces the block. Code blocks are saved with the core block's own markup, so if you deactivate the plugin, syntax highlighting is removed but all code blocks remain intact and valid. No content is lost. Blocks last saved with version 1.2.3 or earlier convert to this format when you update their post with the plugin active, or all at once from **Convert Code Blocks** in the banner at the top of **Settings > Code Block Highlighting**, or with `wp wzcbh migrate-code-blocks`. Back up your database first, because posts are updated in place without creating revisions.
