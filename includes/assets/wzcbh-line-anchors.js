( function () {
	'use strict';

	var HASH_RE = /^(wzcbh-\d+)-L(\d+)(?:-L(\d+))?$/;
	var i18n = typeof wzcbhLineAnchorI18n !== 'undefined' ? wzcbhLineAnchorI18n : {};
	var strLine = i18n.line || 'Line %d';
	var strCopied = i18n.copied || 'Link copied.';
	var strCopiedVisible = i18n.copiedVisible || 'Copied!';
	var strCopyError = i18n.copyError || 'Unable to copy the link.';
	var lastClicked = {};
	var enhanceTimer = 0;
	var applyingHash = false;
	var copyFeedbackTimer = 0;
	var scrollRetryTimers = [];

	function sprintf1( template, value ) {
		return String( template ).replace( '%d', String( value ) ).replace( '%1$d', String( value ) );
	}

	function getLiveRegion() {
		var el = document.getElementById( 'wzcbh-copy-live-region' );
		if ( el ) {
			return el;
		}
		el = document.createElement( 'span' );
		el.id = 'wzcbh-copy-live-region';
		el.setAttribute( 'aria-live', 'polite' );
		el.setAttribute( 'aria-atomic', 'true' );
		el.className = 'screen-reader-text';
		document.body.appendChild( el );
		return el;
	}

	function announce( message ) {
		var region = getLiveRegion();
		region.textContent = '';
		setTimeout( function () {
			region.textContent = message;
		}, 50 );
	}

	function getCopyFeedback() {
		var el = document.getElementById( 'wzcbh-line-copy-feedback' );
		if ( el ) {
			return el;
		}
		el = document.createElement( 'span' );
		el.id = 'wzcbh-line-copy-feedback';
		el.className = 'wzcbh-line-copy-feedback';
		el.setAttribute( 'aria-hidden', 'true' );
		document.body.appendChild( el );
		return el;
	}

	function showCopyFeedback( anchor, message ) {
		var tip = getCopyFeedback();
		var rect;
		var top;
		var left;

		if ( ! anchor ) {
			return;
		}

		rect = anchor.getBoundingClientRect();
		tip.textContent = message;
		tip.classList.add( 'is-visible' );

		top = rect.top;
		left = rect.right + 8;
		if ( left + tip.offsetWidth > window.innerWidth - 8 ) {
			left = Math.max( 8, rect.left - tip.offsetWidth - 8 );
		}
		if ( top < getFixedTopOffset() + 4 ) {
			top = getFixedTopOffset() + 4;
		}

		tip.style.top = top + 'px';
		tip.style.left = left + 'px';

		clearTimeout( copyFeedbackTimer );
		copyFeedbackTimer = setTimeout( function () {
			tip.classList.remove( 'is-visible' );
		}, 2000 );
	}

	function copyText( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text );
		}
		return new Promise( function ( resolve, reject ) {
			var ta = document.createElement( 'textarea' );
			ta.value = text;
			ta.style.cssText = 'position:fixed;opacity:0;pointer-events:none;';
			document.body.appendChild( ta );
			ta.select();
			try {
				if ( document.execCommand( 'copy' ) ) {
					resolve();
				} else {
					reject();
				}
			} catch ( err ) {
				reject( err );
			}
			document.body.removeChild( ta );
		} );
	}

	function pageUrl( hash ) {
		return location.origin + location.pathname + location.search + '#' + hash;
	}

	function parseHash( hash ) {
		var raw = String( hash || '' ).replace( /^#/, '' );
		var match = HASH_RE.exec( raw );
		if ( ! match ) {
			return null;
		}
		var start = parseInt( match[ 2 ], 10 );
		var end = match[ 3 ] ? parseInt( match[ 3 ], 10 ) : start;
		if ( ! start || ! end ) {
			return null;
		}
		if ( start > end ) {
			var swap = start;
			start = end;
			end = swap;
		}
		return {
			blockId: match[ 1 ],
			start: start,
			end: end,
			hash: match[ 1 ] + '-L' + start + ( start === end ? '' : '-L' + end ),
		};
	}

	function getBlockId( pre ) {
		return pre.getAttribute( 'data-wzcbh-block' ) || pre.id || '';
	}

	function getLineStart( pre ) {
		var start = parseInt( pre.getAttribute( 'data-start' ) || '1', 10 );
		return start > 0 ? start : 1;
	}

	function getGutter( pre ) {
		return pre.querySelector( '.line-numbers-rows' );
	}

	function lineHash( blockId, line, end ) {
		return blockId + '-L' + line + ( end && end !== line ? '-L' + end : '' );
	}

	function enhanceBlock( pre ) {
		if ( ! pre.classList.contains( 'line-numbers' ) ) {
			return;
		}
		var blockId = getBlockId( pre );
		var gutter = getGutter( pre );
		if ( ! blockId || ! gutter ) {
			return;
		}

		var start = getLineStart( pre );
		var rows = gutter.children;
		var i;
		var line;
		var row;
		var anchor;
		var label;

		gutter.classList.add( 'wzcbh-line-anchors' );
		gutter.removeAttribute( 'aria-hidden' );

		for ( i = 0; i < rows.length; i++ ) {
			row = rows[ i ];
			line = start + i;
			row.removeAttribute( 'aria-hidden' );
			anchor = row.querySelector( '.wzcbh-line-anchor' );
			if ( ! anchor ) {
				anchor = document.createElement( 'a' );
				anchor.className = 'wzcbh-line-anchor';
				label = document.createElement( 'span' );
				label.className = 'wzcbh-line-anchor__label';
				anchor.appendChild( label );
				row.appendChild( anchor );
			} else {
				label = anchor.querySelector( '.wzcbh-line-anchor__label' );
			}
			anchor.id = lineHash( blockId, line );
			anchor.href = '#' + anchor.id;
			anchor.setAttribute( 'aria-label', sprintf1( strLine, line ) );
			if ( label ) {
				label.textContent = sprintf1( strLine, line );
			}
		}

		pre.setAttribute( 'data-wzcbh-anchors', '1' );
	}

	function enhanceAll() {
		document.querySelectorAll( 'pre.line-numbers[data-wzcbh-block], pre.line-numbers[id^="wzcbh-"]' ).forEach( enhanceBlock );
	}

	function scheduleEnhance() {
		if ( enhanceTimer || applyingHash ) {
			return;
		}
		enhanceTimer = setTimeout( function () {
			var parsed;
			var pre;
			enhanceTimer = 0;
			if ( applyingHash ) {
				return;
			}
			enhanceAll();
			parsed = parseHash( location.hash );
			if ( ! parsed ) {
				return;
			}
			pre = findPre( parsed.blockId );
			if (
				pre &&
				getGutter( pre ) &&
				! pre.querySelector( '.wzcbh-hash-highlight' ) &&
				! pre.querySelector( '.wzcbh-hash-highlight-overlay' )
			) {
				applyHash( false );
			}
		}, 20 );
	}

	function findPre( blockId ) {
		return document.querySelector( 'pre.line-numbers[data-wzcbh-block="' + blockId + '"]' ) ||
			document.querySelector( 'pre.line-numbers[id="' + blockId + '"]' );
	}

	function expandIfNeeded( pre ) {
		var toolbar;
		var button;
		if ( ! pre.style.maxHeight ) {
			return true;
		}
		toolbar = pre.closest( '.code-toolbar' ) || pre.parentElement;
		button = toolbar ? toolbar.querySelector( '.wzcbh-expand-button' ) : null;
		if ( ! button ) {
			return false;
		}
		if ( 'true' !== button.getAttribute( 'aria-expanded' ) ) {
			button.click();
		}
		return true;
	}

	function clearHighlights() {
		document.querySelectorAll( '.wzcbh-hash-highlight' ).forEach( function ( el ) {
			el.classList.remove( 'wzcbh-hash-highlight' );
		} );
		document.querySelectorAll( '.wzcbh-hash-highlight-overlay' ).forEach( function ( el ) {
			el.remove();
		} );
	}

	function highlightLines( pre, startLine, endLine ) {
		var gutter = getGutter( pre );
		var rows;
		var first;
		var last;
		var preRect;
		var overlay;
		var lineStart = getLineStart( pre );
		var from = startLine - lineStart;
		var to = endLine - lineStart;

		if ( ! gutter ) {
			return;
		}
		rows = gutter.children;
		if ( from < 0 || to >= rows.length ) {
			return;
		}
		first = rows[ from ];
		last = rows[ to ];
		if ( 'static' === window.getComputedStyle( pre ).position ) {
			pre.style.position = 'relative';
		}
		preRect = pre.getBoundingClientRect();
		overlay = document.createElement( 'div' );
		overlay.className = 'wzcbh-hash-highlight-overlay';
		overlay.setAttribute( 'aria-hidden', 'true' );
		overlay.style.top = first.getBoundingClientRect().top - preRect.top + pre.scrollTop + 'px';
		overlay.style.height =
			last.getBoundingClientRect().bottom - first.getBoundingClientRect().top + 'px';
		// Prism places the gutter in the pre's left padding, and some themes let
		// that gutter sit outside the pre border box. Span from the gutter edge
		// through the code so client and server highlights match.
		overlay.style.left =
			Math.min( 0, gutter.getBoundingClientRect().left - preRect.left ) + pre.scrollLeft + 'px';
		overlay.style.right = '0';
		pre.appendChild( overlay );
	}

	function getFixedTopOffset() {
		var offset = 0;
		var nodes;
		var i;
		var el;
		var style;
		var rect;

		nodes = document.body ? document.body.querySelectorAll( '*' ) : [];
		for ( i = 0; i < nodes.length; i++ ) {
			el = nodes[ i ];
			style = window.getComputedStyle( el );
			if ( 'fixed' !== style.position && 'sticky' !== style.position ) {
				continue;
			}
			rect = el.getBoundingClientRect();
			if ( rect.height <= 0 || rect.width <= 0 ) {
				continue;
			}
			if ( rect.bottom <= 0 || rect.top > 8 ) {
				continue;
			}
			if ( rect.height > window.innerHeight / 2 ) {
				continue;
			}
			if ( rect.bottom > offset ) {
				offset = rect.bottom;
			}
		}
		return offset;
	}

	function prefersReducedMotion() {
		return window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	}

	function clearScrollRetries() {
		scrollRetryTimers.forEach( function ( timer ) {
			clearTimeout( timer );
		} );
		scrollRetryTimers = [];
	}

	function scrollTargetClearOfHeaders( target, center, behavior ) {
		var header;
		var rect;
		var usable;
		var desiredTop;
		var delta;

		if ( ! target ) {
			return;
		}

		header = getFixedTopOffset();
		rect = target.getBoundingClientRect();
		usable = Math.max( window.innerHeight - header, rect.height );

		if ( center ) {
			desiredTop = header + ( usable - rect.height ) / 2;
		} else if ( rect.top < header + 4 ) {
			desiredTop = header + 4;
		} else if ( rect.bottom > window.innerHeight - 4 ) {
			desiredTop = window.innerHeight - rect.height - 4;
		} else {
			return;
		}

		delta = rect.top - desiredTop;
		if ( Math.abs( delta ) < 1 ) {
			return;
		}

		window.scrollBy( {
			top: delta,
			left: 0,
			behavior: behavior || 'auto',
		} );
	}

	function retryScrollClearOfHeaders( target, center ) {
		scrollTargetClearOfHeaders( target, center, 'auto' );
	}

	function scrollToTarget( target, center ) {
		var reduce = prefersReducedMotion();

		if ( ! target ) {
			return;
		}
		if ( typeof target.focus === 'function' ) {
			target.focus( { preventScroll: true } );
		}
		clearScrollRetries();
		scrollTargetClearOfHeaders( target, center, reduce ? 'auto' : 'smooth' );
		// Native fragment scrolling can run after the line id is inserted.
		scrollRetryTimers.push(
			setTimeout( function () {
				retryScrollClearOfHeaders( target, center );
			}, 0 )
		);
		scrollRetryTimers.push(
			setTimeout( function () {
				retryScrollClearOfHeaders( target, center );
			}, 60 )
		);
		scrollRetryTimers.push(
			setTimeout( function () {
				retryScrollClearOfHeaders( target, center );
			}, 200 )
		);
	}

	function applyHash( fromClick ) {
		var parsed = parseHash( location.hash );
		var pre;
		var start;
		var end;
		var lineStart;
		var lineEnd;
		var target;
		var tries;

		applyingHash = true;
		clearHighlights();

		if ( ! parsed ) {
			applyingHash = false;
			return;
		}

		pre = findPre( parsed.blockId );
		if ( ! pre || ! pre.classList.contains( 'line-numbers' ) ) {
			applyingHash = false;
			return;
		}

		enhanceBlock( pre );
		document.documentElement.style.scrollPaddingTop = getFixedTopOffset() + 'px';

		lineStart = getLineStart( pre );
		start = parsed.start;
		end = parsed.end;
		lineEnd = lineStart + ( getGutter( pre ) ? getGutter( pre ).children.length : 1 ) - 1;

		if ( end < lineStart || start > lineEnd ) {
			applyingHash = false;
			return;
		}
		if ( start < lineStart ) {
			start = lineStart;
		}
		if ( end > lineEnd ) {
			end = lineEnd;
		}

		tries = 0;
		( function expandThenShow() {
			if ( ! expandIfNeeded( pre ) && tries < 25 ) {
				tries++;
				setTimeout( expandThenShow, 40 );
				return;
			}

			window.requestAnimationFrame( function () {
				highlightLines( pre, start, end );

				target = document.getElementById( lineHash( parsed.blockId, start ) );
				scrollToTarget( target, ! fromClick );
				applyingHash = false;
			} );
		} )();
	}

	function setHash( hash ) {
		if ( location.hash.replace( /^#/, '' ) === hash ) {
			applyHash( true );
			return;
		}
		if ( history.replaceState ) {
			history.replaceState( null, '', '#' + hash );
			applyHash( true );
		} else {
			location.hash = hash;
		}
	}

	function onAnchorClick( event ) {
		var anchor = event.target.closest( '.wzcbh-line-anchor' );
		var pre;
		var blockId;
		var line;
		var start;
		var end;
		var hash;
		var previous;

		if ( ! anchor ) {
			return;
		}

		pre = anchor.closest( 'pre' );
		if ( ! pre ) {
			return;
		}

		blockId = getBlockId( pre );
		line = parseInt( String( anchor.id ).replace( blockId + '-L', '' ), 10 );
		if ( ! blockId || ! line ) {
			return;
		}

		event.preventDefault();

		previous = lastClicked[ blockId ];
		if ( event.shiftKey && previous ) {
			start = Math.min( previous, line );
			end = Math.max( previous, line );
		} else {
			start = line;
			end = line;
			lastClicked[ blockId ] = line;
		}

		hash = lineHash( blockId, start, end );
		setHash( hash );

		copyText( pageUrl( hash ) ).then(
			function () {
				announce( strCopied );
				showCopyFeedback( anchor, strCopiedVisible );
			},
			function () {
				announce( strCopyError );
				showCopyFeedback( anchor, strCopyError );
			}
		);
	}

	document.addEventListener( 'click', onAnchorClick );
	window.addEventListener( 'hashchange', function () {
		applyHash( false );
	} );
	window.addEventListener( 'resize', function () {
		if ( parseHash( location.hash ) ) {
			applyHash( true );
		}
	} );
	window.addEventListener( 'load', function () {
		var parsed = parseHash( location.hash );
		var target;
		if ( ! parsed ) {
			return;
		}
		target = document.getElementById( lineHash( parsed.blockId, parsed.start ) );
		retryScrollClearOfHeaders( target, true );
	} );

	if ( 'MutationObserver' in window ) {
		new MutationObserver( scheduleEnhance ).observe( document.documentElement, {
			childList: true,
			subtree: true,
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			enhanceAll();
			applyHash( false );
		} );
	} else {
		enhanceAll();
		applyHash( false );
	}
} )();
