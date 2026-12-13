<?php
/**
 * Picks products for a set of quiz answers, with AI or with matching rules.
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

/**
 * Recommendation engine.
 */
final class Cuplora_Advisor {

	/**
	 * Default number of best-matching products sent to the AI in one request.
	 * Keeps the prompt small (cost and speed); change with the `cuplora_ai_shortlist_size` filter.
	 */
	const AI_SHORTLIST = 40;

	/**
	 * Catalog.
	 *
	 * @var Cuplora_Catalog
	 */
	private $catalog;

	/**
	 * How the last recommendation was made: "ai" or "rules".
	 *
	 * @var string
	 */
	public $last_mode = 'rules';

	/**
	 * How many candidates matched at least one specific wish in the last request.
	 *
	 * @var int
	 */
	public $last_strong = 0;

	/**
	 * Constructor.
	 *
	 * @param Cuplora_Catalog $catalog Catalog.
	 */
	public function __construct( Cuplora_Catalog $catalog ) {
		$this->catalog = $catalog;
	}

	/**
	 * Returns recommendations as a list of [ 'id' => int, 'reason' => string ].
	 *
	 * @param array $answers Validated quiz answers.
	 * @return array<int, array{id:int, reason:string}>
	 */
	public function recommend( array $answers ) {
		$settings   = Cuplora_Settings::get();
		$max        = (int) $settings['max_results'];
		$candidates = $this->catalog->candidates( $answers );

		$this->last_mode   = 'rules';
		$this->last_strong = 0;

		if ( ! $candidates ) {
			return array();
		}

		$ranked            = $this->rank( $candidates, $answers );
		$this->last_strong = count(
			array_filter(
				$ranked,
				static function ( $item ) {
					return $item['_score'] >= 3;
				}
			)
		);
		$shortlist         = array_slice( $ranked, 0, max( 1, (int) apply_filters( 'cuplora_ai_shortlist_size', self::AI_SHORTLIST ) ) );
		$use_ai            = ! empty( $settings['use_ai'] ) && Cuplora_Settings::ai_available();

		$cache_key = 'cuplora_rec_' . md5(
			wp_json_encode(
				array(
					$answers,
					wp_list_pluck( $shortlist, 'id' ),
					$use_ai,
					$max,
					determine_locale(),
				)
			)
		);

		$cached = get_transient( $cache_key );
		if ( is_array( $cached ) && isset( $cached['picks'], $cached['mode'] ) ) {
			$this->last_mode = $cached['mode'];
			return $cached['picks'];
		}

		$picks = array();
		if ( $use_ai ) {
			$picks = $this->ai_pick( $shortlist, $answers, $max );
			if ( $picks ) {
				$this->last_mode = 'ai';
			}
		}
		if ( ! $picks ) {
			$picks = $this->rule_pick( $ranked, $answers, $max );
		}

		set_transient(
			$cache_key,
			array(
				'picks' => $picks,
				'mode'  => $this->last_mode,
			),
			6 * HOUR_IN_SECONDS
		);

		return $picks;
	}

	/**
	 * Scores and sorts candidates, best first.
	 *
	 * @param array $candidates Candidates.
	 * @param array $answers    Answers.
	 * @return array
	 */
	private function rank( array $candidates, array $answers ) {
		foreach ( $candidates as $i => $item ) {
			$candidates[ $i ]['_score'] = $this->score( $item, $answers );
			$candidates[ $i ]['_order'] = $i;
		}

		usort(
			$candidates,
			static function ( $a, $b ) {
				if ( $a['_score'] === $b['_score'] ) {
					return $a['_order'] - $b['_order'];
				}
				return ( $a['_score'] < $b['_score'] ) ? 1 : -1;
			}
		);

		return $candidates;
	}

	/**
	 * Rule-based match score.
	 *
	 * @param array $item    Product summary.
	 * @param array $answers Answers.
	 * @return int
	 */
	private function score( array $item, array $answers ) {
		$score  = 0;
		$levels = array(
			'mild'   => 1,
			'medium' => 2,
			'strong' => 3,
		);

		if ( $this->wants( $answers, 'type' ) && $item['type'] === $answers['type'] ) {
			++$score;
		}
		if ( $this->wants( $answers, 'flavor' ) && in_array( $answers['flavor'], $item['flavor'], true ) ) {
			$score += 3;
		}
		if ( $this->wants( $answers, 'strength' ) && isset( $levels[ $item['strength'] ] ) ) {
			$score += 2 - abs( $levels[ $answers['strength'] ] - $levels[ $item['strength'] ] );
		}
		if ( $this->wants( $answers, 'caffeine' ) && '' !== $item['caffeine'] ) {
			if ( $item['caffeine'] === $answers['caffeine'] ) {
				$score += 2;
			} elseif ( 'none' === $answers['caffeine'] ) {
				$score -= 5;
			}
		}
		if ( $this->wants( $answers, 'brew' ) && in_array( $answers['brew'], $item['brew'], true ) ) {
			$score += 2;
		}

		// The shop owner's own questions: an answer matches products in its categories/tags.
		$score += 3 * count( $this->custom_matches( $item, $answers ) );

		return $score;
	}

	/**
	 * Custom questions whose chosen answer matches this product.
	 *
	 * @param array $item    Product summary.
	 * @param array $answers Answers.
	 * @return array<string, string> Question id => chosen answer value.
	 */
	private function custom_matches( array $item, array $answers ) {
		$matches = array();
		$terms   = isset( $item['terms'] ) ? (array) $item['terms'] : array();
		foreach ( Cuplora_Quiz::custom_terms() as $question => $map ) {
			if ( ! $this->wants( $answers, $question ) || empty( $map[ $answers[ $question ] ] ) ) {
				continue;
			}
			if ( array_intersect( $map[ $answers[ $question ] ], $terms ) ) {
				$matches[ $question ] = $answers[ $question ];
			}
		}
		return $matches;
	}

	/**
	 * Whether the shopper expressed a preference for a question.
	 *
	 * @param array  $answers Answers.
	 * @param string $key     Question id.
	 * @return bool
	 */
	private function wants( array $answers, $key ) {
		return isset( $answers[ $key ] ) && 'any' !== $answers[ $key ];
	}

	/**
	 * Top products by rule score, with a generated reason.
	 *
	 * @param array $ranked  Ranked candidates.
	 * @param array $answers Answers.
	 * @param int   $max     Number of picks.
	 * @return array
	 */
	private function rule_pick( array $ranked, array $answers, $max ) {
		$options = Cuplora_Quiz::attribute_options();
		$picks   = array();

		// Prefer products that match at least one answer; fall back to the top of the list.
		$matching = array_values(
			array_filter(
				$ranked,
				static function ( $item ) {
					return $item['_score'] > 0;
				}
			)
		);
		$pool     = $matching ? $matching : $ranked;

		foreach ( array_slice( $pool, 0, $max ) as $item ) {
			$matched = array();
			if ( $this->wants( $answers, 'flavor' ) && in_array( $answers['flavor'], $item['flavor'], true ) ) {
				$matched[] = $options['flavor'][ $answers['flavor'] ];
			}
			if ( $this->wants( $answers, 'strength' ) && $item['strength'] === $answers['strength'] ) {
				$matched[] = $options['strength'][ $answers['strength'] ];
			}
			if ( $this->wants( $answers, 'caffeine' ) && $item['caffeine'] === $answers['caffeine'] ) {
				if ( 'none' === $answers['caffeine'] ) {
					$matched[] = $options['caffeine']['none'];
				} else {
					/* translators: %s: caffeine level, e.g. "Low". */
					$matched[] = sprintf( __( '%s caffeine', 'cuplora' ), $options['caffeine'][ $answers['caffeine'] ] );
				}
			}
			if ( $this->wants( $answers, 'brew' ) && in_array( $answers['brew'], $item['brew'], true ) ) {
				$matched[] = $options['brew'][ $answers['brew'] ];
			}
			$item_custom = $this->custom_matches( $item, $answers );
			foreach ( Cuplora_Quiz::custom() as $question ) {
				if ( isset( $item_custom[ $question['id'] ] ) ) {
					$matched[] = $question['options'][ $item_custom[ $question['id'] ] ];
				}
			}

			if ( $matched ) {
				/* translators: %s: comma-separated list of matched preferences. */
				$reason = sprintf( __( 'Matches what you asked for: %s.', 'cuplora' ), implode( ', ', $matched ) );
			} else {
				$reason = __( 'Another option from our range you might enjoy.', 'cuplora' );
			}

			$picks[] = array(
				'id'     => (int) $item['id'],
				'reason' => $reason,
			);
		}

		return $picks;
	}

	/**
	 * Asks the WordPress AI Client to pick products from the shortlist.
	 *
	 * Returns an empty array on any failure so the caller can fall back.
	 *
	 * @param array $shortlist Candidates sent to the AI.
	 * @param array $answers   Answers.
	 * @param int   $max       Number of picks.
	 * @return array
	 */
	private function ai_pick( array $shortlist, array $answers, $max ) {
		$products = array();
		foreach ( $shortlist as $item ) {
			unset( $item['_score'], $item['_order'], $item['terms'] );
			$products[] = $item;
		}

		$payload = array(
			'shopper_preferences' => $this->answer_labels( $answers ),
			'products'            => $products,
		);

		$system = sprintf(
			'You are a friendly coffee and tea specialist working for an online shop. '
			. 'Choose up to %1$d products for the shopper, only from the "products" list, and refer to them by "id". '
			. 'For each, write one short reason (at most 25 words) addressed to the shopper, explaining why it suits their preferences. '
			. 'Use only facts from the list; never invent products, prices, origins or health claims. '
			. 'Write the reasons in the language of this locale: %2$s. '
			. 'Answer as JSON shaped like {"recommendations":[{"id":123,"reason":"..."}]}.',
			$max,
			determine_locale()
		);

		$schema = array(
			'type'       => 'object',
			'properties' => array(
				'recommendations' => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'id'     => array( 'type' => 'integer' ),
							'reason' => array( 'type' => 'string' ),
						),
						'required'   => array( 'id', 'reason' ),
					),
				),
			),
			'required'   => array( 'recommendations' ),
		);

		$data = Cuplora_AI::generate_json( $system, (string) wp_json_encode( $payload ), $schema );
		if ( is_wp_error( $data ) || empty( $data['recommendations'] ) || ! is_array( $data['recommendations'] ) ) {
			return array();
		}

		$allowed = array_map( 'intval', wp_list_pluck( $shortlist, 'id' ) );
		$picks   = array();

		foreach ( $data['recommendations'] as $rec ) {
			if ( ! is_array( $rec ) || ! isset( $rec['id'], $rec['reason'] ) ) {
				continue;
			}
			$id = (int) $rec['id'];
			if ( ! in_array( $id, $allowed, true ) || isset( $picks[ $id ] ) ) {
				continue;
			}
			$reason = wp_trim_words( sanitize_text_field( (string) $rec['reason'] ), 30, '…' );
			if ( '' === $reason ) {
				continue;
			}
			$picks[ $id ] = array(
				'id'     => $id,
				'reason' => $reason,
			);
			if ( count( $picks ) >= $max ) {
				break;
			}
		}

		return array_values( $picks );
	}

	/**
	 * Turns answer values into readable labels for the AI.
	 *
	 * @param array $answers Answers.
	 * @return array<string, string>
	 */
	private function answer_labels( array $answers ) {
		$labels = array();
		foreach ( Cuplora_Quiz::questions() as $question ) {
			$id = $question['id'];
			if ( isset( $answers[ $id ], $question['options'][ $answers[ $id ] ] ) ) {
				$labels[ $id ] = $question['options'][ $answers[ $id ] ];
			}
		}
		return $labels;
	}
}
