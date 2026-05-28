<?php
/**
 * Plugin Name: AI Model Changer
 * Plugin URI: https://wpwork.shop/
 * Description: Adds a Settings page for overriding preferred AI models used by the WordPress AI plugin.
 * Version: 0.1.2
 * Author: Karol K
 * Author URI: https://wpwork.shop/
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Text Domain: ai-model-changer
 *
 * @package AIModelChanger
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AI_MODEL_CHANGER_OPTION = 'ai_model_changer_models';

/**
 * Returns the supported model preference categories.
 *
 * @return array<string, array{label: string, filter: string, description: string}>
 */
function ai_model_changer_get_categories(): array {
	return array(
		'text'   => array(
			'label'       => __( 'Text generation', 'ai-model-changer' ),
			'filter'      => 'wpai_preferred_text_models',
			'description' => __( 'Used by text-based experiments such as Content Resizing, Title Generation, Excerpt Generation, Summarization, Meta Description, Editorial Notes, Editorial Updates, and Content Classification.', 'ai-model-changer' ),
		),
		'image'  => array(
			'label'       => __( 'Image generation', 'ai-model-changer' ),
			'filter'      => 'wpai_preferred_image_models',
			'description' => __( 'Used by image generation features.', 'ai-model-changer' ),
		),
		'vision' => array(
			'label'       => __( 'Vision', 'ai-model-changer' ),
			'filter'      => 'wpai_preferred_vision_models',
			'description' => __( 'Used by image understanding features such as alt text generation.', 'ai-model-changer' ),
		),
	);
}

/**
 * Returns supported providers for the UI and sanitization.
 *
 * @return array<string, string>
 */
function ai_model_changer_get_providers(): array {
	return array(
		'anthropic' => __( 'Anthropic', 'ai-model-changer' ),
		'google'    => __( 'Google', 'ai-model-changer' ),
		'openai'    => __( 'OpenAI', 'ai-model-changer' ),
	);
}

/**
 * Sanitizes the settings option.
 *
 * @param mixed $value Raw option value.
 * @return array<string, array{provider: string, model: string}>
 */
function ai_model_changer_sanitize_option( $value ): array {
	$sanitized  = array();
	$categories = ai_model_changer_get_categories();
	$providers  = ai_model_changer_get_providers();

	foreach ( $categories as $category_id => $category ) {
		$raw_provider = '';
		$raw_model    = '';

		if ( is_array( $value ) && isset( $value[ $category_id ] ) && is_array( $value[ $category_id ] ) ) {
			$raw_provider = isset( $value[ $category_id ]['provider'] ) ? sanitize_key( (string) $value[ $category_id ]['provider'] ) : '';
			$raw_model    = isset( $value[ $category_id ]['model'] ) ? sanitize_text_field( wp_unslash( (string) $value[ $category_id ]['model'] ) ) : '';
		}

		$provider = array_key_exists( $raw_provider, $providers ) ? $raw_provider : '';
		$model    = trim( $raw_model );

		if ( '' === $provider || '' === $model ) {
			$sanitized[ $category_id ] = array(
				'provider' => '',
				'model'    => '',
			);
			continue;
		}

		$sanitized[ $category_id ] = array(
			'provider' => $provider,
			'model'    => $model,
		);
	}

	return $sanitized;
}

/**
 * Gets the saved option with normalized category keys.
 *
 * @return array<string, array{provider: string, model: string}>
 */
function ai_model_changer_get_option(): array {
	$option = get_option( AI_MODEL_CHANGER_OPTION, array() );

	return ai_model_changer_sanitize_option( $option );
}

/**
 * Registers the plugin setting.
 */
function ai_model_changer_register_settings(): void {
	register_setting(
		'ai_model_changer',
		AI_MODEL_CHANGER_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'ai_model_changer_sanitize_option',
			'default'           => array(),
		)
	);
}
add_action( 'admin_init', 'ai_model_changer_register_settings' );

/**
 * Registers the Settings submenu page.
 */
function ai_model_changer_register_page(): void {
	add_options_page(
		__( 'AI Models', 'ai-model-changer' ),
		__( 'AI Models', 'ai-model-changer' ),
		'manage_options',
		'ai-model-changer',
		'ai_model_changer_render_page'
	);
}
add_action( 'admin_menu', 'ai_model_changer_register_page' );

/**
 * Enqueues admin assets for the plugin settings page.
 *
 * @param string $hook_suffix Current admin page hook suffix.
 */
function ai_model_changer_enqueue_admin_assets( string $hook_suffix ): void {
	if ( 'settings_page_ai-model-changer' !== $hook_suffix ) {
		return;
	}

	wp_enqueue_style( 'dashicons' );
	wp_enqueue_style(
		'ai-model-changer-admin',
		plugin_dir_url( __FILE__ ) . 'assets/admin.css',
		array( 'dashicons' ),
		'0.1.1'
	);
}
add_action( 'admin_enqueue_scripts', 'ai_model_changer_enqueue_admin_assets' );

/**
 * Moves the AI Models page directly after the AI plugin's Settings page.
 */
function ai_model_changer_reorder_settings_page(): void {
	global $submenu;

	if ( empty( $submenu['options-general.php'] ) || ! is_array( $submenu['options-general.php'] ) ) {
		return;
	}

	$settings_submenu = $submenu['options-general.php'];
	$target_index     = null;
	$current_index    = null;

	foreach ( $settings_submenu as $index => $item ) {
		if ( ! is_array( $item ) || ! isset( $item[2] ) ) {
			continue;
		}

		if ( 'ai-wp-admin' === $item[2] || 'ai' === $item[2] ) {
			$target_index = (int) $index;
		}

		if ( 'ai-model-changer' === $item[2] ) {
			$current_index = (int) $index;
		}
	}

	if ( null === $target_index || null === $current_index ) {
		return;
	}

	$settings_submenu = array_values( $settings_submenu );
	$item_to_move     = array_splice( $settings_submenu, $current_index, 1 );

	if ( empty( $item_to_move ) ) {
		return;
	}

	if ( $current_index < $target_index ) {
		--$target_index;
	}

	array_splice( $settings_submenu, $target_index + 1, 0, $item_to_move );

	$submenu['options-general.php'] = $settings_submenu;
}
add_action( 'admin_menu', 'ai_model_changer_reorder_settings_page', PHP_INT_MAX );

/**
 * Applies a saved override to a preferred model list.
 *
 * @param array<int, array{string, string}> $models      Existing preferred models.
 * @param string                            $category_id Category ID.
 * @return array<int, array{string, string}>
 */
function ai_model_changer_apply_override( array $models, string $category_id ): array {
	$options = ai_model_changer_get_option();

	if (
		empty( $options[ $category_id ]['provider'] ) ||
		empty( $options[ $category_id ]['model'] )
	) {
		return $models;
	}

	$override = array(
		$options[ $category_id ]['provider'],
		$options[ $category_id ]['model'],
	);

	$filtered_models = array_values(
		array_filter(
			$models,
			static function ( $model ) use ( $override ): bool {
				return ! is_array( $model ) || $model !== $override;
			}
		)
	);

	array_unshift( $filtered_models, $override );

	return $filtered_models;
}

add_filter(
	'wpai_preferred_text_models',
	static function ( array $models ): array {
		return ai_model_changer_apply_override( $models, 'text' );
	}
);

add_filter(
	'wpai_preferred_image_models',
	static function ( array $models ): array {
		return ai_model_changer_apply_override( $models, 'image' );
	}
);

add_filter(
	'wpai_preferred_vision_models',
	static function ( array $models ): array {
		return ai_model_changer_apply_override( $models, 'vision' );
	}
);

/**
 * Renders one category row.
 *
 * @param string                $category_id Category ID.
 * @param array<string, string> $category    Category data.
 * @param array<string, mixed>  $settings    Saved settings.
 */
function ai_model_changer_render_category_row( string $category_id, array $category, array $settings ): void {
	$providers = ai_model_changer_get_providers();
	$provider  = isset( $settings[ $category_id ]['provider'] ) ? (string) $settings[ $category_id ]['provider'] : '';
	$model     = isset( $settings[ $category_id ]['model'] ) ? (string) $settings[ $category_id ]['model'] : '';
	$is_custom = '' !== $provider && '' !== $model;
	$icons     = array(
		'text'   => 'dashicons-format-chat',
		'image'  => 'dashicons-format-image',
		'vision' => 'dashicons-visibility',
	);
	?>
	<section class="ai-model-changer-card ai-model-changer-card--<?php echo esc_attr( $category_id ); ?>">
		<header class="ai-model-changer-card__header">
			<span class="ai-model-changer-card__icon dashicons <?php echo esc_attr( $icons[ $category_id ] ?? 'dashicons-admin-generic' ); ?>" aria-hidden="true"></span>
			<div>
				<h2><?php echo esc_html( $category['label'] ); ?></h2>
				<p><?php echo esc_html( $category['description'] ); ?></p>
			</div>
			<span class="ai-model-changer-current">
				<strong><?php esc_html_e( 'Current:', 'ai-model-changer' ); ?></strong>
				<?php if ( $is_custom ) : ?>
					<?php echo esc_html( $providers[ $provider ] ?? $provider ); ?> /
					<code><?php echo esc_html( $model ); ?></code>
				<?php else : ?>
					<?php esc_html_e( 'Default', 'ai-model-changer' ); ?>
				<?php endif; ?>
			</span>
		</header>

		<div class="ai-model-changer-card__fields">
			<div class="ai-model-changer-field">
				<label for="ai-model-changer-<?php echo esc_attr( $category_id ); ?>-provider">
					<?php esc_html_e( 'Provider', 'ai-model-changer' ); ?>
				</label>
				<select
					id="ai-model-changer-<?php echo esc_attr( $category_id ); ?>-provider"
					name="<?php echo esc_attr( AI_MODEL_CHANGER_OPTION ); ?>[<?php echo esc_attr( $category_id ); ?>][provider]"
				>
					<option value=""><?php esc_html_e( 'Default', 'ai-model-changer' ); ?></option>
					<?php foreach ( $providers as $provider_value => $provider_label ) : ?>
						<option value="<?php echo esc_attr( $provider_value ); ?>" <?php selected( $provider, $provider_value ); ?>>
							<?php echo esc_html( $provider_label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="ai-model-changer-field">
				<label for="ai-model-changer-<?php echo esc_attr( $category_id ); ?>-model">
					<?php esc_html_e( 'Model', 'ai-model-changer' ); ?>
				</label>
				<input
					type="text"
					id="ai-model-changer-<?php echo esc_attr( $category_id ); ?>-model"
					name="<?php echo esc_attr( AI_MODEL_CHANGER_OPTION ); ?>[<?php echo esc_attr( $category_id ); ?>][model]"
					value="<?php echo esc_attr( $model ); ?>"
					class="regular-text"
					placeholder="<?php esc_attr_e( 'Default', 'ai-model-changer' ); ?>"
				/>
			</div>
		</div>
		<p class="description">
			<?php esc_html_e( 'Leave either field empty to use the original default preference list.', 'ai-model-changer' ); ?>
		</p>
	</section>
	<?php
}

/**
 * Renders the Settings page.
 */
function ai_model_changer_render_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$categories = ai_model_changer_get_categories();
	$settings   = ai_model_changer_get_option();
	?>
	<div class="wrap">
		<div class="ai-model-changer-page">
			<h1><?php esc_html_e( 'AI Models', 'ai-model-changer' ); ?></h1>
			<p>
				<?php esc_html_e( 'Choose a preferred provider and model for each AI model category. Custom models are tried first, and the original AI plugin defaults remain available as fallbacks.', 'ai-model-changer' ); ?>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'ai_model_changer' ); ?>

				<div class="ai-model-changer-cards">
					<?php
					foreach ( $categories as $category_id => $category ) {
						ai_model_changer_render_category_row( $category_id, $category, $settings );
					}
					?>
				</div>

				<?php submit_button(); ?>
			</form>
		</div>
	</div>
	<?php
}
