<?php
/**
 * A wheel pack's four faces, read on real WordPress.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\WpWheelPacks;
use CreativeBranding\SkateboardBuilder\Port\WheelFaces;
use CreativeBranding\SkateboardBuilder\Port\WheelPackFaces;
use CreativeBranding\SkateboardBuilder\Adapter\PhotoFaces;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;
use WC_Product_Simple;

/**
 * L3-5 (m18-notes, 3D realism 4; D-1954): a pack of four wheels, one product, gives each wheel its face from the
 * wheels listed in its `_cbuild_pack`, its gallery where it is ticked as mixed, or its featured photo split two by two
 * or in a row; a wheel with no pack meta gives none. The photos are drawn here, each wheel face-on on white. Each
 * wheel made here is in the category a kit's wheels slot takes, so a listed one is a published wheel part (D-2010).
 */
final class WheelPacksTest extends IntegrationTestCase {

	/**
	 * The category the kit's wheels slot takes.
	 */
	private static int $category = 0;

	public function set_up(): void {
		parent::set_up();
		self::$category = self::factory()->term->create( array( 'taxonomy' => 'product_cat' ) );
		$slots          = KitDocuments::slots();
		foreach ( $slots['slots'] as $at => $slot ) {
			if ( 'wheels' === $slot['key'] ) {
				$slots['slots'][ $at ]['sources'] = array( 'categories' => array( self::$category ) );
			}
		}
		self::$kit = KitFactory::kit( 'Wheels', array( Options::META_KIT_SLOTS => $slots ) )->get_id();
	}

	/**
	 * The kit whose wheels slot takes the category.
	 *
	 * @var int
	 */
	private static int $kit = 0;

	private const RED = array( 200, 30, 40 );

	private const BLUE = array( 30, 80, 200 );

	private const GREEN = array( 40, 160, 60 );

	private const YELLOW = array( 230, 200, 30 );

	/**
	 * A photo of wheels face-on on white, each in its own cell of the grid.
	 *
	 * @param list<array{int, int, int}> $treads Each wheel's tread, in reading order.
	 * @param int                        $across Cells across.
	 * @param int                        $down   Cells down.
	 * @return int The attachment's ID.
	 */
	private static function photo( array $treads, int $across = 1, int $down = 1 ): int {
		return LayerFiles::wheels( $treads, $across, $down );
	}

	/**
	 * A wheel product with this featured photo, gallery and pack meta.
	 *
	 * @param int        $photo   The featured photo, or 0.
	 * @param list<int>  $gallery The gallery's photos.
	 * @param mixed      $pack    The `_cbuild_pack` meta, or null for none.
	 * @return int The product's ID.
	 */
	private static function wheels( int $photo, array $gallery = array(), mixed $pack = null ): int {
		$product = new WC_Product_Simple();
		$product->set_name( 'Wheels ' . wp_generate_password( 4, false ) );
		$product->set_image_id( $photo );
		$product->set_gallery_image_ids( $gallery );
		if ( null !== $pack ) {
			$product->update_meta_data( PackMeta::KEY, $pack );
		}
		$id = $product->save();
		wp_set_object_terms( $id, array( self::$category ), 'product_cat' );
		return $id;
	}

	/**
	 * The faces' treads, in order, each named for the drawn colour it is nearest: WordPress's resized file shifts a
	 * channel by a step or two.
	 *
	 * @param list<array{url: string, x: int, y: int, w: int, h: int, tread: string}> $faces The faces.
	 * @return list<string>
	 */
	private static function treads( array $faces ): array {
		$named = array(
			'red'    => self::RED,
			'blue'   => self::BLUE,
			'green'  => self::GREEN,
			'yellow' => self::YELLOW,
		);
		$treads = array();
		foreach ( $faces as $face ) {
			$rgb      = array_map( 'hexdec', str_split( substr( $face['tread'], 1 ), 2 ) );
			$far      = array_map( static fn( array $drawn ): int => (int) array_sum( array_map( static fn( int|float $a, int $b ): int => abs( (int) $a - $b ), $rgb, $drawn ) ), $named );
			$treads[] = (string) array_search( min( $far ), $far, true );
			self::assertLessThan( 40, min( $far ), $face['tread'] . ' is near a drawn colour' );
		}
		return $treads;
	}

	// D-2077, D-2193: the kit named must take each listed wheel; with none named, or no kits to ask, D-2010's check
	// alone; a kit named that is no kit now takes none.
	public function test_a_named_kit_must_take_each_listed_wheel(): void {
		$listed = array();
		foreach ( array( self::RED, self::BLUE, self::GREEN, self::YELLOW ) as $tread ) {
			$listed[] = self::wheels( self::photo( array( $tread ) ) );
		}
		$pack  = self::wheels( 0, array(), array( 'wheels' => $listed, 'mixed' => true ) );
		$packs = $this->service( WheelPackFaces::class );
		self::assertCount( 4, $packs->faces( $pack, self::$kit ), 'each a wheel of the kit' );
		self::assertSame( array(), $packs->faces( $pack, self::$kit + 1000 ), 'a kit that is none takes none' );

		wp_set_object_terms( $listed[2], array(), 'product_cat' );
		clean_post_cache( $listed[2] );
		self::assertSame( array(), $packs->faces( $pack, self::$kit ), 'one the kit no longer takes: none from the list' );
		self::assertCount( 4, $packs->faces( $pack ), 'no kit named: published is enough' );
		self::assertCount( 4, ( new WpWheelPacks( $this->service( WheelFaces::class ), new PhotoFaces() ) )->faces( $pack, self::$kit ), 'no kits to ask: published is enough' );
	}

	public function test_the_container_reads_the_packs_with_the_adapter(): void {
		self::assertInstanceOf( WpWheelPacks::class, $this->service( WheelPackFaces::class ) );
	}

	public function test_a_pack_takes_its_listed_wheels_faces_and_two_kinds_take_turns(): void {
		$red   = self::wheels( self::photo( array( self::RED ) ) );
		$blue  = self::wheels( self::photo( array( self::BLUE ) ) );
		$green = self::wheels( self::photo( array( self::GREEN ) ) );
		$gold  = self::wheels( self::photo( array( self::YELLOW ) ) );
		$packs = $this->service( WheelPackFaces::class );
		$pack  = self::wheels( self::photo( array( self::RED ) ), array(), array( 'wheels' => array( $red, $blue, $green, $gold ), 'mixed' => true ) );
		$faces = $packs->faces( $pack );
		self::assertSame( array( 'red', 'blue', 'green', 'yellow' ), self::treads( $faces ) );
		self::assertSame( wp_get_attachment_image_url( (int) get_post_thumbnail_id( $blue ), 'medium_large' ), $faces[1]['url'], 'each its own photo' );
		self::assertSame( $faces[1]['w'], $faces[1]['h'], 'a single wheel\'s box is square' );
		self::assertSame( array( 'red', 'blue', 'red', 'blue' ), self::treads( $packs->faces( self::wheels( 0, array(), array( 'wheels' => array( $red, (string) $blue, 'x', -3 ), 'mixed' => false ) ) ) ), 'two kinds take turns; what is no wheel is passed over' );
	}

	public function test_a_mixed_pack_takes_its_gallery_and_a_grid_photo_is_split(): void {
		$packs   = $this->service( WheelPackFaces::class );
		$gallery = array( self::photo( array( self::BLUE ) ), self::photo( array( self::YELLOW ) ), self::photo( array( self::RED ) ), self::photo( array( self::GREEN ) ) );
		self::assertSame( array( 'blue', 'yellow', 'red', 'green' ), self::treads( $packs->faces( self::wheels( 0, $gallery, array( 'wheels' => array(), 'mixed' => true ) ) ) ) );
		self::assertSame( array(), $packs->faces( self::wheels( 0, $gallery, array( 'wheels' => array(), 'mixed' => false ) ) ), 'not ticked as mixed: its gallery is other photos' );

		$square = self::photo( array( self::RED, self::BLUE, self::GREEN, self::YELLOW ), 2, 2 );
		$split  = $packs->faces( self::wheels( $square, array(), array( 'wheels' => array(), 'mixed' => true ) ) );
		self::assertSame( array( 'red', 'blue', 'green', 'yellow' ), self::treads( $split ) );
		self::assertSame( array_fill( 0, 4, wp_get_attachment_image_url( $square, 'medium_large' ) ), array_column( $split, 'url' ), 'one photo, four boxes' );
		self::assertLessThan( 5000, $split[0]['w'], 'a quarter of the photo' );
		self::assertGreaterThanOrEqual( 5000, $split[3]['x'] );
		$row = $packs->faces( self::wheels( self::photo( array( self::RED, self::BLUE, self::GREEN, self::YELLOW ), 4, 1 ), array(), array( 'wheels' => array(), 'mixed' => false ) ) );
		self::assertSame( array( 'red', 'blue', 'green', 'yellow' ), self::treads( $row ), 'a row of four' );
	}

	public function test_a_wheel_with_no_pack_or_a_pack_nothing_reads_gives_none_and_the_split_is_kept(): void {
		$packs = $this->service( WheelPackFaces::class );
		$one   = self::photo( array( self::RED ) );
		self::assertSame( array(), $packs->faces( self::wheels( $one ) ), 'no pack meta' );
		self::assertSame( array(), $packs->faces( self::wheels( $one, array(), 'not a pack' ) ), 'meta that is no pack' );
		self::assertSame( array(), $packs->faces( self::wheels( 0, array(), array( 'mixed' => true ) ) ), 'nothing to read' );
		self::assertSame( array(), $packs->faces( 999999 ), 'no product' );
		self::assertSame( array(), ( new WpWheelPacks( $this->service( WheelFaces::class ), new PhotoFaces(), array(), 100 ) )->faces( self::wheels( self::photo( array( self::RED, self::BLUE, self::GREEN, self::YELLOW ), 2, 2 ), array(), array( 'wheels' => array() ) ) ), 'over the cap, not decoded' );

		$square = self::photo( array( self::RED, self::BLUE, self::GREEN, self::YELLOW ), 2, 2 );
		$pack   = self::wheels( $square, array(), array( 'wheels' => array() ) );
		self::assertCount( 4, $packs->faces( $pack ) );
		$reader = new WpWheelPacks( $this->service( WheelFaces::class ), new PhotoFaces(), array() );
		self::assertCount( 4, $reader->faces( $pack ), 'kept: no library is needed to answer again' );
		self::assertSame( array(), $reader->faces( self::wheels( self::photo( array( self::RED, self::BLUE, self::GREEN, self::YELLOW ), 2, 2 ), array(), array( 'wheels' => array() ) ) ), 'a new photo with no library: none' );
	}

	// The M18 spec review (D-2010): the listed wheels are read in the meta's own shape, each once and four at most, as
	// `PackMeta::read()` holds them, and checked on read (M18.md:91): a wheel drafted since the pack was saved, or a
	// post that is no product, gives no face, so the list is passed over whole and its photo isn't sent.
	public function test_the_listed_wheels_are_read_in_the_metas_shape_and_each_must_still_be_a_published_product(): void {
		$packs = $this->service( WheelPackFaces::class );
		$red   = self::wheels( self::photo( array( self::RED ) ) );
		$blue  = self::wheels( self::photo( array( self::BLUE ) ) );
		self::assertSame( array( 'red', 'blue', 'red', 'blue' ), self::treads( $packs->faces( self::wheels( 0, array(), array( 'wheels' => array( $red, $red, $red, $red, $blue ), 'mixed' => false ) ) ) ), 'a wheel listed twice is listed once, so the fifth is read' );

		$green = self::wheels( self::photo( array( self::GREEN ) ) );
		$gold  = self::wheels( self::photo( array( self::YELLOW ) ) );
		$pack  = self::wheels( 0, array(), array( 'wheels' => array( $red, $blue, $green, $gold ), 'mixed' => false ) );
		self::assertCount( 4, $packs->faces( $pack ), 'each published' );
		$drafted = wc_get_product( $gold );
		$drafted->set_status( 'draft' );
		$drafted->save();
		self::assertSame( array(), $packs->faces( $pack ), 'one drafted: the list is passed over whole, and nothing else gives faces' );

		$post = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		set_post_thumbnail( $post, self::photo( array( self::GREEN ) ) );
		self::assertSame( array(), $packs->faces( self::wheels( 0, array(), array( 'wheels' => array( $post ), 'mixed' => false ) ) ), 'a published post, no product' );
	}
}
