<?php
/**
 * A kit's line's item data, from the line and its kit.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildAssembly;
use CreativeBranding\SkateboardBuilder\Front\BuilderAddress;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\KitAddress;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Support\PlainText;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;
use CreativeBranding\SkateboardBuilder\Words\LineWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What KitLineData adds to a kit's line (D-157, D-1217): its assembly and Edit build, placed for each cart that prints
 * them. KitLineData reads the line's product and its price in the cart through WooCommerce, so this is unit tested
 * apart from it (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `KitLineData::entries()`, `::placed()` and `::assembly()`.
 */
final class KitLineEntries {

	/**
	 * The line's data with its assembly and Edit build added, or as it was where the line is of no kit the shop has.
	 *
	 * @since 1.9.0
	 *
	 * @param array<mixed>        $data    The line's item data so far.
	 * @param array<mixed, mixed> $item    The cart item.
	 * @param Kits                $kits    The shop's kits.
	 * @param BuilderAddress|null $address Where each kit's builder is, or none.
	 * @param string              $name    The line's product's name, with its place among its kit's builds where the
	 *                                     cart holds more than one (#412).
	 * @param bool                $priced  Whether the line's product costs anything.
	 * @param string              $fee     What the line charges in the cart, as HTML.
	 * @return array<mixed>
	 */
	public static function of( array $data, array $item, Kits $kits, ?BuilderAddress $address, string $name, bool $priced, string $fee ): array {
		$build = LineRoles::build( $item );
		$kit   = null === $build ? null : $kits->kit( $build->kit );
		if ( null === $build || null === $kit ) {
			return $data;
		}
		$query = ( new BuildLink( $build->picks, null, BuildLink::REVIEW, $build->assembly, replace: $build->id, cart: true ) )->query( $kit->slots );
		$url   = add_query_arg( array( BuildLink::PARAM => urlencode_deep( $query ) ), KitAddress::of( $address, $build->kit, $kit ) );
		$value = __( 'Edit build', 'creative-skateboard-builder' );
		/* translators: %s: the kit's name, such as Street complete. */
		$label = sprintf( __( 'Edit build: %s', 'creative-skateboard-builder' ), $name );
		// Nothing of assembly for a build with nothing to put on the deck (walkthrough D-4, D-2825).
		$assembly = self::assembly( BuildAssembly::rule( $kit, BuildAssembly::filled( $build->picks ) )->said( $build->assembly, ! $priced ), $fee );
		$link     = '<a class="' . ThemeClasses::CLASS_EDIT . '" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $label ) . '">' . esc_html( $value ) . '</a>';
		return array_merge( $data, self::placed( $value, $link, $assembly ) );
	}

	/**
	 * Where the link goes. The blocks print an entry with no label as its value alone: the link stands after the
	 * assembly with no "Build:" before it (Cowork's review, minor 12). A classic cart prints every entry as "label:
	 * value", and Shop Kit's checkout joins them inline, so one with no label left a colon of its own (Cowork's
	 * recheck, N1): there the link goes after the assembly in one entry. WooCommerce drops an entry marked hidden from
	 * a classic cart (includes/wc-template-functions.php:4599), and the Store API takes `hidden` from its own key,
	 * which the blocks honour (src/StoreApi/Schemas/V1/CartItemSchema.php:255; D-180).
	 *
	 * @param string                                                                   $value    The link's words.
	 * @param string                                                                   $link     The link.
	 * @param array{key: string, value: string, display: string, raw_key: string}|null $assembly What the line charges, or null.
	 * @return list<array<string, mixed>>
	 */
	private static function placed( string $value, string $link, ?array $assembly ): array {
		$blocks    = array(
			'hidden'                                   => true,
			'__experimental_woocommerce_blocks_hidden' => false,
		);
		$entries   = null === $assembly ? array() : array( $assembly + $blocks );
		$entries[] = array(
			'key'     => '',
			'value'   => $value,
			'display' => $link,
			'raw_key' => 'cbuild_edit',
		) + $blocks;
		if ( null === $assembly ) {
			// A kit that never assembles says nothing of it (#204): a classic cart gives the link alone, under the
			// label the order gives the build's parts, so no colon stands alone.
			$entries[] = array(
				'key'                                      => __( 'Build', 'creative-skateboard-builder' ),
				'value'                                    => $value,
				'display'                                  => $link,
				'raw_key'                                  => 'cbuild_build_edit',
				'__experimental_woocommerce_blocks_hidden' => true,
			);
			return $entries;
		}
		$entries[] = array(
			'key'                                      => $assembly['key'],
			'value'                                    => $assembly['value'],
			/* translators: 1: what a build's assembly costs, such as $15.00; 2: the Edit build link. */
			'display'                                  => sprintf( _x( '%1$s %2$s', 'a kit\'s line: its assembly, then Edit build', 'creative-skateboard-builder' ), $assembly['display'], $link ),
			'raw_key'                                  => 'cbuild_assembly_edit',
			'__experimental_woocommerce_blocks_hidden' => true,
		);
		return $entries;
	}

	/**
	 * What a kit's line charges, said with what it is for: "Assembly: $15.00", "Assembly: free" or "Assembly: not
	 * added", or nothing for a kit that never assembles (#204). The line's bare price is hidden in every cart, since
	 * beside a board's name it read as the board's.
	 *
	 * @param 'unsaid'|'none'|'free'|'fee' $said What the kit's rule says of the build's assembly.
	 * @param string                       $fee  What the line charges in the cart, as HTML.
	 * @return array{key: string, value: string, display: string, raw_key: string}|null
	 */
	private static function assembly( string $said, string $fee ): ?array {
		$html = LineWords::assembly( $said, $fee );
		if ( '' === $html ) {
			return null;
		}
		return array(
			'key'     => __( 'Assembly', 'creative-skateboard-builder' ),
			'value'   => PlainText::of( $html ),
			'display' => '<span class="' . ThemeClasses::CLASS_ASSEMBLY . '">' . $html . '</span>',
			'raw_key' => 'cbuild_assembly',
		);
	}
}
