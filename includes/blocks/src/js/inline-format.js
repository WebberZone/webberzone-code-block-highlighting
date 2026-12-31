/**
 * Rich-text format for inline code language (data-wzcbh-lang).
 */

import { ToolbarDropdownMenu } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';

/* global cbhLanguages, cbhInlineHighlighting, wzcbhHasCoreInlineCode */

const FORMAT_NAME = 'wzcbh/inline-code-lang';

if ( typeof cbhInlineHighlighting !== 'undefined' && cbhInlineHighlighting ) {
	const noLanguageLabel = __(
		'No language',
		'webberzone-code-block-highlighting'
	);

	const languageOptions = [];

	if ( typeof cbhLanguages !== 'undefined' ) {
		for ( const langSlug of Object.keys( cbhLanguages ) ) {
			languageOptions.push( {
				value: langSlug,
				label: cbhLanguages[ langSlug ],
			} );
		}
	}

	window.wp.richText.registerFormatType( FORMAT_NAME, {
		title: __( 'Inline code language', 'webberzone-code-block-highlighting' ),
		tagName: 'code',
		className: 'wzcbh-inline-lang',
		attributes: {
			'data-wzcbh-lang': 'data-wzcbh-lang',
		},
		edit( { value, onChange } ) {
			const richTextApi = window.wp.richText;

			if (
				typeof wzcbhHasCoreInlineCode !== 'function' ||
				! wzcbhHasCoreInlineCode( value )
			) {
				return null;
			}

			const inlineCodeRange = window.wzcbhGetCoreInlineCodeRange( value );
			const langSpan =
				inlineCodeRange &&
				value.formats[ inlineCodeRange.start ]?.find(
					( format ) => format.type === FORMAT_NAME
				);
			const currentLang = langSpan?.attributes?.['data-wzcbh-lang'] || '';
			const currentLabel = currentLang
				? languageOptions.find( ( option ) => option.value === currentLang )
						?.label || currentLang
				: noLanguageLabel;
			const toolbarLabel = sprintf(
				/* translators: %s: human-readable language name for the selected inline code */
				__( 'Inline code language (%s)', 'webberzone-code-block-highlighting' ),
				currentLabel
			);

			function applyLanguageChoice( optionValue ) {
				const range = window.wzcbhGetCoreInlineCodeRange( value );
				if ( ! range ) {
					return;
				}

				const record =
					typeof window.wzcbhToRichTextRecord === 'function'
						? window.wzcbhToRichTextRecord( value )
						: value;

				if ( ! optionValue ) {
					onChange(
						richTextApi.removeFormat(
							record,
							FORMAT_NAME,
							range.start,
							range.end
						)
					);
					return;
				}

				onChange(
					richTextApi.applyFormat(
						record,
						{
							type: FORMAT_NAME,
							attributes: {
								'data-wzcbh-lang': optionValue,
							},
						},
						range.start,
						range.end
					)
				);
			}

			const clearLanguageControl = {
				title: noLanguageLabel,
				isActive: ! currentLang,
				onClick() {
					applyLanguageChoice( '' );
				},
			};

			const languageControls = languageOptions.map( ( option ) => ( {
				title: option.label,
				isActive: currentLang === option.value,
				onClick() {
					applyLanguageChoice( option.value );
				},
			} ) );

			const menuControls =
				languageControls.length > 0
					? [ [ clearLanguageControl ], languageControls ]
					: [ [ clearLanguageControl ] ];

			return (
				<ToolbarDropdownMenu
					icon="editor-code"
					label={ toolbarLabel }
					text={ currentLabel }
					controls={ menuControls }
				/>
			);
		},
	} );
}