/**
 * Rich-text format for inline code language (data-wzcbh-lang).
 */

import { addFilter } from '@wordpress/hooks';
import { BlockControls } from '@wordpress/block-editor';
import {
	registerFormatType,
	applyFormat,
	removeFormat,
	isFormatActive,
	getActiveFormat,
	getActiveFormats,
	create,
	toHTMLString,
} from '@wordpress/rich-text';
import { ToolbarDropdownMenu } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';

/* global cbhLanguages, cbhInlineHighlighting */

const FORMAT_NAME = 'wzcbh/inline-code-lang';

/**
 * Map block-editor selection (including iframe object form) to rich-text offsets.
 *
 * @param {number|{ clientId: string, attributeKey?: string, offset: number }|undefined} selectionStart Selection start.
 * @param {number|{ clientId: string, attributeKey?: string, offset: number }|undefined} selectionEnd   Selection end.
 * @param {string}                                                                      clientId      Edited block client ID.
 * @return {{ attributeKey: string, start: number, end: number }|null}
 */
function getRichTextSelection( selectionStart, selectionEnd, clientId ) {
	if ( typeof selectionStart === 'number' ) {
		if ( typeof selectionEnd !== 'number' ) {
			return null;
		}

		return {
			attributeKey: 'content',
			start: selectionStart,
			end: selectionEnd,
		};
	}

	if (
		! selectionStart ||
		typeof selectionStart !== 'object' ||
		selectionStart.clientId !== clientId ||
		typeof selectionStart.offset !== 'number'
	) {
		return null;
	}

	const attributeKey =
		typeof selectionStart.attributeKey === 'string'
			? selectionStart.attributeKey
			: 'content';

	if (
		selectionEnd &&
		typeof selectionEnd === 'object' &&
		selectionEnd.clientId === clientId &&
		typeof selectionEnd.offset === 'number' &&
		( selectionEnd.attributeKey === undefined ||
			selectionEnd.attributeKey === attributeKey )
	) {
		return {
			attributeKey,
			start: selectionStart.offset,
			end: selectionEnd.offset,
		};
	}

	return {
		attributeKey,
		start: selectionStart.offset,
		end: selectionStart.offset,
	};
}

/**
 * Whether the rich-text value at the current selection includes core inline code.
 *
 * @param {import('@wordpress/rich-text').RichTextValue} value Rich text value.
 * @return {boolean}
 */
function hasCoreInlineCode( value ) {
	if ( isFormatActive( value, 'core/code' ) ) {
		return true;
	}

	const active = getActiveFormats( value );
	if ( active?.some( ( format ) => format?.type === 'core/code' ) ) {
		return true;
	}

	if ( ! value?.formats?.length ) {
		return false;
	}

	const start = typeof value.start === 'number' ? value.start : 0;
	const end = typeof value.end === 'number' ? value.end : start;
	const from = Math.min( start, end );
	const to = Math.max( start, end );
	const rangeEnd = to > from ? to : from + 1;

	for ( let i = from; i < rangeEnd; i++ ) {
		const charFormats = value.formats[ i ];
		if ( charFormats?.some( ( format ) => format.type === 'core/code' ) ) {
			return true;
		}
	}

	const before = value.formats[ from > 0 ? from - 1 : from ];
	return before?.some( ( format ) => format.type === 'core/code' ) ?? false;
}

/**
 * Language toolbar control for the block editor (iframe-safe).
 *
 * @param {Object} props Block edit props.
 * @return {import('react').ReactNode|null}
 */
function InlineCodeLanguageBlockControls( { attributes, setAttributes, clientId } ) {
	const { selectionStart, selectionEnd, isSelected } = useSelect(
		( select ) => {
			const store = select( 'core/block-editor' );
			return {
				selectionStart: store.getSelectionStart(),
				selectionEnd: store.getSelectionEnd(),
				isSelected: store.getSelectedBlockClientId() === clientId,
			};
		},
		[ clientId ]
	);

	if ( ! isSelected ) {
		return null;
	}

	const selection = getRichTextSelection(
		selectionStart,
		selectionEnd,
		clientId
	);
	if ( ! selection ) {
		return null;
	}

	const { attributeKey, start, end } = selection;
	const html = attributes[ attributeKey ];
	if ( typeof html !== 'string' ) {
		return null;
	}

	let value = create( { html } );
	value = { ...value, start, end };

	if ( ! hasCoreInlineCode( value ) ) {
		return null;
	}

	const activeFormat = getActiveFormat( value, FORMAT_NAME );
	const currentLang = activeFormat?.attributes?.['data-wzcbh-lang'] || '';

	const applyLanguage = ( lang ) => {
		let next = create( { html } );
		next = { ...next, start, end };

		if ( ! lang ) {
			next = removeFormat( next, FORMAT_NAME );
		} else {
			next = applyFormat( next, {
				type: FORMAT_NAME,
				attributes: {
					'data-wzcbh-lang': lang,
				},
			} );
		}

		setAttributes( { [ attributeKey ]: toHTMLString( { value: next } ) } );
	};

	const controls = ( typeof cbhLanguages !== 'undefined'
		? [
				{
					value: '',
					label: __( 'Plain text', 'webberzone-code-block-highlighting' ),
				},
				...Object.entries( cbhLanguages ).map( ( [ langValue, label ] ) => ( {
					value: langValue,
					label,
				} ) ),
		  ]
		: [
				{
					value: '',
					label: __( 'Plain text', 'webberzone-code-block-highlighting' ),
				},
		  ]
	).map( ( option ) => ( {
		title: option.label,
		isActive: currentLang === option.value,
		onClick() {
			applyLanguage( option.value );
		},
	} ) );

	return (
		<BlockControls group="other">
			<ToolbarDropdownMenu
				label={ __( 'Inline code language', 'webberzone-code-block-highlighting' ) }
				controls={ controls }
			/>
		</BlockControls>
	);
}

const withInlineCodeLanguageToolbar = ( BlockEdit ) => ( props ) => (
	<>
		<InlineCodeLanguageBlockControls { ...props } />
		<BlockEdit { ...props } />
	</>
);

if ( typeof cbhInlineHighlighting !== 'undefined' && cbhInlineHighlighting ) {
	registerFormatType( FORMAT_NAME, {
		title: __( 'Inline code language', 'webberzone-code-block-highlighting' ),
		tagName: 'code',
		className: null,
		attributes: {
			'data-wzcbh-lang': 'data-wzcbh-lang',
		},
		edit() {
			return null;
		},
	} );

	addFilter(
		'editor.BlockEdit',
		'wzcbh/inline-code-language-toolbar',
		withInlineCodeLanguageToolbar
	);
}