<?php
/**
 * @package inc2734/wp-customizer-framework
 * @author inc2734
 * @license GPL-2.0+
 */

namespace Inc2734\WP_Customizer_Framework\App\Manager;

use Inc2734\WP_Customizer_Framework\App\Setting;

class Setting_Manager {

	/**
	 * @var Setting[]
	 */
	private static $settings = array();

	/**
	 * @param string $id Setting ID.
	 * @return Setting|null
	 */
	public static function get( $id ) {
		return self::$settings[ $id ] ?? null;
	}

	/**
	 * @param string $id   Setting ID.
	 * @param array  $args Setting arguments.
	 * @return Setting
	 */
	public static function add( $id, array $args = array() ) {
		if ( ! isset( self::$settings[ $id ] ) ) {
			self::$settings[ $id ] = new Setting( $id, $args );
		} elseif ( $args ) {
			self::$settings[ $id ]->set_args( $args );
		}
		return self::$settings[ $id ];
	}
}
