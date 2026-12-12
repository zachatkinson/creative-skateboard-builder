<?php
/**
 * A fixture's kit, written whole (the 1.10.0 audit's ALL-K-3, D-3000): found by its slug, since a kit has
 * no SKU, named, published, and holding the documents given and no other. A document the fixture does not give is
 * taken off the kit, so what a test saved, or a run that was stopped left, is gone by the next run, as on a fresh site.
 * Required by fixtures/shop.php and fixtures/build-tab-kit.php.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

use CreativeBranding\SkateboardBuilder\Adapter\KitDocuments;
use CreativeBranding\SkateboardBuilder\Adapter\KitProduct;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! function_exists( 'cbuild_e2e_slots' ) ) {
	/**
	 * A skateboard's seven slots, as the Build tab's kit and the builder's have them: each key's label, whether a
	 * build needs it, and how many units a build takes.
	 *
	 * @return array<string, array{0: string, 1: bool, 2: int}>
	 */
	function cbuild_e2e_slots(): array {
		return array(
			'deck'     => array( 'Deck', true, 1 ),
			'trucks'   => array( 'Trucks', true, 2 ),
			'wheels'   => array( 'Wheels', true, 4 ),
			'risers'   => array( 'Risers', false, 2 ),
			'bearings' => array( 'Bearings', true, 8 ),
			'hardware' => array( 'Hardware', true, 8 ),
			'grip'     => array( 'Grip tape', true, 1 ),
		);
	}
}

if ( ! function_exists( 'cbuild_e2e_kit' ) ) {
	/**
	 * Writes a kit whole and gives it back, saved.
	 *
	 * @param string                              $slug      The kit's slug, which finds it.
	 * @param string                              $name      Its name.
	 * @param array<string, array<string, mixed>> $documents Its documents, by meta key.
	 * @param int                                 $order     Its menu order: 1 for a copy of the builder's kit, so a
	 *                                                       deck's page starts the builder's kit whatever their IDs
	 *                                                       (D-1042).
	 */
	function cbuild_e2e_kit( string $slug, string $name, array $documents, int $order = 0 ): KitProduct {
		$post = get_page_by_path( $slug, OBJECT, 'product' );
		$kit  = new KitProduct( $post instanceof WP_Post ? $post->ID : 0 );
		$kit->set_name( $name );
		$kit->set_slug( $slug );
		$kit->set_status( 'publish' );
		$kit->set_menu_order( $order );
		foreach ( Options::kitDocuments() as $key ) {
			$kit->delete_meta_data( $key );
			if ( isset( $documents[ $key ] ) ) {
				KitDocuments::write( $kit, $key, $documents[ $key ] );
			}
		}
		$kit->save();
		return $kit;
	}
}

if ( ! function_exists( 'cbuild_e2e_part_meta' ) ) {
	/**
	 * Puts the plugin's meta on a fixture's part whole, to be stored when the part is saved (ALL-M-2, D-3003): the keys
	 * given, and no other of the plugin's. A test that changes a part's specs, its pack, its chart or whether it takes
	 * a graphic puts it back in a `finally`, which a stopped run never reaches.
	 *
	 * @param WC_Product           $part The part.
	 * @param array<string, mixed> $meta What it holds, by meta key.
	 * @param list<string>         $keep Keys left as they are: a layer image the fixture makes once and keeps.
	 */
	function cbuild_e2e_part_meta( WC_Product $part, array $meta, array $keep = array() ): void {
		foreach ( array_diff( Options::metaKeys(), Options::kitDocuments(), $keep ) as $key ) {
			$part->delete_meta_data( $key );
		}
		foreach ( $meta as $key => $value ) {
			$part->update_meta_data( $key, $value );
		}
	}
}
