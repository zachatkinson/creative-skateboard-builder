<?php
/**
 * The Mixed pack card's save, through the packs' port.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Inputs;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PackSave;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryWheelPacks;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WC_Product_Simple;

/**
 * The release audit's COH-15 (D-2010): the card wrote `_cbuild_pack` on the product itself, through `PackMeta::put()`,
 * around the `WheelPacks` port it already held, beside the port's own writer. The port is the one writer: the card
 * hands it the wheels kept and the tick, and puts nothing on the product.
 */
final class PackSaveTest extends IntegrationTestCase {

	public function tear_down(): void {
		unset( $_POST['cbuild_pack'], $_POST['cbuild_pack_wheels'], $_POST['cbuild_pack_mixed'] );
		parent::tear_down();
	}

	public function test_the_card_writes_the_pack_through_the_port_alone(): void {
		$pack = new WC_Product_Simple();
		$pack->set_name( 'Mixed pack' );
		$pack->save();
		$packs         = new InMemoryWheelPacks();
		$packs->wheels = array( 31, 32 );
		$_POST['cbuild_pack']        = '1';
		$_POST['cbuild_pack_wheels'] = array( '32', '31', '99' );
		$_POST['cbuild_pack_mixed']  = '1';

		( new PackSave( $packs ) )->store( $pack, Inputs::product() );

		self::assertSame( array( array( $pack->get_id(), array( 32, 31 ), true ) ), $packs->written, 'the wheels kept, in order, and the tick' );
		self::assertSame( '', $pack->get_meta( PackMeta::KEY, true ), 'nothing put on the product by the card' );

		unset( $_POST['cbuild_pack_mixed'] );
		$_POST['cbuild_pack_wheels'] = array();
		( new PackSave( $packs ) )->store( $pack, Inputs::product() );
		self::assertSame( array( $pack->get_id(), array(), false ), $packs->written[1], 'none and no tick: the port takes the pack off' );
	}
}
