<?php
/**
 * Deck-alone mode's view.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\AloneView;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use PHPUnit\Framework\TestCase;

/**
 * The deck step in deck-alone mode, and the choice once a graphic is placed (#374, D-3812 to D-3815).
 * AloneChoiceTest proves the page it draws in wp-env.
 */
final class AloneViewTest extends TestCase {

	private const KIT  = 50;
	private const DECK = 101;
	private const BASE = 'https://shop.example.com/kit/';

	/** What the other parts cost at least, in cents: the required slots' cheapest in stock, 50, 30, 15, 4 and 8. */
	private const FROM = 10700;

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_wc_products'] );
	}

	public function test_out_of_the_mode_nothing_changes_but_the_empty_panel(): void {
		$view = self::view();
		$out  = AloneView::onto( $view, $this->state( SlotKey::DECK ), array(), new BuildLink( array( 'deck' => self::DECK ), null, 'deck' ), self::BASE );
		self::assertSame( self::none( false ), $out['alone'] );
		unset( $out['alone'] );
		self::assertSame( $view, $out );
	}

	public function test_the_mode_keeps_itself_in_the_steps_form_at_every_step_but_the_review(): void {
		$alone = new BuildLink( array( 'deck' => self::DECK ), null, 'trucks', alone: true );
		$out   = AloneView::onto( self::view(), $this->state( SlotKey::TRUCKS ), array(), $alone, self::BASE );
		self::assertSame(
			array(
				array(
					'name'  => 'cbuild[deck]',
					'value' => '101',
				),
				array(
					'name'  => 'cbuild[_alone]',
					'value' => '1',
				),
			),
			$out['step']['tail']
		);
		self::assertSame( self::none( false ), $out['alone'], 'the panel is the deck step\'s' );
		self::assertSame( self::view()['progress'], $out['progress'], 'the rail is the deck step\'s to cut' );
		$review = AloneView::onto( self::view(), $this->state( State::REVIEW ), array(), $alone, self::BASE );
		self::assertSame( self::view()['step'], $review['step'], 'the review has no step form' );
	}

	public function test_the_deck_step_in_the_mode_stands_alone_once_the_editor_shows(): void {
		$alone = new BuildLink( array( 'deck' => self::DECK ), null, 'deck', alone: true );
		$hid   = self::view( graphic: false );
		self::assertSame( self::none( false ), AloneView::onto( $hid, $this->state( SlotKey::DECK ), array(), $alone, self::BASE )['alone'], 'no editor shown' );
		$said = self::view();
		$said['graphic']['shown'] = 'yes';
		self::assertSame( self::none( false ), AloneView::onto( $said, $this->state( SlotKey::DECK ), array(), $alone, self::BASE )['alone'], 'shown only by a true' );

		$cards = AloneView::onto( self::view( artwork: false ), $this->state( SlotKey::DECK ), array(), $alone, self::BASE );
		self::assertSame( self::none( true ), $cards['alone'], 'on, with nothing to show in the cards' );
		self::assertSame( array( array( 'key' => 'deck' ) ), $cards['progress'] );
		self::assertSame( array( 'url' => '', 'label' => '' ), $cards['bar']['back']['ahead'] );
		self::assertSame( 'kept', $cards['bar']['back']['url'] );
		self::assertSame( 'cbuild[_choose]', $cards['step']['stepName'] );
		$next = array(
			'value' => '',
			'text'  => 'Add artwork to this board',
			'ahead' => array( 'text' => '', 'value' => '' ),
		);
		self::assertSame( $next + array( 'name' => 'cbuild[step]' ), $cards['step']['next'] );
		self::assertSame( array( 'onStep' => true, 'onReview' => false, 'name' => 'cbuild[_choose]' ) + $next + array( 'kept' => 1 ), $cards['bar']['next'] );

		$later             = self::view( artwork: false );
		$later['progress'] = array( array( 'key' => 'guide' ), array( 'key' => 'deck' ) );
		self::assertSame( array( array( 'key' => 'deck' ) ), AloneView::onto( $later, $this->state( SlotKey::DECK ), array(), $alone, self::BASE )['progress'], 'a list, wherever the deck stood' );

		$asked = $this->asked();
		AloneView::onto( self::view( artwork: false ), $this->state( SlotKey::DECK ), array(), $alone, self::BASE );
		AloneView::onto( self::view( proof: false ), $this->state( SlotKey::DECK ), array(), $alone, self::BASE );
		$said                  = self::view();
		$said['step']['artwork'] = 'yes';
		AloneView::onto( $said, $this->state( SlotKey::DECK ), array(), $alone, self::BASE );
		$said                  = self::view();
		$said['proof']['shown'] = 'yes';
		AloneView::onto( $said, $this->state( SlotKey::DECK ), array(), $alone, self::BASE );
		self::assertSame( array(), $asked->ids, 'no deck asked for until the artwork and its proof show' );
		AloneView::onto( self::view(), $this->state( SlotKey::DECK ), array(), $alone, self::BASE );
		self::assertSame( array( self::DECK ), $asked->ids, 'then the choice asks WooCommerce for the deck' );

		$art = AloneView::onto( self::view( proof: false ), $this->state( SlotKey::DECK ), array(), $alone, self::BASE );
		self::assertSame( self::none( true, true ), $art['alone'], 'no proof yet: the upload takes the page\'s autofocus (#373)' );
		self::assertFalse( $art['bar']['next']['onStep'], 'the artwork has no Next' );
		// #373 (D-3890): not where the upload is not offered, nor once a graphic is on the deck, nor with a value that is
		// only truthy.
		foreach ( array( 'closed' => array( 'closed' => true ), 'placed' => array( 'art' => array( 'shown' => true ) ) ) as $why => $graphic ) {
			$held            = self::view( proof: false );
			$held['graphic'] = $graphic + $held['graphic'];
			self::assertFalse( AloneView::onto( $held, $this->state( SlotKey::DECK ), array(), $alone, self::BASE )['alone']['upload'], $why );
		}
		foreach ( array( 'closed' => array( 'closed' => 'yes' ), 'placed' => array( 'art' => array( 'shown' => 'yes' ) ) ) as $why => $graphic ) {
			$said            = self::view( proof: false );
			$said['graphic'] = $graphic + $said['graphic'];
			self::assertTrue( AloneView::onto( $said, $this->state( SlotKey::DECK ), array(), $alone, self::BASE )['alone']['upload'], $why . ' only by a true' );
		}
		$cards = self::view( artwork: false, proof: false );
		self::assertFalse( AloneView::onto( $cards, $this->state( SlotKey::DECK ), array(), $alone, self::BASE )['alone']['upload'], 'not in the cards' );
	}

	// The M23 walkthrough's W2 (D-4033): the bar's total was the build's, $75.00 with the kit's assembly, beside a parts
	// list of the $60.00 deck alone, which Add this deck to cart adds at $60.00.
	public function test_the_bar_the_summary_and_the_status_say_the_decks_own_total_in_the_mode(): void {
		$alone  = new BuildLink( array( 'deck' => self::DECK ), array( 'deck' => self::DECK ), 'deck', alone: true );
		$answer = array(
			'total'   => array(
				'total'    => array( 'text' => '$75.00' ),
				'lines'    => array(
					array(
						'slot'  => 'trucks',
						'total' => array( 'text' => '$1.00' ),
					),
					// The deck as a part of the complete, less a build discount, and its own price, which the add charges (#401).
					array(
						'slot'  => 'deck',
						'price' => array(
							'amount' => 6000,
							'text'   => '$60.00',
						),
						'total' => array( 'text' => '$54.00' ),
					),
					array( 'slot' => 'wheels' ),
				),
				'estimate' => array( 'text' => '$184.00' ),
			),
			'picture' => array( 'description' => 'An 8″ deck.' ),
		);
		$view            = self::view();
		$view['bar']    += array(
			'amount' => '$75.00',
			'total'  => 'Total: $75.00',
		);
		$view['summary'] = array(
			'total'       => '$75.00',
			'hasAssembly' => true,
			'hasSaved'    => true,
			'rows'        => array(
				'kept',
				array(
					'key'    => 'trucks',
					'amount' => '$1.00',
				),
				array(
					'key'    => 'deck',
					'amount' => '$54.00',
				),
			),
		);
		$view['money']   = array(
			'amount'   => 7500,
			'currency' => array( 'code' => 'USD' ),
		);
		$view['status']  = 'An 8″ deck. Total: $75.00. A complete board from about $184.00.';
		$included        = array(
			'id'       => self::DECK,
			'delta'    => 'Included',
			'hasDelta' => true,
		);
		$more            = array(
			'id'       => 102,
			'delta'    => '+$9.00 over your pick',
			'hasDelta' => true,
		);
		$view['step']   += array(
			'options' => array( $included, $more ),
			'shelf'   => array(
				'soldOut' => array(
					'shown'   => true,
					'options' => array( $more ),
				),
			),
		);
		$out             = AloneView::onto( $view, $this->state( SlotKey::DECK ), $answer, $alone, self::BASE );
		$bare            = array(
			'delta'    => '',
			'hasDelta' => false,
		);
		self::assertSame( array( $bare + $included, $bare + $more ), $out['step']['options'], 'each card at its own price, no Included (#401)' );
		self::assertSame( array( 'shown' => true, 'options' => array( $bare + $more ) ), $out['step']['shelf']['soldOut'], 'the sold out too' );
		self::assertSame( $view['step']['options'], AloneView::onto( $view, $this->state( SlotKey::DECK ), $answer, new BuildLink( array( 'deck' => self::DECK ), null, 'deck' ), self::BASE )['step']['options'], 'out of the mode, the complete\'s changes' );
		$bare_view = AloneView::onto( self::view(), $this->state( SlotKey::DECK ), $answer, $alone, self::BASE );
		self::assertArrayNotHasKey( 'shelf', $bare_view['step'], 'no shelf made where the step had none' );
		self::assertArrayNotHasKey( 'money', $bare_view, 'nor a counting total' );
		self::assertSame( array( '$60.00', 'Total: $60.00' ), array( $out['bar']['amount'], $out['bar']['total'] ) );
		self::assertSame(
			array(
				'total'       => '$60.00',
				'hasAssembly' => false,
				'hasSaved'    => false,
				'rows'        => array(
					'kept',
					array(
						'key'    => 'trucks',
						'amount' => '$1.00',
					),
					array(
						'key'    => 'deck',
						'amount' => '$60.00',
					),
				),
			),
			$out['summary'],
			'no build discount, and the deck\'s row at its own price (#401)'
		);
		self::assertSame( array( 'amount' => 6000, 'currency' => array( 'code' => 'USD' ) ), $out['money'], 'the counting total from the deck\'s own' );
		self::assertSame( 'An 8″ deck. Total: $60.00. A complete board from about $184.00.', $out['status'] );

		self::assertSame( '$75.00', AloneView::onto( $view, $this->state( SlotKey::DECK ), $answer, new BuildLink( array( 'deck' => self::DECK ), null, 'deck' ), self::BASE )['bar']['amount'], 'out of the mode, the build\'s' );
		self::assertSame( '$75.00', AloneView::onto( $view, $this->state( SlotKey::TRUCKS ), $answer, $alone, self::BASE )['bar']['amount'], 'past the deck step, the build\'s' );
		$plain = AloneView::onto( $view, $this->state( SlotKey::DECK ), array( 'total' => array( 'lines' => array( array( 'slot' => 'trucks' ) ) ) ) + $answer, $alone, self::BASE );
		self::assertSame( array( '$75.00', $view['status'] ), array( $plain['bar']['amount'], $plain['status'] ), 'no deck line: nothing to say instead' );
	}

	public function test_the_choice_is_woocommerces_to_draw_and_its_complete_and_least_are_the_views(): void {
		$alone = new BuildLink( array( 'deck' => self::DECK ), null, 'deck', true, boardFor: 'kid', alone: true );
		self::assertSame( self::none( true ), AloneView::onto( self::view(), $this->state( SlotKey::DECK ), array(), $alone, self::BASE )['alone'], 'no product: nothing to add' );

		$complete = AloneView::complete( $this->state( SlotKey::DECK ), $alone, self::DECK );
		self::assertSame( array( 'deck' => self::DECK ), $complete->picks );
		self::assertSame( array( 'trucks', true, '', false ), array( $complete->step, $complete->assembly, $complete->boardFor, $complete->alone ), 'the step after the deck, out of the mode, assembly kept; who it is for carried no more (#420)' );

		self::assertSame( self::FROM, AloneView::from( $this->state( SlotKey::DECK ) ) );
		$none                  = Shop::parts();
		$none[ SlotKey::GRIP ] = array_map( static fn( Part $part ): Part => Shop::priced( $part, $part->price, false, 0 ), $none[ SlotKey::GRIP ] );
		self::assertNull( AloneView::from( $this->state( SlotKey::DECK, $none ) ), 'a required slot with no part in stock: no least' );
		$cheaper                   = Shop::parts();
		$cheaper[ SlotKey::GRIP ]  = array( Shop::priced( $cheaper[ SlotKey::GRIP ][0], 800, false, 0 ), Shop::priced( $cheaper[ SlotKey::GRIP ][0], 900 ) );
		self::assertSame( self::FROM + 100, AloneView::from( $this->state( SlotKey::DECK, $cheaper ) ), 'a part out of stock is no least' );
	}

	/**
	 * WooCommerce's products as wc_get_product() reads them here, none, each ID asked for kept (AloneChoice).
	 */
	private function asked(): object {
		$asked                               = new class() implements \ArrayAccess {
			/**
			 * The IDs asked for.
			 *
			 * @var list<mixed>
			 */
			public array $ids = array();
			public function offsetExists( mixed $offset ): bool {
				$this->ids[] = $offset;
				return false;
			}
			public function offsetGet( mixed $offset ): mixed {
				return null;
			}
			public function offsetSet( mixed $offset, mixed $value ): void {}
			public function offsetUnset( mixed $offset ): void {}
		};
		$GLOBALS['cbuild_test_wc_products'] = $asked;
		return $asked;
	}

	/**
	 * The build's state with the 8.0 deck picked, at a step.
	 *
	 * @param string                    $step  The step.
	 * @param array<string, list<Part>>|null $parts The shop's parts, or the usual ones.
	 */
	private function state( string $step, ?array $parts = null ): State {
		$kits = new InMemoryKits();
		$kits->add( self::KIT, Shop::kit(), $parts ?? Shop::parts() );
		$state = Answers::buildState( $kits, money: new FakeMoney() )->of( self::KIT, array( 'deck' => self::DECK ), null, $step );
		self::assertNotNull( $state );
		return $state;
	}

	/**
	 * The builder's view at the deck step, as the view before it draws it.
	 *
	 * @return array<string, mixed>
	 */
	private static function view( bool $graphic = true, bool $artwork = true, bool $proof = true ): array {
		return array(
			'progress' => array( array( 'key' => 'deck' ), array( 'key' => 'trucks' ) ),
			'step'     => array(
				'tail'     => array(
					array(
						'name'  => 'cbuild[deck]',
						'value' => '101',
					),
				),
				'artwork'  => $artwork,
				'stepName' => 'cbuild[step]',
				'next'     => array( 'name' => 'cbuild[step]' ),
			),
			'bar'      => array(
				'back' => array(
					'url'   => 'kept',
					'ahead' => array(
						'url'   => 'deck',
						'label' => 'Deck',
					),
				),
				'next' => array( 'kept' => 1 ),
			),
			'graphic'  => array( 'shown' => $graphic ),
			'proof'    => array( 'shown' => $proof ),
		);
	}

	/**
	 * The panel with nothing to show.
	 *
	 * @param bool $on     Whether the mode is on the step.
	 * @param bool $upload Whether the upload takes the page's autofocus (#373, D-3890).
	 * @return array<string, mixed>
	 */
	private static function none( bool $on, bool $upload = false ): array {
		return array(
			'on'       => $on,
			'shown'    => false,
			'upload'   => $upload,
			'action'   => '',
			'fields'   => array(),
			'name'     => '',
			'price'    => '',
			'add'      => '',
			'complete' => array(
				'url'  => '',
				'text' => '',
				'from' => '',
			),
		);
	}
}
