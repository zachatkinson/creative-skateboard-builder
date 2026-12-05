<?php
/**
 * The Part specs panel's Mixed pack card, as it is saved.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PackWords;
use CreativeBranding\SkateboardBuilder\Domain\Kit\PostId;
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;
use CreativeBranding\SkateboardBuilder\Service\PackWheels;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Puts "Wheels in this pack" and the "Mixed pack" tick, as they were sent, on the product WooCommerce is about to
 * write, through `PackMeta::put()`, the one shape writer, in `woocommerce_admin_process_product_object` (WooCommerce
 * 11.3.1, `includes/admin/meta-boxes/class-wc-meta-box-product-data.php:447`), so the pack goes in with the product's
 * own save and the product is saved once (M18, L2-3, D-1901, D-2010). Each wheel is held to `PackWheels`; one refused
 * is said in WooCommerce's notices and the rest are kept. Only the first few IDs posted are read, so a form posted with
 * a thousand loads no more than a pack's few (D-2010).
 *
 * @since 1.8.0
 */
final class PackSave {

	/**
	 * The most IDs read of those posted: a pack's four, and four more, so each of a few too many is still named.
	 */
	private const int READ = PackWheels::MOST + 4;

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 *
	 * @param WheelPacks $packs Which wheels are published wheel parts.
	 */
	public function __construct( private WheelPacks $packs ) {}

	/**
	 * Save the card where it was sent: its hidden field says so, as a select with nothing chosen and a box not ticked
	 * send nothing. A save without it, as another plugin's, leaves the pack.
	 *
	 * @since 1.8.0
	 *
	 * @param WC_Product $product The product about to be saved.
	 * @param Inputs     $inputs  Where the card's fields were posted.
	 */
	public function store( WC_Product $product, Inputs $inputs ): void {
		if ( $inputs->variable() || null === $inputs->sent( PackForm::MARKER ) ) {
			return;
		}
		$asked = self::asked( $inputs->sent( PackForm::WHEELS ) );
		$kept  = PackWheels::kept( $asked, $product->get_id(), array() === $asked ? array() : $this->packs->wheelParts( ...$asked ) );
		foreach ( $kept['refused'] as $refused ) {
			$wheel = wc_get_product( $refused['part'] );
			/* translators: %s: a product's ID. */
			$name = $wheel instanceof WC_Product ? $wheel->get_name() : sprintf( __( 'Product %s', 'creative-skateboard-builder' ), (string) $refused['part'] );
			RefusalNotice::tell( $product, PackForm::WHEELS, (string) PackWords::problem( $refused['code'], $name ) );
		}
		$mixed = $inputs->sent( PackForm::MIXED );
		PackMeta::put( $product, $kept['wheels'], is_string( $mixed ) && '1' === sanitize_text_field( $mixed ) );
	}

	/**
	 * The wheels posted, each a positive ID once, in order, the first `READ` of them.
	 *
	 * @param mixed $sent What the field posted.
	 * @return list<int>
	 */
	private static function asked( mixed $sent ): array {
		$asked = array();
		foreach ( is_array( $sent ) ? $sent : array() as $wheel ) {
			$id = PostId::of( $wheel );
			if ( $id > 0 && ! in_array( $id, $asked, true ) ) {
				$asked[] = $id;
			}
			if ( count( $asked ) >= self::READ ) {
				break;
			}
		}
		return $asked;
	}
}
