<?php
/**
 * The builder's view: the filters, chips, sort and search of a step.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuilderViewFixture;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Spec, The step's tools: the filters, the width, the chips and the search.
 */
final class BuilderViewFiltersTest extends TestCase {

	use BuilderViewFixture;

	/**
	 * Filters as the answer has them.
	 *
	 * @param bool $brands Whether the parts have brands to filter by.
	 * @return array<string, mixed>
	 */
	private static function filters( bool $brands ): array {
		return array(
			'filters' => array(
				'brands' => $brands ? array( array( 'value' => 'indy', 'label' => 'Independent', 'count' => 2 ) ) : array(),
				'sizes'  => array( array( 'value' => '149', 'label' => '149', 'count' => 3 ) ),
			),
		);
	}

	// Spec: A step, "Long lists get filters (brand, size) above them". The deck's sizes come first.
	public function test_filters_list_the_brand_then_the_size_and_the_decks_width_first(): void {
		$groups = $this->step( self::filters( true ), SlotKey::TRUCKS )['filters']['groups'];
		self::assertSame( array( 'brand', 'size' ), array_column( $groups, 'key' ) );
		self::assertSame( array( 'cbuild[_brand]', 'cbuild[_size]' ), array_column( $groups, 'name' ) );
		self::assertSame( array( 'size', 'brand' ), array_column( $this->step( self::filters( true ), SlotKey::DECK )['filters']['groups'], 'key' ) );
		self::assertSame( array( 'size' ), array_column( $this->step( self::filters( false ), SlotKey::TRUCKS )['filters']['groups'], 'key' ), 'parts with no brand still filter by size' );
	}

	// D-150: a step's filter stays in its form.
	public function test_a_steps_brand_filter_travels_in_its_form(): void {
		$tail = $this->step( array(), SlotKey::TRUCKS, new BuildLink( array(), null, SlotKey::TRUCKS, brand: 'indy' ) )['tail'];
		self::assertSame( 'indy', array_column( $tail, 'value', 'name' )['cbuild[_brand]'] ?? null );
	}

	// Spec: Accessibility. After a Show more the status region says what it added, and nothing where it added none.
	public function test_a_show_more_that_added_nothing_says_nothing(): void {
		$shelf = array(
			'shelf' => array(
				'looks'    => array(),
				'matching' => 0,
			),
		);
		self::assertSame( '', $this->step( $shelf, SlotKey::WHEELS, ( new BuildLink( array(), null, SlotKey::WHEELS ) )->showing( 60 ) )['more']['added'] );
	}

	// Spec (configurator): The deck's width first. The width chosen is the step's first line, and travels with the
	// build where the address has none of its own, as the deck the build holds gives it.
	public function test_the_width_chosen_is_said_and_travels_in_the_form(): void {
		$width = static fn( string $value, string $text, bool $selected ): array => array(
			'value'    => $value,
			'text'     => $text,
			'in_stock' => 1,
			'selected' => $selected,
		);
		$step  = $this->step(
			array(
				'shelf' => array(
					'looks'  => array(),
					'widths' => array( $width( '8in', '8″', false ), $width( '8.25in', '8.25″', true ), $width( '8.5in', '8.5″', false ) ),
				),
			),
			SlotKey::DECK
		);
		self::assertSame( '8.25″', $step['shelf']['width']['chosen'] );
		self::assertSame( '8.25in', array_column( $step['tail'], 'value', 'name' )['cbuild[_width]'] ?? null );
	}

	/**
	 * The deck step's answer, 41 decks offered in two widths, one of them chosen or none.
	 *
	 * @param bool $chosen   Whether 8.25in is chosen.
	 * @param int  $matching How many decks the shelf finds.
	 * @return array<string, mixed>
	 */
	private function deckStep( bool $chosen, int $matching ): array {
		$width = static fn( string $value, bool $selected ): array => array(
			'value'    => $value,
			'text'     => $value,
			'in_stock' => 1,
			'selected' => $selected,
		);
		return $this->step(
			array(
				'shelf' => array(
					'looks'    => array(),
					'offered'  => 41,
					'matching' => $matching,
					'widths'   => array( $width( '8in', false ), $width( '8.25in', $chosen ) ),
				),
			),
			SlotKey::DECK
		);
	}

	// Cowork's 1.1.0 review, F26 (#124): a list that holds nothing has no Sort and no count; the step says why.
	public function test_a_list_that_holds_nothing_has_neither_sort_nor_count(): void {
		$listed = $this->deckStep( true, 41 );
		self::assertSame( array( true, 'Showing 0 of 41' ), array( $listed['shelf']['sort']['shown'], $listed['more']['count'] ) );
		$none = $this->deckStep( true, 0 );
		self::assertSame( array( false, '' ), array( $none['shelf']['sort']['shown'], $none['more']['count'] ), 'nothing listed' );
		self::assertSame( '', $this->step( array( 'shelf' => array( 'matching' => 0 ) ), SlotKey::WHEELS )['more']['count'], 'a step listing parts, none' );
	}

	// Cowork's 1.1.0 review, F24 (#122): the deck step says to start with a width until one is chosen, and Sort, which
	// sits beside the chips out of the step's fieldset, waits for the width as the cards do.
	public function test_the_deck_steps_lead_and_sort_wait_for_the_width(): void {
		$asked = $this->deckStep( false, 41 );
		self::assertSame( array( true, false ), array( $asked['hasLead'], $asked['shelf']['sort']['shown'] ), 'the width asked first' );
		$chosen = $this->deckStep( true, 41 );
		self::assertSame( array( false, true ), array( $chosen['hasLead'], $chosen['shelf']['sort']['shown'] ), 'the width chosen' );
	}

	// Spec (configurator): Tools that grow. Each chip is an input with an ID of its own.
	public function test_each_chip_has_an_id_of_its_step_its_group_and_its_place(): void {
		$chip   = static fn( string $value ): array => array(
			'value' => $value,
			'label' => ucfirst( $value ),
			'count' => 3,
		);
		$shelf  = array(
			'looks'   => array(),
			'offered' => 13,
			'chips'   => array(
				array(
					'name'  => 'brand',
					'label' => 'Brand',
					'chips' => array( $chip( 'bones' ), $chip( 'ricta' ) ),
				),
				array(
					'name'  => 'shape',
					'label' => 'Shape',
					'chips' => array( $chip( 'conical' ) ),
				),
			),
		);
		$groups = $this->step( array( 'shelf' => $shelf ), SlotKey::WHEELS )['shelf']['chips']['groups'];
		self::assertSame( array( 'cbuild-chip-wheels-brand-0', 'cbuild-chip-wheels-brand-1' ), array_column( $groups[0]['inputs'], 'id' ) );
		self::assertSame( array( 'cbuild-chip-wheels-shape-0' ), array_column( $groups[1]['inputs'], 'id' ), 'each group keeps its own chips' );
	}

	// Spec (configurator): Tools that grow.
	#[DataProvider( 'offered' )]
	public function test_the_tools_grow_with_the_looks_a_step_offers( int $offered, bool $sorted, bool $searched ): void {
		$shelf = array(
			'looks'    => array(),
			'offered'  => $offered,
			'matching' => $offered,
			'chips'    => array(
				array(
					'name'  => 'brand',
					'label' => 'Brand',
					'chips' => array(
						array(
							'value' => 'bones',
							'label' => 'Bones',
							'count' => 3,
						),
					),
				),
			),
		);
		$tools = $this->step( array( 'shelf' => $shelf ), SlotKey::WHEELS )['shelf'];
		self::assertSame( array( $sorted, $sorted, $searched ), array( $tools['sort']['shown'], $tools['chips']['shown'], $tools['search']['shown'] ) );
	}

	// D-269 and Spec: Search, "When nothing is found". Each step asks, searches and finds nothing in its own words; its
	// search box is named by the step's label as the kit names it, the trucks' "Truck set" here (ALL-D-12, D-3406).
	#[DataProvider( 'slots' )]
	public function test_each_step_asks_and_searches_in_its_own_words( string $slot, string $heading, string $search, string $none ): void {
		$view = $this->view(
			array(
				'shelf' => array(
					'looks' => array(),
					'query' => 'zzz',
				),
			),
			$slot
		);
		self::assertSame( $heading, $view['heading'] );
		self::assertSame( $search, $view['step']['shelf']['search']['label'] );
		self::assertSame( $none, $view['step']['found']['text'] );
	}

	// Spec: Search, "When nothing is found". Parts that match and don't fit are said only after a search.
	public function test_parts_that_match_but_do_not_fit_are_said_only_after_a_search(): void {
		$found = $this->step(
			array(
				'shelf' => array(
					'looks'           => array(),
					'hidden_matching' => 3,
				),
			),
			SlotKey::WHEELS
		)['found'];
		self::assertFalse( $found['shown'] );
		self::assertFalse( $found['why']['shown'] );
	}
}
