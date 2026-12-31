/**
 * Rich-text format for inline code language (data-wzcbh-lang).
 */

import { registerFormatType, applyFormat, removeFormat, isFormatActive, getActiveFormat } from '@wordpress/rich-text';
import { ToolbarDropdownMenu } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/* global cbhLanguages, cbhInlineHighlighting */

const FORMAT_NAME = 'wzcbh/inline-code-lang';

if (typeof cbhInlineHighlighting !== 'undefined' && cbhInlineHighlighting) {
	const languageOptions = [
		{
			value: '',
			label: __('Plain text', 'webberzone-code-block-highlighting'),
		},
		...(typeof cbhLanguages !== 'undefined' ? Object.entries(cbhLanguages) : []).map(
			([value, label]) => ({ value, label })
		),
	];

	registerFormatType(FORMAT_NAME, {
		title: __('Inline code language', 'webberzone-code-block-highlighting'),
		tagName: 'code',
		className: null,
		attributes: {
			'data-wzcbh-lang': 'data-wzcbh-lang',
		},
		edit({ value, onChange }) {
			if (!isFormatActive(value, 'core/code')) {
				return null;
			}

			const activeFormat = getActiveFormat(value, FORMAT_NAME);
			const currentLang = activeFormat?.attributes?.['data-wzcbh-lang'] || '';

			const controls = languageOptions.map((option) => ({
				title: option.label,
				isActive: currentLang === option.value,
				onClick() {
					if (!option.value) {
						onChange(removeFormat(value, FORMAT_NAME));
						return;
					}

					onChange(
						applyFormat(value, {
							type: FORMAT_NAME,
							attributes: {
								'data-wzcbh-lang': option.value,
							},
						})
					);
				},
			}));

			return (
				<ToolbarDropdownMenu
					label={__(
						'Inline code language',
						'webberzone-code-block-highlighting'
					)}
					controls={controls}
				/>
			);
		},
	});
}