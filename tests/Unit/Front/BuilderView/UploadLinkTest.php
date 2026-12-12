<?php
/**
 * UploadLink.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\UploadLink;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Words\UploadWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #295: once a deck that takes the shopper's graphic is picked, its card links to the upload, which stands under the
 * list, and the status says where it is; nowhere else, and not where no upload is offered.
 */
#[CoversClass( UploadLink::class )]
#[CoversClass( UploadWords::class )]
final class UploadLinkTest extends TestCase {

	/**
	 * A step of three decks: the second picked and taking a graphic, the third taking one, not picked.
	 *
	 * @return array<string, mixed>
	 */
	private static function step(): array {
		return array(
			'title'   => 'Deck',
			'options' => array(
				array( 'id' => 1, 'checked' => false, 'graphic' => '' ),
				array( 'id' => 2, 'checked' => true, 'graphic' => 'Takes your own graphic' ),
				array( 'id' => 3, 'checked' => false, 'graphic' => 'Takes your own graphic' ),
			),
		);
	}

	public function test_the_picked_deck_that_takes_a_graphic_links_to_the_upload(): void {
		$step = UploadLink::onto( self::step(), array( 'shown' => true, 'closed' => false ) );
		self::assertSame( array( '', 'Upload your graphic', '' ), array_column( (array) $step['options'], 'upload' ) );
		self::assertSame( array( false, true, false ), array_column( (array) $step['options'], 'hasUpload' ), 'on a line of its own, the picked card\'s alone' );
		self::assertSame( array(), array_column( (array) $step['options'], 'hasSwaps' ), 'no swap\'s line: the room a pick keeps counts swaps alone (D-2812)' );
		self::assertSame( 'Deck', $step['title'], 'the rest of the step kept' );
		self::assertSame( 'Upload your graphic', UploadWords::link() );
		self::assertSame( 'The build so far: Deck: Blank. This deck takes your own graphic: upload it under the list of decks.', UploadLink::said( 'The build so far: Deck: Blank.', array( 'shown' => true, 'closed' => false ), self::picked() ) );
	}

	public function test_nothing_is_offered_where_the_editor_is_not_shown_or_takes_no_upload(): void {
		foreach ( array( array( 'shown' => false, 'closed' => false ), array( 'shown' => true, 'closed' => true ), array() ) as $editor ) {
			self::assertSame( array( '', '', '' ), array_column( (array) UploadLink::onto( self::step(), $editor )['options'], 'upload' ) );
			self::assertSame( 'The build so far: Deck: Blank.', UploadLink::said( 'The build so far: Deck: Blank.', $editor, self::picked() ) );
		}
		self::assertSame( array( 'title' => 'Trucks', 'slot' => 'trucks' ), UploadLink::onto( array( 'title' => 'Trucks', 'slot' => 'trucks' ), array( 'shown' => true, 'closed' => false ) ), 'a step with no cards, left whole' );
	}

	// The lane audit's minor 6 (D-2743): once the shopper's graphic is on the deck, neither the link nor the status
	// points at the upload; and the status says it on the answer to the deck's pick alone, not on every render after.
	public function test_the_upload_is_pointed_at_only_before_a_graphic_is_on_the_deck(): void {
		$placed = array(
			'shown'  => true,
			'closed' => false,
			'art'    => array( 'shown' => true ),
		);
		self::assertSame( array( '', '', '' ), array_column( (array) UploadLink::onto( self::step(), $placed )['options'], 'upload' ) );
		self::assertSame( array( false, false, false ), array_column( (array) UploadLink::onto( self::step(), $placed )['options'], 'hasUpload' ) );
		self::assertSame( 'Built.', UploadLink::said( 'Built.', $placed, self::picked() ) );
		$open = array(
			'shown'  => true,
			'closed' => false,
			'art'    => array( 'shown' => false ),
		);
		self::assertSame( 'Upload your graphic', UploadLink::onto( self::step(), $open )['options'][1]['upload'] ?? null );
		self::assertStringEndsWith( 'under the list of decks.', UploadLink::said( 'Built.', $open, self::picked() ) );
	}

	public function test_the_status_says_where_the_upload_is_only_on_the_decks_pick(): void {
		$open = array( 'shown' => true, 'closed' => false );
		self::assertSame( 'Built.', UploadLink::said( 'Built.', $open, new BuildLink( array( 'deck' => 2, 'trucks' => 5 ), array( 'deck' => 2 ) ) ), 'another part picked' );
		self::assertSame( 'Built.', UploadLink::said( 'Built.', $open, new BuildLink( array( 'deck' => 2 ), array( 'deck' => 2 ) ) ), 'the step sent again, the deck kept' );
		self::assertStringEndsWith( 'under the list of decks.', UploadLink::said( 'Built.', $open, new BuildLink( array( 'deck' => 2 ) ) ), 'the first deck picked, from a build with no picks, which sends none before it' );
	}

	/**
	 * A link whose deck was just picked: deck 2 after deck 1.
	 */
	private static function picked(): BuildLink {
		return new BuildLink( array( 'deck' => 2 ), array( 'deck' => 1 ) );
	}

	// What the view leaves out is read as its default: a card without `checked` is not picked, an editor without
	// `closed` takes an upload, and a status with nothing before it starts with the line.
	public function test_what_the_view_leaves_out_is_read_as_its_default(): void {
		$step = array(
			'options' => array(
				array( 'id' => 2, 'graphic' => 'Takes your own graphic' ),
				array( 'id' => 3, 'checked' => true, 'graphic' => 'Takes your own graphic' ),
			),
		);
		self::assertSame( array( '', 'Upload your graphic' ), array_column( (array) UploadLink::onto( $step, array( 'shown' => true ) )['options'], 'upload' ) );
		self::assertSame( UploadWords::below(), UploadLink::said( '', array( 'shown' => true ), self::picked() ) );
	}
}
