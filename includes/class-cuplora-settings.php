<?php
/**
 * Settings page.
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stores all settings in a single option and renders the settings page.
 */
final class Cuplora_Settings {

	const OPTION = 'cuplora_settings';

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'use_ai'           => 0,
			'categories'       => array(),
			'max_results'      => 3,
			'title'            => __( 'Find your perfect cup', 'cuplora' ),
			'intro'            => __( 'Answer a few quick questions and we will suggest coffee or tea you are likely to love.', 'cuplora' ),
			'accent'           => '#6f4e37',
			'rate_limit'       => 20,
			'budget_low'       => 15,
			'budget_high'      => 30,
			'texts'            => array(),
			'hidden_questions' => array(),
			'icon_style'       => 'line',
			'custom_questions' => array(),
		);
	}

	/**
	 * Returns saved settings merged over the defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Hooks.
	 */
	public function register_hooks() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_cuplora_test_ai', array( $this, 'handle_test' ) );
		add_action( 'admin_init', array( $this, 'privacy_policy' ) );
	}

	/**
	 * Suggested privacy policy text (Settings → Privacy → Policy Guide).
	 */
	public function privacy_policy() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$content  = '<p>' . esc_html__( 'Our coffee and tea advisor (Cuplora) records anonymous usage in this website\'s own database: quiz answers, which products were recommended and clicked, and whether a recommended product was bought. No name, email or IP address is stored with these records. They are kept for up to 400 days.', 'cuplora' ) . '</p>';
		$content .= '<p>' . esc_html__( 'To limit how often the advisor can be used, a one-way hash of your IP address is kept for one hour.', 'cuplora' ) . '</p>';
		$content .= '<p>' . esc_html__( 'If AI recommendations are turned on, your quiz answers (not your personal data) and a list of our products are sent to the AI provider we chose under Settings → Connectors, to write the recommendations.', 'cuplora' ) . '</p>';
		wp_add_privacy_policy_content( 'Cuplora', wp_kses_post( $content ) );
	}

	/**
	 * Registers the option with its sanitizer.
	 */
	public function register_settings() {
		register_setting(
			'cuplora',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitizes the submitted settings.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$clean    = array();

		$clean['use_ai']      = empty( $input['use_ai'] ) ? 0 : 1;
		$clean['categories']  = isset( $input['categories'] ) && is_array( $input['categories'] ) ? array_values( array_filter( array_map( 'absint', $input['categories'] ) ) ) : array();
		$clean['max_results'] = isset( $input['max_results'] ) ? min( 6, max( 1, absint( $input['max_results'] ) ) ) : $defaults['max_results'];
		$clean['title']       = isset( $input['title'] ) ? sanitize_text_field( wp_unslash( $input['title'] ) ) : $defaults['title'];
		$clean['intro']       = isset( $input['intro'] ) ? sanitize_textarea_field( wp_unslash( $input['intro'] ) ) : $defaults['intro'];
		$accent               = isset( $input['accent'] ) ? sanitize_hex_color( $input['accent'] ) : '';
		$clean['accent']      = $accent ? $accent : $defaults['accent'];
		$clean['rate_limit']  = isset( $input['rate_limit'] ) ? absint( $input['rate_limit'] ) : $defaults['rate_limit'];
		$clean['budget_low']  = isset( $input['budget_low'] ) ? max( 0, (float) $input['budget_low'] ) : $defaults['budget_low'];
		$clean['budget_high'] = isset( $input['budget_high'] ) ? max( $clean['budget_low'], (float) $input['budget_high'] ) : $defaults['budget_high'];

		$clean['texts']            = $this->sanitize_texts( isset( $input['texts'] ) && is_array( $input['texts'] ) ? wp_unslash( $input['texts'] ) : array() );
		$clean['icon_style']       = isset( $input['icon_style'] ) && in_array( $input['icon_style'], array( 'emoji', 'line', 'none' ), true ) ? $input['icon_style'] : $defaults['icon_style'];
		$clean['custom_questions'] = $this->sanitize_custom( isset( $input['custom_questions'] ) && is_array( $input['custom_questions'] ) ? wp_unslash( $input['custom_questions'] ) : array() );
		$clean['hidden_questions'] = $this->sanitize_hidden( $input );

		Cuplora_Catalog::flush_cache();

		return $clean;
	}

	/**
	 * Allowed keys in the "texts" array.
	 *
	 * Keys: q_{question} label, o_{question}_{value} answer, i_{question}_{value} icon, ui_{key} button or message.
	 *
	 * @return string[]
	 */
	private function text_keys() {
		$keys = array();
		foreach ( Cuplora_Quiz::defaults() as $question ) {
			$keys[] = 'q_' . $question['id'];
			foreach ( array_keys( $question['options'] ) as $value ) {
				$keys[] = 'o_' . $question['id'] . '_' . $value;
				$keys[] = 'i_' . $question['id'] . '_' . $value;
				$keys[] = 'l_' . $question['id'] . '_' . $value;
			}
		}
		foreach ( array_keys( Cuplora_Frontend::ui_defaults() ) as $key ) {
			$keys[] = 'ui_' . $key;
		}
		return $keys;
	}

	/**
	 * Keeps only known, non-empty text overrides.
	 *
	 * @param array $texts Raw texts.
	 * @return array<string, string>
	 */
	private function sanitize_texts( array $texts ) {
		$clean = array();
		foreach ( $this->text_keys() as $key ) {
			if ( ! isset( $texts[ $key ] ) || ! is_scalar( $texts[ $key ] ) ) {
				continue;
			}
			$value = trim( sanitize_text_field( (string) $texts[ $key ] ) );
			if ( '' === $value ) {
				continue;
			}
			if ( 0 === strpos( $key, 'l_' ) && ! Cuplora_Icons::exists( $value ) ) {
				continue;
			}
			$clean[ $key ] = 0 === strpos( $key, 'i_' ) ? mb_substr( $value, 0, 8 ) : mb_substr( $value, 0, 200 );
		}
		return $clean;
	}

	/**
	 * Cleans the shop owner's own questions and their answers.
	 *
	 * @param array $raw Raw questions.
	 * @return array
	 */
	private function sanitize_custom( array $raw ) {
		$questions = array();
		$used_ids  = array();
		$next_id   = 1;

		foreach ( $raw as $question ) {
			if ( is_array( $question ) && isset( $question['id'] ) && preg_match( '/^cq(\d{1,6})$/', (string) $question['id'], $m ) ) {
				$next_id = max( $next_id, (int) $m[1] + 1 );
			}
		}

		foreach ( $raw as $question ) {
			if ( ! is_array( $question ) ) {
				continue;
			}
			$label = isset( $question['label'] ) ? mb_substr( sanitize_text_field( (string) $question['label'] ), 0, 200 ) : '';
			if ( '' === $label ) {
				continue;
			}

			$id = isset( $question['id'] ) ? (string) $question['id'] : '';
			if ( ! preg_match( '/^cq\d{1,6}$/', $id ) || isset( $used_ids[ $id ] ) ) {
				$id = 'cq' . $next_id;
				++$next_id;
			}
			$used_ids[ $id ] = true;

			$options     = array();
			$used_values = array();
			$next_value  = 1;
			$raw_options = isset( $question['options'] ) && is_array( $question['options'] ) ? $question['options'] : array();

			foreach ( $raw_options as $option ) {
				if ( is_array( $option ) && isset( $option['value'] ) && preg_match( '/^a(\d{1,6})$/', (string) $option['value'], $m ) ) {
					$next_value = max( $next_value, (int) $m[1] + 1 );
				}
			}

			foreach ( $raw_options as $option ) {
				if ( ! is_array( $option ) ) {
					continue;
				}
				$option_label = isset( $option['label'] ) ? mb_substr( sanitize_text_field( (string) $option['label'] ), 0, 120 ) : '';
				if ( '' === $option_label ) {
					continue;
				}
				$value = isset( $option['value'] ) ? (string) $option['value'] : '';
				if ( ! preg_match( '/^a\d{1,6}$/', $value ) || isset( $used_values[ $value ] ) ) {
					$value = 'a' . $next_value;
					++$next_value;
				}
				$used_values[ $value ] = true;

				$line  = isset( $option['line'] ) ? sanitize_key( (string) $option['line'] ) : '';
				$terms = isset( $option['terms'] ) && is_array( $option['terms'] ) ? array_values( array_unique( array_filter( array_map( 'absint', $option['terms'] ) ) ) ) : array();

				$options[] = array(
					'value' => $value,
					'label' => $option_label,
					'emoji' => isset( $option['emoji'] ) ? mb_substr( trim( sanitize_text_field( (string) $option['emoji'] ) ), 0, 8 ) : '',
					'line'  => Cuplora_Icons::exists( $line ) ? $line : '',
					'terms' => $terms,
				);
			}

			if ( ! $options ) {
				continue;
			}

			$questions[] = array(
				'id'        => $id,
				'enabled'   => ! empty( $question['enabled'] ),
				'label'     => $label,
				'position'  => isset( $question['position'] ) && 'start' === $question['position'] ? 'start' : 'end',
				'any_label' => isset( $question['any_label'] ) ? mb_substr( sanitize_text_field( (string) $question['any_label'] ), 0, 120 ) : '',
				'options'   => $options,
			);
		}

		return $questions;
	}

	/**
	 * Hidden questions. The form sends the ones to show; at least one stays visible.
	 *
	 * @param array $input Raw input.
	 * @return string[]
	 */
	private function sanitize_hidden( array $input ) {
		$ids = wp_list_pluck( Cuplora_Quiz::defaults(), 'id' );

		if ( ! isset( $input['shown_questions'] ) ) {
			// Saved without the texts editor (e.g. from the setup guide): keep as is.
			$current = isset( $input['hidden_questions'] ) && is_array( $input['hidden_questions'] ) ? $input['hidden_questions'] : array();
			return array_values( array_intersect( $ids, array_map( 'sanitize_key', $current ) ) );
		}

		$shown  = is_array( $input['shown_questions'] ) ? array_map( 'sanitize_key', $input['shown_questions'] ) : array();
		$hidden = array_values( array_diff( $ids, $shown ) );

		if ( count( $hidden ) >= count( $ids ) ) {
			array_shift( $hidden );
		}
		return $hidden;
	}

	/**
	 * Whether the WordPress AI Client (Settings → Connectors) is ready.
	 *
	 * Makes no API call.
	 *
	 * @return bool
	 */
	public static function ai_available() {
		return Cuplora_AI::available();
	}


	/**
	 * URL of the WordPress Connectors screen, where AI keys are added.
	 *
	 * @return string
	 */
	public static function connectors_url() {
		return admin_url( 'options-connectors.php' );
	}

	/**
	 * Runs a connection test and returns to the previous screen.
	 */
	public function handle_test() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'cuplora' ) );
		}
		check_admin_referer( 'cuplora_test_ai' );

		$result = Cuplora_AI::test();
		set_transient(
			'cuplora_test_' . get_current_user_id(),
			is_wp_error( $result ) ? $result->get_error_message() : 'ok',
			MINUTE_IN_SECONDS
		);

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=cuplora-settings' ) );
		exit;
	}

	/**
	 * The "Connect AI" card, shared by the settings page and the setup guide.
	 *
	 * Must be printed inside a form whose fields post as cuplora_settings[...].
	 * AI is off until the site owner ticks the consent box in this card.
	 */
	public static function render_ai_card() {
		$settings  = self::get();
		$connected = Cuplora_AI::available();
		$name      = self::OPTION;
		$test      = get_transient( 'cuplora_test_' . get_current_user_id() );
		if ( false !== $test ) {
			delete_transient( 'cuplora_test_' . get_current_user_id() );
		}
		$test = is_string( $test ) ? $test : false;
		?>
		<div class="sw-ai-card <?php echo $connected ? 'is-ok' : 'is-off'; ?>">
			<div class="sw-ai-head">
				<span class="sw-ai-icon dashicons <?php echo $connected ? 'dashicons-yes-alt' : 'dashicons-admin-network'; ?>" aria-hidden="true"></span>
				<div>
					<p class="sw-ai-title"><?php echo $connected ? esc_html( Cuplora_AI::source_label() ) : esc_html__( 'Connect AI in 2 minutes', 'cuplora' ); ?></p>
					<p class="sw-muted"><?php esc_html_e( 'Optional. Cuplora already works with matching rules. AI adds a personal reason to every pick. AI is off until you turn it on below.', 'cuplora' ); ?></p>
				</div>
			</div>

			<?php if ( 'ok' === $test ) : ?>
				<p class="sw-test is-ok"><?php esc_html_e( 'Connection works. Cuplora can talk to your AI provider.', 'cuplora' ); ?></p>
			<?php elseif ( false !== $test ) : ?>
				<p class="sw-test is-fail">
					<?php
					/* translators: %s: error message from the provider. */
					echo esc_html( sprintf( __( 'Connection failed: %s', 'cuplora' ), $test ) );
					?>
				</p>
			<?php endif; ?>

			<ol class="sw-ai-steps">
				<li class="<?php echo $connected ? 'is-done' : ''; ?>">
					<p class="sw-ai-way-title"><?php esc_html_e( 'Add an AI key in WordPress', 'cuplora' ); ?></p>
					<p class="sw-muted sw-small"><?php esc_html_e( 'Go to Settings → Connectors, pick a provider (for example OpenAI, Anthropic or Google), paste its API key and save. WordPress keeps the key, not Cuplora, and every AI plugin on your site can share it.', 'cuplora' ); ?></p>
					<?php if ( current_user_can( 'manage_options' ) ) : ?>
						<a class="sw-btn <?php echo $connected ? 'sw-btn-ghost' : 'sw-btn-primary'; ?>" href="<?php echo esc_url( self::connectors_url() ); ?>"><?php echo $connected ? esc_html__( 'Manage Connectors', 'cuplora' ) : esc_html__( 'Open Connectors', 'cuplora' ); ?> <span aria-hidden="true">&rarr;</span></a>
					<?php else : ?>
						<p class="sw-muted sw-small"><?php esc_html_e( 'Ask a site administrator to add the key.', 'cuplora' ); ?></p>
					<?php endif; ?>
				</li>
				<li class="<?php echo ! empty( $settings['use_ai'] ) ? 'is-done' : ''; ?>">
					<p class="sw-ai-way-title"><?php esc_html_e( 'Allow Cuplora to use AI', 'cuplora' ); ?></p>
					<label class="sw-switch">
						<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[use_ai]" value="1" <?php checked( 1, $settings['use_ai'] ); ?>>
						<span class="sw-switch-ui" aria-hidden="true"></span>
						<span>
							<strong><?php esc_html_e( 'Send quiz answers to my AI provider to write recommendations', 'cuplora' ); ?></strong>
							<span class="sw-muted sw-small sw-block"><?php esc_html_e( 'Only the shopper\'s quiz answers and a short list of your products (name, price, taste profile, short description) are sent. No names, emails, IP addresses or other personal data. Off by default.', 'cuplora' ); ?></span>
						</span>
					</label>
				</li>
			</ol>

			<?php if ( $connected ) : ?>
				<div class="sw-ai-actions">
					<a class="sw-btn sw-btn-ghost" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cuplora_test_ai' ), 'cuplora_test_ai' ) ); ?>"><?php esc_html_e( 'Test connection', 'cuplora' ); ?></a>
					<span class="sw-muted sw-small"><?php esc_html_e( 'Sends one tiny request to check that everything works.', 'cuplora' ); ?></span>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Icon picker: a hidden input plus a button that opens the icon grid.
	 *
	 * @param string $field        Input name.
	 * @param string $value        Chosen icon name ('' = default).
	 * @param string $default_icon Icon used when nothing is chosen.
	 */
	private static function icon_picker( $field, $value, $default_icon ) {
		$shown = '' !== $value ? $value : $default_icon;
		?>
		<span class="sw-icon-pick" data-icon-picker>
			<input type="hidden" name="<?php echo esc_attr( $field ); ?>" value="<?php echo esc_attr( $value ); ?>">
			<button type="button" class="sw-icon-btn" data-default="<?php echo esc_attr( $default_icon ); ?>" aria-label="<?php esc_attr_e( 'Choose icon', 'cuplora' ); ?>" aria-haspopup="true">
				<?php echo wp_kses( Cuplora_Icons::svg( $shown ), Cuplora_Icons::kses() ); ?>
			</button>
		</span>
		<?php
	}

	/**
	 * Product categories and tags for the "matches products in" selects.
	 *
	 * @return array<string, array<int, string>> Group label => ( term ID => name ).
	 */
	private static function term_groups() {
		$groups = array();
		foreach ( array(
			'product_cat' => __( 'Categories', 'cuplora' ),
			'product_tag' => __( 'Tags', 'cuplora' ),
		) as $taxonomy => $label ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'number'     => 300,
				)
			);
			if ( is_array( $terms ) && $terms ) {
				foreach ( $terms as $term ) {
					$groups[ $label ][ (int) $term->term_id ] = $term->name;
				}
			}
		}
		return $groups;
	}

	/**
	 * One answer row of a custom question.
	 *
	 * @param string $q      Question index in the form.
	 * @param string $a      Answer index in the form.
	 * @param array  $option Answer data.
	 * @param array  $groups Term groups.
	 */
	private static function render_custom_answer( $q, $a, array $option, array $groups ) {
		$base = self::OPTION . '[custom_questions][' . $q . '][options][' . $a . ']';
		?>
		<div class="sw-ca-row">
			<input type="hidden" name="<?php echo esc_attr( $base ); ?>[value]" value="<?php echo esc_attr( $option['value'] ); ?>">
			<div class="sw-ca-icon">
				<input type="text" class="sw-input sw-input-icon sw-only-emoji" maxlength="8" aria-label="<?php esc_attr_e( 'Emoji', 'cuplora' ); ?>" name="<?php echo esc_attr( $base ); ?>[emoji]" value="<?php echo esc_attr( $option['emoji'] ); ?>" placeholder="🙂">
				<span class="sw-only-line"><?php self::icon_picker( $base . '[line]', $option['line'], 'circle-help' ); ?></span>
			</div>
			<label class="sw-ca-text">
				<span class="sw-ca-label"><?php esc_html_e( 'Answer', 'cuplora' ); ?></span>
				<input type="text" class="sw-input" name="<?php echo esc_attr( $base ); ?>[label]" value="<?php echo esc_attr( $option['label'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. A gift for someone', 'cuplora' ); ?>">
			</label>
			<div class="sw-ca-terms">
				<span class="sw-ca-label"><?php esc_html_e( 'Recommend products from', 'cuplora' ); ?></span>
				<div class="sw-terms-pick" data-terms>
					<div class="sw-terms-field">
						<span class="sw-terms-chips" data-terms-chips></span>
						<button type="button" class="sw-terms-add" data-terms-toggle aria-expanded="false">
							<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
							<span data-terms-add-label><?php esc_html_e( 'Choose categories or tags', 'cuplora' ); ?></span>
						</button>
					</div>
					<div class="sw-terms-pop" hidden>
						<?php if ( $groups ) : ?>
							<div class="sw-terms-search-wrap">
								<span class="dashicons dashicons-search" aria-hidden="true"></span>
								<input type="search" class="sw-terms-search" placeholder="<?php esc_attr_e( 'Search categories and tags…', 'cuplora' ); ?>" aria-label="<?php esc_attr_e( 'Search categories and tags', 'cuplora' ); ?>">
							</div>
							<div class="sw-terms-list">
								<?php foreach ( $groups as $group => $terms ) : ?>
									<p class="sw-terms-group"><?php echo esc_html( $group ); ?></p>
									<?php $is_tag = __( 'Tags', 'cuplora' ) === $group; ?>
									<?php foreach ( $terms as $term_id => $term_name ) : ?>
										<label class="sw-terms-opt">
											<input type="checkbox" name="<?php echo esc_attr( $base ); ?>[terms][]" value="<?php echo esc_attr( $term_id ); ?>" data-name="<?php echo esc_attr( ( $is_tag ? '#' : '' ) . $term_name ); ?>" <?php checked( in_array( (int) $term_id, $option['terms'], true ) ); ?>>
											<span class="sw-terms-box" aria-hidden="true"></span>
											<span class="sw-terms-name"><?php echo esc_html( $term_name ); ?></span>
										</label>
									<?php endforeach; ?>
								<?php endforeach; ?>
								<p class="sw-terms-empty" hidden><?php esc_html_e( 'Nothing found.', 'cuplora' ); ?></p>
							</div>
							<div class="sw-terms-foot">
								<button type="button" class="sw-btn sw-btn-primary sw-btn-sm" data-terms-done><?php esc_html_e( 'Done', 'cuplora' ); ?></button>
							</div>
						<?php else : ?>
							<p class="sw-muted sw-small"><?php esc_html_e( 'No product categories or tags yet. Create some under Products first.', 'cuplora' ); ?></p>
						<?php endif; ?>
					</div>
				</div>
			</div>
			<button type="button" class="sw-ca-remove" data-remove=".sw-ca-row" aria-label="<?php esc_attr_e( 'Remove answer', 'cuplora' ); ?>" title="<?php esc_attr_e( 'Remove answer', 'cuplora' ); ?>">
				<span class="dashicons dashicons-trash" aria-hidden="true"></span>
			</button>
		</div>
		<?php
	}

	/**
	 * One custom question block.
	 *
	 * @param string $q        Question index in the form.
	 * @param array  $question Question data.
	 * @param array  $groups   Term groups.
	 */
	private static function render_custom_question( $q, array $question, array $groups ) {
		$base = self::OPTION . '[custom_questions][' . $q . ']';
		?>
		<details class="sw-qedit sw-cq" <?php echo '' === $question['label'] ? 'open' : ''; ?>>
			<summary>
				<span class="sw-qedit-num dashicons dashicons-editor-help" aria-hidden="true"></span>
				<span class="sw-qedit-title"><?php echo '' !== $question['label'] ? esc_html( $question['label'] ) : esc_html__( 'New question', 'cuplora' ); ?></span>
				<span class="sw-tag"><?php esc_html_e( 'Your question', 'cuplora' ); ?></span>
				<?php if ( '' !== $question['label'] && empty( $question['enabled'] ) ) : ?>
					<span class="sw-tag sw-tag-muted"><?php esc_html_e( 'Hidden', 'cuplora' ); ?></span>
				<?php endif; ?>
			</summary>
			<div class="sw-qedit-body sw-cq-body">
				<input type="hidden" name="<?php echo esc_attr( $base ); ?>[id]" value="<?php echo esc_attr( $question['id'] ); ?>">

				<div class="sw-cq-top">
					<label class="sw-switch sw-switch-sm">
						<input type="checkbox" name="<?php echo esc_attr( $base ); ?>[enabled]" value="1" <?php checked( ! empty( $question['enabled'] ) ); ?>>
						<span class="sw-switch-ui" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Ask this question', 'cuplora' ); ?></span>
					</label>
					<div class="sw-pills" role="radiogroup" aria-label="<?php esc_attr_e( 'When to ask it', 'cuplora' ); ?>">
						<span class="sw-pills-label"><?php esc_html_e( 'Ask it', 'cuplora' ); ?></span>
						<label><input type="radio" name="<?php echo esc_attr( $base ); ?>[position]" value="start" <?php checked( $question['position'], 'start' ); ?>><span><?php esc_html_e( 'First', 'cuplora' ); ?></span></label>
						<label><input type="radio" name="<?php echo esc_attr( $base ); ?>[position]" value="end" <?php checked( 'start' !== $question['position'] ); ?>><span><?php esc_html_e( 'Last', 'cuplora' ); ?></span></label>
					</div>
				</div>

				<label class="sw-cq-question">
					<span class="sw-label"><?php esc_html_e( 'Question shoppers will see', 'cuplora' ); ?></span>
					<span class="sw-input-lead">
						<span class="dashicons dashicons-format-chat" aria-hidden="true"></span>
						<input type="text" class="sw-input sw-input-lg" name="<?php echo esc_attr( $base ); ?>[label]" value="<?php echo esc_attr( $question['label'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Who is it for?', 'cuplora' ); ?>">
					</span>
				</label>

				<div class="sw-cq-answers-head">
					<span class="sw-label"><?php esc_html_e( 'Answers', 'cuplora' ); ?></span>
					<span class="sw-muted sw-small"><?php esc_html_e( 'Link each answer to categories or tags. When a shopper picks it, those products rank higher. AI also sees the answer.', 'cuplora' ); ?></span>
				</div>
				<div class="sw-ca" data-answers>
					<?php
					foreach ( $question['options'] as $a => $option ) {
						self::render_custom_answer( $q, (string) $a, $option, $groups );
					}
					?>
				</div>
				<button type="button" class="sw-add-answer" data-add-answer="<?php echo esc_attr( $q ); ?>">
					<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
					<?php esc_html_e( 'Add answer', 'cuplora' ); ?>
				</button>

				<div class="sw-cq-actions">
					<label class="sw-cq-any">
						<span class="sw-ca-label"><?php esc_html_e( 'Skip button text', 'cuplora' ); ?></span>
						<input type="text" class="sw-input" name="<?php echo esc_attr( $base ); ?>[any_label]" value="<?php echo esc_attr( $question['any_label'] ); ?>" placeholder="<?php esc_attr_e( 'No preference', 'cuplora' ); ?>">
					</label>
					<button type="button" class="sw-cq-delete" data-remove=".sw-cq">
						<span class="dashicons dashicons-trash" aria-hidden="true"></span>
						<?php esc_html_e( 'Delete question', 'cuplora' ); ?>
					</button>
				</div>
			</div>
		</details>
		<?php
	}

	/**
	 * The "Quiz texts" section: icon style, built-in wording, own questions, buttons.
	 *
	 * @param array $settings Settings.
	 */
	private function render_texts_section( array $settings ) {
		$name   = self::OPTION;
		$texts  = $settings['texts'];
		$hidden = $settings['hidden_questions'];
		$groups = self::term_groups();
		$empty  = array(
			'value' => '',
			'label' => '',
			'emoji' => '',
			'line'  => '',
			'terms' => array(),
		);
		?>
		<section class="sw-card" id="sw-texts" data-icon-style="<?php echo esc_attr( $settings['icon_style'] ); ?>">
			<div class="sw-section-head">
				<span class="sw-section-icon dashicons dashicons-editor-quote" aria-hidden="true"></span>
				<div>
					<h2><?php esc_html_e( 'Questions & texts', 'cuplora' ); ?></h2>
					<p class="sw-muted"><?php esc_html_e( 'Reword any question or answer, pick icons, hide questions, or add your own. Empty fields keep the original wording (shown in grey).', 'cuplora' ); ?></p>
				</div>
			</div>

			<p class="sw-label"><?php esc_html_e( 'Answer icons', 'cuplora' ); ?></p>
			<div class="sw-segmented sw-icon-style" role="radiogroup" aria-label="<?php esc_attr_e( 'Answer icons', 'cuplora' ); ?>">
				<?php
				foreach ( array(
					'line'  => __( 'Line icons', 'cuplora' ),
					'emoji' => __( 'Emoji', 'cuplora' ),
					'none'  => __( 'No icons', 'cuplora' ),
				) as $style => $label ) :
					?>
					<label>
						<input type="radio" name="<?php echo esc_attr( $name ); ?>[icon_style]" value="<?php echo esc_attr( $style ); ?>" <?php checked( $settings['icon_style'], $style ); ?>>
						<span><?php echo esc_html( $label ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
			<p class="sw-muted sw-small"><?php esc_html_e( 'Line icons look clean and professional and follow your accent colour.', 'cuplora' ); ?></p>

			<input type="hidden" name="<?php echo esc_attr( $name ); ?>[shown_questions][]" value="">
			<?php
			foreach ( Cuplora_Quiz::defaults() as $number => $question ) :
				$qid   = $question['id'];
				$label = ! empty( $texts[ 'q_' . $qid ] ) ? $texts[ 'q_' . $qid ] : $question['label'];
				?>
				<details class="sw-qedit">
					<summary>
						<span class="sw-qedit-num"><?php echo esc_html( number_format_i18n( $number + 1 ) ); ?></span>
						<span class="sw-qedit-title"><?php echo esc_html( $label ); ?></span>
						<?php if ( in_array( $qid, $hidden, true ) ) : ?>
							<span class="sw-tag sw-tag-muted"><?php esc_html_e( 'Hidden', 'cuplora' ); ?></span>
						<?php endif; ?>
					</summary>
					<div class="sw-qedit-body">
						<label class="sw-switch sw-switch-sm">
							<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[shown_questions][]" value="<?php echo esc_attr( $qid ); ?>" <?php checked( ! in_array( $qid, $hidden, true ) ); ?>>
							<span class="sw-switch-ui" aria-hidden="true"></span>
							<span><?php esc_html_e( 'Ask this question', 'cuplora' ); ?></span>
						</label>
						<label class="sw-field">
							<span class="sw-label"><?php esc_html_e( 'Question', 'cuplora' ); ?></span>
							<input type="text" class="sw-input" name="<?php echo esc_attr( $name ); ?>[texts][q_<?php echo esc_attr( $qid ); ?>]" value="<?php echo esc_attr( isset( $texts[ 'q_' . $qid ] ) ? $texts[ 'q_' . $qid ] : '' ); ?>" placeholder="<?php echo esc_attr( $question['label'] ); ?>">
						</label>
						<table class="sw-answers">
							<thead>
								<tr>
									<th scope="col"><?php esc_html_e( 'Icon', 'cuplora' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Answer text', 'cuplora' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $question['options'] as $value => $default ) : ?>
									<?php $okey = $qid . '_' . $value; ?>
									<tr>
										<td>
											<input type="text" class="sw-input sw-input-icon sw-only-emoji" aria-label="<?php esc_attr_e( 'Emoji', 'cuplora' ); ?>" name="<?php echo esc_attr( $name ); ?>[texts][i_<?php echo esc_attr( $okey ); ?>]" value="<?php echo esc_attr( isset( $texts[ 'i_' . $okey ] ) ? $texts[ 'i_' . $okey ] : '' ); ?>" placeholder="<?php echo esc_attr( Cuplora_Frontend::base_icon( $qid, $value ) ); ?>" maxlength="8">
											<span class="sw-only-line"><?php self::icon_picker( $name . '[texts][l_' . $okey . ']', isset( $texts[ 'l_' . $okey ] ) ? $texts[ 'l_' . $okey ] : '', Cuplora_Icons::default_line( $qid, $value ) ); ?></span>
										</td>
										<td><input type="text" class="sw-input" aria-label="<?php echo esc_attr( $default ); ?>" name="<?php echo esc_attr( $name ); ?>[texts][o_<?php echo esc_attr( $okey ); ?>]" value="<?php echo esc_attr( isset( $texts[ 'o_' . $okey ] ) ? $texts[ 'o_' . $okey ] : '' ); ?>" placeholder="<?php echo esc_attr( $default ); ?>"></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</details>
			<?php endforeach; ?>

			<p class="sw-label sw-own-title"><?php esc_html_e( 'Your own questions', 'cuplora' ); ?></p>
			<div data-custom-questions>
				<?php
				foreach ( $settings['custom_questions'] as $index => $question ) {
					self::render_custom_question( (string) $index, $question, $groups );
				}
				?>
			</div>
			<button type="button" class="sw-btn sw-btn-ghost sw-add-question" data-add-question><?php esc_html_e( '+ Add a question', 'cuplora' ); ?></button>
			<?php if ( ! $groups ) : ?>
				<p class="sw-muted sw-small"><?php esc_html_e( 'Tip: create product categories or tags first, so each answer can point to the right products.', 'cuplora' ); ?></p>
			<?php endif; ?>

			<template id="sw-cq-template">
				<?php
				self::render_custom_question(
					'__Q__',
					array(
						'id'        => '',
						'enabled'   => true,
						'label'     => '',
						'position'  => 'end',
						'any_label' => '',
						'options'   => array(
							'__A__' => $empty,
						),
					),
					$groups
				);
				?>
			</template>
			<template id="sw-ca-template">
				<?php self::render_custom_answer( '__Q__', '__A__', $empty, $groups ); ?>
			</template>

			<details class="sw-qedit sw-ui-texts">
				<summary>
					<span class="sw-qedit-num dashicons dashicons-button" aria-hidden="true"></span>
					<span class="sw-qedit-title"><?php esc_html_e( 'Buttons and messages', 'cuplora' ); ?></span>
				</summary>
				<div class="sw-qedit-body sw-ui-grid">
					<?php foreach ( Cuplora_Frontend::ui_defaults() as $key => $item ) : ?>
						<label class="sw-field">
							<span class="sw-label"><?php echo esc_html( $item['label'] ); ?></span>
							<input type="text" class="sw-input" name="<?php echo esc_attr( $name ); ?>[texts][ui_<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( isset( $texts[ 'ui_' . $key ] ) ? $texts[ 'ui_' . $key ] : '' ); ?>" placeholder="<?php echo esc_attr( $item['default'] ); ?>">
						</label>
					<?php endforeach; ?>
				</div>
			</details>
		</section>
		<?php
	}

	/**
	 * Renders the settings page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$settings   = self::get();
		$name       = self::OPTION;
		$categories = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		$page       = Cuplora_Setup::advisor_page();
		$currency   = get_woocommerce_currency_symbol();
		?>
		<div class="wrap sw-wrap sw-settings">
			<?php Cuplora_Admin::render_header( 'cuplora-settings' ); ?>

			<div class="sw-toolbar">
				<div>
					<h1 class="sw-page-title"><?php esc_html_e( 'Settings', 'cuplora' ); ?></h1>
					<p class="sw-muted"><?php esc_html_e( 'Choose how Cuplora recommends products and how the advisor looks in your shop.', 'cuplora' ); ?></p>
				</div>
			</div>

			<?php settings_errors(); ?>

			<form action="options.php" method="post" class="sw-settings-form">
				<?php settings_fields( 'cuplora' ); ?>

				<div class="sw-settings-grid">
					<div class="sw-settings-main">

						<section class="sw-card">
							<div class="sw-section-head">
								<span class="sw-section-icon dashicons dashicons-admin-network" aria-hidden="true"></span>
								<div>
									<h2><?php esc_html_e( 'AI', 'cuplora' ); ?></h2>
									<p class="sw-muted"><?php esc_html_e( 'Optional AI-written reasons for each recommendation.', 'cuplora' ); ?></p>
								</div>
							</div>
							<?php self::render_ai_card(); ?>
						</section>

						<section class="sw-card">
							<div class="sw-section-head">
								<span class="sw-section-icon dashicons dashicons-products" aria-hidden="true"></span>
								<div>
									<h2><?php esc_html_e( 'Recommendations', 'cuplora' ); ?></h2>
									<p class="sw-muted"><?php esc_html_e( 'Which products can be suggested, and how many.', 'cuplora' ); ?></p>
								</div>
							</div>

							<p class="sw-label"><?php esc_html_e( 'Recommend products from', 'cuplora' ); ?></p>
							<?php if ( is_array( $categories ) && $categories ) : ?>
								<div class="sw-chip-select">
									<?php foreach ( $categories as $term ) : ?>
										<label class="sw-chip-option">
											<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[categories][]" value="<?php echo esc_attr( $term->term_id ); ?>" <?php checked( in_array( (int) $term->term_id, array_map( 'intval', $settings['categories'] ), true ) ); ?>>
											<span><?php echo esc_html( $term->name ); ?> <em><?php echo esc_html( number_format_i18n( (int) $term->count ) ); ?></em></span>
										</label>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
							<p class="sw-muted sw-small"><?php esc_html_e( 'Nothing selected means every category.', 'cuplora' ); ?></p>

							<p class="sw-label"><?php esc_html_e( 'Products shown per shopper', 'cuplora' ); ?></p>
							<div class="sw-segmented" role="radiogroup" aria-label="<?php esc_attr_e( 'Products shown per shopper', 'cuplora' ); ?>">
								<?php foreach ( array( 1, 2, 3, 4, 5, 6 ) as $count ) : ?>
									<label>
										<input type="radio" name="<?php echo esc_attr( $name ); ?>[max_results]" value="<?php echo esc_attr( $count ); ?>" <?php checked( (int) $settings['max_results'], $count ); ?>>
										<span><?php echo esc_html( number_format_i18n( $count ) ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>

							<p class="sw-label"><?php esc_html_e( 'Budget answers', 'cuplora' ); ?></p>
							<div class="sw-budget">
								<div class="sw-budget-band">
									<span class="sw-small sw-muted"><?php esc_html_e( 'Budget-friendly', 'cuplora' ); ?></span>
									<label class="sw-input-affix">
										<span><?php esc_html_e( 'up to', 'cuplora' ); ?> <?php echo esc_html( html_entity_decode( $currency, ENT_QUOTES, 'UTF-8' ) ); ?></span>
										<input type="number" step="0.01" min="0" name="<?php echo esc_attr( $name ); ?>[budget_low]" value="<?php echo esc_attr( $settings['budget_low'] ); ?>" aria-label="<?php esc_attr_e( 'Budget-friendly up to', 'cuplora' ); ?>">
									</label>
								</div>
								<div class="sw-budget-band">
									<span class="sw-small sw-muted"><?php esc_html_e( 'Mid-range', 'cuplora' ); ?></span>
									<span class="sw-budget-mid"><?php esc_html_e( 'everything in between', 'cuplora' ); ?></span>
								</div>
								<div class="sw-budget-band">
									<span class="sw-small sw-muted"><?php esc_html_e( 'Treat myself', 'cuplora' ); ?></span>
									<label class="sw-input-affix">
										<span><?php esc_html_e( 'from', 'cuplora' ); ?> <?php echo esc_html( html_entity_decode( $currency, ENT_QUOTES, 'UTF-8' ) ); ?></span>
										<input type="number" step="0.01" min="0" name="<?php echo esc_attr( $name ); ?>[budget_high]" value="<?php echo esc_attr( $settings['budget_high'] ); ?>" aria-label="<?php esc_attr_e( 'Treat myself from', 'cuplora' ); ?>">
									</label>
								</div>
							</div>
						</section>

						<?php $this->render_texts_section( $settings ); ?>

						<section class="sw-card">
							<div class="sw-section-head">
								<span class="sw-section-icon dashicons dashicons-art" aria-hidden="true"></span>
								<div>
									<h2><?php esc_html_e( 'Appearance', 'cuplora' ); ?></h2>
									<p class="sw-muted"><?php esc_html_e( 'What shoppers see. The preview updates as you type.', 'cuplora' ); ?></p>
								</div>
							</div>
							<div class="sw-appearance">
								<div class="sw-fields">
									<label class="sw-field">
										<span class="sw-label"><?php esc_html_e( 'Title', 'cuplora' ); ?></span>
										<input type="text" class="sw-input" data-preview="title" name="<?php echo esc_attr( $name ); ?>[title]" value="<?php echo esc_attr( $settings['title'] ); ?>">
									</label>
									<label class="sw-field">
										<span class="sw-label"><?php esc_html_e( 'Intro text', 'cuplora' ); ?></span>
										<textarea class="sw-input" rows="3" data-preview="intro" name="<?php echo esc_attr( $name ); ?>[intro]"><?php echo esc_textarea( $settings['intro'] ); ?></textarea>
									</label>
									<label class="sw-field sw-field-inline">
										<span class="sw-label"><?php esc_html_e( 'Accent colour', 'cuplora' ); ?></span>
										<input type="color" data-preview="accent" name="<?php echo esc_attr( $name ); ?>[accent]" value="<?php echo esc_attr( $settings['accent'] ); ?>">
									</label>
								</div>
								<div class="sw-preview" id="sw-preview" style="--cuplora-accent:<?php echo esc_attr( $settings['accent'] ); ?>">
									<span class="sw-preview-tag"><?php esc_html_e( 'Preview', 'cuplora' ); ?></span>
									<p class="sw-preview-title" data-preview-target="title"><?php echo esc_html( $settings['title'] ); ?></p>
									<p class="sw-preview-intro" data-preview-target="intro"><?php echo esc_html( $settings['intro'] ); ?></p>
									<p class="sw-preview-q"><?php esc_html_e( 'What would you like to drink?', 'cuplora' ); ?></p>
									<div class="sw-preview-options">
										<span class="is-on"><?php esc_html_e( 'Coffee', 'cuplora' ); ?></span>
										<span><?php esc_html_e( 'Tea', 'cuplora' ); ?></span>
										<span><?php esc_html_e( 'Surprise me', 'cuplora' ); ?></span>
									</div>
								</div>
							</div>
						</section>

						<section class="sw-card">
							<div class="sw-section-head">
								<span class="sw-section-icon dashicons dashicons-shield" aria-hidden="true"></span>
								<div>
									<h2><?php esc_html_e( 'Limits', 'cuplora' ); ?></h2>
									<p class="sw-muted"><?php esc_html_e( 'Keeps AI costs predictable and stops abuse.', 'cuplora' ); ?></p>
								</div>
							</div>
							<label class="sw-input-affix sw-input-wide">
								<input type="number" min="0" name="<?php echo esc_attr( $name ); ?>[rate_limit]" value="<?php echo esc_attr( $settings['rate_limit'] ); ?>" aria-label="<?php esc_attr_e( 'Requests per visitor per hour', 'cuplora' ); ?>">
								<span><?php esc_html_e( 'recommendations per visitor per hour (0 = no limit)', 'cuplora' ); ?></span>
							</label>
						</section>
					</div>

					<aside class="sw-settings-side">
						<div class="sw-card">
							<p class="sw-side-title"><?php esc_html_e( 'Show the advisor in your shop', 'cuplora' ); ?></p>
							<?php if ( $page ) : ?>
								<p class="sw-muted sw-small">
									<?php
									/* translators: 1: page title, 2: page status. */
									echo esc_html( sprintf( __( 'Page "%1$s" is %2$s.', 'cuplora' ), get_the_title( $page ), strtolower( get_post_status_object( $page->post_status )->label ) ) );
									?>
								</p>
								<div class="sw-side-actions">
									<a class="sw-btn sw-btn-ghost" href="<?php echo esc_url( (string) get_edit_post_link( $page->ID ) ); ?>"><?php echo 'publish' === $page->post_status ? esc_html__( 'Edit page', 'cuplora' ) : esc_html__( 'Edit & publish', 'cuplora' ); ?></a>
									<?php if ( 'publish' === $page->post_status ) : ?>
										<a class="sw-btn sw-btn-ghost" href="<?php echo esc_url( get_permalink( $page ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'cuplora' ); ?></a>
									<?php endif; ?>
								</div>
							<?php else : ?>
								<p class="sw-muted sw-small"><?php esc_html_e( 'Let Cuplora create a page with the advisor on it.', 'cuplora' ); ?></p>
								<a class="sw-btn sw-btn-ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=cuplora-setup&step=4' ) ); ?>"><?php esc_html_e( 'Create advisor page', 'cuplora' ); ?></a>
							<?php endif; ?>
							<hr class="sw-hr">
							<p class="sw-muted sw-small"><?php esc_html_e( 'Or place it anywhere: in Elementor search for the "Cuplora Advisor" widget, in the block editor add the "Cuplora Advisor" block, or paste this shortcode:', 'cuplora' ); ?></p>
							<div class="sw-copy">
								<code id="sw-shortcode">[cuplora_advisor]</code>
								<button type="button" class="sw-copy-btn" data-copy="#sw-shortcode" data-done="<?php esc_attr_e( 'Copied', 'cuplora' ); ?>"><?php esc_html_e( 'Copy', 'cuplora' ); ?></button>
							</div>
							<details class="sw-advanced sw-shortcode-help">
								<summary><?php esc_html_e( 'Customise the shortcode', 'cuplora' ); ?></summary>
								<p class="sw-muted sw-small"><?php esc_html_e( 'Add any of these options inside the brackets:', 'cuplora' ); ?></p>
								<table class="sw-attr-table">
									<tbody>
										<tr><td><code>style</code></td><td><?php esc_html_e( 'card, minimal or dark', 'cuplora' ); ?></td></tr>
										<tr><td><code>icon_style</code></td><td><?php esc_html_e( 'line, emoji or none', 'cuplora' ); ?></td></tr>
										<tr><td><code>align</code></td><td><?php esc_html_e( 'left or center', 'cuplora' ); ?></td></tr>
										<tr><td><code>accent</code></td><td><?php esc_html_e( 'a colour, e.g. #2a6f4e', 'cuplora' ); ?></td></tr>
										<tr><td><code>columns</code></td><td><?php esc_html_e( '1, 2 or 3 result columns', 'cuplora' ); ?></td></tr>
										<tr><td><code>radius</code></td><td><?php esc_html_e( 'corner roundness in px, e.g. 8', 'cuplora' ); ?></td></tr>
										<tr><td><code>max_width</code></td><td><?php esc_html_e( 'e.g. 900px or 100%', 'cuplora' ); ?></td></tr>
										<tr><td><code>title</code>, <code>intro</code>, <code>badge</code></td><td><?php esc_html_e( 'your own text', 'cuplora' ); ?></td></tr>
										<tr><td><code>show_title</code>, <code>show_intro</code>, <code>show_badge</code>, <code>show_progress</code>, <code>show_icons</code></td><td><?php esc_html_e( 'yes or no', 'cuplora' ); ?></td></tr>
										<tr><td><code>class</code></td><td><?php esc_html_e( 'extra CSS class for your own styles', 'cuplora' ); ?></td></tr>
									</tbody>
								</table>
								<p class="sw-muted sw-small"><?php esc_html_e( 'Example:', 'cuplora' ); ?></p>
								<code class="sw-code sw-code-block">[cuplora_advisor style="minimal" align="center" accent="#2a6f4e" show_title="no"]</code>
							</details>
						</div>

						<div class="sw-card">
							<p class="sw-side-title"><?php esc_html_e( 'Tag your products', 'cuplora' ); ?></p>
							<?php $counts = Cuplora_Product_Meta::tagged_counts(); ?>
							<p class="sw-muted sw-small">
								<?php
								/* translators: 1: tagged products, 2: all products. */
								echo esc_html( sprintf( __( '%1$s of %2$s products have a taste profile.', 'cuplora' ), number_format_i18n( $counts['tagged'] ), number_format_i18n( $counts['total'] ) ) );
								?>
							</p>
							<div class="sw-bar"><span style="width:<?php echo esc_attr( $counts['total'] ? round( $counts['tagged'] / $counts['total'] * 100 ) : 0 ); ?>%"></span></div>
							<p class="sw-muted sw-small"><?php esc_html_e( 'Tagged products get much better matches.', 'cuplora' ); ?></p>
							<a class="sw-btn sw-btn-ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=cuplora-setup&step=3' ) ); ?>"><?php esc_html_e( 'Quick-tag products', 'cuplora' ); ?></a>
						</div>

						<div class="sw-card">
							<p class="sw-side-title"><?php esc_html_e( 'Need a hand?', 'cuplora' ); ?></p>
							<p class="sw-muted sw-small"><?php esc_html_e( 'The setup guide walks you through AI, products and placing the advisor, step by step.', 'cuplora' ); ?></p>
							<a class="sw-btn sw-btn-ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=cuplora-setup' ) ); ?>"><?php esc_html_e( 'Run the setup guide again', 'cuplora' ); ?></a>
						</div>
					</aside>
				</div>

				<div class="sw-savebar">
					<span class="sw-muted sw-small"><?php esc_html_e( 'Changes apply to your shop straight away.', 'cuplora' ); ?></span>
					<button type="submit" class="sw-btn sw-btn-primary"><?php esc_html_e( 'Save settings', 'cuplora' ); ?></button>
				</div>
			</form>
		</div>
		<?php
	}
}
