<?php
/**
 * GraphicHealth.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Health;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLimits;
use CreativeBranding\SkateboardBuilder\Health\GraphicHealth;
use CreativeBranding\SkateboardBuilder\Health\PrintHealth;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakePrintImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPrintTerms;
use CreativeBranding\SkateboardBuilder\Service\GraphicCount;
use CreativeBranding\SkateboardBuilder\Service\UnsavedTypes;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SiteCount;
use CreativeBranding\SkateboardBuilder\Words\CountWords;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * #294 (D-2731): Site Health says where no image editor the graphics are saved with can save a type a shopper may
 * upload, critical, since every such upload is refused, and that the graphics can be saved where each type is. #297
 * (D-2732): how many graphics no order holds the site keeps against Graphics the site keeps, recommended from four
 * fifths and critical at the limit, on both sides of each edge.
 */
#[CoversClass( GraphicHealth::class )]
#[CoversClass( UnsavedTypes::class )]
#[CoversClass( CountWords::class )]
#[CoversClass( SiteCount::class )]
#[CoversClass( GraphicCount::class )]
final class GraphicHealthTest extends TestCase {

	private InMemoryGraphics $graphics;

	private FakePrintImages $images;

	protected function setUp(): void {
		$this->graphics = new InMemoryGraphics();
		$this->images   = new FakePrintImages();
	}

	private function health(): GraphicHealth {
		$graphics = $this->graphics;
		$images   = $this->images;
		return new GraphicHealth( static fn(): UnsavedTypes => new UnsavedTypes( $graphics, $graphics ), static fn(): GraphicCount => new GraphicCount( $graphics, $graphics ), static fn(): InMemoryGraphics => $graphics, static fn(): PrintHealth => new PrintHealth( static fn(): FakePrintImages => $images, static fn(): InMemoryPrintTerms => new InMemoryPrintTerms() ) );
	}

	public function test_the_test_is_added_to_the_direct_ones(): void {
		$health = $this->health();
		$tests  = $health->tests( array( 'direct' => array( 'theirs' => array( 'label' => 'x' ) ) ) );
		self::assertIsArray( $tests );
		self::assertSame( array( 'theirs', 'cbuild_graphic_editor', 'cbuild_graphic_count' ), array_keys( $tests['direct'] ) );
		self::assertSame( array( $health, 'editor' ), $tests['direct']['cbuild_graphic_editor']['test'] );
		self::assertSame( 'An image editor for shoppers\' graphics', $tests['direct']['cbuild_graphic_editor']['label'] );
		self::assertSame( array( $health, 'count' ), $tests['direct']['cbuild_graphic_count']['test'] );
		self::assertSame( 'How many shoppers\' graphics the site keeps', $tests['direct']['cbuild_graphic_count']['label'] );
		self::assertSame( array( 'direct' => array( 'cbuild_graphic_editor' => $tests['direct']['cbuild_graphic_editor'], 'cbuild_graphic_count' => $tests['direct']['cbuild_graphic_count'] ) ), $health->tests( array() ) );
		self::assertSame( 'not tests', $health->tests( 'not tests' ) );
	}

	// PERF-3 (D-3052): where ImageMagick makes the print file, its test against the host's limits follows.
	public function test_the_print_files_test_follows_where_imagemagick_makes_it(): void {
		$this->images->limits = new PrintLimits( 16000, 16000, 128000000, 268435456, 1073741824, 8 );
		$tests                = $this->health()->tests( array() );
		self::assertIsArray( $tests );
		self::assertSame( array( 'cbuild_graphic_editor', 'cbuild_graphic_count', 'cbuild_graphic_print' ), array_keys( $tests['direct'] ) );
	}

	public function test_where_each_type_is_saved_it_is_good(): void {
		$result = $this->health()->editor();
		self::assertSame( array( 'good', 'cbuild_graphic_editor', 'blue' ), array( $result['status'], $result['test'], $result['badge']['color'] ) );
		self::assertSame( 'Shoppers\' graphics can be saved', $result['label'] );
		self::assertSame( '<p>This site&#039;s image editor saves JPEG and PNG images, so a shopper&#039;s own graphic can be taken.</p>', $result['description'] );
		self::assertSame( '', $result['actions'] );
	}

	public function test_where_no_editor_saves_either_type_it_is_critical_and_says_what_to_ask(): void {
		$this->graphics->editable = false;
		$result                   = $this->health()->editor();
		self::assertSame( array( 'critical', 'red' ), array( $result['status'], $result['badge']['color'] ) );
		self::assertSame( 'Shoppers\' graphics are refused: no image editor can save them', $result['label'] );
		self::assertSame( '<p>No image editor on this site can save a JPEG or PNG image, so a shopper who uploads one as their own graphic is refused every time.</p>', $result['description'] );
		self::assertSame( '<p>Ask your host to turn on PHP&#039;s Imagick or GD extension. An image plugin&#039;s own editor is used only where it extends WordPress&#039;s Imagick or GD editor.</p>', $result['actions'] );
	}

	public function test_where_one_type_is_not_saved_it_names_that_one(): void {
		$this->graphics->uneditable = array( GraphicType::Png );
		$result                     = $this->health()->editor();
		self::assertSame( 'critical', $result['status'] );
		self::assertSame( '<p>No image editor on this site can save a PNG image, so a shopper who uploads one as their own graphic is refused every time.</p>', $result['description'] );
		self::assertSame( array( GraphicType::Png ), ( new UnsavedTypes( $this->graphics, $this->graphics ) )->unsaved() );
	}

	// #294's lane audit, 1 (D-2733): only the types the shop takes are asked of the editors, and the good result names
	// them. A shop that takes PNG alone, on a host that can't save JPEG, is not warned.
	public function test_a_type_the_shop_does_not_take_is_not_asked_of_the_editors_and_the_good_result_names_those_it_does(): void {
		$this->graphics->answered   = array( 'types' => array( 'image/png' ) );
		$this->graphics->uneditable = array( GraphicType::Jpeg );
		$result                     = $this->health()->editor();
		self::assertSame( 'good', $result['status'] );
		self::assertSame( '<p>This site&#039;s image editor saves PNG images, so a shopper&#039;s own graphic can be taken.</p>', $result['description'] );
		$unsaved = new UnsavedTypes( $this->graphics, $this->graphics );
		self::assertSame( array( array(), false ), array( $unsaved->unsaved(), $unsaved->none() ) );
		$this->graphics->uneditable = array( GraphicType::Png );
		self::assertSame( array( array( GraphicType::Png ), true ), array( $unsaved->unsaved(), $unsaved->none() ), 'none of the types it takes' );
		self::assertSame( 'critical', $this->health()->editor()['status'] );
	}

	public function test_none_is_true_only_where_every_type_the_shop_takes_is_unsaved(): void {
		$unsaved = new UnsavedTypes( $this->graphics, $this->graphics );
		self::assertFalse( $unsaved->none() );
		$this->graphics->uneditable = array( GraphicType::Png );
		self::assertFalse( $unsaved->none(), 'JPEG is still saved' );
		$this->graphics->uneditable = array( GraphicType::Png, GraphicType::Jpeg );
		self::assertTrue( $unsaved->none() );
	}

	/**
	 * The count against a limit of 10, on both sides of four fifths and of the limit.
	 *
	 * @return iterable<string, array{int, string, string}>
	 */
	public static function counts(): iterable {
		yield 'none' => array( 0, 'good', 'There is room on the site for shoppers\' graphics' );
		yield 'one under four fifths' => array( 7, 'good', 'There is room on the site for shoppers\' graphics' );
		yield 'four fifths' => array( 8, 'recommended', 'The site is nearly full of shoppers\' graphics' );
		yield 'one under the limit' => array( 9, 'recommended', 'The site is nearly full of shoppers\' graphics' );
		yield 'the limit' => array( 10, 'critical', 'Shoppers\' graphics are refused: the site keeps as many as it allows' );
		yield 'past it, the limit lowered' => array( 11, 'critical', 'Shoppers\' graphics are refused: the site keeps as many as it allows' );
	}

	#[DataProvider( 'counts' )]
	public function test_the_count_is_good_below_four_fifths_recommended_from_them_and_critical_at_the_limit( int $held, string $status, string $label ): void {
		$this->graphics->settings = array( 'graphic_site_count' => 10 );
		$this->held( $held );
		$result = $this->health()->count();
		self::assertSame( array( $status, 'cbuild_graphic_count', $label ), array( $result['status'], $result['test'], $result['label'] ) );
	}

	public function test_the_count_says_what_is_kept_and_from_four_fifths_what_comes_and_what_to_do(): void {
		$this->graphics->settings = array( 'graphic_site_count' => 10, 'graphic_unordered_days' => 3 );
		$this->held( 1 );
		$room = $this->health()->count();
		self::assertSame( '<p>The site keeps 1 graphic no order holds, of the 10 it allows.</p>', $room['description'] );
		self::assertSame( '', $room['actions'] );
		$this->held( 8 );
		$near = $this->health()->count();
		self::assertSame( '<p>The site keeps 8 graphics no order holds, of the 10 it allows. At the limit, a new upload that replaces none of the shopper&#039;s own is refused until the oldest are deleted, 3 days after each was uploaded.</p>', $near['description'] );
		$action = '<p>Raise Graphics the site keeps, or lower Days a graphic is kept, in WooCommerce &gt; Settings &gt; Builder, Shoppers&#039; own graphics.</p>';
		self::assertSame( $action, $near['actions'] );
		$this->held( 10 );
		$full = $this->health()->count();
		self::assertSame( '<p>The site keeps 10 graphics no order holds, of the 10 it allows. A new upload that replaces none of the shopper&#039;s own is refused until the oldest are deleted, 3 days after each was uploaded.</p>', $full['description'] );
		self::assertSame( $action, $full['actions'] );
		$this->graphics->settings = array( 'graphic_site_count' => 10, 'graphic_unordered_days' => 1 );
		self::assertStringEndsWith( '1 day after each was uploaded.</p>', $this->health()->count()['description'], 'one day' );
	}

	public function test_a_graphic_an_order_holds_is_not_counted(): void {
		$this->graphics->settings = array( 'graphic_site_count' => 10 );
		$this->held( 7 );
		$this->graphics->records[ str_repeat( 'f', 32 ) ] = new Graphic( str_repeat( 'f', 32 ), 'user:9', GraphicType::Png, 1, 1, 1, new DateTimeImmutable( '2026-12-01' ), 42 );
		self::assertSame( 'good', $this->health()->count()['status'] );
	}

	/**
	 * The site keeps this many graphics no order holds.
	 *
	 * @param int $held How many.
	 */
	private function held( int $held ): void {
		$this->graphics->records = array();
		for ( $i = 0; $i < $held; ++$i ) {
			$token                             = sprintf( '%032x', $i );
			$this->graphics->records[ $token ] = new Graphic( $token, 'user:' . $i, GraphicType::Png, 1, 1, 1, new DateTimeImmutable( '2026-12-01' ), 0 );
		}
	}
}
