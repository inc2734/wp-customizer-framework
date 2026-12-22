<?php
/**
 * @package inc2734/wp-customizer-framework
 * @author inc2734
 * @license GPL-2.0+
 */

namespace Inc2734\WP_Customizer_Framework\App;

class Setting {

	/**
	 * @see WP_Customize_Setting
	 */
	const DEFAULTS = array(
		'type'                 => 'theme_mod',
		'capability'           => 'edit_theme_options',
		'theme_supports'       => '',
		'default'              => '',
		'transport'            => 'refresh',
		'validate_callback'    => '',
		'sanitize_callback'    => '',
		'sanitize_js_callback' => '',
		'dirty'                => false,
	);

	/**
	 * @var string
	 */
	private $id;

	/**
	 * Explicit setting arguments survive control replacement.
	 *
	 * @var array
	 */
	private $setting_args = array();

	/**
	 * Effective arguments, including overrides from the current control.
	 *
	 * @var array
	 */
	private $args = array();

	/**
	 * @var callable|string
	 */
	private $type_sanitizer = '';

	/**
	 * @var string|null
	 */
	private $default_filter;

	/**
	 * @param string $id   Setting ID.
	 * @param array  $args Setting arguments.
	 */
	public function __construct( $id, array $args = array() ) {
		$this->id = $id;
		$this->set_args( $args );
	}

	/**
	 * @return string
	 */
	public function get_id() {
		return $this->id;
	}

	/**
	 * @return array
	 */
	public function get_args() {
		return array_replace( self::DEFAULTS, $this->args );
	}

	/**
	 * @param string $key Argument name.
	 * @return mixed
	 */
	public function get_arg( $key ) {
		if ( array_key_exists( $key, $this->args ) ) {
			return $this->args[ $key ];
		}
		return self::DEFAULTS[ $key ] ?? false;
	}

	/**
	 * @param string $key   Argument name.
	 * @param mixed  $value Argument value.
	 */
	public function set_arg( $key, $value ) {
		if ( 'sanitize_callback' === $key && empty( $value ) ) {
			unset( $this->setting_args[ $key ] );
		} else {
			$this->setting_args[ $key ] = $value;
		}
		$this->set_control_arg( $key, $value );
	}

	/**
	 * @param array $args Setting arguments.
	 */
	public function set_args( array $args ) {
		foreach ( array_intersect_key( $args, self::DEFAULTS ) as $key => $value ) {
			$this->set_arg( $key, $value );
		}
	}

	/**
	 * Override an argument for the lifetime of the current control.
	 *
	 * @internal
	 * @param string $key   Argument name.
	 * @param mixed  $value Argument value.
	 */
	public function set_control_arg( $key, $value ) {
		$this->args[ $key ] = 'sanitize_callback' === $key && empty( $value ) ? $this->type_sanitizer : $value;
		if ( 'type' === $key || 'default' === $key ) {
			$this->sync_default_filter();
		}
	}

	/**
	 * Replace the previous control's arguments, including its sanitizer.
	 *
	 * @internal
	 * @param array           $args           Setting arguments from the control.
	 * @param callable|string $type_sanitizer Default sanitizer for this control type.
	 */
	public function set_control_args( array $args, $type_sanitizer ) {
		$this->type_sanitizer = $type_sanitizer;
		$this->args           = $this->setting_args + $args;
		if ( empty( $this->args['sanitize_callback'] ) ) {
			$this->args['sanitize_callback'] = $type_sanitizer;
		}
		$this->sync_default_filter();
	}

	/**
	 * Only explicit, non-null defaults should affect front-end reads.
	 */
	private function sync_default_filter() {
		$filter = null;
		if ( isset( $this->args['default'] ) ) {
			$type = $this->get_arg( 'type' );
			if ( 'theme_mod' === $type ) {
				$filter = 'theme_mod_' . $this->id;
			} elseif ( 'option' === $type ) {
				$filter = 'default_option_' . $this->id;
			}
		}
		if ( $this->default_filter === $filter ) {
			return;
		}

		if ( $this->default_filter ) {
			remove_filter( $this->default_filter, array( $this, '_set_default_value' ) );
		}
		$this->default_filter = $filter;
		if ( $filter ) {
			add_filter( $filter, array( $this, '_set_default_value' ) );
		}
	}

	/**
	 * @param mixed $value Filtered value.
	 * @return mixed
	 */
	public function _set_default_value( $value ) {
		if ( $this->default_filter && ( null === $value || false === $value ) ) {
			return $this->get_arg( 'default' );
		}
		return $value;
	}
}
