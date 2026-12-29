<?php
/**
 * A kit's line's fit warnings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Front\BuilderAddress;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\KitAddress;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Words\WarningWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the engine warns of in a build in the cart, an entry a slot under the kit's line: the slot's label, and the words
 * the step's card and the review say, "Wheels: Needs ¼″ risers with your trucks", or on risers too thin "Risers: Too
 * thin for your wheels, which need ¼″" (`WarningWords`, D-4117). R3's warning links to the risers step, with the build in the address as Edit build has it, so risers picked there take this build's place
 * (#410, D-4095). A warning never keeps the build from the cart; this only says it.
 *
 * @since 1.14.0
 */
final class KitLineFits {

	/**
	 * The entries, one a warned slot, in step order.
	 *
	 * @since 1.14.0
	 *
	 * @param Build                                  $build    The line's build.
	 * @param Kit                                    $kit      Its kit.
	 * @param BuilderAddress|null                    $address  Where each kit's builder is, or none.
	 * @param string                                 $name     The line's name, with its place among its kit's builds
	 *                                                         where the cart holds more than one (#412).
	 * @param array<string, non-empty-list<Finding>> $warnings The engine's warnings, by slot.
	 * @return list<array{key: string, value: string, display: string, raw_key: string}>
	 */
	public static function of( Build $build, Kit $kit, ?BuilderAddress $address, string $name, array $warnings ): array {
		$entries = array();
		foreach ( $warnings as $slot => $found ) {
			$said = WarningWords::said( $found[0], $slot );
			$link = self::link( $build, $kit, $address, $name, $found[0] );
			/* translators: 1: what a part of the build needs, such as "Needs ¼″ risers with your trucks". 2: a link to the step that has it, "Choose risers". */
			$display   = '' === $link ? esc_html( $said ) : sprintf( _x( '%1$s %2$s', 'a kit\'s line: a fit warning, then its link', 'creative-skateboard-builder' ), esc_html( $said ), $link );
			$entries[] = array(
				'key'     => $kit->slots->get( $slot )->label ?? $slot,
				'value'   => $said,
				'display' => $display,
				'raw_key' => 'cbuild_fit',
			);
		}
		return $entries;
	}

	/**
	 * The link to the risers step, for wheels that need them on a kit with risers, or an empty string. Each build's link
	 * takes a different build's place, so each is named by its build, as Edit build is (#412, D-4083; the 1.14.0
	 * rotation read's ROT-S-3).
	 *
	 * @param Build               $build   The line's build.
	 * @param Kit                 $kit     Its kit.
	 * @param BuilderAddress|null $address Where each kit's builder is, or none.
	 * @param string              $name    The line's name.
	 * @param Finding             $finding The slot's first warning.
	 */
	private static function link( Build $build, Kit $kit, ?BuilderAddress $address, string $name, Finding $finding ): string {
		if ( ! WarningWords::asksRisers( $finding, $kit->slots ) ) {
			return '';
		}
		$query = ( new BuildLink( $build->picks, null, SlotKey::RISERS, $build->assembly, replace: $build->id, cart: true ) )->query( $kit->slots );
		$url   = add_query_arg( array( BuildLink::PARAM => urlencode_deep( $query ) ), KitAddress::of( $address, $build->kit, $kit ) );
		/* translators: %s: the build's name in the cart, such as "Complete skateboard (1 of 2)". */
		$label = sprintf( __( 'Choose risers: %s', 'creative-skateboard-builder' ), $name );
		return '<a href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $label ) . '">' . esc_html( WarningWords::chooseRisers() ) . '</a>';
	}
}
