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
		if ( '' === $fragment || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $fragment;
		}

		$languages = array_fill_keys( array_keys( Blocks::get_languages() ), true );

		if ( ! $server_mode ) {
			return self::process_inline_code_client( $fragment, $languages );
		}

		$html        = $fragment;
		$html_length = strlen( $html );
		$offset      = 0;

		while ( $offset < $html_length ) {
			$slice        = substr( $html, $offset );
			$code_element = self::find_first_flagged_top_level_code( $slice, $languages );
			$next         = self::transform_flagged_code_match( $html, $offset, $code_element, true );

			if ( null === $next ) {
				break;
			}

			list( $html, $offset ) = $next;
			$html_length           = strlen( $html );
		}

		return $html;
	}

	/**
	 * Client mode: add language classes on real flagged `<code>` elements in one pass.
	 *
	 * @since 1.5.0
	 *
	 * @param  string              $fragment  HTML outside `<pre>` blocks.
	 * @param  array<string, true> $languages Allowed Prism language slugs.
	 * @return string
	 */
	private static function process_inline_code_client( string $fragment, array $languages ): string {
		$processor = self::create_html_fragment_processor( $fragment );
		if ( null === $processor ) {
			return $fragment;
		}

		while ( $processor->next_tag( array( 'tag_name' => 'CODE' ) ) ) {
			if ( $processor->is_tag_closer() || self::is_nested_inline_code( $processor ) ) {
				continue;
			}

			$slug = self::normalize_flagged_language_slug( $processor->get_attribute( 'data-wzcbh-lang' ), $languages );
			if ( null === $slug || self::matched_code_inner_has_highlight_tokens( $processor ) ) {
				continue;
			}

			$processor->add_class( 'language-' . $slug );
		}

		return $processor->get_updated_html();
	}

	/**
	 * Find the first top-level flagged `<code>` element via the HTML processor.
	 *
	 * @since 1.5.0
	 *
	 * @param  string              $html      HTML fragment.
	 * @param  array<string, true> $languages Allowed Prism language slugs.
	 * @return array{slug: string, opener_at: int, opener_len: int, close_at: int, close_len: int, inner_html: string}|null
	 */
	private static function find_first_flagged_top_level_code( string $html, array $languages ): ?array {
		$processor = self::create_html_fragment_processor( $html );
		if ( null === $processor ) {
			return null;
		}

		while ( $processor->next_tag( array( 'tag_name' => 'CODE' ) ) ) {
			if ( $processor->is_tag_closer() || self::is_nested_inline_code( $processor ) ) {
				continue;
			}

			$slug = self::normalize_flagged_language_slug( $processor->get_attribute( 'data-wzcbh-lang' ), $languages );
			if ( null === $slug || self::matched_code_inner_has_highlight_tokens( $processor ) ) {
				continue;
			}

			$fingerprint = self::code_opener_fingerprint( $processor );
			$opener_at   = self::find_code_opener_offset_in_fragment( $html, $fingerprint );
			if ( null === $opener_at ) {
				continue;
			}

			$spans = self::measure_code_element_spans( $html, $opener_at );
			if ( null === $spans ) {
				continue;
			}

			return array(
				'slug'       => $slug,
				'opener_at'  => $opener_at,
				'opener_len' => $spans['opener_len'],
				'close_at'   => $spans['close_at'],
				'close_len'  => $spans['close_len'],
				'inner_html' => $spans['inner_html'],
			);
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
	 * @param  array|null $code_element  Match data from {@see self::find_first_flagged_top_level_code()}.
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
	 * Create an HTML fragment processor when available.
	 *
	 * @since 1.5.0
	 *
	 * @param  string $html HTML fragment.
	 * @return \WP_HTML_Processor|null
	 */
	private static function create_html_fragment_processor( string $html ): ?\WP_HTML_Processor {
		if ( ! class_exists( 'WP_HTML_Processor' ) ) {
			return null;
		}

		$processor = \WP_HTML_Processor::create_fragment( $html );

		return $processor instanceof \WP_HTML_Processor ? $processor : null;
	}

	/**
	 * Whether a matched `<code>` sits inside another `<code>`.
	 *
	 * @since 1.5.0
	 *
	 * @param \WP_HTML_Processor $processor Processor on a `<code>` opener.
	 * @return bool
	 */
	private static function is_nested_inline_code( \WP_HTML_Processor $processor ): bool {
		$depth = 0;

		foreach ( $processor->get_breadcrumbs() as $tag_name ) {
			if ( 'CODE' === $tag_name ) {
				++$depth;
			}
		}

		return $depth > 1;
	}

	/**
	 * Whether the matched `<code>` already contains Prism token markup.
	 *
	 * @since 1.5.0
	 *
	 * @param \WP_HTML_Tag_Processor $processor Processor on a `<code>` opener.
	 * @return bool
	 */
	private static function matched_code_inner_has_highlight_tokens( \WP_HTML_Tag_Processor $processor ): bool {
		if ( ! $processor->set_bookmark( 'wzcbh-inline-code' ) ) {
			return false;
		}

		$depth      = 1;
		$has_tokens = false;

		while ( $processor->next_token() ) {
			if ( '#tag' === $processor->get_token_type() && 'CODE' === $processor->get_tag() ) {
				if ( $processor->is_tag_closer() ) {
					if ( 0 === --$depth ) {
						break;
					}
					continue;
				}

				++$depth;
				continue;
			}

			if ( $has_tokens || '#tag' !== $processor->get_token_type() || $processor->is_tag_closer() ) {
				continue;
			}

			if ( 'SPAN' === $processor->get_tag() ) {
				$class = $processor->get_attribute( 'class' );
				if ( is_string( $class ) && false !== strpos( $class, 'token' ) ) {
					$has_tokens = true;
				}
			}
		}

		$processor->seek( 'wzcbh-inline-code' );
		$processor->release_bookmark( 'wzcbh-inline-code' );

		return $has_tokens;
	}

	/**
	 * Snapshot of opener attributes for locating the same tag in source HTML.
	 *
	 * @since 1.5.0
	 *
	 * @param \WP_HTML_Tag_Processor $processor Processor on a `<code>` opener.
	 * @return array{data-wzcbh-lang: string|null, class: string|null, title: string|null}
	 */
	private static function code_opener_fingerprint( \WP_HTML_Tag_Processor $processor ): array {
		return array(
			'data-wzcbh-lang' => $processor->get_attribute( 'data-wzcbh-lang' ),
			'class'           => $processor->get_attribute( 'class' ),
			'title'           => $processor->get_attribute( 'title' ),
		);
	}

	/**
	 * Whether two decoded attribute snapshots match.
	 *
	 * @since 1.5.0
	 *
	 * @param \WP_HTML_Tag_Processor $processor   Processor on a candidate `<code>` opener.
	 * @param array<string, mixed>   $fingerprint Expected attributes.
	 * @return bool
	 */
	private static function code_opener_matches_fingerprint( \WP_HTML_Tag_Processor $processor, array $fingerprint ): bool {
		return $processor->get_attribute( 'data-wzcbh-lang' ) === $fingerprint['data-wzcbh-lang']
			&& $processor->get_attribute( 'class' ) === $fingerprint['class']
			&& $processor->get_attribute( 'title' ) === $fingerprint['title'];
	}

	/**
	 * Byte offset of a real `<code>` opener matching a fingerprint inside a fragment.
	 *
	 * @since 1.5.0
	 *
	 * @param  string               $html        HTML fragment.
	 * @param  array<string, mixed> $fingerprint Opener attribute snapshot.
	 * @return int|null
	 */
	private static function find_code_opener_offset_in_fragment( string $html, array $fingerprint ): ?int {
		$cursor = 0;
		$length = strlen( $html );

		while ( $cursor < $length ) {
			$suffix    = substr( $html, $cursor );
			$token_len = self::current_token_byte_length( $suffix );
			if ( $token_len <= 0 ) {
				++$cursor;
				continue;
			}

			$probe = new \WP_HTML_Tag_Processor( $suffix );
			if ( ! $probe->next_token() ) {
				$cursor += $token_len;
				continue;
			}

			if ( '#comment' === $probe->get_token_type() ) {
				$cursor += $token_len;
				continue;
			}

			if (
				'#tag' === $probe->get_token_type()
				&& 'CODE' === $probe->get_tag()
				&& ! $probe->is_tag_closer()
				&& self::code_opener_matches_fingerprint( $probe, $fingerprint )
				&& null !== self::measure_code_element_spans( $html, $cursor )
			) {
				return $cursor;
			}

			$cursor += $token_len;
		}

		return null;
	}

	/**
	 * Measure opener, inner, and closer spans for a verified `<code>` opener.
	 *
	 * @since 1.5.0
	 *
	 * @param  string $html      Full HTML fragment.
	 * @param  int    $opener_at Byte offset of a real opening `<code>` tag.
	 * @return array{opener_len: int, close_at: int, close_len: int, inner_html: string}|null
	 */
	private static function measure_code_element_spans( string $html, int $opener_at ): ?array {
		$suffix = substr( $html, $opener_at );

		$processor = new \WP_HTML_Tag_Processor( $suffix );
		if ( ! $processor->next_tag( array( 'tag_name' => 'CODE' ) ) || $processor->is_tag_closer() ) {
			return null;
		}

		$opener_len  = self::current_token_byte_length( $suffix );
		$inner_start = $opener_at + $opener_len;
		$close_at    = self::find_matching_code_close_at( $html, $inner_start );

		if ( null === $close_at ) {
			return null;
		}

		$close_len  = self::current_token_byte_length( substr( $html, $close_at ) );
		$inner_html = substr( $html, $inner_start, $close_at - $inner_start );

		if ( 0 === $opener_len || 0 === $close_len ) {
			return null;
		}

		return array(
			'opener_len' => $opener_len,
			'close_at'   => $close_at,
			'close_len'  => $close_len,
			'inner_html' => $inner_html,
		);
	}

	/**
	 * Byte offset of the `</code>` that closes the element whose inner content starts at `$inner_start`.
	 *
	 * @since 1.5.0
	 *
	 * @param  string $html        HTML fragment.
	 * @param  int    $inner_start Byte offset after the opening `<code>` tag.
	 * @return int|null
	 */
	private static function find_matching_code_close_at( string $html, int $inner_start ): ?int {
		$depth  = 1;
		$cursor = $inner_start;
		$length = strlen( $html );

		while ( $cursor < $length ) {
			$token_len = self::current_token_byte_length( substr( $html, $cursor ) );
			if ( $token_len <= 0 ) {
				++$cursor;
				continue;
			}

			$token = new \WP_HTML_Tag_Processor( substr( $html, $cursor ) );
			if ( $token->next_token() && '#tag' === $token->get_token_type() && 'CODE' === $token->get_tag() ) {
				if ( $token->is_tag_closer() ) {
					--$depth;
					if ( 0 === $depth ) {
						return $cursor;
					}
				} else {
					++$depth;
				}
			}

			$cursor += $token_len;
		}

		return null;
	}

	/**
	 * Byte length of the first HTML token in a fragment.
	 *
	 * @since 1.5.0
	 *
	 * @param  string $html HTML fragment that starts at the target token.
	 * @return int
	 */
	private static function current_token_byte_length( string $html ): int {
		if ( '' === $html ) {
			return 0;
		}

		$reference = new \WP_HTML_Tag_Processor( $html );
		if ( ! $reference->next_token() ) {
			return 0;
		}

		$reference_type = $reference->get_token_type();
		$reference_tag  = '#tag' === $reference_type ? $reference->get_tag() : null;
		$reference_text = '#text' === $reference_type ? $reference->get_modifiable_text() : null;
		$length         = strlen( $html );

		for ( $end = 1; $end <= $length; $end++ ) {
			$probe = new \WP_HTML_Tag_Processor( substr( $html, 0, $end ) );
			if ( ! $probe->next_token() ) {
				continue;
			}

			if ( $probe->get_token_type() !== $reference_type ) {
				continue;
			}

			if ( '#text' === $reference_type && $probe->get_modifiable_text() !== $reference_text ) {
				continue;
			}

			if ( '#tag' === $reference_type && $probe->get_tag() !== $reference_tag ) {
				continue;
			}

			if ( 1 !== self::count_html_tokens_in_fragment( substr( $html, 0, $end ) ) ) {
				continue;
			}

			return $end;
		}

		return $length;
	}

	/**
	 * Count HTML tokens in a fragment.
	 *
	 * @since 1.5.0
	 *
	 * @param  string $html HTML fragment.
	 * @return int<0, max>
	 */
	private static function count_html_tokens_in_fragment( string $html ): int {
		if ( '' === $html ) {
			return 0;
		}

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
