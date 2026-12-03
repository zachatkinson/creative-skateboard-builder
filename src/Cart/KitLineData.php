<?php
/**
 * A kit's line's assembly and its Edit build link.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Front\BuilderAddress;
use CreativeBranding\SkateboardBuilder\Front\BuilderUrl;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Support\LineWords;
use CreativeBranding\SkateboardBuilder\Support\ShopCart;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A kit's line's item data: what it charges for assembly, and Edit build, which opens its builder at the review with
 * the build in its address and the build it replaces, so that the add there takes this one's place (spec: Review and
 * add to cart; D-157; the 1.6.0 audit's S4-4 and S4-15, D-1217). It places both entries for each cart that prints
 * them, so it is named for the line's data, not for the link alone (the cohesion review's C-75).
 *
 * @since 1.7.0 From 0.5.0 to 1.6.0, in `ShowHooks`.
 */
final class KitLineData {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): Kits     $kits    The shop's kits.
	 * @param BuilderAddress|null $address Where each kit's builder is; none in a copy an earlier release's container
	 *                                     built, which asks `BuilderUrl::of()` as 1.1.0 did (D-208).
	 */
	public function __construct( private Closure $kits, private ?BuilderAddress $address = null ) {}

	/**
	 * A kit's line's item data with its assembly and Edit build. The Cart and Checkout blocks and the Mini-Cart print
	 * a line's item data through `sanitizeHTML`, which keeps a link (WooCommerce 11.3.0, assets/client/blocks/cart.js
	 * and mini-cart-contents.js), as a classic cart does through `wp_kses_post` (templates/cart/cart-item-data.php:24).
	 *
	 * @since 1.7.0
	 *
	 * @param array<mixed>        $data The line's item data so far.
	 * @param array<mixed, mixed> $item The cart item.
	 * @return array<mixed>
	 */
	public function entries( array $data, array $item ): array {
		$build = LineRoles::build( $item );
		$kit   = null === $build ? null : ( $this->kits )()->kit( $build->kit );
		if ( null === $build || null === $kit ) {
			return $data;
		}
		$query = ( new BuildLink( $build->picks, null, BuildLink::REVIEW, $build->assembly, replace: $build->id ) )->query( $kit->slots );
		$url   = add_query_arg( array( BuildLink::PARAM => urlencode_deep( $query ) ), $this->address?->of( $build->kit, $kit ) ?? BuilderUrl::of( $build->kit ) );
		$value = __( 'Edit build', 'creative-skateboard-builder' );
		$line  = $item['data'] ?? null;
		/* translators: %s: the kit's name, such as Street complete. */
		$name     = sprintf( __( 'Edit build: %s', 'creative-skateboard-builder' ), $line instanceof WC_Product ? $line->get_name() : '' );
		$priced   = $line instanceof WC_Product && (float) $line->get_price() > 0;
		$assembly = self::assembly( $kit->settings->assembly->said( $build->assembly, ! $priced ), $line );
		// Named for its kit, so two builds in a cart give two links a screen reader tells apart (W8, P11).
		$link = '<a class="' . ThemeClasses::CLASS_EDIT . '" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $name ) . '">' . esc_html( $value ) . '</a>';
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
	 * @param mixed                        $line The line's product, priced for the build.
	 * @return array{key: string, value: string, display: string, raw_key: string}|null
	 */
	private static function assembly( string $said, mixed $line ): ?array {
		$html = LineWords::assembly( $said, $line instanceof WC_Product ? (string) ShopCart::held()?->get_product_price( $line ) : '' );
		if ( '' === $html ) {
			return null;
		}
		return array(
			'key'     => __( 'Assembly', 'creative-skateboard-builder' ),
			'value'   => html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ),
			'display' => '<span class="' . ThemeClasses::CLASS_ASSEMBLY . '">' . $html . '</span>',
			'raw_key' => 'cbuild_assembly',
		);
	}
}
