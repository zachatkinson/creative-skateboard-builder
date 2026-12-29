<?php
/**
 * What the state route and the build abilities take: each argument described and held to its bounds.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Rest;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Domain\Look\Shelf;
use CreativeBranding\SkateboardBuilder\Rest\BuildArguments;
use CreativeBranding\SkateboardBuilder\Domain\Look\ChipLimits;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * WordPress checks a request against these schemas before the route sees it (`rest_validate_value_from_schema()`), and
 * lists them, with their descriptions, in the REST index. The integration suite sends the requests; this holds the
 * schema itself, which the unit run mutates.
 */
final class BuildArgumentsTest extends TestCase {

	/**
	 * The picks' schema: a slot's key to a part's ID, as many as a kit has slots, and nothing else.
	 */
	private const array PICKS = array(
		'type'                 => 'object',
		'maxProperties'        => Slots::MAX,
		'patternProperties'    => array(
			BuildArguments::KEY => array(
				'type'    => 'integer',
				'minimum' => 1,
			),
		),
		'additionalProperties' => false,
	);

	/**
	 * An argument's schema without its description.
	 *
	 * @param string $name The argument.
	 * @return array<string, mixed>
	 */
	private static function rule( string $name ): array {
		$schema = BuildArguments::all()[ $name ] ?? array();
		unset( $schema['description'] );
		return $schema;
	}

	public function test_every_argument_says_what_it_is_in_the_rest_index(): void {
		$all = BuildArguments::all();
		self::assertSame( array( 'id', 'picks', 'previous', 'step', 'assembly', 'locale', 'cbuild', 'page', 'width', 'chips', 'q', 'sort', 'from' ), array_keys( $all ) );
		foreach ( $all as $name => $schema ) {
			self::assertIsString( $schema['description'] ?? null, $name );
			self::assertNotSame( '', $schema['description'], $name );
		}
	}

	public function test_the_kit_is_required_and_a_kit_or_a_page_is_an_id_of_one_or_more(): void {
		self::assertSame(
			array(
				'type'     => 'integer',
				'minimum'  => 1,
				'required' => true,
			),
			self::rule( 'id' )
		);
		self::assertSame(
			array(
				'type'    => 'integer',
				'minimum' => 1,
			),
			self::rule( 'page' ),
			'a page is not required'
		);
	}

	public function test_picks_are_slot_keys_to_part_ids_as_many_as_a_kit_has_slots_for_the_route_and_the_abilities(): void {
		self::assertSame( self::PICKS, BuildArguments::picks(), 'the build abilities take the same' );
		self::assertSame( self::PICKS, self::rule( 'picks' ) );
		self::assertSame( self::PICKS, self::rule( 'previous' ) );
	}

	public function test_a_link_holds_no_more_than_64_entries_and_the_shelf_starts_within_it(): void {
		self::assertSame(
			array(
				'type'          => 'object',
				'maxProperties' => 64,
			),
			self::rule( 'cbuild' )
		);
		self::assertSame(
			array(
				'type'    => 'integer',
				'minimum' => 0,
				'maximum' => Shelf::MOST,
			),
			self::rule( 'from' ),
			'the first page starts at 0'
		);
	}

	// TEST-1 (D-2018): the words a sender over the rate limit is told, counted.
	public function test_a_sender_over_the_limit_is_told_how_many_seconds_to_wait(): void {
		self::assertSame( 'Too many requests. Try again in 1 second.', BuildArguments::tooMany( 1 ) );
		self::assertSame( 'Too many requests. Try again in 1,200 seconds.', BuildArguments::tooMany( 1200 ) );
	}

	// The 1.14.0 whole read's DOM-27: the route's most chip groups is ChipLimits::GROUPS, written once for the link and
	// the route (D-1636), not the shelf's own Chips::MOST beside it.
	public function test_the_route_takes_its_chip_limits_from_one_place(): void {
		self::assertSame( array( 'Domain/Look/ChipLimits.php' ), SourceCode::holding( 'Chips::MOST' ) );
		self::assertSame( ChipLimits::GROUPS, BuildArguments::all()['chips']['maxProperties'] ?? null );
	}
}
