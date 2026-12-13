<?php
/**
 * Builds a compact, cached summary of products the advisor may recommend.
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product pool for recommendations.
 */
final class Cuplora_Catalog {

	const CACHE_KEY = 'cuplora_catalog';

	/**
	 * Default size of the cached product pool, for performance on large shops.
	 * Change with the `cuplora_catalog_pool_size` filter.
	 */
	const POOL_LIMIT = 200;

	/**
	 * Hooks that invalidate the cache.
	 */
	public function register_hooks() {
		$hooks = array(
			'woocommerce_new_product',
			'woocommerce_update_product',
			'woocommerce_delete_product',
			'woocommerce_trash_product',
			'woocommerce_product_set_stock_status',
			'woocommerce_variation_set_stock_status',
		);
		foreach ( $hooks as $hook ) {
			add_action( $hook, array( __CLASS__, 'flush_cache' ) );
		}
	}

	/**
	 * Deletes the cached pool.
	 */
	public static function flush_cache() {
		delete_transient( self::CACHE_KEY );
	}

	/**
	 * Returns every recommendable product as a compact array.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function all() {
		$cached = get_transient( self::CACHE_KEY );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$settings = Cuplora_Settings::get();
		$args     = array(
			'status'       => 'publish',
			'stock_status' => 'instock',
			'visibility'   => 'catalog',
			'limit'        => max( 1, (int) apply_filters( 'cuplora_catalog_pool_size', self::POOL_LIMIT ) ),
			'orderby'      => 'popularity',
			'return'       => 'objects',
		);

		if ( ! empty( $settings['categories'] ) ) {
			$slugs = array();
			foreach ( $settings['categories'] as $term_id ) {
				$term = get_term( (int) $term_id, 'product_cat' );
				if ( $term && ! is_wp_error( $term ) ) {
					$slugs[] = $term->slug;
				}
			}
			if ( $slugs ) {
				$args['category'] = $slugs;
			}
		}

		$products = wc_get_products( $args );
		$pool     = array();

		foreach ( $products as $product ) {
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			$pool[] = $this->summarise( $product );
		}

		set_transient( self::CACHE_KEY, $pool, 12 * HOUR_IN_SECONDS );

		return $pool;
	}

	/**
	 * Products matching the hard filters (drink type and budget).
	 *
	 * @param array $answers Validated quiz answers.
	 * @return array<int, array<string, mixed>>
	 */
	public function candidates( array $answers ) {
		$settings = Cuplora_Settings::get();
		$type     = isset( $answers['type'] ) ? $answers['type'] : 'any';
		$budget   = isset( $answers['budget'] ) ? $answers['budget'] : 'any';
		$out      = array();

		foreach ( $this->all() as $item ) {
			if ( 'any' !== $type && '' !== $item['type'] && $item['type'] !== $type ) {
				continue;
			}
			if ( ! $this->in_budget( (float) $item['price'], $budget, $settings ) ) {
				continue;
			}
			$out[] = $item;
		}

		// If the budget filter removed everything, fall back to type only.
		if ( ! $out && 'any' !== $budget ) {
			return $this->candidates( array_merge( $answers, array( 'budget' => 'any' ) ) );
		}

		return $out;
	}

	/**
	 * Whether a price fits the chosen budget band.
	 *
	 * @param float  $price    Price.
	 * @param string $budget   Band.
	 * @param array  $settings Settings.
	 * @return bool
	 */
	private function in_budget( $price, $budget, array $settings ) {
		$low  = (float) $settings['budget_low'];
		$high = (float) $settings['budget_high'];

		switch ( $budget ) {
			case 'low':
				return $price <= $low;
			case 'mid':
				return $price > $low && $price < $high;
			case 'high':
				return $price >= $high;
			default:
				return true;
		}
	}

	/**
	 * Compact summary of one product.
	 *
	 * @param WC_Product $product Product.
	 * @return array<string, mixed>
	 */
	private function summarise( WC_Product $product ) {
		$meta = array();
		foreach ( Cuplora_Product_Meta::keys() as $key ) {
			$value = $product->get_meta( Cuplora_Product_Meta::PREFIX . $key );
			if ( in_array( $key, Cuplora_Product_Meta::multi_keys(), true ) ) {
				$meta[ $key ] = is_array( $value ) ? array_values( $value ) : array();
			} else {
				$meta[ $key ] = is_string( $value ) ? $value : '';
			}
		}

		$description = $product->get_short_description();
		if ( '' === $description ) {
			$description = $product->get_description();
		}
		$description = wp_trim_words( wp_strip_all_tags( $description ), 40, '…' );

		$term_ids = array_map( 'intval', array_merge( $product->get_category_ids(), $product->get_tag_ids() ) );
		$labels   = array();
		foreach ( array_slice( $term_ids, 0, 8 ) as $term_id ) {
			$term = get_term( $term_id );
			if ( $term && ! is_wp_error( $term ) ) {
				$labels[] = wp_strip_all_tags( $term->name );
			}
		}

		return array(
			'id'          => $product->get_id(),
			'terms'       => $term_ids,
			'categories'  => $labels,
			'name'        => wp_strip_all_tags( $product->get_name() ),
			'price'       => (float) wc_get_price_to_display( $product ),
			'type'        => $meta['type'],
			'flavor'      => $meta['flavor'],
			'strength'    => $meta['strength'],
			'caffeine'    => $meta['caffeine'],
			'brew'        => $meta['brew'],
			'description' => $description,
		);
	}
}
