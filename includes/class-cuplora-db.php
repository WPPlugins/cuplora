<?php
/**
 * Local analytics storage. Nothing here leaves the site.
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

/**
 * Events table, logging and the queries behind the dashboard.
 */
final class Cuplora_DB {

	const DB_VERSION     = '1';
	const VERSION_OPTION = 'cuplora_db_version';
	const RETENTION_DAYS = 400;

	/**
	 * Allowed event names.
	 *
	 * @return string[]
	 */
	public static function events() {
		return array( 'quiz_start', 'quiz_complete', 'rec_shown', 'rec_click', 'add_to_cart', 'purchase' );
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'cuplora_events';
	}

	/**
	 * Creates or updates the table.
	 */
	public static function install() {
		global $wpdb;

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		// dbDelta() lives in this core admin file; it is loaded only here and used right below.
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				created_at datetime NOT NULL,
				event varchar(20) NOT NULL,
				product_id bigint(20) unsigned NOT NULL DEFAULT 0,
				order_id bigint(20) unsigned NOT NULL DEFAULT 0,
				quantity int(10) unsigned NOT NULL DEFAULT 0,
				revenue decimal(19,4) NOT NULL DEFAULT 0,
				mode varchar(10) NOT NULL DEFAULT '',
				answers text NULL,
				PRIMARY KEY  (id),
				KEY event_date (event,created_at),
				KEY product_id (product_id)
			) {$charset};"
		);

		update_option( self::VERSION_OPTION, self::DB_VERSION, false );
	}

	/**
	 * Installs the table if it is missing or outdated (e.g. after an update).
	 */
	public static function maybe_install() {
		if ( get_option( self::VERSION_OPTION ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Records one event.
	 *
	 * @param string $event Event name.
	 * @param array  $data  Optional columns: product_id, order_id, quantity, revenue, mode, answers.
	 */
	public static function log( $event, array $data = array() ) {
		global $wpdb;

		if ( ! in_array( $event, self::events(), true ) ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom analytics table; nothing to cache on insert.
		$wpdb->insert(
			self::table(),
			array(
				'created_at' => current_time( 'mysql', true ),
				'event'      => $event,
				'product_id' => isset( $data['product_id'] ) ? absint( $data['product_id'] ) : 0,
				'order_id'   => isset( $data['order_id'] ) ? absint( $data['order_id'] ) : 0,
				'quantity'   => isset( $data['quantity'] ) ? absint( $data['quantity'] ) : 0,
				'revenue'    => isset( $data['revenue'] ) ? (float) $data['revenue'] : 0,
				'mode'       => isset( $data['mode'] ) ? substr( sanitize_key( $data['mode'] ), 0, 10 ) : '',
				'answers'    => isset( $data['answers'] ) ? wp_json_encode( $data['answers'] ) : null,
			),
			array( '%s', '%s', '%d', '%d', '%d', '%f', '%s', '%s' )
		);
	}

	/**
	 * Whether at least one event of a type was ever recorded.
	 *
	 * @param string $event Event name.
	 * @return bool
	 */
	public static function has_event( $event ) {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, internal name.
		return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM %i WHERE event = %s LIMIT 1', $table, $event ) );
	}

	/**
	 * Deletes events older than the retention period. Runs daily via cron.
	 */
	public static function cleanup() {
		global $wpdb;
		$table  = self::table();
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - self::RETENTION_DAYS * DAY_IN_SECONDS );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Table name is internal.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s', $table, $cutoff ) );
	}

	/**
	 * All numbers for the dashboard for the last $days days.
	 *
	 * @param int $days Range in days.
	 * @return array
	 */
	public static function stats( $days ) {
		global $wpdb;

		$days  = max( 1, min( 365, (int) $days ) );
		$table = self::table();
		$since = gmdate( 'Y-m-d 00:00:00', time() - ( $days - 1 ) * DAY_IN_SECONDS );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, internal name, results cached by the caller.
		$totals_rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT event, COUNT(*) AS n, SUM(quantity) AS qty, SUM(revenue) AS revenue, COUNT(DISTINCT order_id) AS orders
				FROM %i WHERE created_at >= %s GROUP BY event',
				$table,
				$since
			),
			ARRAY_A
		);

		$modes_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT mode, COUNT(*) AS n FROM %i WHERE event = 'quiz_complete' AND created_at >= %s GROUP BY mode",
				$table,
				$since
			),
			ARRAY_A
		);

		$no_match = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i WHERE event = 'quiz_complete' AND quantity = 0 AND created_at >= %s",
				$table,
				$since
			)
		);

		$daily_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE(created_at) AS d,
					SUM(event = 'quiz_complete') AS quizzes,
					SUM(CASE WHEN event = 'purchase' THEN revenue ELSE 0 END) AS revenue
				FROM %i WHERE created_at >= %s GROUP BY DATE(created_at)",
				$table,
				$since
			),
			ARRAY_A
		);

		$top_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT product_id,
					SUM(event = 'rec_shown') AS shown,
					SUM(event = 'rec_click') AS clicks,
					SUM(CASE WHEN event = 'purchase' THEN quantity ELSE 0 END) AS sold,
					SUM(CASE WHEN event = 'purchase' THEN revenue ELSE 0 END) AS revenue
				FROM %i WHERE product_id > 0 AND created_at >= %s
				GROUP BY product_id ORDER BY revenue DESC, shown DESC LIMIT 10",
				$table,
				$since
			),
			ARRAY_A
		);

		$answer_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT answers, quantity FROM %i WHERE event = 'quiz_complete' AND created_at >= %s ORDER BY id DESC LIMIT 5000",
				$table,
				$since
			),
			ARRAY_A
		);
		// phpcs:enable

		$totals = array();
		foreach ( self::events() as $event ) {
			$totals[ $event ] = array(
				'n'       => 0,
				'qty'     => 0,
				'revenue' => 0.0,
				'orders'  => 0,
			);
		}
		foreach ( (array) $totals_rows as $row ) {
			$totals[ $row['event'] ] = array(
				'n'       => (int) $row['n'],
				'qty'     => (int) $row['qty'],
				'revenue' => (float) $row['revenue'],
				'orders'  => (int) $row['orders'],
			);
		}

		$modes = array(
			'ai'    => 0,
			'rules' => 0,
		);
		foreach ( (array) $modes_rows as $row ) {
			if ( isset( $modes[ $row['mode'] ] ) ) {
				$modes[ $row['mode'] ] = (int) $row['n'];
			}
		}

		// Fill every day in the range so the chart has no gaps.
		$by_day = array();
		foreach ( (array) $daily_rows as $row ) {
			$by_day[ $row['d'] ] = $row;
		}
		$daily = array();
		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$date    = gmdate( 'Y-m-d', time() - $i * DAY_IN_SECONDS );
			$daily[] = array(
				'date'    => $date,
				'quizzes' => isset( $by_day[ $date ] ) ? (int) $by_day[ $date ]['quizzes'] : 0,
				'revenue' => isset( $by_day[ $date ] ) ? round( (float) $by_day[ $date ]['revenue'], 2 ) : 0,
			);
		}

		return array(
			'days'     => $days,
			'totals'   => $totals,
			'modes'    => $modes,
			'no_match' => $no_match,
			'daily'    => $daily,
			'top'      => (array) $top_rows,
			'insights' => self::answer_insights( (array) $answer_rows ),
		);
	}

	/**
	 * What shoppers ask for, and which wishes found no product.
	 *
	 * @param array $rows Rows with answers JSON and result count.
	 * @return array
	 */
	private static function answer_insights( array $rows ) {
		$counts = array();
		$unmet  = array();

		foreach ( $rows as $row ) {
			$answers = json_decode( (string) $row['answers'], true );
			if ( ! is_array( $answers ) ) {
				continue;
			}
			foreach ( $answers as $question => $value ) {
				if ( 'any' === $value ) {
					continue;
				}
				$counts[ $question ][ $value ] = isset( $counts[ $question ][ $value ] ) ? $counts[ $question ][ $value ] + 1 : 1;
			}
			if ( 0 === (int) $row['quantity'] ) {
				$wish = array_filter(
					$answers,
					static function ( $value ) {
						return 'any' !== $value;
					}
				);
				ksort( $wish );
				$key           = wp_json_encode( $wish );
				$unmet[ $key ] = isset( $unmet[ $key ] ) ? $unmet[ $key ] + 1 : 1;
			}
		}

		foreach ( $counts as $question => $values ) {
			arsort( $values );
			$counts[ $question ] = $values;
		}
		arsort( $unmet );

		$unmet_list = array();
		foreach ( array_slice( $unmet, 0, 5, true ) as $key => $count ) {
			$unmet_list[] = array(
				'answers' => json_decode( $key, true ),
				'count'   => $count,
			);
		}

		return array(
			'popular' => $counts,
			'unmet'   => $unmet_list,
		);
	}
}
