<?php
use Inc2734\WP_Customizer_Framework\Bootstrap;
use Inc2734\WP_Customizer_Framework\Framework;

/**
 * Each request has its own registry and UI lifecycle.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class Setting_UI_Test extends WP_UnitTestCase {

	public function test_defaults_do_not_require_controls() {
		$setting = Framework::setting( 'ui-accent', array( 'default' => '#abc' ) );
		Framework::setting( 'ui-flag', array( 'type' => 'option', 'default' => true ) );
		Framework::register_ui( static function () {
			Framework::control( 'color', 'ui-accent', array() );
			Framework::control( 'checkbox', 'ui-flag', array() );
		} );

		$this->assertSame( 'ui-accent', $setting->get_id() );
		$this->assertSame( $setting, Framework::get_setting( 'ui-accent' ) );
		$this->assertNull( Framework::get_control( 'ui-accent' ) );
		$this->assertSame( '#abc', get_theme_mod( 'ui-accent' ) );
		$this->assertTrue( get_option( 'ui-flag' ) );
		set_theme_mod( 'ui-accent', '#def' );
		update_option( 'ui-flag', '0' );

		Framework::load_ui();
		$this->assertSame( '#def', get_theme_mod( 'ui-accent' ) );
		$this->assertSame( '0', get_option( 'ui-flag' ) );
		$this->assertSame( 'option', Framework::get_control( 'ui-flag' )->get_setting_arg( 'type' ) );
		$control = Framework::get_control( 'ui-accent' );
		$this->assertSame( $setting->get_args(), $control->get_setting_args() );
		$this->assertNull( $control->get_setting_arg( 'sanitize_callback' )( 'invalid' ) );
		$this->assertFalse( is_customize_preview() );
		$this->assertSame( 0, did_action( 'customize_register' ) );
	}

	public function test_setting_arguments_win_and_default_filter_is_shared() {
		$setting = Framework::setting( 'ui-shared', array(
			'type' => 'option',
			'default' => 'original',
			'sanitize_callback' => 'sanitize_text_field',
		) );
		$this->assertSame( $setting, Framework::setting( 'ui-shared', array( 'transport' => 'postMessage' ) ) );
		$control = Framework::control( 'color', 'ui-shared', array(
			'default' => 'other',
			'type' => 'theme_mod',
			'sanitize_callback' => 'sanitize_key',
			'ui_args_callback' => static function () {
				return array( 'label' => 'Deferred', 'default' => 'ignored', 'width' => 30 );
			},
		) );
		$control->set_args( array( 'label' => 'Explicit', 'priority' => 9 ) );
		$this->assertSame( 'Explicit', $control->get_arg( 'label' ) );
		$this->assertSame( 9, $control->get_arg( 'priority' ) );
		$this->assertSame( 30, $control->get_extend_arg( 'width' ) );
		$this->assertSame( 'sanitize_text_field', $control->get_setting_arg( 'sanitize_callback' ) );
		$this->assertSame( 'original', get_option( 'ui-shared' ) );
		$this->assertFalse( get_theme_mod( 'ui-shared' ) );
		$this->assertCount( 1, $GLOBALS['wp_filter']['default_option_ui-shared']->callbacks[10] );
		$control->set_setting_arg( 'default', 'changed' );
		$this->assertSame( 'changed', $setting->get_arg( 'default' ) );
		$this->assertSame( 'changed', get_option( 'ui-shared' ) );
		$setting->set_arg( 'type', 'theme_mod' );
		$this->assertFalse( get_option( 'ui-shared' ) );
		$this->assertSame( 'changed', get_theme_mod( 'ui-shared' ) );
	}

	public function test_legacy_control_replacement_updates_sanitizer_and_default() {
		Framework::control( 'color', 'ui-replaced', array( 'default' => '#123' ) );
		$setting = Framework::get_setting( 'ui-replaced' );
		Framework::control( 'multiple-checkbox', 'ui-replaced', array(
			'choices' => array( 'one' => 'One' ),
			'default' => 'one',
		) );
		$this->assertSame( 'one', get_theme_mod( 'ui-replaced' ) );
		$this->assertSame( 'one', $setting->get_arg( 'sanitize_callback' )( 'two,one' ) );
		$this->assertSame( $setting, Framework::setting( 'ui-replaced', array( 'default' => 'two' ) ) );
		$this->assertSame( 'two', get_theme_mod( 'ui-replaced' ) );
	}

	public function test_replacing_a_control_discards_its_setting_overrides() {
		$control = Framework::control( 'text', 'ui-overrides', array() );
		$setting = Framework::get_setting( 'ui-overrides' );
		$control->set_setting_arg( 'type', 'option' );
		$control->set_setting_arg( 'default', 'old' );
		$control->set_setting_arg( 'sanitize_callback', 'sanitize_text_field' );
		$this->assertSame( 'old', get_option( 'ui-overrides' ) );
		$this->assertSame( 'sanitize_text_field', $setting->get_arg( 'sanitize_callback' ) );

		$replacement = Framework::control( 'color', 'ui-overrides', array(
			'type' => 'theme_mod',
			'default' => '#abc',
		) );
		$this->assertSame( $setting, Framework::get_setting( 'ui-overrides' ) );
		$this->assertSame( 'theme_mod', $setting->get_arg( 'type' ) );
		$this->assertFalse( get_option( 'ui-overrides' ) );
		$this->assertSame( '#abc', get_theme_mod( 'ui-overrides' ) );
		$this->assertNull( $replacement->get_setting_arg( 'sanitize_callback' )( 'invalid' ) );
	}

	public function test_replacing_a_control_restores_explicit_setting_arguments() {
		$setting = Framework::setting( 'ui-explicit', array( 'default' => 'original' ) );
		$setting->set_arg( 'sanitize_callback', 'sanitize_key' );
		$control = Framework::control( 'text', 'ui-explicit', array() );
		$control->set_setting_arg( 'default', 'temporary' );
		$control->set_setting_arg( 'sanitize_callback', 'sanitize_text_field' );
		$this->assertSame( 'temporary', get_theme_mod( 'ui-explicit' ) );
		$this->assertSame( 'sanitize_text_field', $setting->get_arg( 'sanitize_callback' ) );

		$replacement = Framework::control( 'color', 'ui-explicit', array( 'default' => '#fff' ) );
		$this->assertSame( 'original', get_theme_mod( 'ui-explicit' ) );
		$this->assertSame( 'sanitize_key', $replacement->get_setting_arg( 'sanitize_callback' ) );
		$replacement->set_setting_arg( 'sanitize_callback', '' );
		$this->assertNull( $setting->get_arg( 'sanitize_callback' )( 'invalid' ) );
		Framework::control( 'text', 'ui-explicit', array() );
		$this->assertSame( 'sanitize_key', $setting->get_arg( 'sanitize_callback' ) );
	}

	public function test_empty_sanitizer_restores_the_control_type_sanitizer() {
		$setting = Framework::setting( 'ui-sanitizer', array( 'sanitize_callback' => 'sanitize_key' ) );
		$control = Framework::control( 'color', 'ui-sanitizer', array() );
		$setting->set_args( array( 'transport' => 'postMessage' ) );
		$this->assertSame( 'sanitize_key', $control->get_setting_arg( 'sanitize_callback' ) );

		$setting->set_args( array( 'sanitize_callback' => '' ) );
		$this->assertNull( $control->get_setting_arg( 'sanitize_callback' )( 'invalid' ) );
		$setting->set_arg( 'sanitize_callback', 'sanitize_key' );
		$setting->set_arg( 'sanitize_callback', null );
		$this->assertNull( $setting->get_args()['sanitize_callback']( 'invalid' ) );
		$control->set_setting_arg( 'sanitize_callback', 'sanitize_key' );
		$control->set_setting_arg( 'sanitize_callback', '' );
		$this->assertNull( $control->get_setting_args()['sanitize_callback']( 'invalid' ) );
		$this->assertSame( '#abc', $setting->get_arg( 'sanitize_callback' )( '#abc' ) );
		Framework::control( 'checkbox', 'ui-sanitizer', array() );
		$this->assertSame( 1, $setting->get_arg( 'sanitize_callback' )( true ) );
	}

	public function test_implicit_defaults_and_empty_sanitizer() {
		$setting = Framework::setting( 'ui-no-default', array( 'sanitize_callback' => '' ) );
		$this->assertFalse( get_theme_mod( 'ui-no-default' ) );
		Framework::control( 'color', 'ui-no-default', array() );
		$this->assertFalse( get_theme_mod( 'ui-no-default' ) );
		$this->assertNull( $setting->get_arg( 'sanitize_callback' )( 'invalid' ) );
		$setting->set_arg( 'default', '' );
		$this->assertSame( '', get_theme_mod( 'ui-no-default' ) );
		$setting->set_arg( 'default', null );
		$this->assertFalse( get_theme_mod( 'ui-no-default' ) );
	}

	public function test_load_ui_is_ordered_reentrant_and_runs_once() {
		$events = array();
		add_action( 'inc2734_wp_customizer_framework_ui_loaded', static function () use ( &$events ) {
			$events[] = 'loaded';
		} );
		Framework::register_ui( static function () use ( &$events ) {
			$events[] = 'first';
			Framework::load_ui();
			Framework::register_ui( static function () use ( &$events ) {
				$events[] = 'nested';
			} );
		} );
		Framework::register_ui( static function () use ( &$events ) {
			$events[] = 'second';
		} );
		$this->assertSame( array(), $events );
		Framework::load_ui();
		Framework::load_ui();
		Framework::register_ui( static function () use ( &$events ) {
			$events[] = 'late';
		} );
		$this->assertSame( array( 'first', 'second', 'nested', 'loaded', 'late' ), $events );
	}

	public function test_bootstrap_loads_pending_ui_before_registering_controls() {
		require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
		$manager = new WP_Customize_Manager();
		Framework::setting( 'ui-only-default', array( 'default' => 'unused' ) );
		Framework::setting( 'ui-example', array( 'default' => '#123' ) );
		Framework::register_ui( static function () {
			$section = Framework::section( 'ui-section', array( 'title' => 'Example' ) );
			Framework::control( 'color', 'ui-example', array() )->join( $section );
		} );
		add_action( 'inc2734_wp_customizer_framework_ui_loaded', static function () {
			Framework::get_control( 'ui-example' )->set_arg( 'label', 'Updated' );
		} );
		( new Bootstrap() )->_customize_register( $manager );
		$this->assertSame( 'Updated', $manager->get_control( 'ui-example' )->label );
		$this->assertSame( '#123', $manager->get_setting( 'ui-example' )->default );
		$this->assertNull( $manager->get_setting( 'ui-only-default' ) );
	}

	public function test_failed_registration_does_not_repeat_completed_callbacks() {
		$calls = 0;
		Framework::register_ui( static function () use ( &$calls ) {
			++$calls;
		} );
		$retry = false;
		Framework::register_ui( static function () use ( &$retry ) {
			if ( ! $retry ) {
				$retry = true;
				throw new RuntimeException( 'Registration failed' );
			}
		} );
		try {
			Framework::load_ui();
			$this->fail( 'Expected a registration failure.' );
		} catch ( RuntimeException $e ) {
			$this->assertSame( 'Registration failed', $e->getMessage() );
		}
		$this->assertSame( 0, did_action( 'inc2734_wp_customizer_framework_ui_loaded' ) );
		Framework::load_ui();
		$this->assertSame( 1, $calls );
		$this->assertSame( 1, did_action( 'inc2734_wp_customizer_framework_ui_loaded' ) );
	}

	public function test_preview_registers_immediately() {
		require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
		$GLOBALS['wp_customize'] = new WP_Customize_Manager();
		$GLOBALS['wp_customize']->start_previewing_theme();
		$calls = 0;
		Framework::register_ui( static function () use ( &$calls ) {
			++$calls;
		} );
		$this->assertSame( 1, $calls );
		Framework::load_ui();
		$this->assertSame( 1, $calls );
	}
}
