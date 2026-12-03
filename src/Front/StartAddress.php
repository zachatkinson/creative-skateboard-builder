<?php
/**
 * Where My builds with nothing saved sends the customer.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Port\Kits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where My builds with nothing saved sends the customer: the builder of the first kit a visitor may see (the 1.6.0
 * audit's S11-21). Its own class, as 1.6.0's `MyBuildsView`, a request that began on 1.6.0 can hold, has no such
 * method (D-1352).
 *
 * @since 1.7.0
 */
final class StartAddress {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Kits           $kits    The kits.
	 * @param BuilderAddress $address Where each kit's builder is.
	 */
	public function __construct( private Kits $kits, private BuilderAddress $address ) {}

	/**
	 * The builder of the first kit a visitor may see, by menu order and then ID, as the start button chooses; null where
	 * there is none.
	 *
	 * @since 1.7.0
	 */
	public function of(): ?string {
		$every = $this->kits->all();
		$open  = array();
		foreach ( array_keys( $every ) as $kit ) {
			if ( $this->kits->isPublic( $kit ) ) {
				$open[ $kit ] = array( (int) get_post_field( 'menu_order', $kit ), $kit );
			}
		}
		if ( array() === $open ) {
			return null;
		}
		asort( $open );
		$kit = (int) array_key_first( $open );
		return $this->address->of( $kit, $every[ $kit ]['kit'] );
	}
}
