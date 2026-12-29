<?php
/**
 * One proof, drawn by the shopper's review and staff's order screen.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use PHPUnit\Framework\TestCase;

/**
 * Walkthrough D-8 and the audit's COH-T-10 (D-2827): staff's proof was a second template and stylesheet copying the
 * shopper's, and had drifted: white drawn white where the shopper's showed wood, no truck holes, and guides of one
 * line with no halo (ALL-G-4, D-2413). Both screens draw the one partial, and its guides are styled in one sheet,
 * which the builder's stylesheet takes in and the order's box prints inline. The partial is ltr, as the editor's deck
 * is, so a right-to-left page draws the graphic where the shopper placed it (UX-3).
 */
final class ProofDeckTest extends TestCase {

	private const PARTIAL = 'templates/graphic/proof-deck.php';

	/**
	 * A file of the plugin's, as it is.
	 *
	 * @param string $file The file, from the plugin's root.
	 */
	private static function read( string $file ): string {
		return (string) file_get_contents( dirname( __DIR__, 3 ) . '/' . $file );
	}

	public function test_both_screens_draw_the_one_proof_partial_and_neither_draws_a_deck_of_its_own(): void {
		foreach ( array( 'templates/builder/proof.php', 'templates/admin/order-graphic.php' ) as $screen ) {
			$own = self::read( $screen );
			self::assertSame( 1, substr_count( $own, "require __DIR__ . '/../graphic/proof-deck.php';" ), $screen . ' draws the partial' );
			self::assertStringNotContainsString( '__guide', $own, $screen . ' draws no guide of its own' );
			self::assertStringNotContainsString( '__bleed', $own, $screen . ' draws no bleed of its own' );
		}
		$partial = self::read( self::PARTIAL );
		self::assertStringContainsString( 'dir="ltr"', $partial );
		self::assertStringContainsString( 'cbuild-graphic__guide--hole', self::read( 'templates/graphic/guides.php' ), 'with the truck holes' );
		self::assertStringContainsString( 'cbuild-proof--wood', $partial, 'and the wood where white is left unprinted' );
	}

	public function test_the_proofs_guides_are_styled_in_one_sheet_both_screens_take(): void {
		$sheet = self::read( 'assets/src/inline/graphic-deck.css' );
		self::assertStringContainsString( 'outline: 2px solid var(--cbuild-guide-halo', $sheet, 'each guide with its halo (D-2413)' );
		self::assertStringContainsString( '@use "../../inline/graphic-deck";', self::read( 'assets/src/builder/style/_graphic.scss' ) );
		self::assertStringNotContainsString( 'cbuild-graphic__guide', self::read( 'assets/src/builder/style/_graphic.scss' ), 'no second copy in the builder' );
		self::assertStringNotContainsString( 'guide', self::read( 'assets/src/inline/order-graphic.css' ), 'none in the order\'s box' );
		self::assertStringContainsString( "Inline::text( self::DECK )", self::read( 'src/Order/GraphicReviewBox.php' ) );
	}

	/**
	 * The 1.14.0 whole read's FRT-503 (M23's F7-4, marked done but never landed): the editor drew its guides as divs
	 * and the proof as spans, the same four written in three places. One partial draws them, as spans, for both.
	 */
	public function test_the_editor_and_the_proof_draw_their_guides_from_one_partial_as_spans(): void {
		$guides = self::read( 'templates/graphic/guides.php' );
		foreach ( array( 'bleed', 'cut', 'safe', 'hole' ) as $guide ) {
			self::assertMatchesRegularExpression( '/cbuild-graphic__guide--' . $guide . '[\'"]/', $guides, $guide );
		}
		self::assertSame( 4, preg_match_all( '/<span class="cbuild-graphic__guide /', $guides ), 'each guide a span: the three lines, bound or printed, and the holes, bound or printed' );
		self::assertStringNotContainsString( '<div', $guides, 'no guide a div, whose outline wp-admin takes' );
		foreach ( array( 'templates/builder/graphic.php' => "'/../graphic/guides.php'", self::PARTIAL => "'/guides.php'" ) as $template => $path ) {
			$own = self::read( $template );
			self::assertStringNotContainsString( 'cbuild-graphic__guide', $own, $template . ' draws no guide of its own' );
			self::assertGreaterThanOrEqual( 1, substr_count( $own, 'require __DIR__ . ' . $path . ';' ), $template . ' draws the guides\' partial' );
		}
	}
}
