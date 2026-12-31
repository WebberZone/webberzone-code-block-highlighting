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
		$languages = array_fill_keys( array_keys( Blocks::get_languages() ), true );

		$result = preg_replace_callback(
			'/<code(\s[^>]*)?>(.*?)<\/code>/is',
			static function ( array $matches ) use ( $server_mode, $languages ): string {
				$attr_string = $matches[1];
				$inner       = $matches[2];

				if ( ! preg_match( '/\bdata-wzcbh-lang=(["\'])([a-z0-9+#.-]+)\1/i', $attr_string, $lang_match ) ) {
					return $matches[0];
				}

				$slug = $lang_match[2];
				if ( ! isset( $languages[ $slug ] ) || 'text' === $slug ) {
					return $matches[0];
				}

				if ( false !== strpos( $inner, 'class="token' ) || false !== strpos( $inner, "class='token" ) ) {
					return $matches[0];
				}

				$attr_string = self::ensure_language_class( $attr_string, $slug );

				if ( ! $server_mode ) {
					return '<code' . $attr_string . '>' . $inner . '</code>';
				}

				$plain       = self::decode_inline_code_text( $inner );
				$highlighted = Blocks::highlight_inline_snippet( $plain, $slug );

				return '<code' . $attr_string . '>' . $highlighted . '</code>';
			},
			$fragment
		);

		return is_string( $result ) ? $result : $fragment;
	}

	/**
	 * Merge `language-{slug}` into a `<code>` tag's class attribute string.
	 *
	 * @since 1.5.0
	 *
	 * @param  string $attr_string Existing attributes (leading space included).
	 * @param  string $slug        Prism language slug.
	 * @return string
	 */
	private static function ensure_language_class( string $attr_string, string $slug ): string {
		$class_name = 'language-' . $slug;

		if ( preg_match( '/\bclass=(["\'])(.*?)\1/i', $attr_string, $class_match ) ) {
			$quote         = $class_match[1];
			$existing      = $class_match[2];
			$split         = preg_split( '/\s+/', trim( $existing, " \t\n\r\0\x0B" ) );
			$class_names   = false !== $split ? $split : array();
			$class_names[] = $class_name;
			$class_names   = array_values( array_unique( array_filter( $class_names ) ) );
			$replacement   = 'class=' . $quote . implode( ' ', $class_names ) . $quote;

			return substr_replace(
				$attr_string,
				$replacement,
				(int) strpos( $attr_string, $class_match[0] ),
				strlen( $class_match[0] )
			);
		}

		return $attr_string . ' class="' . esc_attr( $class_name ) . '"';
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
