<?php
/**
 * Bundled line icons (Lucide, ISC licence, see assets/icons/LICENSE-lucide.txt).
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

/**
 * Line icon set and the default icon for each built-in answer.
 */
final class Cuplora_Icons {

	/**
	 * Cached icon set.
	 *
	 * @var array<string, string>|null
	 */
	private static $set = null;

	/**
	 * All bundled icons: name => inner SVG markup.
	 *
	 * @return array<string, string>
	 */
	public static function set() {
		if ( null === self::$set ) {
			$file = CUPLORA_PATH . 'assets/icons/icons.json';
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file shipped with the plugin.
			$data      = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array();
			self::$set = is_array( $data ) ? $data : array();
		}
		return self::$set;
	}

	/**
	 * Whether an icon name exists.
	 *
	 * @param string $name Icon name.
	 * @return bool
	 */
	public static function exists( $name ) {
		return isset( self::set()[ $name ] );
	}

	/**
	 * Complete SVG for an icon, or an empty string.
	 *
	 * @param string $name Icon name.
	 * @return string
	 */
	public static function svg( $name ) {
		$set = self::set();
		if ( ! isset( $set[ $name ] ) ) {
			return '';
		}
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $set[ $name ] . '</svg>';
	}

	/**
	 * Allowed markup for printing bundled icons with wp_kses().
	 *
	 * @return array
	 */
	public static function kses() {
		$shape = array(
			'd'               => true,
			'cx'              => true,
			'cy'              => true,
			'r'               => true,
			'rx'              => true,
			'ry'              => true,
			'x'               => true,
			'y'               => true,
			'x1'              => true,
			'x2'              => true,
			'y1'              => true,
			'y2'              => true,
			'width'           => true,
			'height'          => true,
			'points'          => true,
			'transform'       => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
		);
		return array(
			'svg'      => array(
				'xmlns'           => true,
				'viewbox'         => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
				'aria-hidden'     => true,
				'focusable'       => true,
			),
			'path'     => $shape,
			'circle'   => $shape,
			'rect'     => $shape,
			'line'     => $shape,
			'polyline' => $shape,
			'polygon'  => $shape,
			'ellipse'  => $shape,
		);
	}

	/**
	 * Default line icon for each built-in answer. Filterable with `cuplora_option_line_icons`.
	 *
	 * @return array<string, string> "question:value" or "value" => icon name.
	 */
	public static function default_line_icons() {
		$icons = array(
			'type:coffee'     => 'coffee',
			'type:tea'        => 'leaf',
			'type:any'        => 'sparkles',
			'fruity'          => 'cherry',
			'chocolaty'       => 'cookie',
			'floral'          => 'flower-2',
			'spicy'           => 'flame',
			'earthy'          => 'mountain',
			'sweet'           => 'candy',
			'strength:mild'   => 'cloud-sun',
			'strength:medium' => 'sun-medium',
			'strength:strong' => 'zap',
			'caffeine:none'   => 'moon',
			'caffeine:low'    => 'battery-low',
			'caffeine:medium' => 'battery-medium',
			'caffeine:high'   => 'battery-full',
			'espresso'        => 'coffee',
			'filter'          => 'filter',
			'french_press'    => 'glass-water',
			'cold_brew'       => 'snowflake',
			'loose_leaf'      => 'leafy-green',
			'tea_bag'         => 'tag',
			'budget:low'      => 'coins',
			'budget:mid'      => 'wallet',
			'budget:high'     => 'gift',
			'any'             => 'shuffle',
		);

		/**
		 * Filters the default line icon names for built-in answers.
		 *
		 * @param array $icons Map of "question:value" or "value" to a bundled icon name.
		 */
		return apply_filters( 'cuplora_option_line_icons', $icons );
	}

	/**
	 * Default line icon name for one built-in answer.
	 *
	 * @param string $question Question id.
	 * @param string $value    Answer value.
	 * @return string
	 */
	public static function default_line( $question, $value ) {
		$icons = self::default_line_icons();
		if ( isset( $icons[ $question . ':' . $value ] ) ) {
			return $icons[ $question . ':' . $value ];
		}
		return isset( $icons[ $value ] ) ? $icons[ $value ] : 'circle-help';
	}
}
