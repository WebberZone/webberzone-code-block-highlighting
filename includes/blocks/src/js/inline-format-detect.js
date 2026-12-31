/**
 * Detect core/code on a rich-text value (loaded before inline-format.js).
 *
 * wp.richText in the block editor does not expose isFormatActive on window.wp; use getActiveFormats + per-character formats.
 *
 * @param {import('@wordpress/rich-text').RichTextValue} value Rich text value.
 * @return {boolean}
 */
window.wzcbhHasCoreInlineCode = function ( value ) {
	return !! window.wzcbhGetCoreInlineCodeRange( value );
};

/**
 * Character range covered by core/code around the current selection.
 *
 * Rich-text applyFormat/removeFormat no-op on a collapsed selection unless the
 * format already exists at the caret; language changes need the full inline span.
 *
 * @param {import('@wordpress/rich-text').RichTextValue} value Rich text value.
 * @return {{ start: number, end: number }|null}
 */
window.wzcbhGetCoreInlineCodeRange = function ( value ) {
	const formats = value?.formats;
	const textLength = value?.text?.length ?? 0;

	if ( ! formats?.length || ! textLength ) {
		return null;
	}

	const hasCoreCode = ( index ) =>
		formats[ index ]?.some( ( format ) => format.type === 'core/code' );

	const ranges = [];
	let rangeStart = null;

	for ( let index = 0; index <= textLength; index += 1 ) {
		if ( hasCoreCode( index ) ) {
			if ( rangeStart === null ) {
				rangeStart = index;
			}
			continue;
		}

		if ( rangeStart !== null ) {
			ranges.push( { start: rangeStart, end: index } );
			rangeStart = null;
		}
	}

	if ( ! ranges.length ) {
		return null;
	}

	const hasSelection =
		typeof value.start === 'number' && typeof value.end === 'number';
	if ( ! hasSelection ) {
		return ranges.length === 1 ? ranges[ 0 ] : null;
	}

	let start = Math.min( value.start, value.end );
	let end = Math.max( value.start, value.end );

	if ( start === end ) {
		if ( ! hasCoreCode( start ) ) {
			if ( start > 0 && hasCoreCode( start - 1 ) ) {
				start -= 1;
			} else {
				const match = ranges.find(
					( range ) => start >= range.start && start < range.end
				);
				return match ?? ( ranges.length === 1 ? ranges[ 0 ] : null );
			}
		}

		while ( start > 0 && hasCoreCode( start - 1 ) ) {
			start -= 1;
		}
		while ( end < textLength && hasCoreCode( end ) ) {
			end += 1;
		}
	} else {
		for ( let index = start; index < end; index += 1 ) {
			if ( ! hasCoreCode( index ) ) {
				return null;
			}
		}
	}

	if ( start >= end ) {
		return null;
	}

	return { start, end };
};

/**
 * Plain rich-text record for wp.richText.* (avoids RichTextData spread losing text).
 *
 * @param {import('@wordpress/rich-text').RichTextValue} value Rich text value.
 * @return {import('@wordpress/rich-text').RichTextValue}
 */
window.wzcbhToRichTextRecord = function ( value ) {
	return {
		text: value.text,
		formats: value.formats,
		replacements: value.replacements ?? [],
		start: value.start,
		end: value.end,
		activeFormats: value.activeFormats,
	};
};