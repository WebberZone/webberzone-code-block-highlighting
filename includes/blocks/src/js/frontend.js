/**
 * Frontend Prism.js bundle.
 *
 * Imports Prism core, all supported language grammars, the line-numbers plugin,
 * and the line-numbers plugin CSS (extracted to build/frontend.css by webpack).
 *
 * Dependency order matters — each language must be imported after its dependencies.
 */

import Prism from 'prismjs';
import { __, sprintf } from '@wordpress/i18n';

// ── Base layers (no dependencies) ────────────────────────────────────────────
import 'prismjs/components/prism-clike';
import 'prismjs/components/prism-markup'; // HTML, XML, SVG
import 'prismjs/components/prism-css';

// ── JavaScript family ─────────────────────────────────────────────────────────
import 'prismjs/components/prism-javascript'; // depends: clike
import 'prismjs/components/prism-typescript'; // depends: javascript
import 'prismjs/components/prism-jsx'; // depends: markup, javascript
import 'prismjs/components/prism-tsx'; // depends: jsx, typescript

// ── C family ──────────────────────────────────────────────────────────────────
import 'prismjs/components/prism-c'; // depends: clike
import 'prismjs/components/prism-cpp'; // depends: c
import 'prismjs/components/prism-csharp'; // depends: clike
import 'prismjs/components/prism-objectivec'; // depends: c

// ── PHP ───────────────────────────────────────────────────────────────────────
import 'prismjs/components/prism-markup-templating'; // depends: markup - required by php
import 'prismjs/components/prism-php'; // depends: markup, clike, markup-templating

// ── CSS extensions ────────────────────────────────────────────────────────────
import 'prismjs/components/prism-sass'; // depends: css

// ── Markdown ──────────────────────────────────────────────────────────────────
import 'prismjs/components/prism-markdown'; // depends: markup

// ── JVM family ────────────────────────────────────────────────────────────────
import 'prismjs/components/prism-java';
import 'prismjs/components/prism-scala'; // depends: java
import 'prismjs/components/prism-groovy'; // depends: clike

// ── Remaining languages (no inter-plugin dependencies) ────────────────────────
import 'prismjs/components/prism-apacheconf';
import 'prismjs/components/prism-bash';
import 'prismjs/components/prism-dart';
import 'prismjs/components/prism-diff';
import 'prismjs/components/prism-docker';
import 'prismjs/components/prism-fsharp';
import 'prismjs/components/prism-go';
import 'prismjs/components/prism-graphql';
import 'prismjs/components/prism-haskell';
import 'prismjs/components/prism-json';
import './prism-kujo';
import 'prismjs/components/prism-kotlin';
import 'prismjs/components/prism-lua';
import 'prismjs/components/prism-nginx';
import 'prismjs/components/prism-perl';
import 'prismjs/components/prism-powershell';
import 'prismjs/components/prism-python';
import 'prismjs/components/prism-r';
import 'prismjs/components/prism-ruby';
import 'prismjs/components/prism-rust';
import 'prismjs/components/prism-sql';
import 'prismjs/components/prism-swift';
import 'prismjs/components/prism-toml';
import 'prismjs/components/prism-vim';
import 'prismjs/components/prism-yaml';

// ── Plugins ───────────────────────────────────────────────────────────────────
import 'prismjs/plugins/line-numbers/prism-line-numbers';
import 'prismjs/plugins/line-numbers/prism-line-numbers.css';
import 'prismjs/plugins/line-highlight/prism-line-highlight';
import 'prismjs/plugins/line-highlight/prism-line-highlight.css';
import 'prismjs/plugins/toolbar/prism-toolbar';
import 'prismjs/plugins/toolbar/prism-toolbar.css';
import 'prismjs/plugins/show-language/prism-show-language';
import 'prismjs/plugins/diff-highlight/prism-diff-highlight';
import 'prismjs/plugins/diff-highlight/prism-diff-highlight.css';
import 'prismjs/plugins/copy-to-clipboard/prism-copy-to-clipboard';

// ── Frontend utilities ────────────────────────────────────────────────────────
import '../css/frontend.css';

const getLiveRegion = function () {
	let liveRegion = document.getElementById('wzcbh-copy-live-region');

	if (liveRegion) {
		return liveRegion;
	}

	liveRegion = document.createElement('span');
	liveRegion.id = 'wzcbh-copy-live-region';
	liveRegion.setAttribute('aria-live', 'polite');
	liveRegion.setAttribute('aria-atomic', 'true');
	liveRegion.className = 'screen-reader-text';
	document.body.appendChild(liveRegion);

	return liveRegion;
};

const announceMessage = function (message) {
	const liveRegion = getLiveRegion();

	liveRegion.textContent = '';

	window.setTimeout(function () {
		liveRegion.textContent = message;
	}, 50);
};

const setupCopyAnnouncements = function (codeToolbar) {
	codeToolbar
		.querySelectorAll('.copy-to-clipboard-button')
		.forEach(function (button) {
			if (button.dataset.wzCbhAnnounceBound) {
				return;
			}

			button.dataset.wzCbhAnnounceBound = 'true';

			const observer = new MutationObserver(function () {
				const copyState = button.getAttribute('data-copy-state');

				if ('copy-success' === copyState) {
					announceMessage(
						__('Copied code to clipboard.', 'webberzone-code-block-highlighting')
					);
				} else if ('copy-error' === copyState) {
					announceMessage(
						__('Unable to copy code to clipboard.', 'webberzone-code-block-highlighting')
					);
				}
			});

			observer.observe(button, {
				attributes: true,
				attributeFilter: ['data-copy-state'],
			});
		});
};

// ── Download snippet toolbar button ───────────────────────────────────────────
// Registered immediately after Prism's copy-to-clipboard plugin (imported above)
// so the two buttons sit next to each other in the toolbar. PHP resolves the
// global setting and the per-block override into the data-wzcbh-download
// attribute, so its presence alone decides whether the button renders.

/**
 * Read the plain code text of a <code> element.
 *
 * The line-numbers gutter lives inside <code> and its rows are display:block, so
 * reading the element directly would append one blank line per row. It is
 * stripped from a clone before the text is taken.
 *
 * @param {HTMLElement} code The <code> element.
 * @return {string} The plain code text.
 */
const getCodeText = function (code) {
	const clone = code.cloneNode(true);

	clone.querySelectorAll('.line-numbers-rows').forEach(function (el) {
		el.remove();
	});

	return clone.textContent;
};

/**
 * Trigger a download of the given code as a file.
 *
 * @param {HTMLElement} code     The <code> element.
 * @param {string}      fileName The file name to save as.
 */
const downloadCode = function (code, fileName) {
	const blob = new Blob([getCodeText(code)], {
		type: 'text/plain;charset=utf-8',
	});
	const url = URL.createObjectURL(blob);
	const link = document.createElement('a');

	link.href = url;
	link.download = fileName;
	link.style.display = 'none';
	document.body.appendChild(link);
	link.click();
	document.body.removeChild(link);
	window.setTimeout(function () {
		URL.revokeObjectURL(url);
	}, 0);

	announceMessage(
		sprintf(
			/* translators: %s: file name of the downloaded snippet */
			__('Downloaded code as %s.', 'webberzone-code-block-highlighting'),
			fileName
		)
	);
};

Prism.plugins.toolbar.registerButton('wzcbh-download', function (env) {
	const pre = env.element.parentElement;
	const fileName = pre && pre.getAttribute('data-wzcbh-download');

	if (!fileName) {
		return;
	}

	const button = document.createElement('button');
	button.type = 'button';
	button.className = 'wzcbh-download-button';
	button.setAttribute(
		'aria-label',
		sprintf(
			/* translators: %s: file name of the downloaded snippet */
			__('Download code as %s', 'webberzone-code-block-highlighting'),
			fileName
		)
	);

	// Nested in a <span> so the toolbar's aria-hidden hook, which targets direct
	// span children of .toolbar-item, leaves the accessible name intact.
	const label = document.createElement('span');
	label.textContent = __('Download', 'webberzone-code-block-highlighting');
	button.appendChild(label);

	button.addEventListener('click', function () {
		downloadCode(env.element, fileName);
	});

	return button;
});

// ── Compatibility shim for code-syntax-block (mkaz) HTML structure ───────────
// The old code-syntax-block plugin (mkaz/code-block-highlighting) stored
// two things differently from what Prism expects:
//   1. `line-numbers` class on <code> rather than <pre>
//   2. language encoded as a `lang` attribute on <code> rather than a class
// This hook normalises those before Prism processes any element so that blocks
// saved by the old plugin are highlighted correctly without any PHP migration.
Prism.hooks.add('before-highlightall', function () {
	const inlineHighlighting =
		typeof cbhSettings !== 'undefined' && !!cbhSettings.inlineHighlighting;

	if (inlineHighlighting) {
		document.querySelectorAll('code[data-wzcbh-lang]').forEach(function (code) {
			if (code.closest('pre')) {
				return;
			}

			const lang = (code.getAttribute('data-wzcbh-lang') || '')
				.trim()
				.split(/\s+/)[0]
				.replace(/[^\w-]/g, '');
			if (lang && !code.className.includes('language-')) {
				code.classList.add('language-' + lang);
			}
		});
	}

	document.querySelectorAll('pre > code').forEach(function (code) {
		const pre = code.parentElement;

		// 1. Move `line-numbers` from <code> to <pre> when <pre> lacks it.
		if (
			code.classList.contains('line-numbers') &&
			!pre.classList.contains('line-numbers')
		) {
			pre.classList.add('line-numbers');
			code.classList.remove('line-numbers');
		}

		// 2. Add `language-{lang}` class from the `lang` attribute when the
		//    class is not already present (old plugin stored lang as an attr).
		const lang = (code.getAttribute('lang') || '')
			.trim()
			.split(/\s+/)[0]
			.replace(/[^\w-]/g, '');
		if (lang && !code.className.includes('language-')) {
			code.classList.add('language-' + lang);
		}
	});
});

// ── Server-mode fallback: highlight only the blocks PHP handed back ───────────
// Server-rendered blocks also carry language-* classes and data-line.
const fallbackSetting =
	typeof cbhSettings !== 'undefined' ? !!cbhSettings.fallbackOnly : null;

if (false !== fallbackSetting) {
	let fallbackPage = fallbackSetting;

	// Without cbhSettings, the markers decide, so a stripped inline script fails closed.
	const isFallbackPage = function () {
		if (null !== fallbackPage) {
			return fallbackPage;
		}
		const found = !!document.querySelector('pre[data-wzcbh-client]');
		if (found || 'loading' !== document.readyState) {
			fallbackPage = found;
		}
		return found;
	};

	const isServerPre = function (pre) {
		return (
			!!pre &&
			!pre.hasAttribute('data-wzcbh-client') &&
			(pre.classList.contains('wp-block-code') ||
				!!pre.querySelector('.wzcbh-line')) &&
			isFallbackPage()
		);
	};

	Prism.hooks.add('before-all-elements-highlight', function (env) {
		env.elements = env.elements.filter(function (code) {
			if (!code.closest('pre') && code.querySelector('span.token')) {
				return false;
			}
			return !isServerPre(code.closest('pre'));
		});
	});

	const highlightLines = Prism.plugins.lineHighlight.highlightLines;
	Prism.plugins.lineHighlight.highlightLines = function (pre, lines, classes) {
		// A temporary (URL hash) highlight still runs: applyHash scrolls to it unchecked.
		if (isServerPre(pre) && !/\btemporary\b/.test(classes || '')) {
			return function () {};
		}
		return highlightLines.apply(this, arguments);
	};
}

// ── Expand/collapse toolbar button (shown when max-height is set) ─────────────
Prism.plugins.toolbar.registerButton('wzcbh-expand', function (env) {
	const pre = env.element.parentElement;
	if (!pre || !pre.style.maxHeight) {
		return;
	}

	const originalMaxHeight = pre.style.maxHeight;
	const originalOverflowY = pre.style.overflowY;
	let expanded = false;

	const button = document.createElement('button');
	button.type = 'button';
	button.className = 'wzcbh-expand-button';
	button.setAttribute('aria-expanded', 'false');
	button.textContent = __('Expand', 'webberzone-code-block-highlighting');

	button.addEventListener('click', function () {
		expanded = !expanded;
		if (expanded) {
			pre.style.maxHeight = '';
			pre.style.overflowY = '';
			button.setAttribute('aria-expanded', 'true');
			button.textContent = __(
				'Collapse',
				'webberzone-code-block-highlighting'
			);
		} else {
			pre.style.maxHeight = originalMaxHeight;
			pre.style.overflowY = originalOverflowY;
			button.setAttribute('aria-expanded', 'false');
			button.textContent = __(
				'Expand',
				'webberzone-code-block-highlighting'
			);
		}
	});

	return button;
});

// ── Title/filename toolbar button ─────────────────────────────────────────────
// Skipped entirely when the file name is rendered as a tab — PHP emits that
// markup before the block, so registering it here too would duplicate it.
Prism.plugins.toolbar.registerButton('wzcbh-title', function (env) {
	if (
		typeof cbhSettings !== 'undefined' &&
		(!cbhSettings.showFileName || 'toolbar' !== cbhSettings.fileNameStyle)
	) {
		return;
	}
	const title =
		env.element.parentElement &&
		(
			env.element.parentElement.getAttribute('data-title') ||
			env.element.parentElement.getAttribute('title')
		);
	if (!title) {
		return;
	}
	const span = document.createElement('span');
	span.className = 'wzcbh-toolbar-title';
	span.textContent = title;
	return span;
});

// ── Mark show-language label as decorative (aria-hidden) ─────────────────────
// The show-language plugin creates a plain <span> in the toolbar. It is purely
// visual — screen readers get the language from the <code> element's class and
// the highlighted content itself — so we hide it from the AT tree.
Prism.hooks.add('complete', function (env) {
	const codeToolbar = env.element.closest('.code-toolbar');
	if (!codeToolbar) {
		return;
	}
	codeToolbar
		.querySelectorAll('.toolbar-item > span:not(.wzcbh-toolbar-title)')
		.forEach(function (el) {
			el.setAttribute('aria-hidden', 'true');
		});

	codeToolbar
		.querySelectorAll('.line-numbers-rows, .line-numbers-rows > span')
		.forEach(function (el) {
			// Line-anchor links replace the decorative gutter; keep those exposed.
			if (el.closest('pre[data-wzcbh-block]')) {
				return;
			}
			el.setAttribute('aria-hidden', 'true');
		});

	setupCopyAnnouncements(codeToolbar);
});

// ── Conditionally remove show-language label based on global setting ──────────
if (typeof cbhSettings !== 'undefined' && !cbhSettings.showLanguageLabel) {
	Prism.hooks.add('complete', function (env) {
		const codeToolbar = env.element.closest('.code-toolbar');
		if (!codeToolbar) {
			return;
		}
		codeToolbar
			.querySelectorAll('.toolbar-item > span:not(.wzcbh-toolbar-title)')
			.forEach(function (el) {
				const item = el.closest('.toolbar-item');
				if (item) {
					item.remove();
				}
			});
	});
}

// ── Conditionally remove copy-to-clipboard based on global setting ────────────
// cbhSettings is injected as an inline script before this bundle runs.
if (typeof cbhSettings !== 'undefined' && !cbhSettings.copyToClipboard) {
	Prism.hooks.add('complete', function (env) {
		const codeToolbar = env.element.closest('.code-toolbar');
		if (!codeToolbar) {
			return;
		}
		codeToolbar.querySelectorAll('.copy-to-clipboard-button').forEach(function (btn) {
			const item = btn.closest('.toolbar-item');
			if (item) {
				item.remove();
			}
		});
	});
}

export default Prism;
