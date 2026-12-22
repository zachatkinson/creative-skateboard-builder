<?php
/**
 * The plugin's category of abilities.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Abilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The category the plugin's four abilities sit in (WordPress's Abilities API): its name and its registration, which
 * until 1.13.0 the catalogue check's ability held beside its own (the 1.13.0 whole read's W6-10, D-3920). That ability
 * still hooks it, so no Hookable more is built at boot in every request; `CatalogueCheckAbility::CATEGORY` keeps the
 * name for 1.12.0's `BuildAbility`, which reads it.
 *
 * @since 1.13.0
 */
final class AbilityCategory {

	/**
	 * The category's name.
	 *
	 * @since 1.13.0
	 */
	public const string NAME = 'creative-skateboard-builder';

	/**
	 * Register the category, on `wp_abilities_api_categories_init`.
	 *
	 * @since 1.13.0
	 */
	public static function register(): void {
		wp_register_ability_category(
			self::NAME,
			array(
				'label'       => __( 'Creative Skateboard Builder', 'creative-skateboard-builder' ),
				'description' => __( 'The skateboard builder: what keeps a part out of it, and what a build fits and costs.', 'creative-skateboard-builder' ),
			)
		);
	}
}
