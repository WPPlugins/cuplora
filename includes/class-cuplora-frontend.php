<?php
/**
 * Shortcode, block and front-end assets.
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders the advisor on the front end.
 */
final class Cuplora_Frontend {

	/**
	 * Hooks.
	 */
	public function register_hooks() {
		add_action( 'init', array( $this, 'register_assets' ) );
		add_action( 'init', array( $this, 'register_block' ) );
		add_shortcode( 'cuplora_advisor', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Registers (does not enqueue) the script and style.
	 */
	public function register_assets() {
		wp_register_script(
			'cuplora-advisor',
			CUPLORA_URL . 'assets/js/advisor.js',
			array(),
			CUPLORA_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_register_style( 'cuplora-advisor', CUPLORA_URL . 'assets/css/advisor.css', array(), CUPLORA_VERSION );
	}

	/**
	 * Registers the block from block.json.
	 */
	public function register_block() {
		register_block_type( CUPLORA_PATH . 'blocks/advisor' );
	}

	/**
	 * Default display options. Every one can be set from the shortcode,
	 * the Elementor widget or the `cuplora_display_args` filter.
	 *
	 * @return array
	 */
	public static function default_args() {
		$settings = Cuplora_Settings::get();
		return array(
			'title'         => $settings['title'],
			'intro'         => $settings['intro'],
			'badge'         => __( 'Coffee & tea advisor', 'cuplora' ),
			'accent'        => $settings['accent'],
			'style'         => 'card',
			'align'         => 'left',
			'columns'       => (int) $settings['max_results'],
			'radius'        => '',
			'max_width'     => '',
			'show_title'    => true,
			'show_intro'    => true,
			'show_badge'    => true,
			'show_progress' => true,
			'show_icons'    => true,
			'icon_style'    => '',
			'class'         => '',
			'texts'         => array(),
		);
	}

	/**
	 * Button and message texts with their default wording.
	 *
	 * @return array<string, array{label:string, default:string}> Key => editor label and default text.
	 */
	public static function ui_defaults() {
		return array(
			'resultTitle'   => array(
				'label'   => __( 'Results heading', 'cuplora' ),
				'default' => __( 'Your perfect matches', 'cuplora' ),
			),
			'resultSub'     => array(
				'label'   => __( 'Results subheading', 'cuplora' ),
				'default' => __( 'Picked from our range, based on your answers.', 'cuplora' ),
			),
			'bestMatch'     => array(
				'label'   => __( 'Best match badge', 'cuplora' ),
				'default' => __( 'Best match', 'cuplora' ),
			),
			'addToCart'     => array(
				'label'   => __( 'Add to cart button', 'cuplora' ),
				'default' => __( 'Add to cart', 'cuplora' ),
			),
			'chooseOptions' => array(
				'label'   => __( 'Button for products with options', 'cuplora' ),
				'default' => __( 'Choose options', 'cuplora' ),
			),
			'view'          => array(
				'label'   => __( 'View details link', 'cuplora' ),
				'default' => __( 'View details', 'cuplora' ),
			),
			'back'          => array(
				'label'   => __( 'Back button', 'cuplora' ),
				'default' => __( 'Back', 'cuplora' ),
			),
			'restart'       => array(
				'label'   => __( 'Start again button', 'cuplora' ),
				'default' => __( 'Start again', 'cuplora' ),
			),
			'loading'       => array(
				'label'   => __( 'Loading message', 'cuplora' ),
				'default' => __( 'Finding your perfect match…', 'cuplora' ),
			),
			'noResults'     => array(
				'label'   => __( 'No match message', 'cuplora' ),
				'default' => __( 'We could not find a match right now. Try different answers.', 'cuplora' ),
			),
			'error'         => array(
				'label'   => __( 'Error message', 'cuplora' ),
				'default' => __( 'Something went wrong. Please try again.', 'cuplora' ),
			),
			'progress'      => array(
				'label'   => __( 'Progress text ({current} and {total} are filled in)', 'cuplora' ),
				/* translators: Keep {current} and {total}: they are replaced with numbers. */
				'default' => __( 'Question {current} of {total}', 'cuplora' ),
			),
		);
	}

	/**
	 * Button and message texts after Settings overrides and per-widget overrides.
	 *
	 * @param array $overrides Per-use overrides (e.g. from an Elementor widget).
	 * @return array<string, string>
	 */
	public static function ui_strings( array $overrides = array() ) {
		$saved   = Cuplora_Settings::get()['texts'];
		$strings = array();
		foreach ( self::ui_defaults() as $key => $item ) {
			$value = $item['default'];
			if ( ! empty( $saved[ 'ui_' . $key ] ) ) {
				$value = $saved[ 'ui_' . $key ];
			}
			if ( isset( $overrides[ $key ] ) && '' !== trim( (string) $overrides[ $key ] ) ) {
				$value = sanitize_text_field( (string) $overrides[ $key ] );
			}
			$strings[ $key ] = $value;
		}
		return $strings;
	}

	/**
	 * Emoji shown next to answers. Filterable with `cuplora_option_icons`.
	 *
	 * Keys are "question:value" or just "value".
	 *
	 * @return array<string, string>
	 */
	public static function base_icons() {
		$icons = array(
			'type:coffee'     => '☕',
			'type:tea'        => '🍵',
			'type:any'        => '✨',
			'fruity'          => '🍓',
			'chocolaty'       => '🍫',
			'floral'          => '🌸',
			'spicy'           => '🌶️',
			'earthy'          => '🍂',
			'sweet'           => '🍯',
			'strength:mild'   => '🌤️',
			'strength:medium' => '⛅',
			'strength:strong' => '⚡',
			'caffeine:none'   => '🌙',
			'caffeine:low'    => '🔅',
			'caffeine:medium' => '🔆',
			'caffeine:high'   => '🚀',
			'espresso'        => '☕',
			'filter'          => '🫖',
			'french_press'    => '🫙',
			'cold_brew'       => '🧊',
			'loose_leaf'      => '🍃',
			'tea_bag'         => '🏷️',
			'budget:low'      => '💰',
			'budget:mid'      => '💳',
			'budget:high'     => '🎁',
			'any'             => '🤷',
		);

		/**
		 * Filters the emoji shown next to quiz answers.
		 *
		 * @param array $icons Map of "question:value" or "value" to an emoji or short text.
		 */
		return apply_filters( 'cuplora_option_icons', $icons );
	}

	/**
	 * Default icon for one answer.
	 *
	 * @param string $question Question id.
	 * @param string $value    Answer value.
	 * @return string
	 */
	public static function base_icon( $question, $value ) {
		$icons = self::base_icons();
		if ( isset( $icons[ $question . ':' . $value ] ) ) {
			return $icons[ $question . ':' . $value ];
		}
		return isset( $icons[ $value ] ) ? $icons[ $value ] : '';
	}

	/**
	 * Icons for every answer in the chosen style, after the shop owner's changes.
	 *
	 * @param string $style "emoji", "line" or "none".
	 * @return array<string, string> "question:value" or "value" => emoji text or SVG markup.
	 */
	public static function icons( $style = 'emoji' ) {
		if ( 'none' === $style ) {
			return array();
		}

		$texts = Cuplora_Settings::get()['texts'];

		if ( 'line' === $style ) {
			$names = Cuplora_Icons::default_line_icons();
			foreach ( $texts as $key => $value ) {
				if ( 0 === strpos( $key, 'l_' ) ) {
					$parts = explode( '_', substr( $key, 2 ), 2 );
					if ( 2 === count( $parts ) ) {
						$names[ $parts[0] . ':' . $parts[1] ] = $value;
					}
				}
			}
			foreach ( Cuplora_Settings::get()['custom_questions'] as $question ) {
				foreach ( $question['options'] as $option ) {
					$names[ $question['id'] . ':' . $option['value'] ] = '' !== $option['line'] ? $option['line'] : 'circle-help';
				}
			}
			$icons = array();
			foreach ( $names as $key => $name ) {
				$svg = Cuplora_Icons::svg( $name );
				if ( '' !== $svg ) {
					$icons[ $key ] = $svg;
				}
			}
			return $icons;
		}

		$icons = self::base_icons();

		// Icons the shop owner set in Settings → Quiz texts win.
		foreach ( $texts as $key => $value ) {
			if ( 0 === strpos( $key, 'i_' ) && '' !== $value ) {
				$parts = explode( '_', substr( $key, 2 ), 2 );
				if ( 2 === count( $parts ) ) {
					$icons[ $parts[0] . ':' . $parts[1] ] = $value;
				}
			}
		}
		foreach ( Cuplora_Settings::get()['custom_questions'] as $question ) {
			foreach ( $question['options'] as $option ) {
				if ( '' !== $option['emoji'] ) {
					$icons[ $question['id'] . ':' . $option['value'] ] = $option['emoji'];
				}
			}
		}

		return $icons;
	}

	/**
	 * [cuplora_advisor] shortcode.
	 *
	 * Example: [cuplora_advisor style="minimal" icon_style="line" align="center" accent="#2a6f4e" show_title="no" columns="2"]
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$defaults = self::default_args();
		$string   = array();
		foreach ( $defaults as $key => $value ) {
			if ( is_array( $value ) ) {
				continue;
			}
			$string[ $key ] = is_bool( $value ) ? ( $value ? 'yes' : 'no' ) : (string) $value;
		}
		$atts = shortcode_atts( $string, is_array( $atts ) ? $atts : array(), 'cuplora_advisor' );

		$args = array();
		foreach ( $defaults as $key => $value ) {
			if ( is_array( $value ) ) {
				continue;
			}
			$args[ $key ] = is_bool( $value )
				? in_array( strtolower( (string) $atts[ $key ] ), array( 'yes', 'true', '1', 'on' ), true )
				: $atts[ $key ];
		}

		return self::render( $args );
	}

	/**
	 * Cleans display arguments.
	 *
	 * @param array $args Raw arguments.
	 * @return array
	 */
	public static function sanitize_args( array $args ) {
		$args = wp_parse_args( $args, self::default_args() );

		$args['title']   = sanitize_text_field( (string) $args['title'] );
		$args['intro']   = sanitize_textarea_field( (string) $args['intro'] );
		$args['badge']   = sanitize_text_field( (string) $args['badge'] );
		$args['accent']  = '' === $args['accent'] ? '' : (string) sanitize_hex_color( (string) $args['accent'] );
		$args['style']   = in_array( $args['style'], array( 'card', 'minimal', 'dark' ), true ) ? $args['style'] : 'card';
		$args['align']   = in_array( $args['align'], array( 'left', 'center' ), true ) ? $args['align'] : 'left';
		$args['columns'] = min( 3, max( 1, (int) $args['columns'] ) );
		$args['radius']  = '' === $args['radius'] ? '' : min( 60, absint( $args['radius'] ) );
		$args['class']   = implode( ' ', array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $args['class'], -1, PREG_SPLIT_NO_EMPTY ) ) );

		$width = (string) $args['max_width'];
		if ( '' !== $width && ! preg_match( '/^\d+(\.\d+)?(px|%|rem|em|vw)$/', $width ) ) {
			$width = absint( $width ) ? absint( $width ) . 'px' : '';
		}
		$args['max_width'] = $width;

		$args['texts']      = is_array( $args['texts'] ) ? $args['texts'] : array();
		$args['icon_style'] = in_array( $args['icon_style'], array( 'emoji', 'line', 'none' ), true ) ? $args['icon_style'] : Cuplora_Settings::get()['icon_style'];
		if ( 'none' === $args['icon_style'] ) {
			$args['show_icons'] = false;
		}

		foreach ( array( 'show_title', 'show_intro', 'show_badge', 'show_progress', 'show_icons' ) as $flag ) {
			$args[ $flag ] = (bool) $args[ $flag ];
		}

		/**
		 * Filters the advisor's display arguments just before rendering.
		 *
		 * @param array $args Display arguments.
		 */
		return apply_filters( 'cuplora_display_args', $args );
	}

	/**
	 * Markup for the advisor. Enqueues assets only on pages that use it.
	 *
	 * @param array $args    Display arguments (see default_args()).
	 * @param bool  $preview True inside a page builder editor: no analytics.
	 * @return string
	 */
	public static function render( $args = array(), $preview = false ) {
		if ( ! $preview && ! is_admin() && ! is_preview() && ! wp_is_serving_rest_request() && ! get_option( 'cuplora_seen_live' ) ) {
			update_option( 'cuplora_seen_live', 1, false );
		}

		wp_enqueue_script( 'cuplora-advisor' );
		wp_enqueue_style( 'cuplora-advisor' );

		$args      = self::sanitize_args( is_array( $args ) ? $args : array() );
		$questions = array();

		foreach ( Cuplora_Quiz::questions() as $question ) {
			$options = array();
			foreach ( $question['options'] as $value => $label ) {
				$options[] = array(
					'value' => (string) $value,
					'label' => (string) $label,
				);
			}
			$questions[] = array(
				'id'      => (string) $question['id'],
				'label'   => (string) $question['label'],
				'options' => $options,
			);
		}

		$config = array(
			'restUrl'      => esc_url_raw( rest_url( Cuplora_Rest::NAMESPACE_V1 . '/recommend' ) ),
			'eventUrl'     => esc_url_raw( rest_url( Cuplora_Rest::NAMESPACE_V1 . '/event' ) ),
			'questions'    => $questions,
			'icons'        => $args['show_icons'] ? self::icons( $args['icon_style'] ) : array(),
			'iconStyle'    => $args['show_icons'] ? $args['icon_style'] : 'none',
			'showProgress' => $args['show_progress'],
			'columns'      => $args['columns'],
			'preview'      => (bool) $preview,
			'i18n'         => self::ui_strings( $args['texts'] ),
		);

		// The dark preset brings its own warm accent unless one was chosen on purpose.
		if ( 'dark' === $args['style'] && Cuplora_Settings::get()['accent'] === $args['accent'] ) {
			$args['accent'] = '';
		}

		$vars = array( '--cuplora-columns:' . $args['columns'] );
		if ( '' !== $args['accent'] ) {
			$vars[] = '--cuplora-accent:' . $args['accent'];
		}
		if ( '' !== $args['radius'] ) {
			$vars[] = '--cuplora-radius:' . $args['radius'] . 'px';
			$vars[] = '--cuplora-option-radius:' . max( 0, $args['radius'] - 4 ) . 'px';
		}
		if ( '' !== $args['max_width'] ) {
			$vars[] = '--cuplora-max-width:' . $args['max_width'];
		}

		$classes = array( 'cuplora-advisor', 'sw-style-' . $args['style'], 'sw-align-' . $args['align'] );
		if ( ! $args['show_icons'] ) {
			$classes[] = 'sw-no-icons';
		} else {
			$classes[] = 'sw-icons-' . $args['icon_style'];
		}
		if ( '' !== $args['class'] ) {
			$classes[] = $args['class'];
		}

		$head = '';
		if ( $args['show_badge'] && '' !== $args['badge'] ) {
			$badge_icon = '';
			if ( $args['show_icons'] && 'line' === $args['icon_style'] ) {
				$badge_icon = wp_kses( Cuplora_Icons::svg( 'coffee' ), Cuplora_Icons::kses() ) . ' ';
			} elseif ( $args['show_icons'] && 'emoji' === $args['icon_style'] ) {
				$badge_icon = '<span aria-hidden="true">☕</span> ';
			}
			$head .= '<span class="cuplora-badge">' . $badge_icon . esc_html( $args['badge'] ) . '</span>';
		}
		if ( $args['show_title'] && '' !== $args['title'] ) {
			$head .= '<h2 class="cuplora-title">' . esc_html( $args['title'] ) . '</h2>';
		}
		if ( $args['show_intro'] && '' !== $args['intro'] ) {
			$head .= '<p class="cuplora-intro">' . esc_html( $args['intro'] ) . '</p>';
		}

		return sprintf(
			'<div class="%1$s" style="%2$s" data-config="%3$s">%4$s<div class="cuplora-body" aria-live="polite"></div><noscript><p>%5$s</p></noscript></div>',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( implode( ';', $vars ) . ';' ),
			esc_attr( wp_json_encode( $config ) ),
			'' !== $head ? '<div class="cuplora-head">' . $head . '</div>' : '',
			esc_html__( 'Please enable JavaScript to use the advisor.', 'cuplora' )
		);
	}
}
