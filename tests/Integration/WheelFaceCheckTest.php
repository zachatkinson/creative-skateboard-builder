<?php
/**
 * The Catalogue check's wheels whose photos give the 3D view no face, in WordPress and WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\Check\FindingSentence;
use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Domain\Scene\WheelFace;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Port\Reindex;
use CreativeBranding\SkateboardBuilder\Port\WheelFaces;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\ThingsToFix;
use CreativeBranding\SkateboardBuilder\Service\WheelFaceFindings;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;

/**
 * #266 (D-2197): the Catalogue check names each wheel a kit offers whose featured photo the 3D view reads no face from,
 * with why and what photo gives one, apart from the things to fix; Blotto's White 53, which 1.8.0 refused, is not named.
 */
final class WheelFaceCheckTest extends IntegrationTestCase {

	public function set_up(): void {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
	}

	public function tear_down(): void {
		delete_option( Options::CHECK_RUN );
		parent::tear_down();
	}

	/**
	 * A wheel part with this photo.
	 *
	 * @param string $name  Its name.
	 * @param int    $photo Its featured photo, or 0 for none.
	 */
	private static function wheel( string $name, int $photo ): \WC_Product_Simple {
		$product = new \WC_Product_Simple();
		$product->set_name( $name );
		$product->set_regular_price( '40' );
		$product->set_image_id( $photo );
		$product->save();
		return $product;
	}

	/**
	 * A kit whose wheels slot names these products.
	 *
	 * @param list<int> $wheels The products.
	 * @return int The kit product's ID.
	 */
	private static function kit( array $wheels ): int {
		$documents = KitDocuments::slots();
		foreach ( $documents['slots'] as $index => $row ) {
			if ( 'wheels' === $row['key'] ) {
				$documents['slots'][ $index ]['sources'] = array( 'products' => $wheels );
			}
		}
		return KitFactory::kit( 'Complete', array( Options::META_KIT_SLOTS => $documents ) )->get_id();
	}

	public function test_the_check_names_each_wheel_whose_photo_gives_no_face_with_why_and_not_as_a_fix(): void {
		$wheels = array(
			'red'    => self::wheel( 'Red wheel', LayerFiles::wheel() ),
			'white'  => self::wheel( 'White 53', LayerFiles::sampled( 'wheel-white-53' ) ),
			'angled' => self::wheel( 'Angled wheel', LayerFiles::wheel( 700, 400 ) ),
			'set'    => self::wheel( 'Set of four', LayerFiles::wheels( array( array( 200, 30, 40 ), array( 30, 80, 200 ), array( 40, 160, 60 ), array( 230, 200, 30 ) ), 2, 2 ) ),
			'none'   => self::wheel( 'Wheel with no photo', 0 ),
			'pack'   => self::wheel( 'Pack', LayerFiles::wheels( array( array( 200, 30, 40 ), array( 30, 80, 200 ) ), 2, 1 ) ),
		);
		$wheels['pack']->update_meta_data(
			PackMeta::KEY,
			array(
				'wheels' => array(),
				'mixed'  => true,
			)
		);
		$wheels['pack']->save();
		$kit = self::kit( array_values( array_map( static fn( \WC_Product $wheel ): int => $wheel->get_id(), $wheels ) ) );

		$white = $this->service( WheelFaces::class )->of( $wheels['white']->get_id() );
		self::assertSame( array( 781, 1250, 8281, '#e2dcd9' ), array( $white['x'] ?? null, $white['y'] ?? null, $white['size'] ?? null, $white['tread'] ?? null ), 'White 53 has its face, its tread cream' );

		$found = array_values( array_filter( $this->service( CatalogueCheck::class )->run(), static fn( CheckFinding $finding ): bool => WheelFaceFindings::REFUSED === $finding->code ) );
		self::assertSame(
			array(
				array( $wheels['angled']->get_id(), $kit, 'wheels', WheelFace::NOT_FACE_ON ),
				array( $wheels['set']->get_id(), $kit, 'wheels', WheelFace::NO_PLAIN_BACKGROUND ),
			),
			array_map( static fn( CheckFinding $finding ): array => array( $finding->part, $finding->kit, $finding->slot, $finding->values['why'] ?? '' ), $found ),
			'the wheels with faces, with no photo and the pack are not named'
		);
		self::assertSame( array(), ThingsToFix::among( $found ), 'not a thing to fix' );
		self::assertSame( 'The wheel in its photo is seen at an angle, so the 3D view draws it with a plain face. Give it a photo taken straight at the wheel\'s face.', FindingSentence::of( $found[0] ) );

		$screen = ( new CheckScreen( $this->service( CatalogueCheck::class ), $this->service( Kits::class ), $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock() ) )->withRuns( $this->service( CheckRuns::class ) );
		$_POST['cbuild_action'] = 'check';
		$_REQUEST['_wpnonce']   = wp_create_nonce( CheckScreen::NONCE );
		$screen->handle();
		ob_start();
		$screen->render();
		$page = (string) ob_get_clean();
		unset( $_POST['cbuild_action'], $_REQUEST['_wpnonce'] );
		self::assertStringContainsString( '<h2 id="cbuild-packs">Plain wheel faces in 3D</h2>', $page );
		self::assertStringContainsString( 'post=' . $wheels['set']->get_id() . '&#038;action=edit#postimagediv">Set of four</a>', $page, 'a link to the product\'s photo' );
	}

	public function test_the_wheels_kept_answers_are_read_together_not_a_query_a_wheel(): void {
		$asked = function ( int $count ): int {
			$parts = array();
			for ( $at = 0; $at < $count; $at++ ) {
				$parts[] = self::wheel( 'Angled wheel ' . $at, LayerFiles::wheel( 700, 400 ) )->get_id();
			}
			$offered = array_fill_keys( $parts, array( array( 'kit' => 1, 'slot' => 'wheels' ) ) );
			$faces   = $this->service( WheelFaces::class );
			WheelFaceFindings::findings( $faces, $offered );
			wp_cache_flush();
			global $wpdb;
			$before = $wpdb->num_queries;
			self::assertCount( $count, WheelFaceFindings::findings( $faces, $offered ) );
			return $wpdb->num_queries - $before;
		};
		$two = $asked( 2 );
		self::assertSame( $two, $asked( 6 ) - 0, 'four more wheels, no more queries' );
	}
}
