<?php
use Inc2734\WP_Customizer_Framework\Framework;
use Inc2734\WP_Customizer_Framework\App\Control\Color;
use Inc2734\WP_Customizer_Framework\App\Control\Multiple_Checkbox;

class Lazy_UI_Args_Test extends WP_UnitTestCase {

	public function test_defaults_and_settings_do_not_build_ui() {
		$calls = 0;
		$control = Framework::control( 'color', 'lazy-color', array(
			'default' => '#123456',
			'ui_args_callback' => function () use ( &$calls ) {
				++$calls;
				return array( 'label' => 'Lazy color', 'width' => 320 );
			},
		) );
		$this->assertSame( $control, Framework::get_control( 'lazy-color' ) );
		$this->assertInstanceOf( Color::class, $control );
		$this->assertSame( '#123456', get_theme_mod( 'lazy-color' ) );
		$this->assertSame( '#123456', $control->get_setting_args()['default'] );
		set_theme_mod( 'lazy-color', '#654321' );
		$this->assertSame( '#654321', get_theme_mod( 'lazy-color' ) );
		$this->assertSame( 0, $calls );
		$this->assertSame( 'Lazy color', $control->get_arg( 'label' ) );
		$this->assertSame( 320, $control->get_extend_arg( 'width' ) );
		$this->assertSame( array( 'label' => 'Lazy color' ), $control->get_args() );
		$this->assertSame( array( 'width' => 320 ), $control->get_extend_args() );
		$this->assertSame( 1, $calls );
	}

	public function test_option_defaults_do_not_build_ui() {
		$control = Framework::control( 'text', 'lazy-option', array(
			'type' => 'option',
			'default' => 'initial',
			'ui_args_callback' => function () {
				$this->fail( 'Reading an option must not build UI arguments.' );
			},
		) );
		$this->assertSame( 'initial', get_option( 'lazy-option' ) );
		$this->assertSame( 'option', $control->get_setting_arg( 'type' ) );
	}

	public function test_explicit_arguments_and_setters_take_precedence() {
		$control = Framework::control( 'text', 'lazy-overrides', array(
			'default' => 'original',
			'label' => 'Explicit',
			'ui_args_callback' => function () {
				return array( 'label' => 'Deferred', 'description' => 'Deferred', 'width' => 320, 'default' => 'Changed', 'type' => 'option' );
			},
		) );
		$control->set_arg( 'description', null );
		$control->set_extend_arg( 'width', 640 );
		$this->assertSame( 640, $control->get_extend_args()['width'] );
		$this->assertSame( 'Explicit', $control->get_arg( 'label' ) );
		$this->assertNull( $control->get_arg( 'description' ) );
		$this->assertSame( 'original', $control->get_setting_arg( 'default' ) );
		$this->assertSame( 'theme_mod', $control->get_setting_arg( 'type' ) );
		$control->set_arg( 'label', 'Later' );
		$control->set_extend_arg( 'width', 800 );
		$this->assertSame( 'Later', $control->get_arg( 'label' ) );
		$this->assertSame( 800, $control->get_extend_arg( 'width' ) );
		$this->assertFalse( $control->get_extend_arg( 'ui_args_callback' ) );
	}

	public function test_multiple_checkbox_sanitizes_deferred_choices() {
		$calls = 0;
		$control = new Multiple_Checkbox( 'lazy-checkboxes', array(
			'ui_args_callback' => function () use ( &$calls ) {
				++$calls;
				return array( 'choices' => array( 'first' => 'First', 'second' => 'Second' ) );
			},
		) );
		$sanitize = $control->get_setting_arg( 'sanitize_callback' );
		$this->assertSame( 0, $calls );
		$this->assertSame( 'first,second', $sanitize( 'first,unknown,second' ) );
		$this->assertSame( 'second', $sanitize( array( 'second', 'unknown' ) ) );
		$this->assertSame( 1, $calls );
	}

	public function test_registration_preserves_deferred_ui_for_control_types() {
		require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
		$manager = new WP_Customize_Manager();
		$section = Framework::section( 'lazy-section', array( 'title' => 'Lazy section' ) );
		$types = array( 'color', 'image', 'cropped-image', 'file', 'content', 'multiple-checkbox', 'select', 'text', 'checkbox', 'radio', 'range', 'textarea' );
		foreach ( $types as $type ) {
			$id = 'lazy-register-' . $type;
			$control = Framework::control( $type, $id, array(
				'default' => '',
				'ui_args_callback' => function () {
					return array( 'label' => 'Deferred label', 'description' => 'Deferred description', 'priority' => 37, 'choices' => array( 'one' => 'One' ), 'input_attrs' => array( 'min' => 5 ), 'width' => 321 );
				},
			) );
			$control->join( $section );
			$manager->add_setting( $id, $control->get_setting_args() );
			$control->register_control( $manager );
			$registered = $manager->get_control( $id );
			$this->assertSame( 'Deferred label', $registered->label, $type );
			$this->assertSame( 'Deferred description', $registered->description, $type );
			$this->assertSame( 37, $registered->priority, $type );
			$this->assertSame( array( 'one' => 'One' ), $registered->choices, $type );
			$this->assertSame( array( 'min' => 5 ), $registered->input_attrs, $type );
			if ( 'cropped-image' === $type ) {
				$this->assertSame( 321, $registered->width );
			}
		}
	}
}
