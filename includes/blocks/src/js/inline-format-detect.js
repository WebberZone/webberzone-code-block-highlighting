/**
 * Detect core/code on a rich-text value (loaded before inline-format.js).
 *
 * wp.richText in the block editor does not expose isFormatActive on window.wp; use getActiveFormats + per-character formats.
 *
 * @param {import('@wordpress/rich-text').RichTextValue} value Rich text value.
 * @return {boolean}
 */
window.wzcbhHasCoreInlineCode = function ( value ) {
	const activeFormats = window.wp.richText.getActiveFormats( value );
	if ( activeFormats?.some( ( format ) => format?.type === 'core/code' ) ) {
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

	let charIndex = from;
	while ( charIndex < rangeEnd ) {
		const charFormats = value.formats[ charIndex ];
		if ( charFormats?.some( ( format ) => format.type === 'core/code' ) ) {
			return true;
		}
		charIndex += 1;
	}

	const beforeIndex = from > 0 ? from - 1 : from;
	const beforeFormats = value.formats[ beforeIndex ];
	return beforeFormats?.some( ( format ) => format.type === 'core/code' ) ?? false;
};