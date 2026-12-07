<?php
/**
 * PrintFiles.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintFile;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Service\PrintFiles;
use CreativeBranding\SkateboardBuilder\Service\PrintOutcome;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakePrintImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphicReviews;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPrintTerms;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Spec: Proof, rights, approval and the print file (A3): an approved line's print file is made from the original at
 * the shop's resolution, bleed and type, beside it in the private folder, and the outcome says where CMYK was asked
 * and not made, or where nothing was (D-2207).
 */
final class PrintFilesTest extends TestCase {

	private const TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	private InMemoryGraphicReviews $reviews;

	private InMemoryGraphics $graphics;

	private FakePrintImages $images;

	private InMemoryPrintTerms $terms;

	protected function setUp(): void {
		$this->reviews                 = new InMemoryGraphicReviews();
		$this->reviews->orders[40][7]  = array(
			'line'   => GraphicApprovalTest::line(),
			'review' => Review::pending()->approve( 3, new DateTimeImmutable( '@1800000000' ) ) ?? Review::pending(),
			'print'  => '',
		);
		$this->graphics                = new InMemoryGraphics();
		$this->graphics->records[ self::TOKEN ]    = new Graphic( self::TOKEN, GraphicOwner::signedIn( 1 )->key, GraphicType::Png, 2550, 9600, 5, new DateTimeImmutable( '@1800000000' ), 40 );
		$this->graphics->files[ self::TOKEN . '.png' ] = 'bytes';
		$this->images                  = new FakePrintImages();
		$this->terms                   = new InMemoryPrintTerms();
	}

	public function test_the_file_is_made_at_the_shops_settings_beside_the_original_and_kept_on_the_line(): void {
		self::assertSame( PrintOutcome::Made, $this->files()->make( 40, 7 ) );
		self::assertCount( 1, $this->images->made );
		[ $from, $layout, $to, $type, $cmyk ] = $this->images->made[0];
		self::assertSame( '/private/' . self::TOKEN . '.png', $from );
		self::assertSame( '/private/' . self::TOKEN . '.print.png', $to );
		self::assertSame( array( 'png', false ), array( $type, $cmyk ) );
		self::assertSame( array( 2625, 9675, 300 ), array( $layout->width, $layout->height, $layout->dpi ), '1/8 in bleed at 300' );
		self::assertSame( self::TOKEN . '.print.png', $this->reviews->orders[40][7]['print'] );
	}

	public function test_a_jpeg_in_cmyk_at_another_resolution_and_bleed(): void {
		$this->terms->settings = array(
			'graphic_print_type'   => 'jpeg',
			'graphic_print_colour' => 'cmyk',
			'graphic_print_dpi'    => 150,
			'graphic_print_bleed'  => '0',
		);
		$this->images->colour  = 'cmyk';
		self::assertSame( PrintOutcome::Made, $this->files()->make( 40, 7 ) );
		[ , $layout, $to, $type, $cmyk ] = $this->images->made[0];
		self::assertSame( array( '/private/' . self::TOKEN . '.print.jpg', 'jpeg', true ), array( $to, $type, $cmyk ) );
		self::assertSame( array( 1275, 4800, 150 ), array( $layout->width, $layout->height, $layout->dpi ) );
		$this->images->colour = 'srgb';
		self::assertSame( PrintOutcome::MadeInSrgb, $this->files()->make( 40, 7 ), 'CMYK asked and not made says so' );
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
		$this->reviews->orders[40][7]['line'] = GraphicApprovalTest::line( 254000, 1066800 );
		self::assertSame( PrintOutcome::TooLarge, $this->files()->make( 40, 7 ), 'a 10 by 42 in longboard\'s is about 163' );
		self::assertSame( array(), $this->images->made );
		$this->terms->settings = array();
		$this->images->colour  = null;
		$this->reviews->orders[40][7]['print'] = '';
		self::assertSame( PrintOutcome::Failed, $this->files()->make( 40, 7 ) );
		self::assertSame( '', $this->reviews->orders[40][7]['print'] );
	}

	public function test_the_print_files_names(): void {
		self::assertSame( array( 'png' => 'png', 'jpeg' => 'jpg' ), PrintFile::ENDINGS );
		self::assertSame( 'x.print.png', PrintFile::name( 'x', 'png' ) );
		self::assertSame( 'x.print.jpg', PrintFile::name( 'x', 'jpeg' ) );
		self::assertSame( 'x.print.png', PrintFile::name( 'x', 'tiff' ) );
		self::assertSame( array( 'x.print.png', 'x.print.jpg' ), PrintFile::names( 'x' ) );
	}

	/**
	 * The service over the fakes.
	 */
	private function files(): PrintFiles {
		return new PrintFiles( $this->reviews, $this->graphics, $this->graphics, $this->images, $this->terms );
	}
}
