<?php
/**
 * Settings class.
 *
 * @package WebberZone\Code_Block_Highlighting\Admin
 */

namespace WebberZone\Code_Block_Highlighting\Admin;

use WebberZone\Code_Block_Highlighting\Admin\Settings\Settings_API;
use WebberZone\Code_Block_Highlighting\Util\Hook_Registry;

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Settings class.
 *
 * @since 1.0.0
 */
class Settings {

	/**
	 * Available color schemes: slug => label.
	 *
	 * @since 1.0.0
	 *
	 * @var array<string, string>
	 */
	public static array $color_schemes = array(
		'prism-a11y-dark'           => 'A11y Dark',
		'prism-coldark-cold'        => 'Coldark Cold (Light)',
		'prism-coldark-dark'        => 'Coldark Dark',
		'prism-dracula'             => 'Dracula',
		'prism-duotone-dark'        => 'Duotone Dark',
		'prism-duotone-light'       => 'Duotone Light',
		'prism-ghcolors'            => 'GitHub (Light)',
		'prism-gruvbox-dark'        => 'Gruvbox Dark',
		'prism-gruvbox-light'       => 'Gruvbox Light',
		'prism-lucario'             => 'Lucario',
		'prism-material-dark'       => 'Material Dark',
		'prism-material-light'      => 'Material Light',
		'prism-night-owl'           => 'Night Owl',
		'prism-nord'                => 'Nord',
		'prism-onedark'             => 'One Dark',
		'prism-one-light'           => 'One Light',
		'prism-shades-of-purple'    => 'Shades of Purple',
		'prism-solarized-dark-atom' => 'Solarized Dark',
		'prism-synthwave84'         => 'Synthwave \'84',
		'prism-vsc-dark-plus'       => 'VS Code Dark+',
		'prism-xonokai'             => 'Xonokai (Monokai)',
	);

	/**
	 * Background used when a theme's own resolves to transparent; matches the `--wzcbh-tab-bg` default in frontend.css.
	 *
	 * @since 1.3.0
	 *
	 * @var string
	 */
	public const FALLBACK_TAB_BACKGROUND = '#2d2d2d';

	/**
	 * Settings prefix.
	 *
	 * @var string
	 */
	public static string $prefix = 'wzcbh';

	/**
	 * Settings key (option name in the DB).
	 *
	 * @var string
	 */
	public static string $settings_key = 'wzcbh_settings';

	/**
	 * Menu slug for the settings page.
	 *
	 * @var string
	 */
	public static string $menu_slug = 'wzcbh_settings';

	/**
	 * Settings API instance.
	 *
	 * @var Settings_API
	 */
	public Settings_API $settings_api;

	/**
	 * Constructor.
	 *
	 * @since 1.1.0
	 */
	public function __construct() {
		Hook_Registry::add_action( 'admin_menu', array( $this, 'initialise_settings' ) );
		Hook_Registry::add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_language_data' ), 20 );
		Hook_Registry::add_action( self::$prefix . '_settings_form_buttons', array( $this, 'add_wizard_button' ) );
	}

	/**
	 * Initialise the Settings_API instance.
	 *
	 * @since 1.1.0
	 */
	public function initialise_settings(): void {
		$this->settings_api = new Settings_API(
			self::$settings_key,
			self::$prefix,
			array(
				'translation_strings' => $this->get_translation_strings(),
				'props'               => $this->get_props(),
				'settings_sections'   => $this->get_settings_sections(),
				'registered_settings' => $this->get_registered_settings(),
			)
		);
	}

	/**
	 * Get translation strings for the Settings_API.
	 *
	 * @since 1.1.0
	 *
	 * @return array
	 */
	private function get_translation_strings(): array {
		return array(
			'page_header'           => __( 'Code Block Highlighting Settings', 'webberzone-code-block-highlighting' ),
			'reset_message'         => __( 'Settings have been reset to their default values. Reload this page to view the updated settings.', 'webberzone-code-block-highlighting' ),
			'success_message'       => __( 'Settings updated.', 'webberzone-code-block-highlighting' ),
			'save_changes'          => __( 'Save Changes', 'webberzone-code-block-highlighting' ),
			'reset_settings'        => __( 'Reset all settings', 'webberzone-code-block-highlighting' ),
			'reset_button_confirm'  => __( 'Do you really want to reset all these settings to their default values?', 'webberzone-code-block-highlighting' ),
			'reset_button_title'    => __( 'Reset settings?', 'webberzone-code-block-highlighting' ),
			'reset_confirm_label'   => __( 'Reset all settings', 'webberzone-code-block-highlighting' ),
			'cancel_label'          => __( 'Cancel' ),
			'modified_field'        => esc_html__( 'Modified from default setting', 'webberzone-code-block-highlighting' ),
			'modified_legend'       => esc_html__( 'Setting modified from its default value', 'webberzone-code-block-highlighting' ),
			'default_label'         => esc_html__( 'Default', 'webberzone-code-block-highlighting' ),
			'default_none'          => esc_html__( 'None', 'webberzone-code-block-highlighting' ),
			'repeater_move_up'      => esc_html__( 'Move item up', 'webberzone-code-block-highlighting' ),
			'repeater_move_down'    => esc_html__( 'Move item down', 'webberzone-code-block-highlighting' ),
			'repeater_remove_item'  => esc_html__( 'Remove item', 'webberzone-code-block-highlighting' ),
			'button_label'          => esc_html__( 'Choose File', 'webberzone-code-block-highlighting' ),
			'previous_saved'        => esc_html__( 'Previously saved', 'webberzone-code-block-highlighting' ),
			'repeater_new_item'     => esc_html__( 'New Item', 'webberzone-code-block-highlighting' ),
			'required_label'        => esc_html__( 'Required', 'webberzone-code-block-highlighting' ),
			/* translators: %s: Search query. */
			'tom_select_no_results' => __( 'No results found for "%s"', 'webberzone-code-block-highlighting' ),
			'search_placeholder'    => esc_attr__( 'Search settings', 'webberzone-code-block-highlighting' ),
			'search_no_results'     => esc_html__( 'No settings found. Try a different search term.', 'webberzone-code-block-highlighting' ),
			'search_clear'          => esc_attr__( 'Clear search', 'webberzone-code-block-highlighting' ),
			/* translators: %d: Number of settings. */
			'search_results_single' => esc_html__( '%d setting found.', 'webberzone-code-block-highlighting' ),
			/* translators: %d: Number of settings. */
			'search_results_plural' => esc_html__( '%d settings found.', 'webberzone-code-block-highlighting' ),
			'search_matches_label'  => esc_html__( 'matching settings', 'webberzone-code-block-highlighting' ),
		);
	}

	/**
	 * Get props for the Settings_API.
	 *
	 * @since 1.1.0
	 *
	 * @return array
	 */
	private function get_props(): array {
		return array(
			'default_tab'       => 'general',
			'menus'             => array(
				array(
					'type'          => 'options',
					'page_title'    => __( 'Code Block Highlighting Settings', 'webberzone-code-block-highlighting' ),
					'menu_title'    => __( 'Code Block Highlighting', 'webberzone-code-block-highlighting' ),
					'capability'    => 'manage_options',
					'menu_slug'     => self::$menu_slug,
					'settings_page' => true,
				),
			),
			'admin_footer_text' => sprintf(
				/* translators: %s: plugin name */
				__( 'Thank you for using %s!', 'webberzone-code-block-highlighting' ),
				'<a href="https://webberzone.com/plugins/code-block-highlighting/" target="_blank">Code Block Highlighting</a>'
			),
		);
	}

	/**
	 * Get the admin URL of the settings page.
	 *
	 * Registered with add_options_page(), so it lives under options-general.php.
	 * Linking to admin.php?page=… resolves to an unregistered hook name and
	 * WordPress answers 403, so every link is built from here.
	 *
	 * @since 1.2.2
	 *
	 * @return string
	 */
	public static function get_settings_page_url(): string {
		return admin_url( 'options-general.php?page=' . self::$menu_slug );
	}

	/**
	 * Display a permanent link to start or rerun the setup wizard.
	 *
	 * @since 1.5.0
	 */
	public function add_wizard_button(): void {
		printf(
			'<a href="%s" class="button button-secondary">%s</a>',
			esc_url( admin_url( 'admin.php?page=wzcbh_wizard&step=1' ) ),
			esc_html__( 'Start Settings Wizard', 'webberzone-code-block-highlighting' )
		);
	}

	/**
	 * Get settings sections (tabs).
	 *
	 * @since 1.1.0
	 *
	 * @return array
	 */
	public static function get_settings_sections(): array {
		return array(
			'general' => __( 'General', 'webberzone-code-block-highlighting' ),
		);
	}

	/**
	 * Raw default values for every setting, keyed by option ID.
	 *
	 * Deliberately contains no translation calls, so it is safe to invoke before `init`.
	 * Values are pre-normalised (checkboxes as 1/0) and this array is intentionally
	 * unfiltered — the `wzcbh_settings_defaults` filter is applied by the consumers
	 * instead.
	 *
	 * @since 1.3.0
	 *
	 * @return array Raw default values keyed by option ID.
	 */
	public static function get_defaults(): array {
		return array(
			'highlighting-mode'        => 'client',
			'color-scheme'             => 'prism-onedark',
			'dark-color-scheme'        => '',
			'dark-mode-method'         => 'media',
			'dark-mode-selector'       => '[data-theme="dark"]',
			'copy-to-clipboard'        => 1,
			'download-button'          => 1,
			'show-language-label'      => 1,
			'show-file-name'           => 1,
			'file-name-style'          => 'tab',
			'auto-detect-language'     => 0,
			'inline-code-highlighting' => 0,
			'default-lang'             => '',
			'font-size'                => 0,
		);
	}

	/**
	 * Get registered settings.
	 *
	 * @since 1.1.0
	 *
	 * @return array
	 */
	public static function get_registered_settings(): array {
		$defaults = self::get_defaults();

		return array(
			'general' => array(
				array(
					'id'      => 'highlighting-mode',
					'name'    => __( 'Highlighting Mode', 'webberzone-code-block-highlighting' ),
					'desc'    => __( 'Client-side: Prism.js runs in the browser (default, supports all block features). Server-side: highlight.php pre-renders syntax on the server — no JavaScript required.', 'webberzone-code-block-highlighting' ),
					'type'    => 'radio',
					'default' => $defaults['highlighting-mode'],
					'options' => array(
						'client' => __( 'Client-side (Prism.js)', 'webberzone-code-block-highlighting' ),
						'server' => __( 'Server-side (highlight.php)', 'webberzone-code-block-highlighting' ),
					),
				),
				array(
					'id'      => 'auto-detect-language',
					'name'    => __( 'Detect Language', 'webberzone-code-block-highlighting' ),
					'desc'    => __( 'Server-side mode only. Detect the language of code blocks that have none set, and highlight them. Blocks set to Plain Text are left as they are, and blocks that do not clearly match a language stay plain.', 'webberzone-code-block-highlighting' ),
					'type'    => 'checkbox',
					'default' => $defaults['auto-detect-language'],
				),
				array(
					'id'      => 'inline-code-highlighting',
					'name'    => __( 'Inline Code Highlighting', 'webberzone-code-block-highlighting' ),
					'desc'    => __( 'Syntax highlighting for inline code in paragraphs and other rich-text blocks. Use the format toolbar language control after applying the inline code format. Styling follows the active color scheme.', 'webberzone-code-block-highlighting' ),
					'type'    => 'checkbox',
					'default' => $defaults['inline-code-highlighting'],
				),
				array(
					'id'      => 'color-scheme',
					'name'    => __( 'Color Scheme', 'webberzone-code-block-highlighting' ),
					'desc'    => __( 'Choose the syntax highlighting theme. The same Prism.js theme is used in both client-side and server-side modes.', 'webberzone-code-block-highlighting' ),
					'type'    => 'select',
					'default' => $defaults['color-scheme'],
					'options' => self::$color_schemes,
				),
				array(
					'id'      => 'dark-color-scheme',
					'name'    => __( 'Dark Mode Color Scheme', 'webberzone-code-block-highlighting' ),
					'desc'    => __( 'Optional. When set, the Color Scheme above is used in light mode and this one in dark mode. Individual blocks can still override both.', 'webberzone-code-block-highlighting' ),
					'type'    => 'select',
					'default' => $defaults['dark-color-scheme'],
					'options' => array( '' => __( 'None (use the same color scheme)', 'webberzone-code-block-highlighting' ) ) + self::$color_schemes,
				),
				array(
					'id'      => 'dark-mode-method',
					'name'    => __( 'Dark Mode Detection', 'webberzone-code-block-highlighting' ),
					'desc'    => __( 'How dark mode is detected when a Dark Mode Color Scheme is set.', 'webberzone-code-block-highlighting' ),
					'type'    => 'radio',
					'default' => $defaults['dark-mode-method'],
					'options' => array(
						'media'    => __( 'Visitor\'s device or browser setting (prefers-color-scheme)', 'webberzone-code-block-highlighting' ),
						'selector' => __( 'Your site\'s dark mode switch (CSS selector below)', 'webberzone-code-block-highlighting' ),
					),
				),
				array(
					'id'      => 'dark-mode-selector',
					'name'    => __( 'Dark Mode Selector', 'webberzone-code-block-highlighting' ),
					'desc'    => __( 'CSS selector that is present on a parent element, usually the html or body element, while your site is in dark mode, e.g. [data-theme="dark"] or .dark. Used only when Dark Mode Detection is set to your site\'s dark mode switch.', 'webberzone-code-block-highlighting' ),
					'type'    => 'text',
					'default' => $defaults['dark-mode-selector'],
				),
				array(
					'id'      => 'copy-to-clipboard',
					'name'    => __( 'Copy to Clipboard', 'webberzone-code-block-highlighting' ),
					'desc'    => __( 'Show a "Copy" button on code blocks, allowing visitors to copy the code with one click.', 'webberzone-code-block-highlighting' ),
					'type'    => 'checkbox',
					'default' => $defaults['copy-to-clipboard'],
				),
				array(
					'id'      => 'download-button',
					'name'    => __( 'Download Snippet', 'webberzone-code-block-highlighting' ),
					'desc'    => __( 'Show a "Download" button on code blocks, allowing visitors to save the code as a file. Individual blocks can override this.', 'webberzone-code-block-highlighting' ),
					'type'    => 'checkbox',
					'default' => $defaults['download-button'],
				),
				array(
					'id'      => 'show-language-label',
					'name'    => __( 'Show Language Label', 'webberzone-code-block-highlighting' ),
					'desc'    => __( 'Display the programming language name in the toolbar above each code block.', 'webberzone-code-block-highlighting' ),
					'type'    => 'checkbox',
					'default' => $defaults['show-language-label'],
				),
				array(
					'id'      => 'show-file-name',
					'name'    => __( 'Show File Name', 'webberzone-code-block-highlighting' ),
					'desc'    => __( 'Display the file name or title above each code block, when one is set.', 'webberzone-code-block-highlighting' ),
					'type'    => 'checkbox',
					'default' => $defaults['show-file-name'],
				),
				array(
					'id'      => 'file-name-style',
					'name'    => __( 'File Name Style', 'webberzone-code-block-highlighting' ),
					'desc'    => __( 'How the file name is displayed. Tab renders a GitHub-style header tab above the code block, colored to match the active theme. Toolbar renders it as a label in the toolbar overlay.', 'webberzone-code-block-highlighting' ),
					'type'    => 'radio',
					'default' => $defaults['file-name-style'],
					'options' => array(
						'tab'     => __( 'Tab above the code block', 'webberzone-code-block-highlighting' ),
						'toolbar' => __( 'Toolbar label', 'webberzone-code-block-highlighting' ),
					),
				),
				array(
					'id'               => 'default-lang',
					'name'             => __( 'Default Language', 'webberzone-code-block-highlighting' ),
					'desc'             => __( 'Automatically set this language when a code block is inserted. Leave blank to disable.', 'webberzone-code-block-highlighting' ),
					'type'             => 'select',
					'default'          => $defaults['default-lang'],
					'options'          => array( '' => __( 'None (choose a language per block)', 'webberzone-code-block-highlighting' ) ) + \WebberZone\Code_Block_Highlighting\Frontend\Blocks::get_languages(),
					'field_class'      => 'ts_autocomplete',
					'field_attributes' => self::get_language_field_attributes(),
				),
				array(
					'id'      => 'font-size',
					'name'    => __( 'Font Size (px)', 'webberzone-code-block-highlighting' ),
					'desc'    => __( 'Font size for code blocks in pixels. Set to 0 to use the active theme default.', 'webberzone-code-block-highlighting' ),
					'type'    => 'number',
					'default' => $defaults['font-size'],
				),
			),
		);
	}

	/**
	 * Get default settings values derived from registered settings.
	 *
	 * @since 1.1.0
	 *
	 * @return array Default settings.
	 */
	public static function settings_defaults(): array {
		$defaults      = array();
		$default_types = array( 'color', 'css', 'csv', 'file', 'html', 'multicheck', 'number', 'numbercsv', 'password', 'postids', 'posttypes', 'radio', 'radiodesc', 'repeater', 'select', 'sensitive', 'taxonomies', 'text', 'textarea', 'thumbsizes', 'url', 'wysiwyg' );

		foreach ( self::get_registered_settings() as $section_settings ) {
			foreach ( $section_settings as $setting ) {
				if ( ! isset( $setting['id'] ) ) {
					continue;
				}
				$type  = $setting['type'] ?? '';
				$value = '';
				if ( 'checkbox' === $type ) {
					$value = isset( $setting['default'] ) ? (int) (bool) $setting['default'] : 0;
				} elseif ( isset( $setting['default'] ) && in_array( $type, $default_types, true ) ) {
					$value = $setting['default'];
				}
				$defaults[ $setting['id'] ] = $value;
			}
		}

		return apply_filters( self::$prefix . '_settings_defaults', $defaults ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
	}

	/**
	 * Get field attributes for the Tom Select language picker.
	 *
	 * @since 1.1.0
	 *
	 * @return array
	 */
	public static function get_language_field_attributes(): array {
		return array(
			'data-wp-prefix'   => strtoupper( self::$prefix ),
			'data-wp-endpoint' => 'prism_languages',
			'data-ts-config'   => wp_json_encode(
				array(
					'maxItems' => 1,
					'load'     => null,
					'plugins'  => array( 'dropdown_input', 'clear_button' ),
					'render'   => (object) array(),
				)
			),
		);
	}

	/**
	 * Inject the local Prism language list for settings and wizard autocomplete.
	 *
	 * @since 1.1.0
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_language_data( string $hook ): void {
		if ( ( ! isset( $this->settings_api ) || $hook !== $this->settings_api->settings_page ) && false === strpos( $hook, 'wzcbh_wizard' ) ) {
			return;
		}

		$languages = \WebberZone\Code_Block_Highlighting\Frontend\Blocks::get_languages();
		$options   = array();

		foreach ( $languages as $slug => $label ) {
			$options[] = array(
				'id'   => $slug,
				'name' => $label,
			);
		}

		wp_add_inline_script(
			'wz-' . self::$prefix . '-tom-select-init',
			'window.WZCBHTomSelectSettings = window.WZCBHTomSelectSettings || {}; window.WZCBHTomSelectSettings.prism_languages = ' . wp_json_encode( $options ) . ';',
			'before'
		);
	}

	/**
	 * Get the active color scheme slug, validated against the registered themes.
	 *
	 * The saved option is interpolated into a filesystem path and an asset URL,
	 * so every consumer resolves it through here. An unrecognised value falls
	 * back to the default rather than reaching the filesystem.
	 *
	 * @since 1.2.2
	 *
	 * @return string A slug that is always a key of self::$color_schemes.
	 */
	public static function get_color_scheme_slug(): string {
		$option = (string) wzcbh_get_option( 'color-scheme', 'prism-onedark' );

		return array_key_exists( $option, self::$color_schemes ) ? $option : 'prism-onedark';
	}

	/**
	 * Get the dark mode color scheme slug.
	 *
	 * @since 1.4.0
	 *
	 * @return string A key of self::$color_schemes, or an empty string when dark mode has no scheme of its own.
	 */
	public static function get_dark_color_scheme_slug(): string {
		$slug = (string) wzcbh_get_option( 'dark-color-scheme', '' );

		if ( ! array_key_exists( $slug, self::$color_schemes ) || self::get_color_scheme_slug() === $slug ) {
			return '';
		}

		return $slug;
	}

	/**
	 * Get the CSS selector that marks the site as being in dark mode.
	 *
	 * @since 1.4.0
	 *
	 * @return string The selector, or an empty string when dark mode follows `prefers-color-scheme`.
	 */
	public static function get_dark_mode_selector(): string {
		if ( 'selector' !== wzcbh_get_option( 'dark-mode-method', 'media' ) ) {
			return '';
		}

		$selector = (string) wzcbh_get_option( 'dark-mode-selector', '[data-theme="dark"]' );

		/**
		 * Filter the CSS selector that marks the site as being in dark mode.
		 *
		 * Used when Dark Mode Detection is set to the site's dark mode switch.
		 *
		 * @since 1.4.0
		 *
		 * @param string $selector CSS selector, e.g. `[data-theme="dark"]`.
		 */
		$selector = (string) apply_filters( 'wzcbh_dark_mode_selector', $selector ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		$selector = trim( (string) preg_replace( '/[<{};@\\\\\r\n]/', '', $selector ), " \t\n\r\0\x0B" );

		// Removing the delimiters would let the leftovers form a new one, so a selector that has any is rejected.
		if ( false !== strpos( $selector, '/*' ) || false !== strpos( $selector, '*/' ) ) {
			return '';
		}

		return self::is_balanced_selector( $selector ) ? $selector : '';
	}

	/**
	 * Whether every bracket and quote in a selector is closed, so it cannot end the `:is()` it is placed in.
	 *
	 * @since 1.4.0
	 *
	 * @param  string $selector CSS selector.
	 * @return bool
	 */
	private static function is_balanced_selector( string $selector ): bool {
		$closers = array();
		$quote   = '';

		foreach ( str_split( $selector ) as $char ) {
			if ( '' !== $quote ) {
				$quote = $char === $quote ? '' : $quote;
			} elseif ( '"' === $char || "'" === $char ) {
				$quote = $char;
			} elseif ( '(' === $char ) {
				$closers[] = ')';
			} elseif ( '[' === $char ) {
				$closers[] = ']';
			} elseif ( ')' === $char || ']' === $char ) {
				if ( array_pop( $closers ) !== $char ) {
					return false;
				}
			}
		}

		return '' === $quote && ! $closers;
	}

	/**
	 * Get the CSS that scopes rules to dark mode: the selector, or `:root` inside a media query.
	 *
	 * @since 1.4.0
	 *
	 * @return string
	 */
	public static function get_dark_mode_scope(): string {
		$selector = self::get_dark_mode_selector();

		// :where() adds no specificity, so an ID in the selector cannot outrank a per-block scheme; the :not() restores a class's weight.
		return '' === $selector ? ':root' : ':where(' . $selector . '):not(.wzcbh-dark-scope)';
	}

	/**
	 * Wrap CSS in the `prefers-color-scheme: dark` media query, unless dark mode uses a selector.
	 *
	 * @since 1.4.0
	 *
	 * @param  string $css Rules scoped with get_dark_mode_scope().
	 * @return string
	 */
	public static function wrap_dark_mode_css( string $css ): string {
		return '' === self::get_dark_mode_selector() ? '@media (prefers-color-scheme: dark){' . $css . '}' : $css;
	}

	/**
	 * Validate a per-block color scheme slug.
	 *
	 * @since 1.3.0
	 *
	 * @param  string $slug Slug from the block's `colorScheme` attribute.
	 * @return string The slug when registered, otherwise an empty string (inherit the global scheme).
	 */
	public static function sanitize_block_color_scheme( string $slug ): string {
		return array_key_exists( $slug, self::$color_schemes ) ? $slug : '';
	}

	/**
	 * Get the URL (or filesystem path) to the active color scheme CSS file.
	 *
	 * Returns the plain unminified LTR path; enqueuing with SCRIPT_DEBUG and RTL
	 * awareness is handled by Styles_Handler.
	 *
	 * @since 1.0.0
	 *
	 * @param bool $return_path When true, returns the filesystem path instead of the URL.
	 * @return string
	 */
	public static function get_color_scheme_css( bool $return_path = false ): string {
		$option   = self::get_color_scheme_slug();
		$rel_path = "includes/assets/{$option}.css";

		if ( ! file_exists( WZCBH_PLUGIN_DIR . $rel_path ) ) {
			$rel_path = 'includes/assets/prism-onedark.css';
		}

		if ( $return_path ) {
			return WZCBH_PLUGIN_DIR . $rel_path;
		}

		/**
		 * Filter the URL of the syntax highlighting color scheme CSS.
		 *
		 * @since 1.0.0
		 *
		 * @param string $url Absolute URL of the CSS file to enqueue.
		 */
		return apply_filters( 'wzcbh_color_scheme_css_url', WZCBH_PLUGIN_URL . $rel_path ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	}

	/**
	 * Extract the base background and foreground colours from a Prism theme CSS file.
	 *
	 * Strips `@media`/`@supports` blocks first (forced-colors overrides would otherwise win
	 * as last match), then evaluates selector lists per comma-separated part so
	 * `:not(pre)>code[...], pre[...]`-style rules are not rejected wholesale. Transparent
	 * backgrounds are treated as absent.
	 *
	 * Works against both the unminified and minified builds of each theme.
	 *
	 * @since 1.2.0
	 *
	 * @param  string $css_path Absolute filesystem path to the theme CSS file.
	 * @return array{background: string, color: string} Raw CSS values; empty strings when not found.
	 */
	public static function extract_theme_colors( string $css_path ): array {
		$colors = array(
			'background' => '',
			'color'      => '',
		);

		if ( ! file_exists( $css_path ) ) {
			return $colors;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$theme_css = self::strip_at_rule_blocks( (string) file_get_contents( $css_path ) );

		if ( ! preg_match_all( '/([^{}]+)\{([^}]*)\}/', $theme_css, $all_rules, PREG_SET_ORDER ) ) {
			return $colors;
		}

		foreach ( $all_rules as $rule ) {
			if ( ! self::selector_targets_code_block( $rule[1] ) ) {
				continue;
			}

			foreach ( preg_split( '/[\n;]/', $rule[2] ) as $decl ) {
				$decl = trim( (string) $decl, " \t\n\r\0\x0B" );

				if ( preg_match( '/^background(?:-color)?:\s*(.+)$/i', $decl, $bm ) ) {
					$value = self::normalise_css_value( $bm[1] );

					if ( ! in_array( strtolower( $value ), array( 'none', 'transparent', '0 0' ), true ) ) {
						$colors['background'] = $value;
					}
				} elseif ( preg_match( '/^color:\s*(.+)$/i', $decl, $cm ) ) {
					$colors['color'] = self::normalise_css_value( $cm[1] );
				}
			}
		}

		return $colors;
	}

	/**
	 * Trim a CSS declaration value and drop any `!important` flag.
	 *
	 * The values are re-emitted as custom properties, where `!important` would
	 * change how the declaration itself cascades rather than the value.
	 *
	 * @since 1.2.0
	 *
	 * @param  string $value Raw declaration value.
	 * @return string
	 */
	private static function normalise_css_value( string $value ): string {
		return trim( (string) preg_replace( '/\s*!\s*important\s*$/i', '', trim( $value, " \t\n\r\0\x0B" ) ), " \t\n\r\0\x0B" );
	}

	/**
	 * Whether any part of a selector list targets a highlighted code block.
	 *
	 * Each comma-separated part is checked independently so a list mixing
	 * usable and unusable selectors still contributes its declarations.
	 *
	 * @since 1.2.0
	 *
	 * @param  string $selector The full selector text of a CSS rule.
	 * @return bool
	 */
	private static function selector_targets_code_block( string $selector ): bool {
		foreach ( explode( ',', $selector ) as $part ) {
			// Skip pseudo-element (::selection) and :not(pre) selectors.
			if ( preg_match( '/::/', $part ) || preg_match( '/:not\(/i', $part ) ) {
				continue;
			}

			if ( preg_match( '/(?:code|pre)\[class\*=["\']?language-["\']?\]/i', $part ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Remove `@media` / `@supports` blocks (and their contents) from CSS.
	 *
	 * Scans brace by brace so nested blocks are removed as a unit. At-rules
	 * without a block (`@charset`, `@import`) are left alone — they carry no
	 * declarations for the caller to pick up.
	 *
	 * @since 1.2.0
	 *
	 * @param  string $css The CSS source.
	 * @return string
	 */
	private static function strip_at_rule_blocks( string $css ): string {
		$result = '';
		$offset = 0;

		while ( preg_match( '/@(?:media|supports|document)\b/i', $css, $m, PREG_OFFSET_CAPTURE, $offset ) ) {
			$start = (int) $m[0][1];
			$open  = strpos( $css, '{', $start );

			if ( false === $open ) {
				break;
			}

			$result .= substr( $css, $offset, $start - $offset );

			// Walk to the brace that closes this at-rule block.
			$depth = 0;
			$i     = $open;
			$len   = strlen( $css );

			for ( ; $i < $len; $i++ ) {
				if ( '{' === $css[ $i ] ) {
					++$depth;
				} elseif ( '}' === $css[ $i ] ) {
					--$depth;
					if ( 0 === $depth ) {
						break;
					}
				}
			}

			$offset = min( $i + 1, $len );
		}

		return $result . substr( $css, $offset );
	}
}
