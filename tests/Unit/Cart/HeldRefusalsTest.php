<?php
/**
 * Which of the Store API's per-line checks says a build the shop would no longer sell, and how often the cart is looked
 * over for it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\EditedBuild;
use CreativeBranding\SkateboardBuilder\Cart\HeldSentences;
use CreativeBranding\SkateboardBuilder\Cart\Refusals;
use CreativeBranding\SkateboardBuilder\Port\Cart;
use CreativeBranding\SkateboardBuilder\Port\CartLine;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartNames;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\BuildCart;
use CreativeBranding\SkateboardBuilder\Service\BuildLines;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryCart;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartNames;
use PHPUnit\Framework\TestCase;

/**
 * The 1.8.0 audit (D-2012): the Store API checks each line of the cart, and each kit's line looked the whole cart over
 * again, so N builds cost N² + N re-checks a response. The cart is now looked over once while its lines stay as they
 * are, and which line says what is decided here, not in the hook.
 */
final class HeldRefusalsTest extends TestCase {

	private const KIT = 77;

	private const PICKS = Shop::COMPLETE;

	private InMemoryKits $kits;

	private InMemoryCart $cart;

	private BuildCart $builds;

	private InMemoryPartNames $names;

	private HeldSentences $said;

	private BuildLines $lines;

	/** How many times the cart's service was asked for a look over the cart. */
	private int $looks = 0;

	protected function setUp(): void {
		$this->kits   = new InMemoryKits();
		$this->cart   = new InMemoryCart();
		$this->builds = Answers::buildCart( $this->kits, $this->cart );
		$lines        = new BuildLines( $this->cart, $this->kits, $this->builds );
		$this->lines  = $lines;
		$this->kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$this->cart->hears = $lines;
		$this->names       = new InMemoryPartNames( array( self::KIT => 'Complete' ) );
		$kits              = $this->kits;
		$cart              = $this->cart;
		$names             = $this->names;
		$looked            = function () use ( $lines ): BuildLines {
			++$this->looks;
			return $lines;
		};
		$this->said        = new HeldSentences( new Refusals( fn(): Kits => $kits, fn(): PartNames => $names ), $looked, fn(): Cart => $cart, fn(): PartNames => $names );
	}

	/**
	 * Put a build in the cart as an add does, and give its kit's line's key.
	 */
	private function build(): string {
		$build = $this->builds->consider( self::KIT, array( 'picks' => self::PICKS ), 1 )->build;
		self::assertNotNull( $build );
		$key = $this->cart->put( self::KIT, 1, $build->toArray() );
		self::assertNull( $this->builds->attach( $key ) );
		return $key;
	}

	/**
	 * How many times the kits are read while each of these kit lines is checked, and what each check raised.
	 *
	 * @param list<string> $keys The kit lines' keys.
	 * @return array{int, array<string, array{string, string}|null>}
	 */
	private function checked( array $keys ): array {
		$before = $this->kits->read;
		$raised = array();
		foreach ( $keys as $key ) {
			$held           = $this->said->refusal( $key );
			$raised[ $key ] = null === $held ? null : array( $held->code->value, $held->message );
		}
		return array( $this->kits->read - $before, $raised );
	}

	public function test_a_cart_whose_builds_are_all_sold_says_nothing_on_any_line(): void {
		$keys = array( $this->build(), $this->build() );
		self::assertSame( array( $keys[0] => null, $keys[1] => null ), $this->checked( $keys )[1] );
	}

	public function test_the_first_refused_build_says_every_refused_build_and_the_others_say_nothing(): void {
		$keys                 = array( $this->build(), $this->build(), $this->build() );
		$this->kits->now[302] = Shop::priced( Shop::parts()['wheels'][1], 3200, false );
		[ , $raised ]         = $this->checked( $keys );
		self::assertNull( $raised[ $keys[1] ] );
		self::assertNull( $raised[ $keys[2] ] );
		self::assertNotNull( $raised[ $keys[0] ] );
		self::assertSame( CartRefusal::BuildRefused->value, $raised[ $keys[0] ][0] );
		// Three builds of one kit, each named with its place among them (#388, D-3845).
		foreach ( array( 1, 2, 3 ) as $place ) {
			self::assertSame( 1, substr_count( $raised[ $keys[0] ][1], 'Complete (' . $place . ' of 3) cannot be bought as it is now.' ), 'each build, named by its kit line' );
		}
		// Each slot by its label in the build's own kit (D-2042): with no kit, it would be its key, "wheels".
		self::assertSame( 3, substr_count( $raised[ $keys[0] ][1], 'Wheels: the part chosen is sold out. Choose another part.' ), 'each slot by its kit\'s label' );
		$held = $this->said->refusal( $keys[0] );
		self::assertNotNull( $held );
		self::assertSame( array( 'part_sold_out', 'wheels', 302 ), array( $held->problems[0]['code'], $held->problems[0]['slot'], $held->problems[0]['part'] ) );
		self::assertCount( 3, $held->problems );
	}

	/**
	 * Whether a kit's line is the edited build's, which the cart refuses, as StoreHeldHooks asks: wired as
	 * `CartWiring` wires it, with the service that judges a build alone (the 1.12.0 diff audit, RES-1, D-3750).
	 *
	 * @param string $key    The kit's line's key.
	 * @param string $edited The edited build's UUID.
	 */
	private function edited( string $key, string $edited ): bool {
		return EditedBuild::CODE === $this->page( $edited )->raised( $key );
	}

	/**
	 * The service that tells the edited build apart, wired as `CartWiring` wires it, on a page that edits a build.
	 *
	 * @param string $edited The UUID the page's address carries, or ''.
	 * @param bool   $rest   Whether the request is a REST request, not a page drawn.
	 */
	private function page( string $edited, bool $rest = false ): EditedBuild {
		$cart   = $this->cart;
		$builds = $this->builds;
		return new EditedBuild( fn(): BuildCart => $builds, fn(): Cart => $cart, fn(): string => $edited, fn(): bool => $rest );
	}

	/**
	 * Cowork's 1.11.0 review, #362 (D-3701): the page Edit build opens draws WooCommerce's Mini-Cart once, with the
	 * cart's errors, and nothing draws them again after Save changes. The build that page edits is left out of the words,
	 * and its kit line is told apart, so its own refusal can be left out of what the page draws; every other refused
	 * build is still said.
	 */
	public function test_the_build_a_page_edits_is_left_out_of_the_words_and_its_line_told_apart(): void {
		$keys                 = array( $this->build(), $this->build() );
		$edited               = Build::read( $this->cart->lines[ $keys[0] ]->build )->id ?? '';
		$this->kits->now[302] = Shop::priced( Shop::parts()['wheels'][1], 3200, false );
		self::assertSame( 2, preg_match_all( '/Complete \(\d of 2\) cannot be bought as it is now\./', $this->said->refusal( $keys[0] )->message ?? '' ), 'a page that edits none says both' );
		self::assertTrue( $this->edited( $keys[0], $edited ), 'the edited build\'s line' );
		self::assertFalse( $this->edited( $keys[1], $edited ), 'another build\'s line' );
		self::assertFalse( $this->edited( $keys[0], '' ), 'a page that edits none' );
		self::assertNull( $this->said->refusal( $keys[0], $edited ), 'the edited build\'s line says nothing' );
		$held = $this->said->refusal( $keys[1], $edited );
		self::assertSame( CartRefusal::BuildRefused, $held?->code, 'the other build, now first, says it' );
		self::assertSame( 1, preg_match_all( '/Complete \(\d of 2\) cannot be bought as it is now\./', $held->message ?? '' ), 'and only itself' );
		self::assertStringContainsString( 'Complete (2 of 2) cannot be bought', $held->message ?? '', 'named by its place in the cart' );
		self::assertCount( 1, $held->problems ?? array() );
		$second = Build::read( $this->cart->lines[ $keys[1] ]->build )->id ?? '';
		self::assertSame( 1, preg_match_all( '/Complete \(\d of 2\) cannot be bought as it is now\./', $this->said->refusal( $keys[0], $second )->message ?? '' ), 'nor only the first line\'s build is left out' );
	}

	/**
	 * The 1.12.0 diff audit, RES-1 and PERF-1: on the page Edit build opens, the edited build's line looked the cart
	 * over apart from the kept look, and that look took out a build that came apart, so the kept look found none and the
	 * shopper was never told; and each build was checked twice. The Store API checks the edited build's line first here.
	 */
	public function test_on_the_edit_page_a_build_that_came_apart_is_said_and_the_cart_looked_over_once(): void {
		$edited = $this->build();
		$gone   = $this->build();
		$uuid   = Build::read( $this->cart->lines[ $edited ]->build )->id ?? '';
		unset( $this->cart->lines[ $this->cart->lines[ $gone ]->children[0] ] );
		$this->looks = 0;
		self::assertFalse( $this->edited( $edited, $uuid ), 'the edited build is whole and sold' );
		self::assertSame( CartRefusal::BuildIncomplete, $this->said->refusal( $edited, $uuid )?->code, 'the build that came apart is said' );
		self::assertArrayNotHasKey( $gone, $this->cart->lines, 'and taken out' );
		self::assertSame( 1, $this->looks, 'the cart looked over once' );
	}

	// The edges EditedBuildTest held while the look was a closure it could fake (D-3750): only the edited build's own
	// line, refused, is told apart, and it alone is judged, never the cart looked over.
	public function test_only_the_edited_builds_own_refused_line_is_told_apart(): void {
		$keys                 = array( $this->build(), $this->build() );
		$bare                 = $this->cart->put( 999 );
		$edited               = Build::read( $this->cart->lines[ $keys[0] ]->build )->id ?? '';
		$this->kits->now[302] = Shop::priced( Shop::parts()['wheels'][1], 3200, false );
		$this->looks          = 0;
		$before               = $this->kits->read;
		self::assertFalse( $this->edited( $keys[1], $edited ), 'another build' );
		self::assertFalse( $this->edited( $bare, '' ), 'a line with no build, on a page that edits none' );
		self::assertFalse( $this->edited( $bare, $edited ), 'a line with no build' );
		self::assertFalse( $this->edited( 'gone', $edited ), 'a line the cart no longer holds' );
		self::assertSame( $before, $this->kits->read, 'nothing judged for another line' );
		self::assertTrue( $this->edited( $keys[0], $edited ) );
		self::assertGreaterThan( $before, $this->kits->read, 'the edited build judged' );
		self::assertSame( 0, $this->looks, 'and the cart never looked over' );
	}

	// The 1.12.0 diff audit, AP-1 (D-3750): the hook read the page's address itself, and decided the edited build's line
	// raised its own code. The service reads the page through what it is given, and gives the code to raise.
	public function test_the_service_reads_the_edited_build_and_gives_the_code_its_line_raises(): void {
		$keys                 = array( $this->build(), $this->build() );
		$edited               = Build::read( $this->cart->lines[ $keys[0] ]->build )->id ?? '';
		$this->kits->now[302] = Shop::priced( Shop::parts()['wheels'][1], 3200, false );
		$page                 = $this->page( $edited );
		self::assertSame( $edited, $page->edits(), 'the build the page edits' );
		self::assertSame( 'cbuild_build_edited', $page->raised( $keys[0] ), 'its line raises the code the page drawn leaves out' );
		self::assertNull( $page->raised( $keys[1] ), 'another build\'s line raises none of its own' );
		self::assertSame( '', $this->page( '' )->edits() );
		self::assertNull( $this->page( '' )->raised( $keys[0] ), 'nor any line on a page that edits none' );
	}

	// The 1.12.0 diff audit, RES-2 (D-3750): a Store API request that carried cbuild[_replace] in its own query had the
	// build's line raise the quiet code, with no words, though only a page drawn leaves it out. A REST request edits none.
	public function test_a_rest_request_that_carries_the_edited_build_in_its_query_edits_none(): void {
		$key                  = $this->build();
		$edited               = Build::read( $this->cart->lines[ $key ]->build )->id ?? '';
		$this->kits->now[302] = Shop::priced( Shop::parts()['wheels'][1], 3200, false );
		$rest                 = $this->page( $edited, true );
		self::assertSame( '', $rest->edits() );
		self::assertNull( $rest->raised( $key ), 'its line raises no code of its own' );
		self::assertSame( CartRefusal::BuildRefused, $this->said->refusal( $key, $rest->edits() )?->code, 'and is said with its words' );
		self::assertSame( EditedBuild::CODE, $this->page( $edited )->raised( $key ), 'as a page drawn still leaves it out' );
	}

	public function test_a_build_a_page_edits_that_nothing_stops_is_not_told_apart(): void {
		$key    = $this->build();
		$edited = Build::read( $this->cart->lines[ $key ]->build )->id ?? '';
		self::assertFalse( $this->edited( $key, $edited ) );
		self::assertNull( $this->said->refusal( $key, $edited ) );
	}

	public function test_a_build_that_came_apart_is_said_on_every_kit_line_until_one_is_refused(): void {
		$whole = $this->build();
		$gone  = $this->build();
		$child = $this->cart->lines[ $gone ]->children[0];
		unset( $this->cart->lines[ $child ] );
		$held = $this->said->refusal( $whole );
		self::assertNotNull( $held );
		self::assertSame( CartRefusal::BuildIncomplete, $held->code );
		self::assertSame( 'A build in your cart had lost one of its parts and was removed. Add the build again.', $held->message );
		self::assertSame( array(), $held->problems );
	}

	public function test_the_cart_is_looked_over_once_for_all_its_kit_lines(): void {
		$one = array( $this->build() );
		[ $once ] = $this->checked( $one );
		$this->said->forget();
		$three = array( ...$one, $this->build(), $this->build() );
		[ $thrice ] = $this->checked( $three );
		self::assertGreaterThan( 0, $once );
		self::assertSame( 3 * $once, $thrice, 'each build re-checked once, not once for each kit line' );
		self::assertSame( 0, $this->checked( $three )[0], 'and not again while the cart is as it was' );
	}

	public function test_a_new_request_looks_the_cart_over_again(): void {
		$keys = array( $this->build(), $this->build() );
		$this->checked( $keys );
		$this->kits->now[302] = Shop::priced( Shop::parts()['wheels'][1], 3200, false );
		self::assertNull( $this->said->refusal( $keys[0] ), 'the kept look, while nothing in the cart changed' );
		$this->said->forget();
		self::assertSame( CartRefusal::BuildRefused, $this->said->refusal( $keys[0] )?->code, 'a new request looks again' );
	}

	// A line put back under another key is another line (D-2042): what was refused is kept by its line's key, so the
	// cart is looked over again, though the line holds the same product, quantity and build.
	public function test_a_line_put_back_under_another_key_looks_the_cart_over_again(): void {
		$keys  = array( $this->build() );
		$plain = $this->cart->put( 999 );
		$this->checked( $keys );
		$line = $this->cart->lines[ $plain ];
		unset( $this->cart->lines[ $plain ] );
		$this->cart->lines['other'] = new CartLine( 'other', $line->part, $line->quantity, $line->build, $line->children, $line->kit, $line->slot );
		self::assertNotSame( 0, $this->checked( $keys )[0] );
	}

	/**
	 * Each thing about a line that, changed, has the cart looked over again.
	 *
	 * @return array<string, array{string}>
	 */
	public static function changes(): array {
		$each = array();
		foreach ( array( 'quantity', 'line', 'part', 'build', 'children', 'kit', 'slot' ) as $what ) {
			$each[ $what ] = array( $what );
		}
		return $each;
	}

	#[\PHPUnit\Framework\Attributes\DataProvider( 'changes' )]
	public function test_a_change_to_the_carts_lines_looks_it_over_again( string $what ): void {
		$keys = array( $this->build(), $this->build() );
		$this->checked( $keys );
		$this->changed( $keys[1], $what );
		self::assertNotSame( 0, $this->checked( $keys )[0], "a change to a line's {$what}" );
	}

	/**
	 * Change one thing about the cart's lines.
	 *
	 * @param string $key  A kit line's key.
	 * @param string $what What changes.
	 */
	private function changed( string $key, string $what ): void {
		$line  = $this->cart->lines[ $key ];
		$child = $line->children[0];
		$part  = $this->cart->lines[ $child ];
		match ( $what ) {
			'quantity' => $this->cart->lines[ $key ] = new CartLine( $key, $line->part, $line->quantity + 1, $line->build, $line->children, $line->kit, $line->slot ),
			'line' => $this->cart->put( 999 ),
			'part' => $this->cart->lines[ $key ] = new CartLine( $key, 78, $line->quantity, $line->build, $line->children, $line->kit, $line->slot ),
			'build' => $this->cart->lines[ $key ] = new CartLine( $key, $line->part, $line->quantity, array( ...(array) $line->build, 'id' => 'other' . count( $this->cart->lines ) ), $line->children, $line->kit, $line->slot ),
			'children' => $this->cart->lines[ $key ] = new CartLine( $key, $line->part, $line->quantity, $line->build, array_reverse( $line->children ), $line->kit, $line->slot ),
			'kit' => $this->cart->lines[ $child ] = new CartLine( $child, $part->part, $part->quantity, $part->build, $part->children, $part->kit . 'x', $part->slot ),
			'slot' => $this->cart->lines[ $child ] = new CartLine( $child, $part->part, $part->quantity, $part->build, $part->children, $part->kit, $part->slot . 'x' ),
		};
	}
}
