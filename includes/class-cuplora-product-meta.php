<?php
/**
 * Taste-profile fields on the product edit screen.
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds and saves the Cuplora taste profile fields.
 */
final class Cuplora_Product_Meta {

	const PREFIX = '_cuplora_';

	/**
	 * Meta keys used by the plugin.
	 *
	 * @return string[]
	 */
	public static function keys() {
		return array( 'type', 'flavor', 'strength', 'caffeine', 'brew' );
	}

	/**
	 * Attributes that hold several values.
	 *
	 * @return string[]
	 */
	public static function multi_keys() {
		return array( 'flavor', 'brew' );
	}

	/**
	 * How many published products have a taste profile.
	 *
	 * @return array{tagged:int, total:int}
	 */
	public static function tagged_counts() {
		$base = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		);

		$total  = new WP_Query( $base );
		$tagged = new WP_Query(
			array_merge(
				$base,
				array(
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin-only count, one row returned.
					'meta_query' => array(
						array(
							'key'     => self::PREFIX . 'type',
							'compare' => 'EXISTS',
						),
					),
				)
			)
		);

		return array(
			'tagged' => (int) $tagged->found_posts,
			'total'  => (int) $total->found_posts,
		);
	}

	/**
	 * Hooks.
	 */
	public function register_hooks() {
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'render_fields' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_fields' ) );
	}

	/**
	 * Renders the fields on the General tab.
	 */
	public function render_fields() {
		global $product_object;
		if ( ! $product_object instanceof WC_Product ) {
			return;
		}

		$options = Cuplora_Quiz::attribute_options();

		echo '<div class="options_group cuplora-profile">';
		echo '<p class="form-field"><strong>' . esc_html__( 'Cuplora taste profile', 'cuplora' ) . '</strong></p>';

		foreach ( self::keys() as $key ) {
			$value = $product_object->get_meta( self::PREFIX . $key );
			$label = $this->label( $key );

			if ( in_array( $key, self::multi_keys(), true ) ) {
				$value = is_array( $value ) ? $value : array();
				echo '<fieldset class="form-field"><legend>' . esc_html( $label ) . '</legend>';
				foreach ( $options[ $key ] as $opt_value => $opt_label ) {
					printf(
						'<label style="display:inline-block;margin-right:12px;width:auto;float:none"><input type="checkbox" name="cuplora_%1$s[]" value="%2$s" %3$s> %4$s</label>',
						esc_attr( $key ),
						esc_attr( $opt_value ),
						checked( in_array( $opt_value, $value, true ), true, false ),
						esc_html( $opt_label )
					);
				}
				echo '</fieldset>';
				continue;
			}

			woocommerce_wp_select(
				array(
					'id'      => 'cuplora_' . $key,
					'label'   => $label,
					'value'   => is_string( $value ) ? $value : '',
					'options' => array_merge( array( '' => __( '— Not set —', 'cuplora' ) ), $options[ $key ] ),
				)
			);
		}

		echo '</div>';
	}

	/**
	 * Saves the fields. WooCommerce verifies the product save nonce and the
	 * edit capability before this hook runs.
	 *
	 * @param WC_Product $product Product being saved.
	 */
	public function save_fields( $product ) {
		$options = Cuplora_Quiz::attribute_options();

		foreach ( self::keys() as $key ) {
			$field = 'cuplora_' . $key;

			if ( in_array( $key, self::multi_keys(), true ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked by WooCommerce in WC_Admin_Meta_Boxes::save_meta_boxes().
				$raw   = isset( $_POST[ $field ] ) && is_array( $_POST[ $field ] ) ? array_map( 'sanitize_key', wp_unslash( $_POST[ $field ] ) ) : array();
				$clean = array_values( array_intersect( $raw, array_keys( $options[ $key ] ) ) );
				if ( $clean ) {
					$product->update_meta_data( self::PREFIX . $key, $clean );
				} else {
					$product->delete_meta_data( self::PREFIX . $key );
				}
				continue;
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked by WooCommerce in WC_Admin_Meta_Boxes::save_meta_boxes().
			$raw = isset( $_POST[ $field ] ) ? sanitize_key( wp_unslash( $_POST[ $field ] ) ) : '';
			if ( '' !== $raw && isset( $options[ $key ][ $raw ] ) ) {
				$product->update_meta_data( self::PREFIX . $key, $raw );
			} else {
				$product->delete_meta_data( self::PREFIX . $key );
			}
		}
	}

	/**
	 * Field label.
	 *
	 * @param string $key Attribute key.
	 * @return string
	 */
	private function label( $key ) {
		$labels = array(
			'type'     => __( 'Drink type', 'cuplora' ),
			'flavor'   => __( 'Flavour notes', 'cuplora' ),
			'strength' => __( 'Strength / body', 'cuplora' ),
			'caffeine' => __( 'Caffeine', 'cuplora' ),
			'brew'     => __( 'Suits brewing with', 'cuplora' ),
		);
		return isset( $labels[ $key ] ) ? $labels[ $key ] : $key;
	}
}
