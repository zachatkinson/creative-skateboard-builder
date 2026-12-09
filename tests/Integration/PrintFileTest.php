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
use DateTimeImmutable;
use WC_Order;
use WC_Order_Item_Product;
use WC_Product_Simple;

/**
 * Spec: Proof, rights, approval and the print file (A3): the job an approval queues makes the file from the original at
 * the shop's resolution, with the bleed, the graphic where it was placed, as a PNG or a JPEG, and CMYK only where it can
 * be made; it is kept beside the graphic, named on the line, noted on the order for staff, and goes with the graphic
 * (D-2207).
 */
final class PrintFileTest extends IntegrationTestCase {

	private const TOKEN = 'dddddddddddddddddddddddddddddddd';

	private WC_Order $order;

	private int $item;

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
		$this->service( GraphicRemoval::class )->remove( $this->stored() );
		parent::tear_down();
	}

	public function test_an_approved_lines_png_is_the_deck_at_the_shops_resolution_with_the_graphic_where_it_was_placed(): void {
		$this->approve();
		$this->make_due_files();
		$name = self::TOKEN . '.print.png';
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
		update_option( 'cbuild_settings', array( 'graphic_print_dpi' => 150, 'graphic_print_bleed' => '0.5' ) );
		$this->graphic( 200, 100 );
		$this->ordered( '0,0,101600,90' );
		$this->approve();
		$this->make_due_files();
		$image = imagecreatefrompng( (string) $this->service( GraphicFiles::class )->path( self::TOKEN . '.print.png' ) );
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
		$path = (string) $this->service( GraphicFiles::class )->path( self::TOKEN . '.print.jpg' );
		$size = getimagesize( $path, $info );
		self::assertIsArray( $size );
		self::assertSame( array( 'image/jpeg', 3 ), array( $size['mime'], $size['channels'] ?? null ), 'sRGB, not CMYK' );
		self::assertSame( "ICC_PROFILE\0\x01\x01" . self::profile(), $info['APP2'] ?? null );
		self::assertContains( 'The print file for Deck to print is made. Download it from the Your own graphic box.', $this->notes() );
	}

	public function test_a_png_carries_the_srgb_profile(): void {
		$this->approve();
		$this->make_due_files();
		$png = (string) file_get_contents( (string) $this->service( GraphicFiles::class )->path( self::TOKEN . '.print.png' ) );
		self::assertSame( 'iCCP', substr( $png, 37, 4 ), 'right after the header' );
		$length = (int) unpack( 'N', substr( $png, 33, 4 ) )[1];
		self::assertSame( "sRGB\0\0", substr( $png, 41, 6 ) );
		self::assertSame( self::profile(), gzuncompress( substr( $png, 47, $length - 6 ) ) );
	}

	private static function profile(): string {
		return (string) file_get_contents( CBUILD_PATH . 'data/sRGB-v4.icc' );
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

	public function test_the_print_file_goes_with_its_graphic(): void {
		$this->approve();
		$this->make_due_files();
		$files = $this->service( GraphicFiles::class );
		self::assertGreaterThan( 0, $files->size( self::TOKEN . '.print.png' ) );
		$this->service( GraphicRemoval::class )->remove( $this->stored() );
		self::assertSame( 0, $files->size( self::TOKEN . '.print.png' ) );
		$this->graphic( 100, 100 );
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
