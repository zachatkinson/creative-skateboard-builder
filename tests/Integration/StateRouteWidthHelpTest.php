<?php
/**
 * The state route's answer to "Not sure? Help me pick a width" (#381).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Rest\StateRoute;
use CreativeBranding\SkateboardBuilder\Tests\Support\StateRouteCase;

/**
 * Spec (configurator): The deck's width first, "Not sure? Help me pick a width" (#381, D-3885 to D-3889). The kit's
 * decks come in 8″ and 8.5″, one of each in stock. A press of the help is `cbuild[_fit]`, answered by the server with
 * the width, its reason and the nearest widths in stock, and never written into the view's address.
 *
 * Through the route, {@see StateRoute}.
 */
final class StateRouteWidthHelpTest extends StateRouteCase {

	/**
	 * What the route answers a press with: the help and the step's status.
	 *
	 * @param string                    $fit      What was pressed.
	 * @param array<string, mixed>|null $settings The kit's settings document, or null for the fixture's.
	 * @return array{help: array<string, mixed>, status: string, url: string, open: bool}
	 */
	private function pressed( string $fit, ?array $settings = null ): array {
		if ( null !== $settings ) {
			$this->whole( null, null, $settings );
		}
		$answer = $this->answer( array( 'cbuild' => array( 'step' => 'deck', '_fit' => $fit ) ) );
		$guide  = $answer['view']['step']['shelf']['width']['guide'];
		return array(
			'help'   => $guide['help'],
			'status' => (string) $answer['view']['status'],
			'url'    => (string) $answer['view']['url'],
			'open'   => (bool) $guide['open'],
		);
	}

	public function test_a_shoe_size_is_answered_with_the_width_in_stock_and_why(): void {
		// 8.5 to 9 rides 8″ to 8.25″, and 8″ is in stock.
		$shown = $this->pressed( 'shoe-2' );
		self::assertTrue( $shown['open'], 'the guide stays open on its answer' );
		self::assertSame( 'Try 8″: riders with shoe size 8.5 to 9 usually ride 8″ to 8.25″.', $shown['help']['said']['text'] );
		self::assertSame( $shown['help']['said']['text'], $shown['status'], 'the status region says it' );
		self::assertSame( array( '8in' ), array_column( $shown['help']['said']['widths'], 'value' ), 'the width as the question\'s own button' );
		self::assertSame( 'true', $shown['help']['charts'][0]['options'][2]['pressed'] );
		self::assertStringNotContainsString( '_fit', rawurldecode( $shown['url'] ), 'the answer is not the build\'s address' );
	}

	public function test_a_height_with_no_deck_in_stock_names_the_nearest_widths_that_have(): void {
		// 5′3″ and under rides 7″ to 7.75″, which the kit has none of.
		$shown = $this->pressed( 'height-0' );
		self::assertSame( "Riders of 5′3″ (160\u{a0}cm) and under usually ride 7″ to 7.75″, and none is in stock right now.", $shown['help']['said']['text'] );
		self::assertSame( 'The nearest widths in stock:', $shown['help']['said']['nearest'] );
		self::assertSame( array( '8in' ), array_column( $shown['help']['said']['widths'], 'value' ), 'only wider: nothing narrower is in stock' );
		self::assertStringContainsString( 'The nearest widths in stock:', $shown['status'] );
	}

	public function test_i_dont_know_their_size_names_the_kits_most_common_width(): void {
		$default = $this->pressed( 'common' );
		self::assertSame( 'The shop\'s most common width for adults is 8.25″, and none is in stock right now.', $default['help']['said']['text'] );
		self::assertSame( array( '8in', '8.5in' ), array_column( $default['help']['said']['widths'], 'value' ), 'one each side, the narrower first' );

		$own = $this->pressed(
			'common',
			array(
				'schema_version' => 1,
				'common_width'   => '8.5',
			)
		);
		self::assertSame( 'Try 8.5″: the shop\'s most common width for adults.', $own['help']['said']['text'] );
		self::assertSame( 'true', $own['help']['common']['pressed'] );
	}

	public function test_a_press_the_route_does_not_know_is_dropped(): void {
		$shown = $this->pressed( 'height-9' );
		self::assertFalse( $shown['help']['said']['shown'] );
		self::assertSame( 'Pick what you know, and the builder suggests a width.', $shown['help']['intro'] );
		self::assertSame( 4, count( $shown['help']['charts'][1]['options'] ), 'the four rows of the height chart' );
	}

	// D-4000: closed, the answer carries none of the guide's table or help, and the address of the guide open, which the
	// store follows in place; open by that address, it carries both, with nothing pressed.
	public function test_the_closed_guide_carries_neither_its_rows_nor_its_help_and_the_open_one_both(): void {
		$closed = $this->answer( array( 'cbuild' => array( 'step' => 'deck' ) ) )['view']['step']['shelf']['width']['guide'];
		self::assertFalse( $closed['open'] );
		self::assertSame( array(), $closed['rows'] );
		self::assertSame( array(), $closed['help']['charts'] );
		self::assertSame( '', $closed['caption'] );
		self::assertSame( 'I don\'t know', $closed['summary'], 'the link\'s words (#420)' );
		self::assertSame( '', $closed['heading'], 'no chart, no heading' );
		self::assertTrue( $closed['ask']['shown'] );
		self::assertStringContainsString( 'cbuild[_fit]=open', rawurldecode( $closed['ask']['url'] ) );

		$open = $this->pressed( 'open' );
		self::assertTrue( $open['open'] );
		self::assertSame( 2, count( $open['help']['charts'] ) );
		self::assertFalse( $open['help']['said']['shown'], 'nothing asked yet' );
		self::assertSame( array( 'false' ), array_values( array_unique( array_column( $open['help']['charts'][0]['options'], 'pressed' ) ) ) );
		self::assertStringNotContainsString( '_fit', rawurldecode( $open['url'] ), 'the open guide is not the build\'s address' );
		$guide = $this->answer( array( 'cbuild' => array( 'step' => 'deck', '_fit' => 'open' ) ) )['view']['step']['shelf']['width']['guide'];
		self::assertNotSame( array(), $guide['rows'] );
		// From 1.14.0 "I don't know" stays beside the widths while its chart is open, for focus to come back to, and the
		// chart, a dialog, has its heading and a Close back to the step with it closed (#420, D-4124).
		self::assertTrue( $guide['ask']['shown'] );
		self::assertSame( 'Help me pick a width', $guide['heading'] );
		self::assertSame( 'Close', $guide['close']['text'] );
		self::assertStringNotContainsString( '_fit', rawurldecode( $guide['close']['url'] ) );
	}
}
