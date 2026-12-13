<?php
/**
 * PrintHealth.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Health;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLimits;
use CreativeBranding\SkateboardBuilder\Health\PrintHealth;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakePrintImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPrintTerms;
use PHPUnit\Framework\TestCase;

/**
 * The release audit's PERF-3 (D-3052): where ImageMagick makes the print file, Site Health says whether a full-size
 * deck's file at the shop's resolution is inside the limits the host sets for it, and where it is not, which limit
 * and what to ask the host. Where GD makes the file there is no test.
 */
final class PrintHealthTest extends TestCase {

	private const MIB = 1048576;

	private FakePrintImages $images;

	private InMemoryPrintTerms $terms;

	protected function setUp(): void {
		$this->images = new FakePrintImages();
		$this->terms  = new InMemoryPrintTerms();
		// Debian 12's policy for ImageMagick 6.
		$this->images->limits = new PrintLimits( 16000, 16000, 128000000, 256 * self::MIB, 1024 * self::MIB, 8 );
	}

	private function health(): PrintHealth {
		$images = $this->images;
		$terms  = $this->terms;
		return new PrintHealth( static fn(): FakePrintImages => $images, static fn(): InMemoryPrintTerms => $terms );
	}

	public function test_the_test_is_added_to_the_direct_ones_where_imagemagick_makes_the_file(): void {
		$health = $this->health();
		$tests  = $health->tests( array( 'direct' => array( 'theirs' => array( 'label' => 'x' ) ) ) );
		self::assertIsArray( $tests );
		self::assertSame( array( 'theirs', 'cbuild_graphic_print' ), array_keys( $tests['direct'] ) );
		self::assertSame( array( $health, 'limited' ), $tests['direct']['cbuild_graphic_print']['test'] );
		self::assertSame( 'The skateboard builder\'s print files and ImageMagick\'s limits', $tests['direct']['cbuild_graphic_print']['label'] );
		self::assertSame( 'not tests', $health->tests( 'not tests' ) );
		self::assertSame( array( 'png', 'png' ), $this->images->limited, 'asked, each time, of the library that makes the shop\'s type' );
		$this->terms->settings = array( 'graphic_print_type' => 'jpeg' );
		$health->tests( array() );
		self::assertSame( array( 'png', 'png', 'jpeg' ), $this->images->limited );
	}

	public function test_where_gd_makes_the_file_there_is_no_test(): void {
		$this->images->limits = null;
		self::assertSame( array( 'direct' => array() ), $this->health()->tests( array( 'direct' => array() ) ) );
	}

	public function test_the_default_resolution_is_inside_debians_limits(): void {
		$result = $this->health()->limited();
		self::assertSame( array( 'good', 'cbuild_graphic_print', 'blue' ), array( $result['status'], $result['test'], $result['badge']['color'] ) );
		self::assertSame( 'Print files are inside ImageMagick\'s limits', $result['label'] );
		self::assertSame( '<p>This site makes print files with ImageMagick. At the shop&#039;s 300 DPI, a full-size deck&#039;s print file is 2,625 by 9,825 pixels, inside the limits the server sets for ImageMagick.</p>', $result['description'] );
		self::assertSame( '', $result['actions'] );
	}

	public function test_600_dpi_is_past_debians_side_and_says_what_to_ask(): void {
		$this->terms->settings = array( 'graphic_print_dpi' => 600 );
		$result                = $this->health()->limited();
		self::assertSame( array( 'recommended', 'orange' ), array( $result['status'], $result['badge']['color'] ) );
		self::assertSame( 'Print files at this resolution are past ImageMagick\'s limits', $result['label'] );
		self::assertSame( '<p>This site makes print files with ImageMagick, which the server holds to images of 16,000 by 16,000 pixels. At the shop&#039;s 600 DPI, a full-size deck&#039;s print file is 5,250 by 19,650 pixels, so it is not made, and the order&#039;s note says so.</p>', $result['description'] );
		self::assertSame( '<p>Lower the print resolution in the builder&#039;s settings, or ask your host to raise ImageMagick&#039;s width and height limits in its policy.xml.</p>', $result['actions'] );
	}

	// The sheet and the graphic fitted over it, 2,550 by 9,750 pixels each with no bleed, at 8 bytes a pixel: 397,800,000
	// bytes, more than 256 MiB of memory and no disk.
	public function test_a_file_past_the_memory_and_the_disk_says_so_at_the_shops_bleed(): void {
		$this->terms->settings = array( 'graphic_print_bleed' => '0' );
		$this->images->limits  = new PrintLimits( 16000, 16000, 128000000, 256 * self::MIB, 0, 8 );
		$result                = $this->health()->limited();
		self::assertSame( 'recommended', $result['status'] );
		self::assertSame( 'Print files at this resolution are past ImageMagick\'s limits', $result['label'] );
		self::assertSame( '<p>This site makes print files with ImageMagick, which the server holds to less memory and disk space than the file takes to draw. At the shop&#039;s 300 DPI, a full-size deck&#039;s print file is 2,550 by 9,750 pixels, so it is not made, and the order&#039;s note says so.</p>', $result['description'] );
		self::assertSame( '<p>Lower the print resolution in the builder&#039;s settings, or ask your host to raise ImageMagick&#039;s memory and disk limits in its policy.xml.</p>', $result['actions'] );
		$this->images->limits = new PrintLimits( 16000, 16000, 128000000, 397800000, 0, 8 );
		self::assertSame( 'good', $this->health()->limited()['status'], 'to the byte' );
	}

	// Site Health may run the test it was given a moment ago after the library changed: with GD there is nothing to say.
	public function test_run_where_gd_makes_the_file_it_is_good(): void {
		$this->images->limits = null;
		self::assertSame( 'good', $this->health()->limited()['status'] );
	}
}
