<?php
/**
 * The builder's script reads the graphic's confirmations by the names the server gives them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\CartHooks;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\StepField;
use CreativeBranding\SkateboardBuilder\Service\BuildRequestKeys;
use CreativeBranding\SkateboardBuilder\Support\BoardForKeys;
use CreativeBranding\SkateboardBuilder\Support\DeckAloneKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicSoftKey;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's D-5 (D-3543): `cart.ts`'s `SAID` pattern names the proof, the rights and the soft print's
 * confirmations, which the Store API's add reads under `cbuild` by `GraphicLineKeys` and `GraphicSoftKey`. A name
 * changed on one side would drop the shopper's tick, and the build would be refused as unconfirmed.
 *
 * The 1.11.0 audit's NF-3 (D-3642): the script writes four more names the server holds, the add's picks, assembly and
 * the build it replaces (`BuildRequestKeys::PICKS`, `ASSEMBLY`, `REPLACE` under `CartHooks::REQUEST`), and the step a
 * shelf's or a card's form asks for, which `BuildLink` writes as `$query['step']` under `BuildLink::PARAM` and the
 * public API's snapshot lists among the link's parameters (a constant on BuildLink, a class 1.10.0 shipped, would be a
 * member the previous release lacks, D-1351). Each is read from the script's source and held to its PHP home, so a
 * name changed on one side fails here before a browser run does.
 */
final class ConfirmationNamesTest extends TestCase {

	public function test_the_scripts_confirmations_are_the_servers_names_under_its_field(): void {
		$found = preg_match( '/const SAID = \/\^(\w+)\\\\\[\(([\w|]+)\)\\\\\]\$\/;/', SourceCode::code( 'assets/src/builder/cart.ts' ), $said );
		self::assertSame( 1, $found, 'cart.ts holds its SAID pattern' );
		self::assertSame( CartHooks::REQUEST, $said[1] );
		self::assertSame( array( GraphicLineKeys::PROOF, GraphicLineKeys::RIGHTS, GraphicSoftKey::SOFT ), explode( '|', $said[2] ) );
	}

	public function test_the_adds_picks_assembly_and_replace_are_the_servers_names(): void {
		$cart = SourceCode::code( 'assets/src/builder/cart.ts' );
		self::assertSame( 1, preg_match( '/const PICK = \/\^(\w+)\\\\\[(\w+)\\\\\]\\\\\[/', $cart, $pick ), 'cart.ts holds its PICK pattern' );
		self::assertSame( array( CartHooks::REQUEST, BuildRequestKeys::PICKS ), array( $pick[1], $pick[2] ) );
		foreach ( array( BuildRequestKeys::ASSEMBLY, BuildRequestKeys::REPLACE ) as $key ) {
			self::assertStringContainsString( "'" . CartHooks::REQUEST . '[' . $key . "]' === name", $cart );
		}
		// From 1.13.0 who the board is for, which the server reads by BoardForKeys (#380, D-3891).
		self::assertStringContainsString( "'" . CartHooks::REQUEST . '[' . BoardForKeys::REQUEST . "]' === name", $cart );
		self::assertSame( 3, preg_match_all( "/'cbuild\\[(\\w+)\\]' === name/", $cart ), 'no other name under cbuild is compared' );
	}

	public function test_the_servers_readers_and_writers_of_the_add_name_its_fields_by_the_constants(): void {
		// The 1.11.0 audit 2's N2-3 (D-3662): every PHP file of src/ that reads or writes the add's request, by the
		// field it is sent under or by its keys, names the picks, assembly and replace through BuildRequestKeys, never as
		// a literal, as BuildCheck once read `$request['picks']` (the release audit's D-5).
		$readers = array_values( array_unique( array( ...SourceCode::holding( 'CartHooks::REQUEST' ), ...SourceCode::holding( 'BuildRequestKeys::' ) ) ) );
		sort( $readers );
		self::assertSame( array( 'Cart/BoardForHooks.php', 'Cart/DeckAloneHooks.php', 'Cart/GraphicCartAnswer.php', 'Cart/GraphicCartHooks.php', 'Cart/PostedBuild.php', 'Front/BuilderView/ReviewView.php', 'Service/BuildCheck.php' ), $readers, 'the add\'s readers and writers, found by what they name' );
		$keys  = implode( '|', array( BuildRequestKeys::PICKS, BuildRequestKeys::ASSEMBLY, BuildRequestKeys::REPLACE ) );
		$field = '/([\'"])[^\'"\n]*\[(?:' . $keys . ')\][^\'"\n]*\1/';
		$key   = '/([\'"])(?:' . $keys . ')\1/';
		foreach ( $readers as $file ) {
			$code = SourceCode::code( 'src/' . $file );
			self::assertSame( 0, preg_match( $field, $code ), $file . ' writes a field of the add as a literal' );
			// The review's view also shapes the state route's answer, whose `assembly` is another document's key.
			if ( 'Front/BuilderView/ReviewView.php' !== $file ) {
				self::assertSame( 0, preg_match( $key, $code ), $file . ' reads a key of the add as a literal' );
			}
		}
	}

	public function test_the_deck_alones_kit_is_written_and_read_by_one_name(): void {
		// The 1.13.0 release audit's SRV-14 (D-3872): the form that writes the deck bought alone's kit and the answer that
		// reads it each named the key, one as a literal, the other as a constant of its own.
		self::assertStringContainsString( 'LinkKeys::field( DeckAloneKeys::REQUEST )', SourceCode::code( 'src/Front/BuilderView/AloneChoice.php' ), 'the form writes it' );
		self::assertStringContainsString( '[ DeckAloneKeys::REQUEST ]', SourceCode::code( 'src/Cart/DeckAloneAnswer.php' ), 'the answer reads it' );
		self::assertSame( array(), SourceCode::holding( "field( 'alone' )" ), 'no PHP file writes the field but through DeckAloneKeys' );
		self::assertSame( 'alone', DeckAloneKeys::REQUEST );
	}

	public function test_the_step_the_shelf_and_the_cards_ask_for_is_the_links_name(): void {
		self::assertSame( 1, preg_match( "/\\\$query\\['(\\w+)'\\] = \\\$this->step;/", SourceCode::code( 'src/Front/BuildLink.php' ), $written ), 'BuildLink writes the step' );
		$snapshot = (array) json_decode( (string) file_get_contents( SourceCode::path( 'tests/Fixtures/api-surface.json' ) ), true );
		self::assertContains( BuildLink::PARAM . '[' . $written[1] . ']', (array) ( $snapshot['link_params'] ?? array() ), 'the public API holds the name' );
		// The 1.11.0 audit 2's N2-2 (D-3661): the field's name has one PHP home, StepField, which the step's view sends
		// the script as `stepName`; BuildLink writes the same key, as a literal tools/api-surface.php reads.
		self::assertSame( StepField::KEY, $written[1], 'BuildLink writes the key StepField names' );
		self::assertSame( BuildLink::PARAM . '[' . StepField::KEY . ']', StepField::name() );
		self::assertStringContainsString( "'stepName' => StepField::name(),", SourceCode::code( 'src/Front/BuilderView/StepView.php' ) );
		self::assertSame( array(), SourceCode::holding( "'[step]'" ), 'no PHP file writes the field but through StepField' );
		// The 1.13.0 whole read's F3-15: the step's fields are written once, in nav.ts's stepFields(), which the shelf's
		// and the card's forms both send.
		self::assertSame( 1, substr_count( SourceCode::code( 'assets/src/builder/nav.ts' ), '[ state.view.step.stepName, state.view.step.slot ]' ), 'nav.ts sends the step by the name the server gives' );
		foreach ( array( 'assets/src/builder/nav.ts', 'assets/src/builder/card-actions.ts' ) as $module ) {
			self::assertSame( 1, preg_match_all( '/\bstepFields\( state, \w+(?:\.form)? \)/', SourceCode::code( $module ) ), $module . ' sends its form\'s fields with the step through stepFields()' );
		}
		self::assertSame( array( 'assets/src/builder/nav.ts' ), self::writing( 'state.view.step.stepName' ), 'only nav.ts names the step\'s field' );
		self::assertSame( array(), self::writing( "'" . BuildLink::PARAM . '[' . StepField::KEY . "]'" ), 'no module of the plugin writes the name itself' );
	}

	public function test_the_state_routes_client_asks_by_the_links_parameter(): void {
		// The 1.13.0 whole read's F3-8: route-client.ts decides by its PARAM which fields reach the route and writes the
		// clean page's `cbuild=`, so its name is the link's.
		self::assertSame( 1, preg_match( "/^const PARAM = '(\\w+)';$/m", SourceCode::code( 'assets/src/builder/route-client.ts' ), $param ), 'route-client.ts holds its PARAM' );
		self::assertSame( BuildLink::PARAM, $param[1] );
	}

	/**
	 * The plugin's TypeScript modules holding a literal.
	 *
	 * @param string $literal The literal.
	 * @return list<string>
	 */
	private static function writing( string $literal ): array {
		return array_values( array_filter( SourceCode::files( 'assets/src', array( 'ts' ) ), static fn( string $file ): bool => str_contains( SourceCode::code( $file ), $literal ) ) );
	}
}
