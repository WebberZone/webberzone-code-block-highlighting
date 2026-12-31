<?php
/**
 * Settings Wizard for Code Block Highlighting.
 *
 * Provides a guided setup experience for new users.
 *
 * @since 1.1.0
 *
 * @package WebberZone\Code_Block_Highlighting\Admin
 */

namespace WebberZone\Code_Block_Highlighting\Admin;

use WebberZone\Code_Block_Highlighting\Util\Hook_Registry;
use WebberZone\Code_Block_Highlighting\Admin\Settings\Settings_Wizard_API;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Settings Wizard class for Code Block Highlighting.
 *
 * @since 1.1.0
 */
class Settings_Wizard extends Settings_Wizard_API {

	/**
	 * Main constructor class.
	 *
	 * @since 1.1.0
	 */
	public function __construct() {
		$settings_key = 'wzcbh_settings';
		$prefix       = 'wzcbh';

		$args = array(
			'steps'               => $this->get_wizard_steps(),
			'translation_strings' => $this->get_translation_strings(),
			'page_slug'           => 'wzcbh_wizard',
			'menu_args'           => array(
				'parent'     => 'wzcbh_settings',
				'capability' => 'manage_options',
			),
		);

		parent::__construct( $settings_key, $prefix, $args );

		$this->additional_hooks();
	}

	/**
	 * Additional hooks specific to Code Block Highlighting.
	 *
	 * @since 1.1.0
	 */
	protected function additional_hooks() {
		Hook_Registry::add_action( 'admin_init', array( $this, 'register_wizard_notice' ) );
	}

	/**
	 * Get wizard steps configuration.
	 *
	 * @since 1.1.0
	 *
	 * @return array Wizard steps.
	 */
	public function get_wizard_steps() {
		$registered = array_column( Settings::get_registered_settings()['general'], null, 'id' );

		$steps = array(
			'highlighting_mode' => array(
				'title'       => __( 'Choose Highlighting Mode', 'webberzone-code-block-highlighting' ),
				'description' => __( 'Choose whether syntax highlighting happens in the visitor’s browser or on your server. This applies to existing code blocks as well as new ones.', 'webberzone-code-block-highlighting' ),
				'settings'    => array( 'highlighting-mode' => $registered['highlighting-mode'] ),
			),
			'color_scheme'      => array(
				'title'       => __( 'Choose a Color Scheme', 'webberzone-code-block-highlighting' ),
				'description' => __( 'Choose the default syntax highlighting theme used in both rendering modes. An individual code block can override the site’s color scheme.', 'webberzone-code-block-highlighting' ),
				'settings'    => array( 'color-scheme' => $registered['color-scheme'] ),
			),
			'default_lang'      => array(
				'title'       => __( 'Choose an Optional Default Language', 'webberzone-code-block-highlighting' ),
				'description' => __( 'Choose the language to assign to newly inserted code blocks, or leave it blank to select a language in each block. This does not change the languages of existing blocks.', 'webberzone-code-block-highlighting' ),
				'settings'    => array( 'default-lang' => $registered['default-lang'] ),
			),
		);

		/**
		 * Filter wizard steps.
		 *
		 * @param array $steps Wizard steps.
		 */
		return apply_filters( 'wzcbh_wizard_steps', $steps ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	}

	/**
	 * Guard single-choice settings against non-scalar form submissions.
	 *
	 * @since 1.5.0
	 * @param mixed $value Submitted value.
	 * @param array $setting_config Registered field configuration.
	 * @return mixed Sanitized value.
	 */
	protected function sanitize_setting_value( $value, $setting_config ) {
		if ( in_array( $setting_config['type'] ?? '', array( 'select', 'radio' ), true ) && ! is_scalar( $value ) ) {
			$value = '';
		}

		return parent::sanitize_setting_value( $value, $setting_config );
	}

	/**
	 * Get translation strings for the wizard.
	 *
	 * @since 1.1.0
	 *
	 * @return array Translation strings.
	 */
	public function get_translation_strings() {
		return array(
			'page_title'           => __( 'Code Block Highlighting Setup Wizard', 'webberzone-code-block-highlighting' ),
			'menu_title'           => __( 'Setup Wizard', 'webberzone-code-block-highlighting' ),
			'wizard_title'         => __( 'Code Block Highlighting Setup Wizard', 'webberzone-code-block-highlighting' ),
			'next_step'            => __( 'Next Step', 'webberzone-code-block-highlighting' ),
			'previous_step'        => __( 'Previous Step', 'webberzone-code-block-highlighting' ),
			'finish_setup'         => __( 'Finish Setup', 'webberzone-code-block-highlighting' ),
			'skip_wizard'          => __( 'Skip Wizard', 'webberzone-code-block-highlighting' ),
			'steps_nav_aria_label' => __( 'Setup Wizard Steps', 'webberzone-code-block-highlighting' ),
			/* translators: %1$d: Current step number, %2$d: Total number of steps */
			'step_of'              => __( 'Step %1$d of %2$d', 'webberzone-code-block-highlighting' ),
			'wizard_complete'      => __( 'Setup Complete!', 'webberzone-code-block-highlighting' ),
			'setup_complete'       => __( 'Your Code Block Highlighting plugin has been configured successfully!', 'webberzone-code-block-highlighting' ),
			'go_to_settings'       => __( 'Go to Settings', 'webberzone-code-block-highlighting' ),
		);
	}

	/**
	 * Register the wizard notice with the Admin_Notices_API.
	 *
	 * @since 1.1.0
	 */
	public function register_wizard_notice() {
		$wzcbh = \WebberZone\Code_Block_Highlighting\Main::get_instance();
		if ( ! isset( $wzcbh->admin->admin_notices_api ) ) {
			return;
		}

		$wzcbh->admin->admin_notices_api->register_notice(
			array(
				'id'          => 'wzcbh_wizard_notice',
				'message'     => sprintf(
					'<p>%s</p><p><a href="%s" class="button button-primary">%s</a></p>',
					esc_html__( 'Welcome to Code Block Highlighting! Would you like to run the setup wizard to configure the plugin?', 'webberzone-code-block-highlighting' ),
					esc_url( admin_url( 'admin.php?page=wzcbh_wizard&step=1' ) ),
					esc_html__( 'Run Setup Wizard', 'webberzone-code-block-highlighting' )
				),
				'type'        => 'info',
				'dismissible' => true,
				'capability'  => 'manage_options',
				'conditions'  => array(
					function () {
						$page = sanitize_key( (string) filter_input( INPUT_GET, 'page', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) );

						return $this->should_show_wizard() &&
							! get_option( 'wzcbh_wizard_notice_dismissed', false ) &&
							'wzcbh_wizard' !== $page;
					},
				),
			)
		);
	}

	/**
	 * Get the URL to redirect to after wizard completion.
	 *
	 * @since 1.1.0
	 *
	 * @return string Redirect URL.
	 */
	protected function get_completion_redirect_url() {
		return Settings::get_settings_page_url();
	}

	/**
	 * Get the version for cache busting.
	 *
	 * @since 1.1.0
	 *
	 * @return string Version number.
	 */
	protected function get_version() {
		return WZCBH_VERSION;
	}
}
