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

		if ( ! class_exists( 'WP_HTML_Processor' ) ) {
			return $fragment;
		}

		$processor = \WP_HTML_Processor::create_fragment( $fragment );
		if ( null === $processor ) {
			return $fragment;
		}

		$languages = array_fill_keys( array_keys( Blocks::get_languages() ), true );
		$jobs      = array();

		while ( $processor->next_tag( array( 'tag_name' => 'CODE' ) ) ) {
			if ( $processor->is_tag_closer() || self::count_code_ancestor_depth( $processor ) > 1 ) {
				continue;
			}

			$slug = $processor->get_attribute( 'data-wzcbh-lang' );
			if ( ! is_string( $slug ) || ! preg_match( '/^[a-z0-9+#.-]+$/i', $slug ) ) {
				continue;
			}

			$slug = strtolower( $slug );
			if ( ! isset( $languages[ $slug ] ) || 'text' === $slug ) {
				continue;
			}

			if ( ! $processor->set_bookmark( 'wzcbh-open' ) ) {
				continue;
			}

			$bounds = self::measure_code_element_bounds( $processor );
			if ( null === $bounds ) {
				$processor->release_bookmark( 'wzcbh-open' );
				continue;
			}

			if ( $bounds['skip'] ) {
				$processor->release_bookmark( 'wzcbh-open' );
				$processor->release_bookmark( 'wzcbh-close' );
				continue;
			}

			$jobs[] = array(
				'slug'         => $slug,
				'open_start'   => $bounds['open_start'],
				'open_length'  => $bounds['open_length'],
				'close_start'  => $bounds['close_start'],
				'close_length' => $bounds['close_length'],
				'inner_html'   => $bounds['inner_html'],
			);

			$processor->release_bookmark( 'wzcbh-open' );
			$processor->release_bookmark( 'wzcbh-close' );
		}

		if ( array() === $jobs ) {
			return $fragment;
		}

		usort(
			$jobs,
			static function ( array $a, array $b ): int {
				return $b['open_start'] <=> $a['open_start'];
			}
		);

		$html = $fragment;

		foreach ( $jobs as $job ) {
			$opener_tag = new \WP_HTML_Tag_Processor( substr( $html, $job['open_start'], $job['open_length'] ) );

			if ( ! $opener_tag->next_tag( array( 'tag_name' => 'CODE' ) ) ) {
				continue;
			}

			$opener_tag->add_class( 'language-' . $job['slug'] );
			$new_opener = $opener_tag->get_updated_html();

			$inner_out = $server_mode
				? Blocks::highlight_inline_snippet( self::decode_inline_code_text( $job['inner_html'] ), $job['slug'] )
				: $job['inner_html'];

			$close_tag = substr( $html, $job['close_start'], $job['close_length'] );
			$tail      = substr( $html, $job['close_start'] + $job['close_length'] );

			$html = substr( $html, 0, $job['open_start'] ) . $new_opener . $inner_out . $close_tag . $tail;
		}

		return $html;
	}

	/**
	 * How many open `<code>` elements enclose the matched tag.
	 *
	 * @since 1.5.0
	 *
	 * @param \WP_HTML_Processor $processor Processor positioned on a `<code>` opener.
	 * @return int
	 */
	private static function count_code_ancestor_depth( \WP_HTML_Processor $processor ): int {
		$breadcrumbs = $processor->get_breadcrumbs();

		return count(
			array_filter(
				$breadcrumbs,
				static function ( string $tag_name ): bool {
					return 'CODE' === $tag_name;
				}
			)
		);
	}

	/**
	 * Locate a matched `<code>` element and read its inner HTML bounds.
	 *
	 * The processor must be on the opening tag with bookmark `wzcbh-open` set.
	 *
	 * @since 1.5.0
	 *
	 * @param \WP_HTML_Tag_Processor $processor HTML processor.
	 * @return array{skip: bool, open_start: int, open_length: int, close_start: int, close_length: int, inner_html: string}|null
	 */
	private static function measure_code_element_bounds( \WP_HTML_Tag_Processor $processor ): ?array {
		$depth = 1;

		while ( $processor->next_token() ) {
			if ( '#tag' !== $processor->get_token_type() || 'CODE' !== $processor->get_tag() ) {
				continue;
			}

			if ( $processor->is_tag_closer() ) {
				--$depth;
				if ( 0 === $depth ) {
					if ( ! $processor->set_bookmark( 'wzcbh-close' ) ) {
						return null;
					}
					break;
				}
				continue;
			}

			++$depth;
		}

		if ( 0 !== $depth ) {
			return null;
		}

		$open_span  = self::get_tag_processor_bookmark_span( $processor, 'wzcbh-open' );
		$close_span = self::get_tag_processor_bookmark_span( $processor, 'wzcbh-close' );

		if ( null === $open_span || null === $close_span ) {
			return null;
		}

		$inner_start  = $open_span->start + $open_span->length;
		$inner_length = $close_span->start - $inner_start;

		if ( $inner_length < 0 ) {
			return null;
		}

		$inner_html = substr( $processor->get_updated_html(), $inner_start, $inner_length );

		$skip = false !== strpos( $inner_html, 'class="token' )
			|| false !== strpos( $inner_html, "class='token" );

		return array(
			'skip'         => $skip,
			'open_start'   => $open_span->start,
			'open_length'  => $open_span->length,
			'close_start'  => $close_span->start,
			'close_length' => $close_span->length,
			'inner_html'   => $inner_html,
		);
	}

	/**
	 * Read a named bookmark span from the HTML tag processor.
	 *
	 * WordPress stores byte offsets internally; the public API exposes only seek().
	 *
	 * @since 1.5.0
	 *
	 * @param \WP_HTML_Tag_Processor $processor     HTML processor.
	 * @param string                 $bookmark_name Bookmark name.
	 * @return \WP_HTML_Span|null Bookmark byte span, if set.
	 */
	private static function get_tag_processor_bookmark_span( \WP_HTML_Tag_Processor $processor, string $bookmark_name ): ?\WP_HTML_Span {
		$reflection = new \ReflectionObject( $processor );
		$property   = $reflection->getProperty( 'bookmarks' );
		$property->setAccessible( true );

		$bookmarks = $property->getValue( $processor );
		if ( ! is_array( $bookmarks ) ) {
			return null;
		}

		if ( isset( $bookmarks[ $bookmark_name ] ) ) {
			return $bookmarks[ $bookmark_name ];
		}

		// {@see WP_HTML_Processor::set_bookmark()} stores names with a leading underscore.
		return $bookmarks[ '_' . $bookmark_name ] ?? null;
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
