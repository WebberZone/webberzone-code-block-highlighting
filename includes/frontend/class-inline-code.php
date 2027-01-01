<?php
/**
 * Inline <code> syntax highlighting.
 *
 * @package WebberZone\Code_Block_Highlighting\Frontend
 */

namespace WebberZone\Code_Block_Highlighting\Frontend;

use WebberZone\Code_Block_Highlighting\Util\Hook_Registry;

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Highlights inline code flagged with `data-wzcbh-lang` in rich text.
 *
 * @since 1.5.0
 */
class Inline_Code {

	/**
	 * Constructor.
	 */
	public function __construct() {
		Hook_Registry::add_filter( 'render_block', array( $this, 'filter_render_block' ), 12, 2 );
	}

	/**
	 * Whether inline code highlighting is enabled.
	 *
	 * @since 1.5.0
	 *
	 * @return bool
	 */
	public static function is_enabled(): bool {
		/**
		 * Filter whether inline <code> syntax highlighting runs.
		 *
		 * @since 1.5.0
		 *
		 * @param bool $enabled Default from the inline-code-highlighting setting.
		 */
		return (bool) apply_filters( 'wzcbh_inline_code_highlighting', (bool) wzcbh_get_option( 'inline-code-highlighting', false ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	}

	/**
	 * Whether HTML contains flagged inline code.
	 *
	 * @since 1.5.0
	 *
	 * @param  string $html HTML fragment.
	 * @return bool
	 */
	public static function html_has_flagged_inline_code( string $html ): bool {
		return '' !== $html && false !== strpos( $html, 'data-wzcbh-lang' );
	}

	/**
	 * Prepare inline code in a rendered block.
	 *
	 * @since 1.5.0
	 *
	 * @param  string               $block_content Rendered block HTML.
	 * @param  array<string, mixed> $block         Block data.
	 * @return string
	 */
	public function filter_render_block( string $block_content, array $block = array() ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( ! self::is_enabled() || ! self::html_has_flagged_inline_code( $block_content ) ) {
			return $block_content;
		}

		if ( is_admin() || wp_is_json_request() || is_feed() || wp_doing_ajax() ) {
			return $block_content;
		}

		$server_mode = 'server' === wzcbh_get_option( 'highlighting-mode', 'client' );

		return self::process_outside_pre( $block_content, $server_mode );
	}

	/**
	 * Skip `<pre>…</pre>` regions, then process inline `<code>` tags.
	 *
	 * @since 1.5.0
	 *
	 * @param  string $html        HTML to process.
	 * @param  bool   $server_mode Whether to highlight server-side.
	 * @return string
	 */
	public static function process_outside_pre( string $html, bool $server_mode ): string {
		$parts = preg_split( '/(<pre\b[^>]*>.*?<\/pre>)/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );

		if ( false === $parts ) {
			return $html;
		}

		foreach ( $parts as $index => $part ) {
			if ( 0 !== $index % 2 ) {
				continue;
			}
			$parts[ $index ] = self::process_inline_code_tags( $part, $server_mode );
		}

		return implode( '', $parts );
	}

	/**
	 * Add language classes (client) or pre-highlight spans (server) on flagged inline code.
	 *
	 * @since 1.5.0
	 *
	 * @param  string $fragment    HTML outside `<pre>` blocks.
	 * @param  bool   $server_mode Whether to highlight server-side.
	 * @return string
	 */
	private static function process_inline_code_tags( string $fragment, bool $server_mode ): string {
		if ( '' === $fragment || false === stripos( $fragment, '<code' ) ) {
			return $fragment;
		}

		if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $fragment;
		}

		$languages   = array_fill_keys( array_keys( Blocks::get_languages() ), true );
		$html        = $fragment;
		$html_length = strlen( $html );
		$offset      = 0;

		while ( $offset < $html_length ) {
			$slice        = substr( $html, $offset );
			$code_element = self::find_first_flagged_top_level_code_in_fragment( $slice, $languages );
			$next         = self::transform_flagged_code_match( $html, $offset, $code_element, $server_mode );

			if ( null === $next ) {
				break;
			}

			list( $html, $offset ) = $next;
			$html_length           = strlen( $html );
		}

		return $html;
	}

	/**
	 * Find the first top-level flagged `<code>` in an HTML fragment.
	 *
	 * @since 1.5.0
	 *
	 * @param  string              $html      HTML fragment.
	 * @param  array<string, true> $languages Allowed Prism language slugs.
	 * @return array{slug: string, opener_at: int, opener_len: int, inner_start: int, close_at: int, close_len: int, inner_html: string}|null
	 */
	private static function find_first_flagged_top_level_code_in_fragment( string $html, array $languages ): ?array {
		$pos = 0;
		$len = strlen( $html );

		while ( $pos < $len ) {
			$found = stripos( $html, '<code', $pos );
			if ( false === $found ) {
				return null;
			}

			if ( 0 === self::code_nesting_depth_before( $html, $found ) ) {
				$processor = new \WP_HTML_Tag_Processor( substr( $html, $found ) );
				if ( ! $processor->next_tag( array( 'tag_name' => 'CODE' ) ) || $processor->is_tag_closer() ) {
					$pos = $found + 1;
					continue;
				}

				$slug = self::normalize_flagged_language_slug( $processor->get_attribute( 'data-wzcbh-lang' ), $languages );
				if ( null === $slug ) {
					$pos = $found + 1;
					continue;
				}

				$spans = self::measure_code_element_spans( $html, $found );
				if ( null === $spans ) {
					$pos = $found + 1;
					continue;
				}

				if ( false !== strpos( $spans['inner_html'], 'class="token' )
					|| false !== strpos( $spans['inner_html'], "class='token" )
				) {
					$pos = $spans['close_at'] + $spans['close_len'];
					continue;
				}

				return array(
					'slug'        => $slug,
					'opener_at'   => $found,
					'opener_len'  => $spans['opener_len'],
					'inner_start' => $spans['inner_start'],
					'close_at'    => $spans['close_at'],
					'close_len'   => $spans['close_len'],
					'inner_html'  => $spans['inner_html'],
				);
			}

			$pos = $found + 1;
		}

		return null;
	}

	/**
	 * Replace one flagged `<code>` match and return the updated HTML plus the next search offset.
	 *
	 * @since 1.5.0
	 *
	 * @param  string     $html          Full HTML being updated.
	 * @param  int        $base_offset   Byte offset of the current search slice.
	 * @param  array|null $code_element  Match data from {@see self::find_first_flagged_top_level_code_in_fragment()}.
	 * @param  bool       $server_mode   Whether to highlight server-side.
	 * @return array{0: string, 1: int}|null Updated HTML and next byte offset, or null when nothing changed.
	 */
	private static function transform_flagged_code_match( string $html, int $base_offset, ?array $code_element, bool $server_mode ): ?array {
		if ( null === $code_element ) {
			return null;
		}

		$opener_abs = $base_offset + $code_element['opener_at'];
		$close_abs  = $base_offset + $code_element['close_at'];
		$close_end  = $close_abs + $code_element['close_len'];

		$opener_processor = new \WP_HTML_Tag_Processor( substr( $html, $opener_abs, $code_element['opener_len'] ) );
		if ( ! $opener_processor->next_tag( array( 'tag_name' => 'CODE' ) ) ) {
			return null;
		}

		$opener_processor->add_class( 'language-' . $code_element['slug'] );
		$new_opener = $opener_processor->get_updated_html();

		$inner_out = $server_mode
			? Blocks::highlight_inline_snippet( self::decode_inline_code_text( $code_element['inner_html'] ), $code_element['slug'] )
			: $code_element['inner_html'];

		$close_tag = substr( $html, $close_abs, $code_element['close_len'] );
		$new_html  = substr( $html, 0, $opener_abs )
			. $new_opener
			. $inner_out
			. $close_tag
			. substr( $html, $close_end );

		$next_offset = $opener_abs + strlen( $new_opener ) + strlen( $inner_out ) + strlen( $close_tag );

		return array( $new_html, $next_offset );
	}

	/**
	 * How many open `<code>` elements appear before a byte offset.
	 *
	 * @since 1.5.0
	 *
	 * @param  string $html HTML fragment.
	 * @param  int    $at   Byte offset.
	 * @return int
	 */
	private static function code_nesting_depth_before( string $html, int $at ): int {
		$processor = new \WP_HTML_Tag_Processor( substr( $html, 0, $at ) );
		$depth     = 0;

		while ( $processor->next_tag(
			array(
				'tag_name'    => 'CODE',
				'tag_closers' => 'visit',
			)
		) ) {
			if ( $processor->is_tag_closer() ) {
				--$depth;
				continue;
			}

			++$depth;
		}

		return max( 0, $depth );
	}

	/**
	 * Measure opener, inner, and closer spans for a `<code>` element.
	 *
	 * @since 1.5.0
	 *
	 * @param  string $html     Full HTML fragment.
	 * @param  int    $opener_at Byte offset of the opening `<code>` tag.
	 * @return array{opener_len: int, inner_start: int, close_at: int, close_len: int, inner_html: string}|null
	 */
	private static function measure_code_element_spans( string $html, int $opener_at ): ?array {
		$from_opener = substr( $html, $opener_at );
		$opener_len  = self::tag_token_byte_length( $from_opener );

		if ( 0 === $opener_len ) {
			return null;
		}

		$inner_start = $opener_at + $opener_len;
		$close_at    = self::find_matching_code_close_at( $html, $inner_start );

		if ( null === $close_at ) {
			return null;
		}

		$close_len = self::tag_token_byte_length( substr( $html, $close_at ) );
		if ( 0 === $close_len ) {
			return null;
		}

		$inner_html = substr( $html, $inner_start, $close_at - $inner_start );

		return array(
			'opener_len'  => $opener_len,
			'inner_start' => $inner_start,
			'close_at'    => $close_at,
			'close_len'   => $close_len,
			'inner_html'  => $inner_html,
		);
	}

	/**
	 * Byte offset of the `</code>` that closes the element whose content starts at `$inner_start`.
	 *
	 * @since 1.5.0
	 *
	 * @param  string $html         HTML fragment.
	 * @param  int    $inner_start  Byte offset after the opening `<code>` tag.
	 * @return int|null
	 */
	private static function find_matching_code_close_at( string $html, int $inner_start ): ?int {
		$depth = 1;
		$pos   = $inner_start;
		$len   = strlen( $html );

		while ( $pos < $len ) {
			$tail = substr( $html, $pos );

			if ( 1 === preg_match( '/^<\/code\b/i', $tail ) ) {
				$token_len = self::tag_token_byte_length( $tail );
				if ( $token_len > 0 ) {
					--$depth;
					if ( 0 === $depth ) {
						return $pos;
					}
					$pos += $token_len;
					continue;
				}
			}

			if ( 1 === preg_match( '/^<code\b/i', $tail ) ) {
				$token_len = self::tag_token_byte_length( $tail );
				if ( $token_len > 0 ) {
					++$depth;
					$pos += $token_len;
					continue;
				}
			}

			++$pos;
		}

		return null;
	}

	/**
	 * Byte length of the first HTML token at the start of a string.
	 *
	 * @since 1.5.0
	 *
	 * @param  string $html HTML starting at a tag token.
	 * @return int
	 */
	private static function tag_token_byte_length( string $html ): int {
		$max = strlen( $html );

		for ( $end = 1; $end <= $max; $end++ ) {
			$tokens_now  = self::count_html_tokens( substr( $html, 0, $end ) );
			$tokens_next = self::count_html_tokens( substr( $html, 0, min( $end + 1, $max ) ) );

			if ( $tokens_now >= 1 && $tokens_next > $tokens_now ) {
				return $end;
			}
		}

		return 0 === $max ? 0 : $max;
	}

	/**
	 * Count HTML tokens in a fragment.
	 *
	 * @since 1.5.0
	 *
	 * @param  string $html HTML fragment.
	 * @return int
	 */
	private static function count_html_tokens( string $html ): int {
		$processor = new \WP_HTML_Tag_Processor( $html );
		$count     = 0;

		while ( $processor->next_token() ) {
			++$count;
		}

		return $count;
	}

	/**
	 * Normalize and validate a flagged inline language slug.
	 *
	 * @since 1.5.0
	 *
	 * @param  mixed               $slug      Raw attribute value.
	 * @param  array<string, true> $languages Allowed Prism language slugs.
	 * @return string|null
	 */
	private static function normalize_flagged_language_slug( $slug, array $languages ): ?string {
		if ( ! is_string( $slug ) || ! preg_match( '/^[a-z0-9+#.-]+$/i', $slug ) ) {
			return null;
		}

		$slug = strtolower( $slug );
		if ( ! isset( $languages[ $slug ] ) || 'text' === $slug ) {
			return null;
		}

		return $slug;
	}

	/**
	 * Decode saved inline code text for highlighting.
	 *
	 * @since 1.5.0
	 *
	 * @param  string $html Saved inner HTML of a `<code>` element.
	 * @return string Plain code text.
	 */
	private static function decode_inline_code_text( string $html ): string {
		$text = wp_strip_all_tags( $html );

		return html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
}
