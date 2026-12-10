<?php
/**
 * The views the store foretells at a press, as JSON fixtures the server writes and the store's own test reads.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderView;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Delivery;
use CreativeBranding\SkateboardBuilder\Front\PageRenderer;
use CreativeBranding\SkateboardBuilder\Front\ShippingWords;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Port\LookFact;
use CreativeBranding\SkateboardBuilder\Port\TextFolding;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\StepShelf;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeRanking;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeShippingZones;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCards;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartLooks;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * S5-2 (the 1.6.0 audit; D-356): at a press the store makes what it knows the answer will show, so the late answer
 * moves nothing. Each fixture holds a press, the view it was pressed on and the server's answer to it;
 * `tests/js/press-contract.test.ts` makes the press on the first and holds what it made to the second, so a change to
 * either side that parts them fails a test. `CBUILD_WRITE_PRESSES=1` writes the fixtures again, on purpose only.
 */
final class PressContractTest extends TestCase {

	private const int KIT = 77;

	private const string BASE = 'https://shop.test/kit/';

	/** Where the fixtures are. */
	private const string FOLDER = __DIR__ . '/../../Fixtures/presses/';

	private InMemoryKits $kits;

	private InMemoryPartLooks $looks;

	protected function setUp(): void {
		$this->kits  = new InMemoryKits();
		$this->looks = new InMemoryPartLooks();
		$parts       = Shop::parts();
		$this->kits->add(
			self::KIT,
			Shop::kit(
				presets: array(
					array(
						'name'  => 'Street',
						'picks' => array(
							'deck'     => 101,
							'trucks'   => 139,
							'wheels'   => 301,
							'bearings' => 501,
							'hardware' => 601,
							'grip'     => 701,
						),
					),
				)
			),
			$parts
		);
		foreach ( $parts as $list ) {
			foreach ( $list as $part ) {
				$this->looks->facts[ $part->id ] = new LookFact( $part->id, $part->id, 0, 'Part ' . $part->id, array(), array(), false, 0, 0 );
			}
		}
	}

	/**
	 * The presses: each with the build's query it was pressed on, the press, and the query its answer is asked with.
	 *
	 * @return iterable<string, array{array<string, string>, array<string, string>, array<string, string>}>
	 */
	public static function presses(): iterable {
		yield 'a width' => array( array(), array( 'width' => '8.25in' ), array( '_on' => 'deck', '_width' => '8.25in' ) );
		yield 'a deck' => array( array( '_width' => '8.25in' ), array( 'pick' => '102' ), array( '_on' => 'deck', '_width' => '8.25in', 'deck' => '102' ) );
		yield 'next from the deck' => array( array( 'deck' => '102', 'step' => 'deck' ), array( 'next' => 'trucks' ), array( 'deck' => '102', 'step' => 'trucks' ) );
		yield 'a truck' => array( array( 'deck' => '102', 'step' => 'trucks' ), array( 'pick' => '144' ), array( 'deck' => '102', 'trucks' => '144', 'step' => 'trucks' ) );
		yield 'no risers' => array( array( 'deck' => '102', 'trucks' => '144', 'wheels' => '301', 'risers' => '401', 'step' => 'risers' ), array( 'pick' => '0' ), array( '_on' => 'risers', 'deck' => '102', 'trucks' => '144', 'wheels' => '301', 'risers' => '0', 'step' => 'risers' ) );
	}

	/**
	 * @param array<string, string> $on    The build's query the press is made on.
	 * @param array<string, string> $press The press.
	 * @param array<string, string> $then  The build's query its answer is asked with.
	 */
	#[DataProvider( 'presses' )]
	public function test_each_press_has_its_view_and_its_answer_as_a_fixture( array $on, array $press, array $then ): void {
		$name    = (string) $this->dataName();
		$fixture = array(
			'press'  => $press,
			'view'   => $this->view( $on ),
			'answer' => $this->view( $then ),
		);
		$file    = self::FOLDER . str_replace( ' ', '-', $name ) . '.json';
		$json    = json_encode( $fixture, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR ) . "\n";
		if ( '1' === getenv( 'CBUILD_WRITE_PRESSES' ) ) {
			file_put_contents( $file, $json );
		}
		self::assertFileExists( $file, 'CBUILD_WRITE_PRESSES=1 writes it' );
		self::assertSame( file_get_contents( $file ), $json, 'The server\'s view changed: CBUILD_WRITE_PRESSES=1 writes the fixture again, and tests/js/press-contract.test.ts holds the store to it' );
	}

	/**
	 * The view the server shows for a build's query.
	 *
	 * @param array<string, string> $query The build's query.
	 * @return array<string, mixed>
	 */
	private function view( array $query ): array {
		$folding  = new class() implements TextFolding {
			public function fold( string $text ): string {
				return strtolower( $text );
			}
		};
		$settings = new InMemoryShopSettings();
		$cards    = new InMemoryPartCards();
		$shelf    = new StepShelf( $this->looks, $cards, new FakeRanking(), $folding, $settings, new \CreativeBranding\SkateboardBuilder\Service\ShopFit() );
		$answer   = ( new StateAnswer( $cards, new FakeMoney(), new Delivery( $this->kits, new FakeShippingZones(), new ShippingWords( new FakeMoney() ) ), new PageRenderer() ) )
			->withShelf( $shelf );
		$shown    = ( new Builder( new BuildState( $this->kits, $settings, new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ), $answer, new BuilderView() ) )->withShelf( $shelf )->show( self::KIT, BuildLink::read( $query ), self::BASE );
		self::assertNotNull( $shown );
		$view = $shown['view'];
		self::assertIsArray( $view );
		return array_intersect_key( $view, array_flip( array( 'presets', 'guide', 'swapped', 'bar', 'step', 'picture' ) ) );
	}
}
