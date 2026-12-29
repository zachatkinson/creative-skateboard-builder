<?php
/**
 * How a build's line is shown in WooCommerce's carts.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\LineShown;
use CreativeBranding\SkateboardBuilder\Support\Options;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): the classic cart's price, name, row, quantity and remove link, a part's "Part of", and the Store
 * API's fields, for a kit's line, a part's and a line of no build.
 */
#[CoversClass( LineShown::class )]
final class LineShownTest extends TestCase {

	private const array KIT = array( 'line' => 'kit' );

	private const array PART = array(
		'line'     => 'part',
		'quantity' => '1200',
	);

	private const array OTHER = array( 'line' => 'other' );

	/**
	 * What the carts show of the test's lines.
	 *
	 * @param array{0: int, 1: int}|null $place Each kit line's place among its kit's builds in the cart, and how many;
	 *                                          none given, none asked.
	 */
	private static function shown( ?array $place = null ): LineShown {
		return new LineShown(
			static fn( array $item ): ?array => match ( $item['line'] ?? null ) {
				'kit'  => array(
					'role'   => Options::ROLE_KIT,
					'build'  => 'b-1',
					'parent' => '',
					'slot'   => '',
					'label'  => '',
					'kit'    => '',
				),
				'part' => array(
					'role'   => Options::ROLE_PART,
					'build'  => 'b-1',
					'parent' => 'k1',
					'slot'   => 'trucks',
					'label'  => 'Trucks & co',
					'kit'    => 'Street <complete>',
				),
				'nameless' => array(
					'role'   => Options::ROLE_PART,
					'build'  => 'b-1',
					'parent' => 'k1',
					'slot'   => 'deck',
					'label'  => 'Deck',
					'kit'    => '',
				),
				default => null,
			},
			null === $place ? null : static fn( array $item ): array => $place
		);
	}

	public function test_a_kits_line_has_no_price_and_a_parts_and_any_others_keep_theirs(): void {
		self::assertSame( '', self::shown()->price( '$10', self::KIT ) );
		self::assertSame( '$10', self::shown()->price( '$10', self::PART ) );
		self::assertSame( '$10', self::shown()->price( '$10', self::OTHER ) );
		self::assertSame( '$10', self::shown()->price( '$10', null ) );
	}

	public function test_a_parts_name_follows_its_slots_label(): void {
		self::assertSame( 'Trucks &amp; co: Indy 139', self::shown()->name( 'Indy 139', self::PART ) );
		self::assertSame( 'Street', self::shown()->name( 'Street', self::KIT ) );
		self::assertSame( 'Box', self::shown()->name( 'Box', self::OTHER ) );
		self::assertSame( 'Box', self::shown()->name( 'Box', null ) );
		self::assertSame( 7, self::shown()->name( 7, self::PART ) );
	}

	// #412: two builds of one kit in the cart, each kit line named with its place, its remove link with it; one build
	// is named as it was, and a part's name is its slot's and its own whatever its kit's place.
	public function test_a_kits_name_says_its_place_among_its_kits_builds_where_the_cart_holds_more_than_one(): void {
		self::assertSame( 'Street (2 of 3)', self::shown( array( 2, 3 ) )->name( 'Street', self::KIT ) );
		self::assertSame( 'Street', self::shown( array( 1, 1 ) )->name( 'Street', self::KIT ) );
		self::assertSame( 'Trucks &amp; co: Indy 139', self::shown( array( 2, 3 ) )->name( 'Indy 139', self::PART ) );
		self::assertSame( 'Box', self::shown( array( 2, 3 ) )->name( 'Box', self::OTHER ) );
		self::assertSame( 'Street (2 of 3)', self::shown( array( 2, 3 ) )->extension( self::KIT, 'Street' )['name'] );
		self::assertSame( '', self::shown( array( 1, 1 ) )->extension( self::KIT, 'Street' )['name'] );
		self::assertSame( '', self::shown( array( 2, 3 ) )->extension( self::KIT, null )['name'] );
		self::assertSame( 'Trucks &amp; co: Indy 139', self::shown( array( 2, 3 ) )->extension( self::PART, 'Indy 139' )['name'] );
		self::assertSame( '', self::shown( array( 2, 3 ) )->extension( self::OTHER, 'Box' )['name'] );
	}

	public function test_each_row_takes_its_roles_class(): void {
		self::assertSame( 'cart_item cbuild-kit', self::shown()->row( 'cart_item', self::KIT ) );
		self::assertSame( 'cart_item cbuild-part', self::shown()->row( 'cart_item', self::PART ) );
		self::assertSame( 'cart_item', self::shown()->row( 'cart_item', self::OTHER ) );
		self::assertSame( 'cart_item', self::shown()->row( 'cart_item', null ) );
		self::assertNull( self::shown()->row( null, self::KIT ) );
	}

	public function test_a_parts_quantity_is_words_and_a_kits_keeps_its_field(): void {
		self::assertSame( '<span class="cbuild-quantity">1,200</span>', self::shown()->quantity( '<input>', self::PART ) );
		self::assertSame( '<span class="cbuild-quantity">0</span>', self::shown()->quantity( '<input>', array( 'line' => 'part' ) ) );
		self::assertSame( '<input>', self::shown()->quantity( '<input>', self::KIT ) );
		self::assertSame( '<input>', self::shown()->quantity( '<input>', null ) );
	}

	public function test_a_parts_line_has_no_remove_link(): void {
		self::assertSame( '', self::shown()->remove( '<a>', self::PART ) );
		self::assertSame( '<a>', self::shown()->remove( '<a>', self::KIT ) );
		self::assertSame( '<a>', self::shown()->remove( '<a>', array() ) );
	}

	public function test_a_parts_data_says_its_kit_and_slot_and_a_kits_takes_its_own_entries(): void {
		$kit = static fn( array $data, array $item ): array => array( ...$data, array( 'kit' => $item['line'] ?? '' ) );
		self::assertSame(
			array(
				array( 'key' => 'Size' ),
				array(
					'key'     => 'Part of',
					'value'   => 'Street <complete> (Trucks & co)',
					'display' => '<span class="cbuild-part">Street &lt;complete&gt;<span class="cbuild-part__slot"> (Trucks &amp; co)</span></span>',
					'raw_key' => Options::CART_SLOT,
				),
			),
			self::shown()->data( array( array( 'key' => 'Size' ) ), self::PART, $kit )
		);
		self::assertSame( array( array( 'kit' => 'kit' ) ), self::shown()->data( array(), self::KIT, $kit ) );
		self::assertSame( array(), self::shown()->data( array(), self::OTHER, $kit ) );
		self::assertSame( 'none', self::shown()->data( 'none', self::PART, $kit ) );
		self::assertSame( array(), self::shown()->data( array(), null, $kit ) );
	}

	// Cowork's check of 1.11.0 (D-3503): the slot's span is hidden where the part's name already says its slot, so the
	// space the pattern sets between the kit and the slot goes inside the span, and hiding the slot hides its space. Left
	// outside, a phone's summary wrapped at it and the dot after "Complete skateboard" sat on a line of its own.
	public function test_the_slots_span_holds_the_space_beside_it_so_hiding_the_slot_hides_its_space(): void {
		$kit  = static fn( array $data ): array => $data;
		$slot = '<span class="cbuild-part__slot">';
		$part = static fn(): string => (string) ( self::shown()->data( array(), self::PART, $kit )[0]['display'] ?? '' );

		$display = $part();
		self::assertStringContainsString( 'Street &lt;complete&gt;' . $slot, $display, 'nothing between the kit and the slot\'s span' );
		self::assertStringContainsString( $slot . ' (Trucks &amp; co)</span>', $display, 'the span\'s text starts with the space' );

		// A language that puts the slot first keeps the space after it, inside the span.
		$GLOBALS['cbuild_test_translated'] = array( 'a part is part of: its kit, then its slot' => array( '%1$s %2$s' => '%2$s %1$s' ) );
		try {
			$data = self::shown()->data( array(), self::PART, $kit );
		} finally {
			unset( $GLOBALS['cbuild_test_translated'] );
		}
		self::assertSame( '(Trucks & co) Street <complete>', $data[0]['value'] ?? null, 'the text as the pattern has it' );
		self::assertSame( '<span class="cbuild-part">' . $slot . '(Trucks &amp; co) </span>Street &lt;complete&gt;</span>', $data[0]['display'] ?? null );
	}

	// D-3503: the space moved is the pattern's own, of any kind and on one side alone; a pattern with none, or with no
	// slot, is shown as it is.
	public function test_the_slots_span_takes_the_patterns_own_space_on_one_side_and_none_where_it_has_none(): void {
		$slot  = '<span class="cbuild-part__slot">';
		$shown = static function ( string $pattern ): string {
			$GLOBALS['cbuild_test_translated'] = array( 'a part is part of: its kit, then its slot' => array( '%1$s %2$s' => $pattern ) );
			try {
				return (string) ( self::shown()->data( array(), self::PART, static fn( array $data ): array => $data )[0]['display'] ?? '' );
			} finally {
				unset( $GLOBALS['cbuild_test_translated'] );
			}
		};
		$part = static fn( string $inner ): string => '<span class="cbuild-part">' . $inner . '</span>';
		self::assertSame( $part( 'Street &lt;complete&gt;' . $slot . "\u{a0}(Trucks &amp; co)</span>" ), $shown( "%1\$s\u{a0}%2\$s" ), 'a no-break space' );
		self::assertSame( $part( 'Street &lt;complete&gt;' . $slot . '  (Trucks &amp; co)</span> x' ), $shown( '%1$s  %2$s x' ), 'the space before it alone, where there is one' );
		self::assertSame( $part( 'Street &lt;complete&gt;' . $slot . '(Trucks &amp; co)</span>' ), $shown( '%1$s%2$s' ), 'no space' );
		self::assertSame( $part( $slot . '(Trucks &amp; co)</span>Street &lt;complete&gt;' ), $shown( '%2$s%1$s' ), 'no space, the slot first' );
		self::assertSame( $part( 'Street &lt;complete&gt;' ), $shown( '%1$s' ), 'no slot' );
	}

	public function test_the_store_api_has_a_parts_name_and_removal_and_empty_fields_for_any_other_line(): void {
		self::assertSame(
			array(
				'role'    => Options::ROLE_PART,
				'build'   => 'b-1',
				'parent'  => 'k1',
				'slot'    => 'trucks',
				'name'    => 'Trucks &amp; co: Indy 139',
				'removed' => 'Street <complete> was removed from your cart.',
			),
			self::shown()->extension( self::PART, 'Indy 139' )
		);
		self::assertSame( array( '', '' ), array_values( array_slice( self::shown()->extension( self::PART, null ), 4, 1 ) + array( 1 => self::shown()->extension( array( 'line' => 'nameless' ), 'Deck' )['removed'] ) ) );
		self::assertSame( array( 'kit', 'b-1', '', '', '', '' ), array_values( self::shown()->extension( self::KIT, 'Street' ) ) );
		$none = array(
			'role'    => '',
			'build'   => '',
			'parent'  => '',
			'slot'    => '',
			'name'    => '',
			'removed' => '',
		);
		self::assertSame( $none, self::shown()->extension( self::OTHER, 'Box' ) );
		self::assertSame( $none, self::shown()->extension( null, 'Box' ) );
	}
}
