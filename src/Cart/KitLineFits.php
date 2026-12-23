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
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Front\BuilderAddress;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\KitAddress;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Words\FindingWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the engine warns of in a build in the cart, an entry a slot under the kit's line: the slot's label, and the words
 * the step's card and the review say, "Wheels: Needs ¼″ risers with your trucks". Wheels that need risers link to the
 * risers step, with the build in the address as Edit build has it, so risers picked there take this build's place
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
	 * @param array<string, non-empty-list<Finding>> $warnings The engine's warnings, by slot.
	 * @return list<array{key: string, value: string, display: string, raw_key: string}>
	 */
	public static function of( Build $build, Kit $kit, ?BuilderAddress $address, array $warnings ): array {
		$entries = array();
		foreach ( $warnings as $slot => $found ) {
			$short = FindingWords::short( $found[0] );
			$said  = '' === $short ? FindingWords::finding( $found[0] ) : $short;
			$link  = self::link( $build, $kit, $address, $found[0] );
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
	 * The link to the risers step, for wheels that need them on a kit with risers, or an empty string.
	 *
	 * @param Build               $build   The line's build.
	 * @param Kit                 $kit     Its kit.
	 * @param BuilderAddress|null $address Where each kit's builder is, or none.
	 * @param Finding             $finding The slot's first warning.
	 */
	private static function link( Build $build, Kit $kit, ?BuilderAddress $address, Finding $finding ): string {
		if ( MessageCode::WheelNeedsRiser !== $finding->code || null === $kit->slots->get( SlotKey::RISERS ) ) {
			return '';
		}
		$query = ( new BuildLink( $build->picks, null, SlotKey::RISERS, $build->assembly, replace: $build->id, cart: true ) )->query( $kit->slots );
		$url   = add_query_arg( array( BuildLink::PARAM => urlencode_deep( $query ) ), KitAddress::of( $address, $build->kit, $kit ) );
		return '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Choose risers', 'creative-skateboard-builder' ) . '</a>';
	}
}
