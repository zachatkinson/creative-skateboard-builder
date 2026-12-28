<?php
/**
 * What the Store API's cart says of builds the shop would no longer sell.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\HeldSentences;
use CreativeBranding\SkateboardBuilder\Cart\HeldWords;
use CreativeBranding\SkateboardBuilder\Cart\Refusals;
use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Port\Cart;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartNames;
use CreativeBranding\SkateboardBuilder\Service\BuildLines;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;
use CreativeBranding\SkateboardBuilder\Service\Verdict;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartNames;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use PHPUnit\Framework\TestCase;

/**
 * Cowork's 1.7.0 review, F2 (#240, D-2007): the Cart block shows one notice a code, so the classic cart's notices are
 * read together in one message: a build that came apart first, then each refused build, in the cart's order.
 */
final class HeldSentencesTest extends TestCase {

	private const KIT = 77;

	private const LEAD = 'Complete cannot be bought as it is now. Use Edit build to change it, or remove it to check out.';

	private const GONE = 'A build in your cart had lost one of its parts and was removed. Add the build again.';

	private HeldSentences $said;

	protected function setUp(): void {
		$kits = new InMemoryKits();
		$kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$names      = new InMemoryPartNames();
		$this->said = new HeldSentences(
			new Refusals( fn(): Kits => $kits, fn(): PartNames => $names ),
			fn(): BuildLines => self::fail( 'no kit line is checked here' ),
			fn(): Cart => self::fail( 'no cart is read here' ),
			fn(): PartNames => $names
		);
	}

	/**
	 * A build refused for each part named sold out.
	 *
	 * @param array<string, int> $parts The parts, by slot.
	 */
	private static function soldOut( array $parts ): Verdict {
		$problems = array();
		foreach ( $parts as $slot => $part ) {
			$problems[] = new BuildProblem( Problem::PartSoldOut, $slot, $part );
		}
		return Verdict::refused( CartRefusal::BuildRefused, $problems );
	}

	public function test_a_build_that_came_apart_is_said_alone_with_no_problems(): void {
		self::assertSame( array( self::GONE, array() ), $this->said->said( 1, array() ) );
		self::assertSame( array( '', array() ), $this->said->said( 0, array() ), 'nothing found, nothing said' );
	}

	public function test_each_refused_build_is_said_in_the_carts_order_after_one_that_came_apart(): void {
		$said = $this->said->said(
			2,
			array(
				array( self::soldOut( array( 'trucks' => 149 ) ), self::KIT, 'Complete' ),
				array( self::soldOut( array( 'deck' => 7, 'wheels' => 8 ) ), self::KIT, 'Other' ),
			)
		);
		self::assertSame( 1, preg_match( '/^' . preg_quote( self::GONE, '/' ) . ' ' . preg_quote( self::LEAD, '/' ) . ' (.+): the part chosen is sold out\. Choose another part\. Other cannot be bought as it is now\. .+: the part chosen is sold out\. Choose another part\. .+: the part chosen is sold out\. Choose another part\.$/', $said[0] ), $said[0] );
		self::assertSame(
			array(
				array(
					'code' => 'part_sold_out',
					'slot' => 'trucks',
					'part' => 149,
				),
				array(
					'code' => 'part_sold_out',
					'slot' => 'deck',
					'part' => 7,
				),
				array(
					'code' => 'part_sold_out',
					'slot' => 'wheels',
					'part' => 8,
				),
			),
			$said[1]
		);
	}

	/**
	 * The 1.9.0 release audit's COH-B4-3 (D-2343): the Store API says what the classic cart's notices say, the
	 * sentences `HeldWords` gives both, and the classic cart asks it.
	 */
	public function test_the_store_api_and_the_classic_carts_notices_say_the_same_sentences(): void {
		$kits = new InMemoryKits();
		$kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$names    = new InMemoryPartNames();
		$refusals = new Refusals( fn(): Kits => $kits, fn(): PartNames => $names );
		$refused  = array( array( self::soldOut( array( 'trucks' => 149 ) ), self::KIT, 'Complete' ) );
		$words    = HeldWords::sentences( $refusals, 1, $refused );
		self::assertSame( self::GONE, $words[0] );
		self::assertCount( 3, $words, 'the one that came apart, the build\'s lead and its part' );
		self::assertSame( ListWords::sentencesOf( $words ), $this->said->said( 1, $refused )[0] );
		self::assertStringContainsString( 'HeldWords::sentences(', SourceCode::code( 'src/Cart/LineHooks.php' ), 'in its code, not a comment (TUNIT-15)' );
	}
}
