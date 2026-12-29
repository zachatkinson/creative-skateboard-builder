<?php
/**
 * The builder's review.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\NoWidthGuide;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuilderTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\FollowedLink;

/**
 * Spec, The review: each step's row, what does not fit or is sold out, assembly, the arrival, save build and the link,
 * and the form that posts the build to the cart (from BuilderTest, split by job, D-3466).
 */
final class BuilderReviewTest extends BuilderTestCase {

	// Cowork's 1.7.0 review, F1 (#239): a part that no longer fits is named in the error summary, as a sold-out one is.
	public function test_a_part_that_does_not_fit_is_named_in_the_review_s_error_summary(): void {
		$view = $this->show( new BuildLink( array( SlotKey::DECK => 103 ) + self::STREET, null, BuildLink::REVIEW ) )['view'];
		self::assertContains( 'Deck: Part 103 does not fit the rest of the build. Choose another part, or change the parts it does not fit.', array_column( $view['errors']['items'], 'text' ) );
		self::assertContains( 'Trucks: Part 139 does not fit the rest of the build. Choose another part, or change the parts it does not fit.', array_column( $view['errors']['items'], 'text' ) );
	}

	// Spec, A step, Sold out: "A preset or link that holds one names it, and the build can't go to the cart until
	// it's swapped".
	public function test_a_sold_out_part_a_preset_brings_is_named_at_the_review_and_keeps_the_build_from_the_cart(): void {
		$this->presets();
		$view = $this->show( new BuildLink( self::PARK, null, BuildLink::REVIEW, null, 1 ) )['view'];
		self::assertTrue( $view['isReview'] );
		self::assertSame( array( 'Wheels: Part 302 is sold out. Choose another part.' ), array_column( $view['errors']['items'], 'text' ) );
		self::assertSame( self::url( array( 'deck' => '103', 'trucks' => '149', 'wheels' => '302', 'bearings' => '501', 'hardware' => '601', 'grip' => '701', 'step' => 'wheels', 'preset' => '1' ) ), $view['errors']['items'][0]['url'], 'to the step that swaps it' );
		self::assertFalse( $view['review']['ready'] );
		self::assertFalse( $view['presets']['shown'] );
	}

	/**
	 * The shelf's part of a step with no shelf: every field there, and nothing shown.
	 *
	 * @return array<string, mixed>
	 */
	private static function emptyShelf(): array {
		return array(
			'width'   => array(
				'clears'  => '',
				'shown'   => false,
				'asking'  => false,
				'legend'  => 'Width',
				'chosen'  => '',
				'change'  => 'Change',
				'name'    => 'cbuild[_width]',
				'options' => array(),
				// From 1.13.0 the width's stage links to a search of every width (#381).
				'search'  => array(
					'shown' => false,
					'text'  => 'Know the deck you want?',
					'link'  => 'Search decks',
					'url'   => '',
				),
				// From 1.14.0 the nearest widths for a width with none in stock (#414, D-4092): none.
				'nearest' => array(
					'shown'   => false,
					'nearest' => '',
					'widths'  => array(),
				),
				// A guide not shown has no words either, from 1.2.0 (#114).
				'guide'   => NoWidthGuide::view(),
			),
			'search'  => array(
				'shown'  => false,
				'label'  => 'Search parts',
				'hint'   => 'Brand or name',
				'name'   => 'cbuild[_q]',
				'value'  => '',
				'button' => 'Search',
			),
			'chips'   => array(
				'shown'  => false,
				'groups' => array(),
				'apply'  => 'Apply filters',
				'toggle' => 'Filters',
			),
			'sort'    => array(
				'shown'   => false,
				'label'   => 'Sort',
				'apply'   => 'Apply sort',
				'name'    => 'cbuild[_sort]',
				'options' => array(
					array( 'value' => 'recommended', 'text' => 'Recommended', 'selected' => true ),
					array( 'value' => 'price-asc', 'text' => 'Price low to high', 'selected' => false ),
					array( 'value' => 'price-desc', 'text' => 'Price high to low', 'selected' => false ),
					array( 'value' => 'newest', 'text' => 'Newest', 'selected' => false ),
				),
			),
			'soldOut' => array(
				'shown'   => false,
				'summary' => 'Show 0 sold out',
				'options' => array(),
			),
		);
	}

	public function test_the_review_shows_no_step_and_its_step_fields_are_all_there_and_empty(): void {
		$view = $this->show( new BuildLink( self::STREET, null, State::REVIEW ) )['view'];
		self::assertSame(
			array(
				'slot'      => '',
				'legend'    => '',
				'help'      => '',
				'hasHelp'   => false,
				'lead'      => '',
				'hasLead'   => false,
				'name'      => '',
				'before'    => array(),
				'after'     => array(),
				'tail'      => array(),
				'artwork'   => false,
				'away'      => false,
				'stage'     => 'cbuild-picture-heading',
				'compact'   => false,
				'options'   => array(),
				'hidden'    => array(
					'shown'   => false,
					'summary' => '',
					'groups'  => array(),
					'items'   => array(),
				),
				'filters'   => array(
					'shown'   => false,
					'open'    => false,
					'heading' => 'Filter the parts',
					'groups'  => array(),
				),
				'more'      => array(
					'shown' => false,
					'name'  => 'cbuild[_shown]',
					'value' => '',
					'text'  => '',
					// None of none is not said (#124).
					'count' => '',
					'added' => '',
				),
				'shelf'     => self::emptyShelf(),
				'empty'     => false,
				'emptyText' => '',
				'found'     => array(
					'shown'     => false,
					'text'      => '',
					'widths'    => array(),
					'hasWidths' => false,
					'why'       => array(
						'shown' => false,
						'text'  => 'See why',
					),
					'clear'     => array(
						'shown' => false,
						'text'  => 'Clear search',
						'name'  => 'cbuild[_q]',
					),
				),
				'leave'     => array(
					'shown'   => false,
					'onward'  => false,
					'id'      => '',
					'label'   => '',
					'checked' => false,
					'delta'   => '',
				),
				'room'      => array( 'style' => '' ),
				'back'      => array(
					'shown' => false,
					'url'   => '',
					'text'  => '',
				),
				'next'      => array(
					'value'   => '',
					'text'    => '',
					'ahead'   => array(
						'text'  => '',
						'value' => '',
					),
					'ready'   => true,
					'missing' => '',
				),
				'stepName'  => '',
			),
			$view['step'],
			'The store binds every field whatever the step.'
		);
		self::assertSame( 'Your build', $view['summary']['heading'] );
		self::assertSame( 'Nothing is chosen yet.', $view['summary']['emptyText'] );
		self::assertSame( 'Total', $view['summary']['totalLabel'] );
		$states = array_column( $view['progress'], 'state' );
		self::assertSame( 'Review, current step', array_pop( $states ) );
		foreach ( $states as $state ) {
			self::assertMatchesRegularExpression( '/^[^,]+, done: Part \d+$/', $state, 'each step done is said with its pick' );
		}
	}

	public function test_a_pick_the_kit_cannot_take_is_named_with_a_link_to_the_step(): void {
		$shown = $this->show( BuildLink::read( array( 'deck' => '101', 'trucks' => '301' ) ) );
		$view  = $shown['view'];
		self::assertTrue( $view['errors']['shown'] );
		self::assertSame(
			array(
				array(
					'text' => $shown['answer']['refused'][0]['message'],
					'url'  => $view['url'],
				),
			),
			$view['errors']['items']
		);
		self::assertNotSame( '', $view['errors']['items'][0]['text'] );
		self::assertStringStartsWith( 'Error: ', $view['title'] );
	}

	// The 1.14.0 rotation's ROT-F-301: a refused part's line links to its own step, as the summary's heading promises,
	// not to the page shown, which a required slot after the step asked lands before.
	public function test_a_refused_part_after_the_step_asked_links_to_its_own_step(): void {
		$shown = $this->show( new BuildLink( array( SlotKey::TRUCKS => 301 ) + self::STREET, null, SlotKey::DECK ) );
		$view  = $shown['view'];
		self::assertSame( array( $shown['answer']['refused'][0]['message'] ), array_column( $view['errors']['items'], 'text' ) );
		self::assertStringContainsString( 'step%5D=trucks', $view['errors']['items'][0]['url'], 'to the trucks step' );
		self::assertNotSame( $view['url'], $view['errors']['items'][0]['url'], 'not the page shown' );
	}

	// Spec, Review and add to cart: "It also shows assembly on or off with its fee and lead time, the arrival date,
	// the total, and the returns notice the owner writes, all before Add to cart."
	public function test_the_review_says_assembly_the_arrival_and_the_total_before_add_to_cart(): void {
		$GLOBALS['cbuild_test_filters']['cbuild_arrival_estimate'] = static fn(): string => 'Arrives by Thu, Nov 19, assembled';
		$view = $this->show( new BuildLink( self::STREET, null, BuildLink::REVIEW, true ) )['view'];
		$summary = $view['summary'];
		self::assertSame( $summary['assembly'], $view['review']['assembly'] );
		self::assertSame( 'Assembly: $15.00', $view['review']['assembly'] );
		self::assertSame( 'Total: ' . $summary['total'], $view['review']['total'] );
		self::assertTrue( $view['review']['hasArrival'] );
		self::assertSame( 'Arrives by Thu, Nov 19, assembled', $view['review']['arrival'] );

		unset( $GLOBALS['cbuild_test_filters'] );
		$review = $this->show( new BuildLink( self::STREET, null, BuildLink::REVIEW, false ) )['view']['review'];
		self::assertSame( 'Assembly: not added', $review['assembly'] );
		self::assertFalse( $review['hasArrival'] );
		self::assertSame( '', $review['arrival'] );
	}

	public function test_edit_builds_review_sends_the_build_it_replaces_and_its_shared_link_does_not(): void {
		$review = $this->show( new BuildLink( self::STREET, array( 'deck' => 101 ), State::REVIEW, true, 0, 'Acme', '8in', 48, 'abc-123' ) )['view']['review'];
		self::assertContains(
			array(
				'name'  => 'cbuild[replace]',
				'value' => 'abc-123',
			),
			$review['fields'],
			'The add takes the place of the build in the cart Edit build came from (D-157).'
		);
		self::assertSame(
			array( 'add-to-cart', 'cbuild[picks][deck]' ),
			array_slice( array_column( $review['fields'], 'name' ), 0, 2 ),
			'The replacing add still sends the kit and the build, the replaced build after them.'
		);
		self::assertSame(
			self::url( array_map( 'strval', self::STREET ) + array( 'step' => 'review', 'assembly' => '1' ) ),
			$review['link'],
			'A shared link names parts, the step and assembly, and nothing of the shopper\'s cart, the builder\'s own or the preset (spec: Share links).'
		);
		$link = new BuildLink( self::STREET, array( 'deck' => 101 ), State::REVIEW, true, 0, 'Acme', '8in', 48, 'abc-123' );
		self::assertSame( self::url( $link->shared()->query( Shop::kit()->slots ) ), $review['link'], 'One rule for what a shared link holds: BuildLink::shared() (audit 15).' );
		self::assertNotContains( 'cbuild[replace]', array_column( $this->show( new BuildLink( self::STREET, null, State::REVIEW ) )['view']['review']['fields'], 'name' ) );

		// Cowork's review, should-fix 7: the spec's "Saving there replaces the build", in the words. The bar's
		// button is the review's.
		$view = $this->show( $link )['view'];
		self::assertSame( 'Save changes', $view['review']['add'] );
		self::assertSame( 'Save changes', $view['bar']['next']['text'] );
		self::assertTrue( $view['review']['replacing'] );
		self::assertSame( 'Saving replaces the build in your cart.', $view['review']['replaces'] );
		self::assertSame( 'Your cart has the changed build.', $view['review']['added'] );
		$fresh = $this->show( new BuildLink( self::STREET, null, State::REVIEW ) )['view']['review'];
		self::assertSame( array( 'Add to cart', false, 'The build is in your cart.' ), array( $fresh['add'], $fresh['replacing'], $fresh['added'] ) );

		// The options audit's C2 (D-599): a plugin words Add to cart through `cbuild_kit_text`'s `add_to_cart`, the
		// review's button and the bar's both. Save changes, which says the cart's build is replaced, keeps its words.
		$asked                          = array();
		$GLOBALS['cbuild_test_filters'] = array(
			'cbuild_kit_text' => static function ( string $text, string $field, int $kit, string $of ) use ( &$asked ): string {
				$asked[] = array( $field, $kit, $of, $text );
				return 'add_to_cart' === $field ? 'Add the board to the cart' : $text;
			},
		);
		$worded   = $this->show( new BuildLink( self::STREET, null, State::REVIEW ) )['view'];
		$replaced = $this->show( $link )['view']['review']['add'];
		unset( $GLOBALS['cbuild_test_filters'] );
		self::assertSame( array( 'Add the board to the cart', 'Add the board to the cart' ), array( $worded['review']['add'], $worded['bar']['next']['text'] ) );
		self::assertContains( array( 'add_to_cart', self::KIT, '', 'Add to cart' ), $asked, 'asked with the kit and the words it replaces' );
		self::assertSame( 'Save changes', $replaced );
	}

	// F1 (#211, D-1850): the link AR carries, in the QR code and as Quick Look's page, opens the build as it stands: the
	// review once the build is ready, and the step the shopper is on until then, so a phone never opens on an error.
	public function test_ars_link_opens_the_review_only_once_the_build_is_ready_and_the_step_shown_until_then(): void {
		$step = static fn( string $url ): ?string => FollowedLink::of( $url )->step;
		$deck  = array( SlotKey::DECK => self::STREET[ SlotKey::DECK ] );
		$alone = $this->show( new BuildLink( $deck, null, SlotKey::TRUCKS ) )['view']['review'];
		self::assertSame( State::REVIEW, $step( $alone['link'] ), 'Link to this build keeps its step (D-157).' );
		self::assertSame( SlotKey::TRUCKS, $step( $alone['arLink'] ), 'a deck alone: the trucks it is on' );
		self::assertSame( self::url( array( SlotKey::DECK => (string) self::STREET[ SlotKey::DECK ], 'step' => SlotKey::TRUCKS ) ), $alone['arLink'], 'the shared link, at the step: BuildLink::shared()' );
		$picked = $this->show( new BuildLink( $deck, null, SlotKey::DECK ) )['view']['review'];
		self::assertSame( SlotKey::DECK, $step( $picked['arLink'] ), 'back on the deck: the deck' );
		$ready = $this->show( new BuildLink( self::STREET, null, SlotKey::DECK ) )['view']['review'];
		self::assertTrue( $ready['ready'] );
		self::assertSame( $ready['link'], $ready['arLink'], 'a ready build: its review, from any step' );
		$review = $this->show( new BuildLink( self::STREET, null, State::REVIEW ) )['view']['review'];
		self::assertSame( $review['link'], $review['arLink'] );
	}

	// The options audit's S1 and S2 (D-650): the review offers Save build and the build's link unless the kit turns
	// each off; a kit saved before 1.5.0 offers both. The link itself is still the view's, so a shared one opens.
	public function test_the_review_offers_save_build_and_the_link_unless_the_kit_turns_each_off(): void {
		$review = $this->show( new BuildLink( self::STREET, null, State::REVIEW ) )['view']['review'];
		self::assertSame( array( true, true ), array( $review['saves'], $review['shares'] ), 'a kit saved before 1.5.0' );
		$link = $review['link'];
		foreach ( array(
			'save_build' => array( false, true ),
			'build_link' => array( true, false ),
		) as $key => $expected ) {
			$this->kits->add( self::KIT, Kit::fromDocuments( KitDocuments::slots(), KitDocuments::rules(), array( 'schema_version' => 1, 'presets' => array() ), KitDocuments::assembly(), null, null, array( 'schema_version' => 1, $key => false ) ), Shop::parts() );
			$review = $this->show( new BuildLink( self::STREET, null, State::REVIEW ) )['view']['review'];
			self::assertSame( $expected, array( $review['saves'], $review['shares'] ), $key . ' off' );
			self::assertSame( $link, $review['link'], $key . ' off: the view still has its link' );
		}
	}

	// The options audit's B6 (D-651): who decides assembly. Always: no toggle, and the fee on whatever the link asks.
	// Never: no toggle, no fee, no lead time and no returns notice, whatever the link asks. The shopper: as before.
	public function test_the_review_follows_who_decides_assembly_whatever_the_link_asks(): void {
		$kit = function ( string $choice ): void {
			$this->kits->add(
			self::KIT,
			Kit::fromDocuments(
				KitDocuments::slots(),
				KitDocuments::rules(),
				array( 'schema_version' => 1, 'presets' => array() ),
				array( 'schema_version' => 1, 'default_on' => false, 'fee' => '15', 'lead_time' => '2 business days', 'returns_notice' => 'Assembled builds are final sale.' ),
				null,
				null,
				array( 'schema_version' => 1, 'assembly' => $choice )
			),
			Shop::parts()
			);
		};
		$review = fn( ?bool $asked ): array => $this->show( null === $asked ? new BuildLink( self::STREET, null, State::REVIEW ) : ( new BuildLink( self::STREET, null, State::REVIEW ) )->assembled( $asked ) )['view'];
		$said   = static fn( array $view ): array => array(
			$view['summary']['toggle']['shown'],
			$view['review']['hasAssembly'],
			$view['review']['assembly'],
			$view['review']['lead'],
			$view['review']['notice'],
			array_column( $view['review']['fields'], 'value', 'name' )['cbuild[assembly]'] ?? null,
		);
		$kit( 'shopper' );
		// The returns notice is about an assembled build alone, so a shopper who left assembly off is not told it (D-1288).
		self::assertSame( array( true, true, 'Assembly: not added', '', '', '0' ), $said( $review( null ) ), 'the shopper, from the default' );
		self::assertSame( array( true, true, 'Assembly: $15.00', 'Assembly time: 2 business days', 'Assembled builds are final sale.', '1' ), $said( $review( true ) ), 'the shopper, who added it' );
		$kit( 'always' );
		foreach ( array( null, false, true ) as $asked ) {
			self::assertSame( array( false, true, 'Assembly: $15.00', 'Assembly time: 2 business days', 'Assembled builds are final sale.', '1' ), $said( $review( $asked ) ), 'always, asked ' . var_export( $asked, true ) );
		}
		$kit( 'never' );
		foreach ( array( null, true, false ) as $asked ) {
			self::assertSame( array( false, false, '', '', '', '0' ), $said( $review( $asked ) ), 'never, asked ' . var_export( $asked, true ) );
			// Cowork's 1.5.0 review, F5 (#204): the summary has no assembly line to give for a kit that never assembles.
			$summary = $review( $asked )['summary'];
			self::assertSame( array( false, '' ), array( $summary['hasAssembly'], $summary['assembly'] ), 'never, the summary, asked ' . var_export( $asked, true ) );
		}
	}

	public function test_the_review_names_every_step_and_posts_the_build_to_the_carts_own_handler(): void {
		$view = $this->show( new BuildLink( self::STREET, null, State::REVIEW ), 'https://shop.test/?page_id=5&lang=fr' )['view'];

		self::assertSame( 'Check your build', $view['heading'] );
		self::assertSame( 'Step 7 of 7:', $view['count'] );
		self::assertTrue( $view['isReview'] );
		self::assertFalse( $view['isStep'] );
		self::assertSame( 'https://shop.test/', $view['action'] );
		self::assertSame(
			array(
				array(
					'name'  => 'page_id',
					'value' => '5',
				),
				array(
					'name'  => 'lang',
					'value' => 'fr',
				),
			),
			$view['carry'],
			'A GET form drops its address\'s query, so the page\'s own travels as fields.'
		);
		self::assertSame( '', $view['step']['slot'], 'The review has no step.' );
		self::assertSame( array(), $view['step']['options'] );

		$review = $view['review'];
		self::assertSame( 'Check your build', $review['heading'] );
		self::assertTrue( $review['ready'] );
		self::assertSame( 'Add to cart', $review['add'] );
		self::assertSame( 'The build is in your cart.', $review['added'], 'Said once an add without a page load is done (D-155).' );
		self::assertSame( array( 'Link to this build', 'Copy link', 'Link copied.' ), array( $review['share'], $review['copy'], $review['copied'] ), 'The link is the view\'s own address (D-156).' );
		self::assertSame( array( 'deck', 'trucks', 'wheels', 'bearings', 'hardware', 'grip' ), array_column( $review['items'], 'key' ) );
		self::assertSame(
			array(
				'key'          => 'trucks',
				'classes'      => 'cbuild-review__item',
				'photoClasses' => 'cbuild-review__photo',
				'label'        => 'Trucks',
				'name'         => 'Part 139',
				'fits'         => true,
				'fit'          => 'Fits',
				// Each row carries its price, as the prototype's review has it.
				'amount'       => '$50.00',
				'url'          => 'https://shop.test/?page_id=5&lang=fr&' . http_build_query( array( 'cbuild' => array_map( 'strval', self::STREET ) + array( 'step' => 'trucks' ) ) ),
				// "Change" to the eye, read with what it changes.
				'text'         => 'Change',
				'change'       => 'Change trucks',
				// No smart swaps where the answer offers none (#135).
				'swaps'        => array(),
				'hasSwaps'     => false,
				// Its card's thumbnail (#132).
				'hasImage'     => true,
				'src'          => 'https://shop.test/139.jpg',
				'srcset'       => '',
				'sizes'        => '',
				'width'        => 300,
				'height'       => 300,
			),
			$review['items'][1]
		);
		self::assertSame( 'https://shop.test/?page_id=5&lang=fr&' . http_build_query( array( 'cbuild' => array_map( 'strval', self::STREET ) + array( 'step' => 'review' ) ) ), $review['action'] );
		self::assertSame(
			array(
				array(
					'name'  => 'add-to-cart',
					'value' => '77',
				),
				array(
					'name'  => 'cbuild[picks][deck]',
					'value' => '101',
				),
				array(
					'name'  => 'cbuild[picks][trucks]',
					'value' => '139',
				),
				array(
					'name'  => 'cbuild[picks][wheels]',
					'value' => '301',
				),
				array(
					'name'  => 'cbuild[picks][bearings]',
					'value' => '501',
				),
				array(
					'name'  => 'cbuild[picks][hardware]',
					'value' => '601',
				),
				array(
					'name'  => 'cbuild[picks][grip]',
					'value' => '701',
				),
				array(
					'name'  => 'cbuild[assembly]',
					'value' => '0',
				),
			),
			$review['fields']
		);
		$saving    = $review['fields'];
		$saving[0] = array(
			'name'  => 'cbuild_kit',
			'value' => '77',
		);
		self::assertSame( $saving, $review['saveFields'], 'Save build sends the same build, with the kit under the plugin\'s own field, not add-to-cart, which WooCommerce answers by adding to the cart.' );
		self::assertFalse( $review['hasLead'] );
		self::assertFalse( $review['hasNotice'] );
	}

	public function test_the_review_says_the_lead_time_with_assembly_and_the_returns_notice_and_marks_what_does_not_fit(): void {
		$kit = KitDocuments::kit(
			KitDocuments::slots(),
			null,
			null,
			array(
				'schema_version' => 1,
				'default_on'     => true,
				'fee'            => '0',
				'lead_time'      => 'Two days',
				'returns_notice' => 'Assembled builds come back as parts.',
			)
		);
		$this->kits->add( self::KIT, $kit, Shop::parts() );
		$view = $this->show( new BuildLink( array( SlotKey::DECK => 103 ) + self::STREET, null, State::REVIEW ) )['view'];

		self::assertSame( 'Assembly: free', $view['summary']['assembly'] );
		self::assertTrue( $view['review']['hasLead'] );
		self::assertSame( 'Assembly time: Two days', $view['review']['lead'], 'what takes two days is said (Cowork minor 17)' );
		self::assertTrue( $view['review']['hasNotice'] );
		self::assertSame( 'Assembled builds come back as parts.', $view['review']['notice'] );
		self::assertFalse( $view['review']['ready'] );
		self::assertSame( array( false, false, true ), array_column( array_slice( $view['review']['items'], 0, 3 ), 'fits' ) );
		self::assertSame( array( 'cbuild-review__item cbuild-review__item--wrong', 'cbuild-review__item cbuild-review__item--wrong', 'cbuild-review__item' ), array_column( array_slice( $view['review']['items'], 0, 3 ), 'classes' ), 'marked so the styles can say so' );
		self::assertSame( 'Trucks: the part chosen does not fit the rest of the build. Choose another part, or change the parts it does not fit.', $view['review']['items'][1]['fit'] );
		self::assertSame( 'cbuild[assembly]', end( $view['review']['fields'] )['name'] );
		self::assertSame( '1', end( $view['review']['fields'] )['value'] );
		self::assertSame( 'Trucks: Part 139 does not fit the rest of the build. Choose another part, or change the parts it does not fit.', $view['errors']['items'][1]['text'], 'named, as a sold-out part is (#239)' );
		self::assertSame( self::url( array_map( 'strval', array( SlotKey::DECK => 103 ) + self::STREET ) + array( 'step' => 'trucks' ) ), $view['errors']['items'][1]['url'], 'Each problem links to its step.' );
	}

	/**
	 * A row's thumbnail as the template binds it, in a fixed order.
	 *
	 * @param array<string, mixed> $item A review row, or a card.
	 * @return list<mixed>
	 */
	private static function thumb( array $item ): array {
		return array_map( static fn( string $key ): mixed => $item[ $key ] ?? null, array( 'hasImage', 'src', 'srcset', 'sizes', 'width', 'height' ) );
	}

	// Issue #132: each row of the review shows its part's thumbnail, "the same picture and rendition as its card", so a
	// part already seen loads nothing new, and "a row without a picture keeps the space". Read from the answer's
	// picture, which the review already has: the view asks for nothing.
	public function test_each_row_of_the_review_shows_its_cards_picture_and_a_row_without_one_keeps_its_place(): void {
		$review = array_column( $this->show( new BuildLink( self::STREET, null, State::REVIEW ) )['view']['review']['items'], null, 'key' );
		$decks  = array_column( $this->show( new BuildLink( self::STREET, null, SlotKey::DECK ) )['view']['step']['options'], null, 'id' );
		$trucks = array_column( $this->show( new BuildLink( self::STREET, null, SlotKey::TRUCKS ) )['view']['step']['options'], null, 'id' );
		self::assertSame( array( true, 'https://shop.test/101.jpg', '', '', 300, 300 ), self::thumb( $review[ SlotKey::DECK ] ), 'a deck with no layer image: its card\'s thumbnail, not the stage\'s large photo (#82)' );
		self::assertSame( self::thumb( $decks[101] ), self::thumb( $review[ SlotKey::DECK ] ), 'the deck\'s card' );
		self::assertSame( self::thumb( $trucks[139] ), self::thumb( $review[ SlotKey::TRUCKS ] ), 'the trucks\' card' );
		self::assertSame( 'cbuild-review__photo', $review[ SlotKey::TRUCKS ]['photoClasses'] );
		self::assertSame( 'cbuild-review__photo', $review[ SlotKey::DECK ]['photoClasses'], 'a deck\'s photo is not marked drawn' );

		// A deck with a layer image: its card draws the layer image small and upright, from the picture's renditions
		// (#99), and so does its row, with the same `sizes`, so the browser chooses the file the card had.
		$this->topArt();
		$review = array_column( $this->show( new BuildLink( self::STREET, null, State::REVIEW ) )['view']['review']['items'], null, 'key' );
		$decks  = array_column( $this->show( new BuildLink( self::STREET, null, SlotKey::DECK ) )['view']['step']['options'], null, 'id' );
		self::assertTrue( $decks[101]['drawn'] );
		self::assertSame( '29px', $review[ SlotKey::DECK ]['sizes'] );
		// Marked as its card is, so Mature Content's layer flag blurs the layer image and not a photo (#132, D-398).
		self::assertSame( 'cbuild-review__photo cbuild-review__photo--drawn', $review[ SlotKey::DECK ]['photoClasses'], 'the deck\'s layer image, marked drawn' );
		self::assertArrayNotHasKey( 'drawn', $review[ SlotKey::DECK ] );
		self::assertSame( 'cbuild-review__photo', $review[ SlotKey::TRUCKS ]['photoClasses'] );
		self::assertSame( self::thumb( $decks[101] ), self::thumb( $review[ SlotKey::DECK ] ), 'the deck\'s card, drawn' );
		self::assertSame( 'https://shop.test/701.jpg', $review[ SlotKey::GRIP ]['src'], 'a grip the top draws keeps its card\'s photo' );

		// No picture: a part with no photo, and a slot with nothing in it. The place is kept, empty.
		$none = array( false, '', '', '', 0, 0 );
		$bare = array( SlotKey::DECK => 102 ) + self::STREET;
		unset( $bare[ SlotKey::GRIP ] );
		$this->layers->attachments = array();
		$review                    = array_column( $this->show( new BuildLink( $bare, null, State::REVIEW ) )['view']['review']['items'], null, 'key' );
		self::assertSame( $none, self::thumb( $review[ SlotKey::DECK ] ), 'Part 102 has no photo' );
		self::assertSame( $none, self::thumb( $review[ SlotKey::GRIP ] ), 'nothing chosen' );
		self::assertSame( 'cbuild-review__photo', $review[ SlotKey::GRIP ]['photoClasses'] );
	}
}
