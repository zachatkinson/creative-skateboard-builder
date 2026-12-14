<?php
/**
 * PrintFiles.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintFile;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLimits;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintMemory;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Service\PrintFiles;
use CreativeBranding\SkateboardBuilder\Service\PrintOutcome;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeDiskSpace;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakePrintImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphicReviews;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPrintTerms;
use CreativeBranding\SkateboardBuilder\Tests\Support\KeptGraphics;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Spec: Proof, rights, approval and the print file (A3): an approved line's print file is made from the original at
 * the shop's resolution, bleed and type, beside it in the private folder, and the outcome says where nothing was made
 * (D-2207), the memory too small among the reasons (D-2504).
 */
final class PrintFilesTest extends TestCase {

	private const TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	private InMemoryGraphicReviews $reviews;

	private InMemoryGraphics $graphics;

	private FakePrintImages $images;

	private InMemoryPrintTerms $terms;

	private FakeDiskSpace $space;

	protected function setUp(): void {
		$this->reviews                 = new InMemoryGraphicReviews();
		$this->reviews->orders[40][7]  = array(
			'line'   => KeptGraphics::deckLine(),
			'review' => Review::pending()->approve( 3, new DateTimeImmutable( '@1800000000' ) ) ?? Review::pending(),
			'print'  => '',
		);
		$this->graphics                = new InMemoryGraphics();
		$this->graphics->records[ self::TOKEN ]    = new Graphic( self::TOKEN, GraphicOwner::signedIn( 1 )->key, GraphicType::Png, 2550, 9600, 5, new DateTimeImmutable( '@1800000000' ), 40 );
		$this->graphics->files[ self::TOKEN . '.png' ] = 'bytes';
		$this->images                  = new FakePrintImages();
		$this->terms                   = new InMemoryPrintTerms();
		$this->space                   = new FakeDiskSpace( null );
	}

	public function test_the_file_is_made_at_the_shops_settings_beside_the_original_and_kept_on_the_line(): void {
		self::assertSame( PrintOutcome::Made, $this->files()->make( 40, 7 ) );
		self::assertCount( 1, $this->images->made );
		[ $from, $layout, $to, $type ] = $this->images->made[0];
		self::assertSame( '/private/' . self::TOKEN . '.png', $from );
		self::assertSame( '/private/' . self::TOKEN . '.print.7.png', $to );
		self::assertSame( 'png', $type );
		self::assertSame( array( 2625, 9675, 300 ), array( $layout->width, $layout->height, $layout->dpi ), '1/8 in bleed at 300' );
		self::assertSame( self::TOKEN . '.print.7.png', $this->reviews->orders[40][7]['print'] );
	}

	// sRGB only (D-2503): a colour stored before the setting came out asks for nothing more.
	public function test_a_jpeg_at_another_resolution_and_bleed(): void {
		$this->terms->settings = array(
			'graphic_print_type'   => 'jpeg',
			'graphic_print_colour' => 'cmyk',
			'graphic_print_dpi'    => 150,
			'graphic_print_bleed'  => '0',
		);
		self::assertSame( PrintOutcome::Made, $this->files()->make( 40, 7 ) );
		[ , $layout, $to, $type ] = $this->images->made[0];
		self::assertSame( array( '/private/' . self::TOKEN . '.print.7.jpg', 'jpeg' ), array( $to, $type ) );
		self::assertSame( array( 1275, 4800, 150 ), array( $layout->width, $layout->height, $layout->dpi ) );
	}

	public function test_nothing_is_made_for_a_line_not_approved_or_not_there(): void {
		$this->reviews->orders[40][7]['review'] = Review::pending();
		self::assertSame( PrintOutcome::NotApproved, $this->files()->make( 40, 7 ) );
		self::assertSame( PrintOutcome::NotApproved, $this->files()->make( 40, 8 ) );
		$this->reviews->orders[40][7]['review'] = Review::pending()->refuse( 'No', 3, new DateTimeImmutable() ) ?? Review::pending();
		self::assertSame( PrintOutcome::NotApproved, $this->files()->make( 40, 7 ) );
		self::assertSame( array(), $this->images->made );
	}

	public function test_nothing_is_made_where_the_graphic_or_its_file_is_gone_or_the_folder_is(): void {
		unset( $this->graphics->files[ self::TOKEN . '.png' ] );
		self::assertSame( PrintOutcome::Missing, $this->files()->make( 40, 7 ) );
		$this->graphics->files[ self::TOKEN . '.png' ] = '';
		self::assertSame( PrintOutcome::Missing, $this->files()->make( 40, 7 ), 'an empty file' );
		$this->graphics->files[ self::TOKEN . '.png' ] = 'b';
		self::assertSame( PrintOutcome::Made, $this->files()->make( 40, 7 ), 'a byte is a file, which the image maker judges' );
		$this->images->made = array();
		$this->graphics->files[ self::TOKEN . '.png' ] = 'bytes';
		$this->graphics->noFolder                      = true;
		self::assertSame( PrintOutcome::Missing, $this->files()->make( 40, 7 ) );
		$this->graphics->noFolder = false;
		unset( $this->graphics->records[ self::TOKEN ] );
		self::assertSame( PrintOutcome::Missing, $this->files()->make( 40, 7 ) );
		self::assertSame( array(), $this->images->made );
	}

	public function test_a_file_too_large_or_one_not_written_is_not_kept(): void {
		$this->terms->settings = array(
			'graphic_print_dpi'   => 600,
			'graphic_print_bleed' => '0.5',
		);
		self::assertSame( PrintOutcome::Made, $this->files()->make( 40, 7 ), 'an 8.5 by 32 in deck at the most is about 113 megapixels' );
		$this->images->made                   = array();
		$this->reviews->orders[40][7]['line'] = KeptGraphics::deckLine( 254000, 1066800 );
		self::assertSame( PrintOutcome::TooLarge, $this->files()->make( 40, 7 ), 'a 10 by 42 in longboard\'s is about 163' );
		self::assertSame( array(), $this->images->made );
		$this->terms->settings = array();
		$this->images->makes   = false;
		$this->reviews->orders[40][7]['print'] = '';
		self::assertSame( PrintOutcome::Failed, $this->files()->make( 40, 7 ) );
		self::assertSame( '', $this->reviews->orders[40][7]['print'] );
	}

	// The release audit's PERF-3 (D-3052): where ImageMagick makes the file, the job reads the limits its host sets
	// first, and a file past one is not drawn: the outcome names the limit, where ImageMagick's own refusal said only
	// that the file was not made. Debian 12's ImageMagick 6 takes 16,000 pixels a side, and this deck's file at 600 DPI
	// is 19,350 tall.
	public function test_where_imagemagicks_limits_are_past_nothing_is_drawn_and_the_limit_is_named(): void {
		$this->images->limits  = new PrintLimits( 16000, 16000, 128000000, 268435456, 1073741824, 8 );
		self::assertSame( PrintOutcome::Made, $this->files()->make( 40, 7 ), 'the default 300 DPI is inside them' );
		self::assertSame( array( 'png' ), $this->images->limited, 'asked of the library that makes the type' );
		$this->images->made    = array();
		$this->terms->settings = array( 'graphic_print_dpi' => 600, 'graphic_print_type' => 'jpeg' );
		self::assertSame( PrintOutcome::PastSide, $this->files()->make( 40, 7 ) );
		self::assertSame( array( 'png', 'jpeg' ), $this->images->limited );
		$this->terms->settings = array();
		$this->images->limits  = new PrintLimits( 16000, 16000, 128000000, 268435456, 0, 8 );
		self::assertSame( PrintOutcome::PastRoom, $this->files()->make( 40, 7 ), 'more than its memory, and no disk' );
		self::assertSame( array(), $this->images->made, 'nothing drawn' );
	}

	// The print file and memory (D-2504): where GD makes the file, the job asks first how many pixels the memory leaves
	// room for, and where they are fewer than it needs, makes nothing and says the file's size and the memory it needs.
	public function test_where_gd_has_no_room_for_the_file_nothing_is_made_and_its_size_is_said(): void {
		$layout = PrintLayout::of( KeptGraphics::deckLine(), new ArtSize( 2550, 9600 ), 300, 125 );
		self::assertNotNull( $layout );
		$needed = PrintMemory::pixels( $layout, new ArtSize( 2550, 9600 ) );
		$this->images->room = $needed - 1;
		self::assertSame( PrintOutcome::NoMemory, $this->files()->make( 40, 7 ) );
		self::assertSame( array(), $this->images->made, 'nothing made' );
		self::assertSame( '', $this->reviews->orders[40][7]['print'] );
		self::assertSame(
			array(
				'width'     => 2625,
				'height'    => 9675,
				'megabytes' => PrintMemory::megabytes( $needed ),
			),
			$this->files()->needs( 40, 7 )
		);
		$this->images->room = $needed;
		self::assertSame( PrintOutcome::Made, $this->files()->make( 40, 7 ), 'room for every pixel is enough' );
		$this->images->made = array();
		$this->images->room = null;
		self::assertSame( PrintOutcome::Made, $this->files()->make( 40, 7 ), 'ImageMagick, or no memory limit, is not asked' );
	}

	// The free space (D-2493, D-2550): before it draws, the job asks whether the disk keeps the shop's margin after the
	// largest the print file may be, four bytes a pixel and 64 KiB, and where it would not, makes nothing.
	public function test_where_the_disk_would_keep_less_than_the_margin_nothing_is_made(): void {
		$this->graphics->settings = array( 'graphic_space_margin' => 100 );
		$most                     = 2625 * 9675 * 4 + 65536;
		$this->space->free        = 100 * 1048576 + $most - 1;
		self::assertSame( PrintOutcome::NoSpace, $this->files()->make( 40, 7 ) );
		self::assertSame( array(), $this->images->made, 'nothing drawn' );
		self::assertSame( '', $this->reviews->orders[40][7]['print'] );
		self::assertSame( 1, $this->space->reads );
		$this->space->free = 100 * 1048576 + $most;
		self::assertSame( PrintOutcome::Made, $this->files()->make( 40, 7 ), 'the margin kept to the byte is enough' );
		$this->images->made = array();
		$this->space->free  = null;
		self::assertSame( PrintOutcome::Made, $this->files()->make( 40, 7 ), 'a disk that can\'t be read doesn\'t stop the job, as Site Health says it' );
	}

	public function test_the_largest_a_print_file_may_be(): void {
		$layout = PrintLayout::of( KeptGraphics::deckLine(), new ArtSize( 2550, 9600 ), 300, 125 );
		self::assertNotNull( $layout );
		self::assertSame( 2625 * 9675 * 4 + 65536, PrintFile::most( $layout ) );
	}

	public function test_where_the_memory_has_no_room_the_disk_is_not_asked(): void {
		$this->images->room = 1;
		$this->space->free  = 0;
		self::assertSame( PrintOutcome::NoMemory, $this->files()->make( 40, 7 ) );
		self::assertSame( 0, $this->space->reads );
	}

	public function test_a_line_that_makes_no_layout_needs_nothing_said(): void {
		self::assertNull( $this->files()->needs( 40, 8 ), 'no line' );
		$this->reviews->orders[40][7]['review'] = Review::pending();
		self::assertNull( $this->files()->needs( 40, 7 ), 'not approved' );
		$this->reviews->orders[40][7]['review'] = Review::pending()->approve( 3, new DateTimeImmutable( '@1800000000' ) ) ?? Review::pending();
		unset( $this->graphics->records[ self::TOKEN ] );
		self::assertNull( $this->files()->needs( 40, 7 ), 'the graphic gone' );
	}

	public function test_the_print_files_names(): void {
		self::assertSame( array( 'png' => 'png', 'jpeg' => 'jpg' ), PrintFile::ENDINGS );
		self::assertSame( 'x.print.7.png', PrintFile::name( 'x', 'png', 7 ) );
		self::assertSame( 'x.print.7.jpg', PrintFile::name( 'x', 'jpeg', 7 ) );
		self::assertSame( 'x.print.7.png', PrintFile::name( 'x', 'tiff', 7 ) );
		self::assertSame( array( 'x.print.7.png', 'x.print.7.jpg' ), PrintFile::names( 'x', 7 ) );
	}

	// A4's audit, F1 (D-2685): a graphic two orders hold, each line on its own deck, has a print file for each line,
	// drawn from that line's own placement, and making one never overwrites the other's. It does not cover the image's
	// drawing, which `PrintFileTest` (integration) covers.
	public function test_two_lines_holding_one_graphic_each_have_their_own_file(): void {
		$this->reviews->orders[41][9] = array(
			'line'   => KeptGraphics::deckLine( 203200, 787400 ),
			'review' => Review::pending()->approve( 3, new DateTimeImmutable( '@1800000000' ) ) ?? Review::pending(),
			'print'  => '',
		);
		self::assertSame( PrintOutcome::Made, $this->files()->make( 40, 7 ) );
		self::assertSame( PrintOutcome::Made, $this->files()->make( 41, 9 ) );
		self::assertSame( array( '/private/' . self::TOKEN . '.print.7.png', '/private/' . self::TOKEN . '.print.9.png' ), array( $this->images->made[0][2], $this->images->made[1][2] ) );
		self::assertSame( array( 2625, 2475 ), array( $this->images->made[0][1]->width, $this->images->made[1][1]->width ), 'each from its own deck' );
		self::assertSame( array( self::TOKEN . '.print.7.png', self::TOKEN . '.print.9.png' ), array( $this->reviews->orders[40][7]['print'], $this->reviews->orders[41][9]['print'] ) );
	}

	// A4's audit, A-6 (D-2685): made again after the shop changed the file's type, the line's file in the old type goes,
	// so a line keeps one print file; another line's file stays.
	public function test_made_again_in_another_type_the_lines_old_file_goes(): void {
		$this->graphics->files[ self::TOKEN . '.print.7.png' ] = 'old';
		$this->graphics->files[ self::TOKEN . '.print.9.png' ] = 'another line\'s';
		// The file the image library writes, which the fake's folder holds as the real one would once it is made.
		$this->graphics->files[ self::TOKEN . '.print.7.jpg' ] = 'made';
		$this->terms->settings                                 = array( 'graphic_print_type' => 'jpeg' );
		self::assertSame( PrintOutcome::Made, $this->files()->make( 40, 7 ) );
		self::assertArrayNotHasKey( self::TOKEN . '.print.7.png', $this->graphics->files );
		self::assertArrayHasKey( self::TOKEN . '.print.9.png', $this->graphics->files );
		self::assertArrayHasKey( self::TOKEN . '.print.7.jpg', $this->graphics->files, 'the file just made stays' );
	}

	/**
	 * The service over the fakes.
	 */
	private function files(): PrintFiles {
		return new PrintFiles( $this->reviews, $this->graphics, $this->graphics, $this->images, $this->terms, $this->space, $this->graphics );
	}
}
