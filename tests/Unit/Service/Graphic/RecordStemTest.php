<?php
/**
 * RecordStem.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicStem;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Service\RecordStem;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use PHPUnit\Framework\TestCase;

/**
 * The lane audit of A4's fixes, minor 6 (D-2719): a new graphic's record keeps the stem its file was stored under, where
 * another request changed the key in between, and nothing is asked of the record otherwise.
 */
final class RecordStemTest extends TestCase {

	private const TOKEN = 'c0ffee00c0ffee00c0ffee00c0ffee00';

	public function test_a_file_stored_under_a_key_since_overwritten_gives_its_record_its_own_stem(): void {
		$graphics = new InMemoryGraphics();
		$lost     = GraphicStem::of( self::TOKEN, str_repeat( 'b2', 32 ) );
		RecordStem::of( $graphics, $graphics, self::TOKEN, '/uploads/graphics/' . $lost . '.png' );
		self::assertSame( array( self::TOKEN => $lost ), $graphics->kept );
	}

	public function test_nothing_is_asked_where_the_file_is_under_the_sites_key_or_its_token(): void {
		$graphics = new InMemoryGraphics();
		RecordStem::of( $graphics, $graphics, self::TOKEN, '/uploads/graphics/' . $graphics->stem( self::TOKEN ) . '.png' );
		RecordStem::of( $graphics, $graphics, self::TOKEN, '/uploads/graphics/' . self::TOKEN . '.png' );
		RecordStem::of( $graphics, $graphics, self::TOKEN, '/uploads/graphics/index.php' );
		self::assertSame( array(), $graphics->kept );
	}

	public function test_a_file_under_a_stem_is_kept_where_the_folder_cant_say_and_nothing_is_asked_of_1_9_0s_records(): void {
		$graphics = new InMemoryGraphics();
		$lost     = GraphicStem::of( self::TOKEN, str_repeat( 'b2', 32 ) );
		RecordStem::of( $this->createStub( GraphicStore::class ), $graphics, self::TOKEN, '/g/' . $lost . '.png' );
		self::assertSame( array(), $graphics->kept );
		$ours = GraphicStem::of( self::TOKEN, str_repeat( 'b3', 32 ) );
		RecordStem::of( $graphics, $this->createStub( GraphicFiles::class ), self::TOKEN, '/g/' . $ours . '.png' );
		self::assertSame( array( self::TOKEN => $ours ), $graphics->kept );
	}

	public function test_a_new_token_is_said_to_be_new_to_the_folder_that_can_hear_it(): void {
		$graphics = new InMemoryGraphics();
		RecordStem::fresh( $graphics, self::TOKEN );
		RecordStem::fresh( $this->createStub( GraphicFiles::class ), self::TOKEN );
		self::assertSame( array( self::TOKEN ), $graphics->fresh );
	}
}
