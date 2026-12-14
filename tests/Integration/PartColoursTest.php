<?php
/**
 * The parts' colours, read from their featured photos on real WordPress.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\WpLayerFile;
use CreativeBranding\SkateboardBuilder\Adapter\WpPartColours;
use CreativeBranding\SkateboardBuilder\Domain\Scene\PartColour;
use CreativeBranding\SkateboardBuilder\Port\PartColours;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WC_Product_Simple;
use WC_Product_Variable;
use WC_Product_Variation;

/**
 * L3-4 (D-1953): a truck's photo gives its hanger's finish, and a bearing's or a bolt's photo gives its colour, read as
 * the wheels' faces are, from the featured photo's `medium` file. The photos are drawn here: a truck seen from the side
 * on white, its hanger in its finish, with red bushings and a dark kingpin. The answer is kept for the photo.
 */
final class PartColoursTest extends IntegrationTestCase {

	/**
	 * A part whose featured photo is a truck drawn in this colour.
	 *
	 * @param array{int, int, int} $metal The hanger's colour.
	 * @param string               $type  `jpeg` or `png`.
	 * @param bool                 $whole A whole truck, or a speck of its colour alone.
	 * @return int The product's ID.
	 */
	private static function part( array $metal, string $type = 'jpeg', bool $whole = true ): int {
		$image = imagecreatetruecolor( 800, 800 );
		self::assertNotFalse( $image );
		imagefill( $image, 0, 0, (int) imagecolorallocate( $image, 255, 255, 255 ) );
		if ( $whole ) {
			// The hanger's triangle and its axle, the baseplate under them, the bushings and the kingpin.
			imagefilledpolygon( $image, array( 80, 300, 720, 300, 400, 520 ), (int) imagecolorallocate( $image, ...$metal ) );
			imagefilledrectangle( $image, 40, 280, 760, 330, (int) imagecolorallocate( $image, ...$metal ) );
			imagefilledrectangle( $image, 250, 540, 550, 600, (int) imagecolorallocate( $image, ...$metal ) );
			imagefilledrectangle( $image, 360, 440, 440, 540, (int) imagecolorallocate( $image, 220, 40, 30 ) );
			imagefilledrectangle( $image, 390, 400, 410, 600, (int) imagecolorallocate( $image, 30, 30, 30 ) );
		} else {
			imagefilledrectangle( $image, 380, 380, 420, 420, (int) imagecolorallocate( $image, ...$metal ) );
		}
		$path = sys_get_temp_dir() . '/cbuild-part-' . wp_generate_password( 8, false ) . '.' . $type;
		'png' === $type ? imagepng( $image, $path ) : imagejpeg( $image, $path, 90 );
		$photo = (int) self::factory()->attachment->create_upload_object( $path );
		unlink( $path );
		$product = new WC_Product_Simple();
		$product->set_name( 'Part ' . wp_generate_password( 4, false ) );
		$product->set_image_id( $photo );
		return $product->save();
	}

	/**
	 * A truck sold in sizes: a variable product whose featured photo is a truck drawn in this colour, and one of its
	 * sizes, a variation with no photo of its own.
	 *
	 * @param array{int, int, int} $metal The hanger's colour.
	 * @return int The variation's ID.
	 */
	private static function size( array $metal ): int {
		$photo   = (int) get_post_thumbnail_id( self::part( $metal ) );
		$product = new WC_Product_Variable();
		$product->set_name( 'Trucks ' . wp_generate_password( 4, false ) );
		$product->set_image_id( $photo );
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $product->save() );
		return $variation->save();
	}

	public function test_the_container_reads_the_colours_with_the_adapter(): void {
		self::assertInstanceOf( WpPartColours::class, $this->service( PartColours::class ) );
	}

	public function test_a_raw_a_black_and_a_gold_truck_are_named_and_a_coloured_one_keeps_its_colour(): void {
		$colours = new WpPartColours();
		self::assertSame( array( 'finish' => 'raw', 'color' => PartColour::RAW ), $colours->of( self::part( array( 176, 180, 186 ) ) ) );
		self::assertSame( array( 'finish' => 'black', 'color' => PartColour::BLACK ), $colours->of( self::part( array( 34, 34, 38 ), 'png' ) ) );
		self::assertSame( array( 'finish' => 'gold', 'color' => PartColour::GOLD ), $colours->of( self::part( array( 201, 166, 75 ) ) ) );
		$blue = $colours->of( self::part( array( 30, 80, 200 ), 'png' ) );
		self::assertNotNull( $blue );
		self::assertSame( 'colour', $blue['finish'] );
		self::assertSame( '#1e50c8', $blue['color'], 'a PNG keeps its colour to the value' );
	}

	public function test_a_part_with_no_photo_a_photo_of_nothing_or_one_over_the_cap_gives_none(): void {
		$bare = new WC_Product_Simple();
		$bare->set_name( 'No photo' );
		self::assertNull( ( new WpPartColours() )->of( $bare->save() ), 'no photo' );
		self::assertNull( ( new WpPartColours() )->of( self::part( array( 176, 180, 186 ), 'png', false ) ), 'a speck, too little of a part' );
		self::assertNull( ( new WpPartColours( WpLayerFile::LIBRARIES, 100 ) )->of( self::part( array( 176, 180, 186 ) ) ), 'over the cap, not decoded' );
		self::assertNull( ( new WpPartColours( array() ) )->of( self::part( array( 176, 180, 186 ) ) ), 'no library to read it with' );
	}

	public function test_the_answer_is_kept_for_the_photo_and_a_file_written_over_is_read_again(): void {
		$part    = self::part( array( 176, 180, 186 ) );
		$colours = new WpPartColours();
		self::assertSame( 'raw', $colours->of( $part )['finish'] ?? null );
		self::assertSame( 'raw', ( new WpPartColours( array() ) )->of( $part )['finish'] ?? null, 'kept: no library is needed to answer again' );
		$attachment = (int) get_post_thumbnail_id( $part );
		$kept       = get_transient( 'cbuild_part_colour_' . $attachment );
		self::assertIsArray( $kept );
		self::assertIsString( $kept['file'] );
		$black = imagecreatetruecolor( 300, 300 );
		self::assertNotFalse( $black );
		imagefill( $black, 0, 0, (int) imagecolorallocate( $black, 34, 34, 38 ) );
		imagejpeg( $black, $kept['file'], 90 );
		touch( $kept['file'], $this->now() + 5 );
		clearstatcache();
		self::assertSame( 'black', $colours->of( $part )['finish'] ?? null, 'the file written over is read again at once' );
		// Kept for the hour too, with the photo's address (PhotoReading, D-2012): each kept answer, made no colour.
		$seen = get_transient( 'cbuild_part_colour_seen_' . $attachment );
		self::assertIsArray( $seen );
		set_transient( 'cbuild_part_colour_' . $attachment, array( 'file' => $kept['file'], 'at' => filemtime( $kept['file'] ), 'reader' => 2, 'answer' => array( 'finish' => 'not one' ) ) );
		set_transient( 'cbuild_part_colour_seen_' . $attachment, array( 'answer' => array( 'color' => 'not one' ) ) + $seen );
		self::assertNull( $colours->of( $part ), 'what was kept that is no colour is none' );
	}

	/**
	 * A part whose featured photo is one of #255's real photos, as the plugin sampled it (tests/Fixtures/photos/), drawn
	 * back into a PNG of 64 by 64.
	 *
	 * @param string $name The fixture's name.
	 * @return int The product's ID.
	 */
	private static function photographed( string $name ): int {
		$bytes = base64_decode( (string) file_get_contents( dirname( __DIR__ ) . '/Fixtures/photos/' . $name . '.rgba.b64' ), true );
		self::assertIsString( $bytes );
		$image = imagecreatetruecolor( 64, 64 );
		self::assertNotFalse( $image );
		imagealphablending( $image, false );
		imagesavealpha( $image, true );
		foreach ( str_split( $bytes, 4 ) as $at => $pixel ) {
			$colour = (int) imagecolorallocatealpha( $image, ord( $pixel[0] ), ord( $pixel[1] ), ord( $pixel[2] ), 127 - intdiv( ord( $pixel[3] ) * 127, 255 ) );
			imagesetpixel( $image, $at % 64, intdiv( $at, 64 ), $colour );
		}
		$path = sys_get_temp_dir() . '/cbuild-photo-' . wp_generate_password( 8, false ) . '.png';
		imagepng( $image, $path );
		$photo = (int) self::factory()->attachment->create_upload_object( $path );
		unlink( $path );
		$product = new WC_Product_Simple();
		$product->set_name( 'Hardware ' . wp_generate_password( 4, false ) );
		$product->set_image_id( $photo );
		return $product->save();
	}

	public function test_brass_bolts_1_8_0_read_black_are_read_again_as_gold(): void {
		// #255 and #259 (D-2190, D-2191): 1.8.0 read the brass photo black and kept that for 30 days, naming no reader,
		// and for the hour with its address. This reader's version is newer, so both count as none.
		$part       = self::photographed( 'hardware-brass' );
		$attachment = (int) get_post_thumbnail_id( $part );
		$file       = get_attached_file( $attachment );
		self::assertIsString( $file );
		$black = array(
			'finish' => 'black',
			'color'  => PartColour::BLACK,
		);
		set_transient( 'cbuild_part_colour_' . $attachment, array( 'file' => $file, 'at' => filemtime( $file ), 'answer' => $black ), 30 * DAY_IN_SECONDS );
		set_transient( 'cbuild_part_colour_seen_' . $attachment, array( 'file' => $file, 'at' => filemtime( $file ), 'url' => null, 'answer' => $black ), HOUR_IN_SECONDS );
		self::assertSame(
			array(
				'finish' => 'gold',
				'color'  => PartColour::GOLD,
			),
			( new WpPartColours() )->of( $part )
		);
		self::assertSame( 2, get_transient( 'cbuild_part_colour_' . $attachment )['reader'] ?? null, 'kept again, by this reader' );
		self::assertSame( 2, get_transient( 'cbuild_part_colour_seen_' . $attachment )['reader'] ?? null );
	}

	public function test_a_size_with_no_photo_of_its_own_is_read_from_its_products_photo_and_one_with_its_own_from_that(): void {
		$colours = new WpPartColours();
		$size    = self::size( array( 201, 166, 75 ) );
		self::assertSame( 0, (int) get_post_thumbnail_id( $size ), 'the size has no photo of its own' );
		self::assertSame( array( 'finish' => 'gold', 'color' => PartColour::GOLD ), $colours->of( $size ), 'as WC_Product_Variation::get_image_id(): its product\'s photo' );
		$own = wc_get_product( self::size( array( 201, 166, 75 ) ) );
		self::assertInstanceOf( WC_Product_Variation::class, $own );
		$own->set_image_id( (int) get_post_thumbnail_id( self::part( array( 34, 34, 38 ) ) ) );
		self::assertSame( array( 'finish' => 'black', 'color' => PartColour::BLACK ), $colours->of( $own->save() ), 'its own photo, not its product\'s' );
	}

	public function test_the_kept_readings_of_several_parts_are_read_in_one_query(): void {
		if ( wp_using_ext_object_cache() ) {
			self::markTestSkipped( 'With a persistent object cache the transients are not in the options table.' );
		}
		$parts   = array( self::part( array( 176, 180, 186 ) ), self::part( array( 34, 34, 38 ) ), self::size( array( 200, 160, 60 ) ) );
		$colours = new WpPartColours();
		foreach ( $parts as $part ) {
			$colours->of( $part );
		}
		$names = array();
		foreach ( $parts as $part ) {
			$seen    = 'cbuild_part_colour_seen_' . ( get_post_thumbnail_id( $part ) ? get_post_thumbnail_id( $part ) : get_post_thumbnail_id( wp_get_post_parent_id( $part ) ) );
			$names[] = '_transient_' . $seen;
			$names[] = '_transient_timeout_' . $seen;
		}
		$forget = static function () use ( $names ): void {
			foreach ( $names as $name ) {
				wp_cache_delete( $name, 'options' );
			}
			wp_cache_delete( 'notoptions', 'options' );
		};
		$asked = 0;
		$count = static function ( string $query ) use ( &$asked ): string {
			++$asked;
			return $query;
		};
		// A part whose photo was never read primes nothing of its own: it is read when it is asked for.
		$unread = self::part( array( 0, 0, 0 ) );
		$forget();
		add_filter( 'query', $count );
		$colours->prime( array_merge( $parts, array( $unread ) ) );
		$primed = $asked;
		foreach ( $parts as $part ) {
			self::assertNotNull( $colours->of( $part ) );
		}
		remove_filter( 'query', $count );
		self::assertSame( array( 1, 1 ), array( $primed, $asked ), 'PERF-1 (D-2038): the three kept readings, a size\'s its product\'s, in one query, none after' );

		$asked = 0;
		$forget();
		add_filter( 'query', $count );
		$colours->prime( array() );
		remove_filter( 'query', $count );
		self::assertSame( 0, $asked, 'no part, no query' );
	}
}
