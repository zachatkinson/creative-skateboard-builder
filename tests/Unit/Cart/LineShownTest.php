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

	private static function shown(): LineShown {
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
			}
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
					'display' => '<span class="cbuild-part">Street &lt;complete&gt; <span class="cbuild-part__slot">(Trucks &amp; co)</span></span>',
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
