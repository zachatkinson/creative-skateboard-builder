<?php
/**
 * The print file of an approved graphic, made with the host's own image library.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Service\GraphicApproval;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\OwnGdEditor;
use CreativeBranding\SkateboardBuilder\Tests\Support\OwnImagickEditor;
use DateTimeImmutable;
use Imagick;
use WC_Order;
use WC_Order_Item_Product;
use WC_Product_Simple;
use WP_Image_Editor_GD;

/**
 * Spec: Proof, rights, approval and the print file (A3): the job an approval queues makes the file from the original at
 * the shop's resolution, with the bleed, the graphic where it was placed, as a PNG or a JPEG in sRGB (D-2503), with
 * ImageMagick where it is the image library and with GD where its memory has room (D-2504); it is kept beside the
 * graphic, named on the line, noted on the order for staff, and goes with the graphic (D-2207).
 */
final class PrintFileTest extends IntegrationTestCase {

	private const PAST_SIDE = 'No print file was made for Deck to print: it is larger than ImageMagick may draw on this server. Lower the print resolution in the settings, or ask the host to raise ImageMagick\'s width and height limits, then make it again from the Your own graphic box. Site Health says what the limits are.';

	private const TOKEN = 'dddddddddddddddddddddddddddddddd';

	private WC_Order $order;

	private int $item;

	/**
	 * What to put back after the test.
	 *
	 * @var list<\Closure(): bool>
	 */
	private array $restore = array();

	public function set_up(): void {
		parent::set_up();
		// 150 DPI and no bleed: an 8.5 by 32 in deck is 1275 by 4800 pixels.
		update_option(
			'cbuild_settings',
			array(
				'graphic_print_dpi'   => 150,
				'graphic_print_bleed' => '0',
			)
		);
		// A red square, 100 pixels, placed 2 in wide, 1 in right of the middle and 2 in toward the tail.
		$this->graphic( 100, 100 );
		$this->ordered( '25400,50800,50800,0' );
	}

	public function tear_down(): void {
		$this->restored();
		$this->service( GraphicRemoval::class )->remove( $this->stored() );
		parent::tear_down();
	}

	public function test_an_approved_lines_png_is_the_deck_at_the_shops_resolution_with_the_graphic_where_it_was_placed(): void {
		$this->approve();
		$this->make_due_files();
		$name = self::TOKEN . '.print.' . $this->item . '.png';
		self::assertSame( $name, $this->line()->get_meta( GraphicLineKeys::PRINT, true ) );
		$path = (string) $this->service( GraphicFiles::class )->path( $name );
		$size = getimagesize( $path );
		self::assertIsArray( $size );
		self::assertSame( array( 1275, 4800, 'image/png' ), array( $size[0], $size[1], $size['mime'] ) );
		$image = imagecreatefrompng( $path );
		self::assertNotFalse( $image );
		// The middle is (637, 2400); the graphic's is 150 right and 300 down, 300 pixels square.
		self::assertSame( array( 255, 0, 0 ), self::rgb( $image, 637 + 150, 2400 + 300 ), 'the graphic where it was placed' );
		self::assertSame( array( 255, 0, 0 ), self::rgb( $image, 637 + 150 - 140, 2400 + 300 - 140 ) );
		self::assertSame( array( 255, 255, 255 ), self::rgb( $image, 637 + 150 - 160, 2400 + 300 ), 'white past it' );
		self::assertSame( array( 255, 255, 255 ), self::rgb( $image, 10, 10 ) );
		self::assertSame( array( 150, 150 ), imageresolution( $image ), 'the resolution written in' );
		self::assertContains( 'The print file for Deck to print is made. Download it from the Your own graphic box.', $this->notes() );
	}

	public function test_a_turned_graphic_and_the_bleed_on_every_side(): void {
		$this->assert_turned_with_the_bleed();
	}

	// Under GD too, which draws a turned graphic by a path of its own: scaled apart, turned, and copied onto the
	// sheet, where one that is not turned is resampled straight onto it (D-3061).
	public function test_gd_draws_a_turned_graphic_and_the_bleed_on_every_side(): void {
		$this->under_gd();
		$this->with_memory( 256 );
		$this->assert_turned_with_the_bleed();
	}

	/**
	 * A graphic 4 in wide and 2 in high, turned a quarter, on a sheet with half an inch of bleed.
	 */
	private function assert_turned_with_the_bleed(): void {
		update_option( 'cbuild_settings', array( 'graphic_print_dpi' => 150, 'graphic_print_bleed' => '0.5' ) );
		$this->graphic( 200, 100 );
		$this->ordered( '0,0,101600,90' );
		$this->approve();
		$this->make_due_files();
		$image = imagecreatefrompng( (string) $this->service( GraphicFiles::class )->path( self::TOKEN . '.print.' . $this->item . '.png' ) );
		self::assertNotFalse( $image );
		self::assertSame( array( 1275 + 150, 4800 + 150 ), array( imagesx( $image ), imagesy( $image ) ), 'half an inch on every side' );
		// 4 in wide and 2 in high, turned a quarter: 300 across and 600 down round the middle (712, 2475).
		self::assertSame( array( 255, 0, 0 ), self::rgb( $image, 712, 2475 + 280 ) );
		self::assertSame( array( 255, 255, 255 ), self::rgb( $image, 712 + 200, 2475 ), 'narrow across, once turned' );
	}

	// sRGB only (D-2491, D-2503): a JPEG is sRGB, with ImageMagick here or not, and a colour stored before the setting
	// came out is not read; the file carries 1.9.0's sRGB profile (D-2237), as print services take it.
	public function test_a_jpeg_is_srgb_with_the_profile_embedded_whatever_colour_was_stored(): void {
		update_option( 'cbuild_settings', array( 'graphic_print_dpi' => 150, 'graphic_print_bleed' => '0', 'graphic_print_type' => 'jpeg', 'graphic_print_colour' => 'cmyk' ) );
		$this->approve();
		$this->make_due_files();
		$path = (string) $this->service( GraphicFiles::class )->path( self::TOKEN . '.print.' . $this->item . '.jpg' );
		$size = getimagesize( $path, $info );
		self::assertIsArray( $size );
		self::assertSame( array( 'image/jpeg', 3 ), array( $size['mime'], $size['channels'] ?? null ), 'sRGB, not CMYK' );
		self::assertSame( "ICC_PROFILE\0\x01\x01" . self::profile(), $info['APP2'] ?? null );
		self::assertContains( 'The print file for Deck to print is made. Download it from the Your own graphic box.', $this->notes() );
	}

	public function test_a_png_carries_the_srgb_profile(): void {
		$this->approve();
		$this->make_due_files();
		$png = (string) file_get_contents( (string) $this->service( GraphicFiles::class )->path( self::TOKEN . '.print.' . $this->item . '.png' ) );
		self::assertSame( 'iCCP', substr( $png, 37, 4 ), 'right after the header' );
		$length = (int) unpack( 'N', substr( $png, 33, 4 ) )[1];
		self::assertSame( "sRGB\0\0", substr( $png, 41, 6 ) );
		self::assertSame( self::profile(), gzuncompress( substr( $png, 47, $length - 6 ) ) );
	}

	// The release audit's PERF-1 (D-3051): ImageMagick writes the file to the disk itself, under another name until
	// it is whole, and the profile goes into it there, so PHP never holds the file. The file is the one the bytes
	// made: the profile's chunk straight after the header, no colour chunk of ImageMagick's own beside it, readable
	// by the web server as WordPress writes a file, and nothing else left in the folder.
	public function test_imagemagick_writes_the_file_itself_with_the_profile_its_one_colour_chunk(): void {
		$this->approve();
		$this->make_due_files();
		$this->assert_written_whole_with_the_profile();
	}

	// D-3053: a photo's PNG deflated at ImageMagick's own level took 66 s to write at 600 DPI, past any request's
	// time, and 11 s at the fastest level, a fifth larger. A zlib stream's second byte says the level it was made
	// at in its two highest bits: 0 is the fastest.
	public function test_imagemagick_deflates_the_png_at_the_fastest_level(): void {
		$this->approve();
		$this->make_due_files();
		$this->assert_deflated_at_the_fastest_level();
	}

	// A file ImageMagick can't write whole leaves the line's last file as it was, and none half written (D-3051).
	public function test_a_file_imagemagick_cant_draw_leaves_the_last_one_as_it_was(): void {
		$this->assert_a_file_not_drawn_leaves_the_last();
	}

	/**
	 * The line's PNG is the one the library wrote: the profile's chunk straight after the header, no colour chunk of
	 * the library's own beside it, readable by the web server as WordPress writes a file, and nothing else left in
	 * the folder.
	 */
	private function assert_written_whole_with_the_profile(): void {
		$name  = self::TOKEN . '.print.' . $this->item . '.png';
		$path  = (string) $this->service( GraphicFiles::class )->path( $name );
		$png   = (string) file_get_contents( $path );
		$types = array();
		for ( $at = 8; $at < strlen( $png ); $at += 12 + (int) unpack( 'N', substr( $png, $at, 4 ) )[1] ) {
			$types[] = substr( $png, $at + 4, 4 );
		}
		self::assertSame( array( 'IHDR', 'iCCP', 'pHYs', 'IDAT', 'IEND' ), array_values( array_unique( $types ) ), 'the header, the profile, the resolution and the picture' );
		self::assertSame( 1, array_count_values( $types )['iCCP'] );
		self::assertSame( 0644, fileperms( $path ) & 0777 );
		$folder = $this->service( GraphicFiles::class );
		self::assertInstanceOf( \CreativeBranding\SkateboardBuilder\Port\GraphicPrints::class, $folder );
		self::assertSame( array( $name ), $folder->prints( self::TOKEN ), 'no file half written is left beside it' );
	}

	/**
	 * The line's PNG was deflated at zlib's fastest level, and reads, the graphic where it was placed.
	 */
	private function assert_deflated_at_the_fastest_level(): void {
		$png = (string) file_get_contents( (string) $this->service( GraphicFiles::class )->path( self::TOKEN . '.print.' . $this->item . '.png' ) );
		$at  = strpos( $png, 'IDAT' );
		self::assertIsInt( $at );
		self::assertSame( 0, ord( $png[ $at + 5 ] ) >> 6, 'the picture\'s zlib stream, made at the fastest level' );
		$image = imagecreatefromstring( $png );
		self::assertNotFalse( $image, 'and it reads' );
		self::assertSame( array( 255, 0, 0 ), self::rgb( $image, 637 + 150, 2400 + 300 ) );
		self::assertSame( array( 255, 255, 255 ), self::rgb( $image, 10, 10 ) );
		self::assertSame( array( 150, 150 ), imageresolution( $image ) );
	}

	/**
	 * A file made, then made again from an original the library reads none of: the first is whole, and none half
	 * written is beside it.
	 */
	private function assert_a_file_not_drawn_leaves_the_last(): void {
		$this->approve();
		$this->make_due_files();
		$name = self::TOKEN . '.print.' . $this->item . '.png';
		$path = (string) $this->service( GraphicFiles::class )->path( $name );
		$made = hash_file( 'sha256', $path );
		self::assertIsString( $made );
		file_put_contents( (string) $this->service( GraphicFiles::class )->path( self::TOKEN . '.png' ), 'not a picture' );
		self::assertNull( $this->service( GraphicApproval::class )->again( $this->order->get_id(), $this->item ) );
		$this->make_due_files();
		self::assertContains( 'No print file was made for Deck to print: the server couldn\'t read the graphic or write the file. Make it again from the Your own graphic box.', $this->notes() );
		self::assertSame( $made, hash_file( 'sha256', $path ), 'the file made before is whole' );
		$folder = $this->service( GraphicFiles::class );
		self::assertInstanceOf( \CreativeBranding\SkateboardBuilder\Port\GraphicPrints::class, $folder );
		self::assertSame( array( $name ), $folder->prints( self::TOKEN ), 'and none half written beside it' );
	}

	private static function profile(): string {
		return (string) file_get_contents( CBUILD_PATH . 'data/sRGB-v4.icc' );
	}

	// The print file and memory (D-2504): where GD is the image library, the job asks first how many pixels the memory
	// leaves room for. At 300 DPI with the 1/8 in bleed the sheet is 2625 by 9675 pixels; the graphic is not turned, so
	// GD holds the sheet and its PNG writer's rows, about 194 MB (222 MB before D-3177, D-3224); with 64 MB left above
	// what the request has taken, nothing is made and the note says why and how big.
	public function test_where_gd_has_no_room_nothing_is_made_and_the_note_says_the_size(): void {
		update_option( 'cbuild_settings', array() );
		$this->under_gd();
		$this->with_memory( 64 );
		$this->approve();
		$this->make_due_files();
		self::assertSame( '', $this->line()->get_meta( GraphicLineKeys::PRINT, true ) );
		self::assertFileDoesNotExist( (string) $this->service( GraphicFiles::class )->path( self::TOKEN . '.print.' . $this->item . '.png' ) );
		self::assertContains( 'No print file was made for Deck to print: at 2,625 by 9,675 pixels it needs about 194 MB of memory, more than the server leaves for images. Lower the print resolution in the settings, or ask the host for more memory or ImageMagick, then make it again from the Your own graphic box.', $this->notes() );
	}

	public function test_where_gd_has_room_it_makes_the_file(): void {
		$this->under_gd();
		$this->with_memory( 256 );
		$this->approve();
		$this->make_due_files();
		$image = imagecreatefrompng( (string) $this->service( GraphicFiles::class )->path( self::TOKEN . '.print.' . $this->item . '.png' ) );
		self::assertNotFalse( $image );
		self::assertSame( array( 255, 0, 0 ), self::rgb( $image, 637 + 150, 2400 + 300 ), 'the graphic where it was placed' );
		self::assertSame( array( 255, 255, 255 ), self::rgb( $image, 10, 10 ) );
	}

	// D-3060: GD writes the file to the disk itself, as ImageMagick does (D-3051), under another name until it is
	// whole, at zlib's fastest level (D-3053), and the profile goes into it there. Until then `imagepng()` ran at
	// level 6 into PHP's output buffer: a 300 DPI photo's file took 6.1 s to write where it takes 1.3 s. A zlib
	// stream's second byte says the level it was made at in its two highest bits: 0 is the fastest.
	public function test_gd_writes_the_file_itself_at_the_fastest_level_with_the_profile_its_one_colour_chunk(): void {
		$this->under_gd();
		$this->with_memory( 256 );
		$this->approve();
		$this->make_due_files();
		$this->assert_written_whole_with_the_profile();
		$this->assert_deflated_at_the_fastest_level();
	}

	// A file GD can't draw leaves the line's last file as it was, and none half written (D-3060).
	public function test_a_file_gd_cant_draw_leaves_the_last_one_as_it_was(): void {
		$this->under_gd();
		$this->with_memory( 256 );
		$this->assert_a_file_not_drawn_leaves_the_last();
	}

	// Where ImageMagick is the image library it makes the file instead, under its own limits, which it leaves as they
	// were (D-2686): the 222 MB file GD has no room for above is made.
	public function test_imagemagick_makes_the_file_gd_has_no_room_for_and_puts_its_limits_back(): void {
		self::assertTrue( class_exists( Imagick::class ), 'the integration site has ImageMagick' );
		update_option( 'cbuild_settings', array() );
		$this->with_memory( 64 );
		$memory = Imagick::getResourceLimit( Imagick::RESOURCETYPE_MEMORY );
		$map    = Imagick::getResourceLimit( Imagick::RESOURCETYPE_MAP );
		$this->approve();
		$this->make_due_files();
		$this->restored();
		self::assertSame( array( $memory, $map ), array( Imagick::getResourceLimit( Imagick::RESOURCETYPE_MEMORY ), Imagick::getResourceLimit( Imagick::RESOURCETYPE_MAP ) ) );
		$path = (string) $this->service( GraphicFiles::class )->path( self::TOKEN . '.print.' . $this->item . '.png' );
		$size = getimagesize( $path );
		self::assertIsArray( $size );
		self::assertSame( array( 2625, 9675 ), array( $size[0], $size[1] ) );
		self::assertContains( 'The print file for Deck to print is made. Download it from the Your own graphic box.', $this->notes() );
		$image = imagecreatefrompng( $path );
		self::assertNotFalse( $image );
		// The middle is (1312, 4837); the graphic's is 300 right and 600 down, 600 pixels square.
		self::assertSame( array( 255, 0, 0 ), self::rgb( $image, 1312 + 300 + 280, 4837 + 600 - 280 ) );
		self::assertSame( array( 255, 255, 255 ), self::rgb( $image, 1312 + 300 - 320, 4837 + 600 ) );
		self::assertSame( array( 300, 300 ), imageresolution( $image ) );
	}

	// Which library draws the file shows where ImageMagick is held to a width too small to draw it in: where it is the
	// image library, the job fails and says so; where GD is, GD draws it whatever ImageMagick's limits.
	public function test_the_library_wordpress_saves_with_draws_the_file(): void {
		$width           = Imagick::getResourceLimit( Imagick::RESOURCETYPE_WIDTH );
		$this->restore[] = static fn(): bool => Imagick::setResourceLimit( Imagick::RESOURCETYPE_WIDTH, $width );
		Imagick::setResourceLimit( Imagick::RESOURCETYPE_WIDTH, 10 );
		$this->approve();
		$this->make_due_files();
		self::assertSame( '', $this->line()->get_meta( GraphicLineKeys::PRINT, true ), 'ImageMagick, the library here, drew nothing' );
		// PERF-3 (D-3052): the limit is read first and named, where ImageMagick's own refusal said only that it failed.
		self::assertContains( self::PAST_SIDE, $this->notes() );
		$this->under_gd();
		self::assertNull( $this->service( GraphicApproval::class )->again( $this->order->get_id(), $this->item ) );
		$this->make_due_files();
		self::assertSame( self::TOKEN . '.print.' . $this->item . '.png', $this->line()->get_meta( GraphicLineKeys::PRINT, true ), 'GD drew it' );
	}

	// The release audit's PERF-3 (D-3052): Debian 12's and Ubuntu 24.04's ImageMagick 6 takes 16,000 pixels a side, and
	// a 600 DPI sheet is 19,650 tall. The limits are read before anything is drawn: the order's note names the limit
	// and Site Health says the numbers, where the job failed with "couldn't read the graphic or write the file".
	public function test_a_file_taller_than_imagemagick_may_draw_is_refused_by_name_and_site_health_says_so(): void {
		update_option( 'cbuild_settings', array( 'graphic_print_dpi' => 600 ) );
		foreach ( array( Imagick::RESOURCETYPE_WIDTH, Imagick::RESOURCETYPE_HEIGHT ) as $type ) {
			$was             = Imagick::getResourceLimit( $type );
			$this->restore[] = static fn(): bool => Imagick::setResourceLimit( $type, $was );
			Imagick::setResourceLimit( $type, 16000 );
		}
		$this->approve();
		$this->make_due_files();
		self::assertSame( '', $this->line()->get_meta( GraphicLineKeys::PRINT, true ) );
		self::assertContains( self::PAST_SIDE, $this->notes() );
		$health = $this->service( \CreativeBranding\SkateboardBuilder\Health\PrintHealth::class );
		$tests  = $health->tests( array( 'direct' => array() ) );
		self::assertIsArray( $tests );
		self::assertSame( array( $health, 'limited' ), $tests['direct']['cbuild_graphic_print']['test'] ?? null, 'Site Health has the test where ImageMagick makes the file' );
		$result = $health->limited();
		self::assertSame( 'recommended', $result['status'] );
		self::assertSame( '<p>This site makes print files with ImageMagick, which the server holds to images of 16,000 by 16,000 pixels. At the shop&#039;s 600 DPI, a full-size deck&#039;s print file is 5,250 by 19,650 pixels, so it is not made, and the order&#039;s note says so.</p>', $result['description'] );
		$this->under_gd();
		self::assertSame( array( 'direct' => array() ), $health->tests( array( 'direct' => array() ) ), 'GD has no such limits' );
	}

	// The memory and the disk ImageMagick may use between them, less than the sheet and the graphic on it take.
	public function test_a_file_past_imagemagicks_memory_and_disk_is_refused_by_name(): void {
		update_option( 'cbuild_settings', array() );
		foreach ( array( Imagick::RESOURCETYPE_MEMORY, Imagick::RESOURCETYPE_DISK ) as $type ) {
			$was             = Imagick::getResourceLimit( $type );
			$this->restore[] = static fn(): bool => Imagick::setResourceLimit( $type, $was );
			Imagick::setResourceLimit( $type, 32 * 1048576 );
		}
		$this->approve();
		$this->make_due_files();
		self::assertSame( '', $this->line()->get_meta( GraphicLineKeys::PRINT, true ) );
		self::assertContains( 'No print file was made for Deck to print: it takes more memory and disk space to draw than ImageMagick may use on this server. Lower the print resolution in the settings, or ask the host to raise ImageMagick\'s memory and disk limits, then make it again from the Your own graphic box. Site Health says more.', $this->notes() );
	}

	// #294 (D-2730): an image plugin's own editor in the place of WordPress's is the library it extends, for the print
	// file as for the upload: ImageMagick held to a width too small fails under the plugin's Imagick, and GD draws under
	// the plugin's GD.
	public function test_a_plugins_editor_in_the_place_of_wordpresss_draws_with_the_library_it_extends(): void {
		$width           = Imagick::getResourceLimit( Imagick::RESOURCETYPE_WIDTH );
		$this->restore[] = static fn(): bool => Imagick::setResourceLimit( Imagick::RESOURCETYPE_WIDTH, $width );
		Imagick::setResourceLimit( Imagick::RESOURCETYPE_WIDTH, 10 );
		$this->only( OwnImagickEditor::class );
		$this->approve();
		$this->make_due_files();
		self::assertSame( '', $this->line()->get_meta( GraphicLineKeys::PRINT, true ), 'the plugin\'s Imagick is ImageMagick' );
		$this->only( OwnGdEditor::class );
		self::assertNull( $this->service( GraphicApproval::class )->again( $this->order->get_id(), $this->item ) );
		$this->make_due_files();
		self::assertSame( self::TOKEN . '.print.' . $this->item . '.png', $this->line()->get_meta( GraphicLineKeys::PRINT, true ), 'the plugin\'s GD drew it' );
	}

	/**
	 * Offer one editor alone, in place of any offered before, till the test ends.
	 *
	 * @param string $editor The editor's class.
	 */
	private function only( string $editor ): void {
		$offered         = static fn(): array => array( $editor );
		$this->restore[] = static fn(): bool => remove_filter( 'wp_image_editors', $offered );
		add_filter( 'wp_image_editors', $offered );
	}

	public function test_a_waiting_line_or_a_graphic_gone_makes_no_file_and_says_so(): void {
		$this->make_due_files();
		self::assertSame( '', $this->line()->get_meta( GraphicLineKeys::PRINT, true ) );
		self::assertContains( 'No print file was made for Deck to print, as its graphic isn\'t approved.', $this->notes() );
		$this->approve();
		$this->service( GraphicFiles::class )->delete( $this->stored()->fileName() );
		$this->make_due_files();
		self::assertContains( 'No print file was made for Deck to print: the shopper\'s graphic is gone from the server.', $this->notes() );
	}

	// The release audit's UPD-3 (D-2835): a job that throws left no note and no log line, and the box said the file was
	// being made. It is logged by class and code, noted on the order as not made, and thrown again for the queue.
	public function test_a_job_that_throws_is_logged_noted_and_thrown_again(): void {
		$this->approve();
		$container = \CreativeBranding\SkateboardBuilder\Plugin::container();
		$was       = $container->get( \CreativeBranding\SkateboardBuilder\Service\PrintFiles::class );
		$logger    = new \CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger();
		$logged    = $container->get( \CreativeBranding\SkateboardBuilder\Port\Logger::class );
		$images    = new class() implements \CreativeBranding\SkateboardBuilder\Port\PrintImages {
			public function room(): ?int {
				return null;
			}

			public function limits( string $type ): ?\CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLimits {
				return null;
			}

			public function make( string $from, \CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout $layout, string $to, string $type ): bool {
				throw new \RuntimeException( 'shopper+7@example.com', 7 );
			}
		};
		$container->set( \CreativeBranding\SkateboardBuilder\Port\Logger::class, $logger );
		$container->set(
			\CreativeBranding\SkateboardBuilder\Service\PrintFiles::class,
			new \CreativeBranding\SkateboardBuilder\Service\PrintFiles( $this->service( \CreativeBranding\SkateboardBuilder\Port\GraphicReviews::class ), $this->service( GraphicStore::class ), $this->service( GraphicFiles::class ), $images, $this->service( \CreativeBranding\SkateboardBuilder\Port\PrintTerms::class ), $this->service( \CreativeBranding\SkateboardBuilder\Port\DiskSpace::class ), $this->service( \CreativeBranding\SkateboardBuilder\Port\GraphicTerms::class ) )
		);
		try {
			$this->make_due_files();
			self::fail( 'The job did not throw, so the queue would not mark it failed.' );
		} catch ( \RuntimeException $thrown ) {
			self::assertSame( 7, $thrown->getCode() );
		} finally {
			$container->set( \CreativeBranding\SkateboardBuilder\Service\PrintFiles::class, $was );
			$container->set( \CreativeBranding\SkateboardBuilder\Port\Logger::class, $logged );
		}
		self::assertContains( 'No print file was made for Deck to print: the server couldn\'t read the graphic or write the file. Make it again from the Your own graphic box.', $this->notes() );
		self::assertSame( '', $this->line()->get_meta( GraphicLineKeys::PRINT, true ) );
		$said = (string) wp_json_encode( $logger->lines );
		self::assertStringContainsString( 'A print file\'s job failed; the file was not made.', $said );
		self::assertStringContainsString( 'RuntimeException', $said );
		self::assertStringNotContainsString( 'shopper+7@example.com', $said, 'the message is never logged' );
	}

	// The release audit's UPD-6 and UPD-3 (D-2835): the print job is filed in a group of its own, and each activation
	// queues the walk that queues it again for an approved line with no file, which deactivation's cancel left so.
	public function test_activation_queues_the_print_file_an_approved_line_is_owed_in_its_own_group(): void {
		// The order holds the graphic, as the checkout writes it: the walk finds a graphic's orders by its record.
		$this->service( \CreativeBranding\SkateboardBuilder\Port\GraphicHolds::class )->hold( self::TOKEN, $this->order->get_id() );
		$this->approve();
		$args = array(
			'order' => $this->order->get_id(),
			'item'  => $this->item,
		);
		self::assertTrue( as_has_scheduled_action( GraphicApproval::PRINT_JOB, $args, GraphicLineKeys::PRINT_GROUP ), 'filed in its own group' );
		self::assertFalse( as_has_scheduled_action( GraphicApproval::PRINT_JOB, $args, \CreativeBranding\SkateboardBuilder\Support\Options::QUEUE_GROUP ) );
		\CreativeBranding\SkateboardBuilder\Install\Deactivator::site();
		self::assertFalse( as_has_scheduled_action( GraphicApproval::PRINT_JOB, $args ), 'deactivation cancels it' );
		\CreativeBranding\SkateboardBuilder\Install\Activator::site();
		self::assertTrue( as_has_scheduled_action( GraphicLineKeys::OWED, array( 'from' => 0 ), GraphicLineKeys::PRINT_GROUP ), 'activation queues the walk' );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the plugin's own job.
		do_action_ref_array( GraphicLineKeys::OWED, array( 0 ) );
		self::assertTrue( as_has_scheduled_action( GraphicApproval::PRINT_JOB, $args, GraphicLineKeys::PRINT_GROUP ), 'the walk queues the line\'s print file again' );
	}

	// The release audit's SEC-11 and ALL-E8 (D-2836): glob() read the uploads path's own bracket as a pattern, so under
	// such a path a graphic's print files were never found, and stayed when it went.
	public function test_under_an_uploads_path_that_holds_a_bracket_a_print_file_is_found_and_goes_with_its_graphic(): void {
		$base  = wp_get_upload_dir()['basedir'] . '/shop [old]';
		$moved = static fn( array $uploads ): array => array_merge(
			$uploads,
			array(
				'basedir' => $base,
				'path'    => $base . $uploads['subdir'],
			)
		);
		add_filter( 'upload_dir', $moved );
		try {
			$path = $this->service( GraphicFiles::class )->path( self::TOKEN . '.print.' . $this->item . '.png' );
			self::assertIsString( $path );
			self::assertStringContainsString( '/shop [old]/', $path );
			file_put_contents( $path, 'print' );
			$folder = $this->service( GraphicFiles::class );
			self::assertInstanceOf( \CreativeBranding\SkateboardBuilder\Port\GraphicPrints::class, $folder );
			self::assertCount( 1, $folder->prints( self::TOKEN ) );
			$this->service( \CreativeBranding\SkateboardBuilder\Service\GraphicLeftovers::class )->forget( self::TOKEN );
			self::assertFileDoesNotExist( $path );
		} finally {
			remove_filter( 'upload_dir', $moved );
			$left = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST );
			foreach ( $left as $entry ) {
				$entry->isDir() ? rmdir( (string) $entry ) : unlink( (string) $entry );
			}
			rmdir( $base );
		}
	}

	// The release audit's P-9 (D-2837): the notes and the action the email is sent on were the order screen's handler's,
	// so an approval or a refusal taken through the service by any other caller told nobody.
	public function test_a_decision_taken_through_the_service_notes_the_order_and_announces_it(): void {
		$heard = array();
		$hears = static function ( int $order, int $item ) use ( &$heard ): void {
			$heard[] = array( current_action(), $order, $item );
		};
		add_action( 'cbuild_graphic_approved', $hears, 10, 2 );
		add_action( 'cbuild_graphic_refused', $hears, 10, 2 );
		$this->approve();
		self::assertSame( array( array( 'cbuild_graphic_approved', $this->order->get_id(), $this->item ) ), $heard );
		self::assertContains( \CreativeBranding\SkateboardBuilder\Words\ReviewWords::approved( 'Deck to print' ), $this->notes() );
		// The line waits again, as a second deck's would, so it can be refused.
		$line = $this->line();
		$line->update_meta_data( GraphicLineKeys::REVIEW, Review::pending()->toArray() );
		$line->save();
		$reasons = \CreativeBranding\SkateboardBuilder\Words\ReviewWords::kept( $this->service( \CreativeBranding\SkateboardBuilder\Port\PrintTerms::class )->settings() );
		self::assertNull( $this->service( GraphicApproval::class )->refuse( $this->order->get_id(), $this->item, $reasons[0], $reasons, 1, 'by hand', 'failed %s' ) );
		self::assertSame( array( 'cbuild_graphic_refused', $this->order->get_id(), $this->item ), $heard[1] ?? null );
		self::assertContains( \CreativeBranding\SkateboardBuilder\Words\ReviewWords::unpaid(), $this->notes(), 'the order was not paid, and the note says nothing was refunded' );
	}

	public function test_the_print_file_goes_with_its_graphic(): void {
		$this->approve();
		$this->make_due_files();
		$files = $this->service( GraphicFiles::class );
		self::assertGreaterThan( 0, $files->size( self::TOKEN . '.print.' . $this->item . '.png' ) );
		$this->service( GraphicRemoval::class )->remove( $this->stored() );
		self::assertSame( 0, $files->size( self::TOKEN . '.print.' . $this->item . '.png' ) );
		$this->graphic( 100, 100 );
	}

	/**
	 * Put back what the test changed, so reading a large file back has PHP's memory again.
	 */
	private function restored(): void {
		foreach ( $this->restore as $restore ) {
			$restore();
		}
		$this->restore = array();
	}

	/**
	 * Save graphics with GD alone, as a host without ImageMagick does.
	 */
	private function under_gd(): void {
		add_filter( 'wp_image_editors', static fn(): array => array( WP_Image_Editor_GD::class ) );
	}

	/**
	 * Leave image work this many megabytes above what the request has taken, PHP's limit and WordPress's for images
	 * alike, until the test ends.
	 *
	 * @param int $megabytes The megabytes.
	 */
	private function with_memory( int $megabytes ): void {
		$was   = (string) ini_get( 'memory_limit' );
		$limit = (string) ( memory_get_usage( true ) + $megabytes * 1048576 );
		ini_set( 'memory_limit', $limit ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- the test's own limit, put back after.
		add_filter( 'image_memory_limit', static fn(): string => $limit );
		$this->restore[] = static fn(): bool => false !== ini_set( 'memory_limit', $was ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- put back.
	}

	/**
	 * A red graphic of a size, its file in the private folder.
	 *
	 * @param int $width  Its width in pixels.
	 * @param int $height Its height.
	 */
	private function graphic( int $width, int $height ): void {
		$store = $this->service( GraphicStore::class );
		if ( null !== $store->find( self::TOKEN ) ) {
			$this->service( GraphicRemoval::class )->remove( $this->stored() );
		}
		$graphic = new Graphic( self::TOKEN, GraphicOwner::signedIn( 1 )->key, GraphicType::Png, $width, $height, 1000, new DateTimeImmutable( '2026-12-06 12:00:00' ), 0 );
		$store->add( $graphic );
		$image = imagecreatetruecolor( $width, $height );
		self::assertNotFalse( $image );
		imagefill( $image, 0, 0, (int) imagecolorallocate( $image, 255, 0, 0 ) );
		imagepng( $image, (string) $this->service( GraphicFiles::class )->path( $graphic->fileName() ) );
	}

	/**
	 * The graphic's record.
	 */
	private function stored(): Graphic {
		$graphic = $this->service( GraphicStore::class )->find( self::TOKEN );
		self::assertNotNull( $graphic );
		return $graphic;
	}

	/**
	 * An order for an 8.5 by 32 in deck with the graphic placed on its line.
	 *
	 * @param string $at The placement.
	 */
	private function ordered( string $at ): void {
		$deck = new WC_Product_Simple();
		$deck->set_name( 'Deck to print' );
		$deck->set_regular_price( '80' );
		$deck->save();
		$order      = wc_create_order();
		$this->item = (int) $order->add_product( $deck, 1 );
		$order->set_billing_email( 'shopper+2@example.com' );
		$order->save();
		$item = $order->get_item( $this->item );
		self::assertInstanceOf( WC_Order_Item_Product::class, $item );
		$item->update_meta_data(
			GraphicLineKeys::LINE,
			array(
				'token'  => self::TOKEN,
				'kit'    => 1,
				'deck'   => $deck->get_id(),
				'at'     => $at,
				'dpi'    => 300,
				'width'  => 215900,
				'length' => 812800,
			)
		);
		$item->update_meta_data( GraphicLineKeys::REVIEW, Review::pending()->toArray() );
		$item->save();
		$this->order = $order;
	}

	/**
	 * Approve the line, as staff.
	 */
	private function approve(): void {
		self::assertNull( $this->service( GraphicApproval::class )->approve( $this->order->get_id(), $this->item, 1 ) );
	}

	/**
	 * Run the print file's job, as Action Scheduler does.
	 */
	private function make_due_files(): void {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the plugin's own job.
		do_action_ref_array( GraphicApproval::PRINT_JOB, array( $this->order->get_id(), $this->item ) );
	}

	/**
	 * The deck's line as kept.
	 */
	private function line(): WC_Order_Item_Product {
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		$item = $order->get_item( $this->item );
		self::assertInstanceOf( WC_Order_Item_Product::class, $item );
		return $item;
	}

	/**
	 * The order's notes for staff.
	 *
	 * @return list<string>
	 */
	private function notes(): array {
		$notes = wc_get_order_notes( array( 'order_id' => $this->order->get_id() ) );
		return array_values( array_map( static fn( object $note ): string => (string) $note->content, array_filter( $notes, static fn( object $note ): bool => ! $note->customer_note ) ) );
	}

	/**
	 * A pixel's red, green and blue.
	 *
	 * @param \GdImage $image The image.
	 * @param int      $x     Across.
	 * @param int      $y     Down.
	 * @return array{int, int, int}
	 */
	private static function rgb( \GdImage $image, int $x, int $y ): array {
		$colour = imagecolorsforindex( $image, (int) imagecolorat( $image, $x, $y ) );
		return array( $colour['red'], $colour['green'], $colour['blue'] );
	}
}
