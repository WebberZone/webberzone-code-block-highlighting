/**
 * Rich-text format for inline code language (data-wzcbh-lang).
 */

import { RichTextToolbarButton } from '@wordpress/block-editor';
import { DropdownMenu } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/* global cbhLanguages, cbhInlineHighlighting, wzcbhHasCoreInlineCode */

const FORMAT_NAME = 'wzcbh/inline-code-lang';

if ( typeof cbhInlineHighlighting !== 'undefined' && cbhInlineHighlighting ) {
	const languageOptions = [
		{
			value: '',
			label: __( 'Plain text', 'webberzone-code-block-highlighting' ),
		},
	];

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

			const activeFormat = richTextApi.getActiveFormat( value, FORMAT_NAME );
			const currentLang = activeFormat?.attributes?.['data-wzcbh-lang'] || '';

			const controls = languageOptions.map( ( option ) => ( {
				title: option.label,
				isActive: currentLang === option.value,
				onClick() {
					if ( ! option.value ) {
						onChange( richTextApi.removeFormat( value, FORMAT_NAME ) );
						return;
					}

					onChange(
						richTextApi.applyFormat( value, {
							type: FORMAT_NAME,
							attributes: {
								'data-wzcbh-lang': option.value,
							},
						} )
					);
				},
			} ) );

			function renderLanguageToggle( toggleProps ) {
				return (
					<RichTextToolbarButton
						icon="editor-code"
						title={ __( 'Inline code language', 'webberzone-code-block-highlighting' ) }
						onClick={ toggleProps.onToggle }
						isActive={ toggleProps.isOpen || !! currentLang }
					/>
				);
			}

			return (
				<DropdownMenu
					icon="editor-code"
					label={ __( 'Inline code language', 'webberzone-code-block-highlighting' ) }
					controls={ controls }
					renderToggle={ renderLanguageToggle }
				/>
			);
		},
	} );
}