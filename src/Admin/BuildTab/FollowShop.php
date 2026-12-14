<?php
/**
 * The Build tab's one step that puts every feature of a kit on the shop's defaults.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A kit set up before 1.10.0 keeps each of its twelve features as its own (D-2495, D-2542), so the shop's defaults
 * reach it only where its Build tab says Shop default, one list at a time. The Layout card's box, **Use the shop's
 * defaults**, puts every one on them in one save (Cowork's 1.10.0 review, #347, D-3270). It is ticked while every
 * feature follows the shop; ticked on a save, each feature is sent as Shop default whatever its own list says, and
 * unticked, the lists decide. Nothing of it is stored: the kit's list of what follows the shop is what it reads.
 * A class of its own, as `Layout`, `Switches` and `ShopChoice` shipped in earlier releases gain no member (D-1351).
 *
 * @since 1.11.0
 */
final class FollowShop {

	/**
	 * The box's key among the settings the tab sends, and its field's id in the admin kit.
	 *
	 * @since 1.11.0
	 */
	public const string KEY = 'follow_shop';

	/**
	 * What the tab sent, with every feature as Shop default where the box was ticked, and the box taken out.
	 *
	 * @since 1.11.0
	 *
	 * @param array<mixed> $sent The tab's fields, each as plain text.
	 * @return array<mixed>
	 */
	public static function sent( array $sent ): array {
		$settings = $sent['settings'] ?? null;
		if ( ! is_array( $settings ) ) {
			return $sent;
		}
		$ticked = '1' === ( $settings[ self::KEY ] ?? null );
		unset( $settings[ self::KEY ] );
		if ( $ticked ) {
			$settings = array_fill_keys( ShopSwitches::SWITCHES, ShopSwitches::SHOP ) + $settings;
		}
		$sent['settings'] = $settings;
		return $sent;
	}

	/**
	 * The box in the admin kit's form, ticked while every feature follows the shop.
	 *
	 * @since 1.11.0
	 *
	 * @param array<mixed> $settings The settings document to show.
	 */
	public static function field( array $settings ): Field {
		return Cards::toggle( self::KEY, 'settings.' . self::KEY, self::label(), self::value( $settings ) )
			->help( /* translators: A field's help, 140 characters at most. */ __( 'Every feature in this card and the 3D view card follows the shop\'s defaults, set under WooCommerce > Settings > Builder.', 'creative-skateboard-builder' ) );
	}

	/**
	 * A feature's list in the admin kit's form, shown while the box is unticked: ticked, the box decides.
	 *
	 * @since 1.11.0
	 *
	 * @param Field $field The feature's list.
	 */
	public static function hidden( Field $field ): Field {
		return $field->visibleWhen( self::KEY, array( 'false' ) );
	}

	/**
	 * The box with no script, as the tab's fields draw it.
	 *
	 * @since 1.11.0
	 *
	 * @param Fields       $fields   Draws the fields.
	 * @param array<mixed> $settings The settings document to show.
	 * @return array<string, mixed>
	 */
	public static function box( Fields $fields, array $settings ): array {
		return $fields->field(
			Cards::at( 'settings.' . self::KEY ),
			Cards::name( 'settings.' . self::KEY ),
			self::label(),
			'checkbox',
			self::value( $settings ),
			array( 'note' => __( 'Ticked, every feature in this card and the 3D view card follows the shop\'s defaults, whatever its own list says. The defaults are set under WooCommerce > Settings > Builder, in Kit features.', 'creative-skateboard-builder' ) )
		);
	}

	/**
	 * The box's label.
	 */
	private static function label(): string {
		return __( 'Use the shop\'s defaults', 'creative-skateboard-builder' );
	}

	/**
	 * The box's value: `1` while every feature follows the shop.
	 *
	 * @param array<mixed> $settings The settings document to show.
	 */
	private static function value( array $settings ): string {
		return array() === array_diff( ShopSwitches::SWITCHES, ShopSwitches::follows( $settings ) ) ? '1' : '';
	}
}
