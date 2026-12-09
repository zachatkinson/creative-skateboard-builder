<?php
/**
 * UploadLink.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\UploadLink;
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
		self::assertTrue( $step['options'][1]['hasSwaps'] ?? null, 'in the picked card\'s line of links' );
		self::assertArrayNotHasKey( 'hasSwaps', $step['options'][2] );
		self::assertSame( 'Deck', $step['title'], 'the rest of the step kept' );
		self::assertSame( 'Upload your graphic', UploadWords::link() );
		self::assertSame( 'The build so far: Deck: Blank. This deck takes your own graphic: upload it under the list of decks.', UploadLink::said( 'The build so far: Deck: Blank.', array( 'shown' => true, 'closed' => false ) ) );
	}

	public function test_nothing_is_offered_where_the_editor_is_not_shown_or_takes_no_upload(): void {
		foreach ( array( array( 'shown' => false, 'closed' => false ), array( 'shown' => true, 'closed' => true ), array() ) as $editor ) {
			self::assertSame( array( '', '', '' ), array_column( (array) UploadLink::onto( self::step(), $editor )['options'], 'upload' ) );
			self::assertSame( 'The build so far: Deck: Blank.', UploadLink::said( 'The build so far: Deck: Blank.', $editor ) );
		}
		self::assertSame( array( 'title' => 'Trucks' ), UploadLink::onto( array( 'title' => 'Trucks' ), array( 'shown' => true, 'closed' => false ) ), 'a step with no cards' );
	}
}
