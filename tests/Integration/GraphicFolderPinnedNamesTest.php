<?php
/**
 * The graphics' folder's names and paths, pinned for a fixed key and token.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicPrints;
use CreativeBranding\SkateboardBuilder\Port\GraphicStems;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The release audit's COH-P P-11 (D-3020): the folder was split by job, and the names and paths it makes may not change
 * by a byte. Every value here is written out, none made by the plugin's own code: the key, the token, the stem (the
 * first 32 hex digits of the token's HMAC-SHA256 under the key), the folder's mark (the HMAC-SHA256 of "folder"), the
 * folder's place and each rule file's digest. Written and green before the split, and unchanged by it.
 */
final class GraphicFolderPinnedNamesTest extends IntegrationTestCase {

	private const KEY = 'abababababababababababababababababababababababababababababababab';

	private const TOKEN = '0123456789abcdef0123456789abcdef';

	private const STEM = '3a1aa6b4b6bcc2a66923784b8d7ca8ef';

	private const MARK = 'f6866264fd3362b25b009fc78a53716e6aedd3028deb74c18dfadd181a1a588c';

	// A graphic with a record, and its stem under the key. The record's stem is remembered for the process the tests share
	// (D-2726), so the token with a record is never the token with none.
	private const HELD = 'aaaaaaaaaaaaaaaabbbbbbbbbbbbbbbb';

	private const HELD_STEM = '36dfbe50f2e29278f85384c1ab0c8c23';

	// A stem a record keeps from a key the site had before.
	private const RECORDED = 'fedcba9876543210fedcba9876543210';

	private const OLD = '11111111111111112222222222222222';

	private const FIXTURE = __DIR__ . '/../Fixtures/graphics/plain.png';

	/**
	 * The folder, as the container builds it.
	 *
	 * @return GraphicFiles&GraphicPrints&GraphicStems
	 */
	private function files(): GraphicFiles {
		$files = $this->service( GraphicFiles::class );
		self::assertInstanceOf( GraphicPrints::class, $files );
		self::assertInstanceOf( GraphicStems::class, $files );
		return $files;
	}

	private static function folder(): string {
		return wp_get_upload_dir()['basedir'] . '/creative-skateboard-builder/graphics';
	}

	/**
	 * A graphic's record, as the store keeps one: a private post named by the token, with the stem its files are under.
	 *
	 * @param string      $token The token.
	 * @param string|null $stem  The stem, or null for a record of 1.9.0's.
	 */
	private static function record( string $token, ?string $stem ): void {
		$id = wp_insert_post(
			array(
				'post_type'   => 'cbuild_graphic',
				'post_status' => 'private',
				'post_name'   => $token,
				'post_title'  => 'pinned',
			)
		);
		self::assertIsInt( $id );
		if ( null !== $stem ) {
			add_post_meta( $id, '_cbuild_graphic_stem', $stem );
		}
	}

	/**
	 * The folder's files, by name, sorted.
	 *
	 * @return list<string>
	 */
	private static function names(): array {
		$names = array_values( array_diff( (array) scandir( self::folder() ), array( '.', '..' ) ) );
		sort( $names );
		return $names;
	}

	public function set_up(): void {
		parent::set_up();
		update_option( 'cbuild_graphic_name_key', self::KEY );
	}

	public function test_a_new_file_is_written_under_its_tokens_stem_in_a_folder_with_its_rules_and_its_mark(): void {
		$files = $this->files();
		self::assertSame( self::folder() . '/' . self::STEM . '.png', $files->path( self::TOKEN . '.png' ) );
		self::assertSame( self::folder() . '/' . self::STEM . '.jpg', $files->path( self::TOKEN . '.jpg' ) );
		self::assertSame( self::folder() . '/' . self::STEM . '.print.7.png', $files->path( self::TOKEN . '.print.7.png' ) );
		self::assertSame( self::folder() . '/' . self::STEM . '.print.12345678901234567890.jpg', $files->path( self::TOKEN . '.print.12345678901234567890.jpg' ) );
		// A name that is no graphic's file keeps its own.
		self::assertSame( self::folder() . '/notes.txt', $files->path( 'notes.txt' ) );
		// Nothing is written by asking: the folder holds its rules and its mark alone.
		self::assertSame( array( '.htaccess', 'index.php', 'name-key.txt', 'web.config' ), self::names() );
		self::assertSame( self::MARK, file_get_contents( self::folder() . '/name-key.txt' ) );
		self::assertSame( 'bd48c24ce4500e60d2524571756787283f0d3fbfa50b116331309c09773f0cd1', hash_file( 'sha256', self::folder() . '/index.php' ), 'index.php' );
		self::assertSame( '826f8e2ea1110005c60f0fc36bcb0ebadcbe88d7ee1acdc6092ee65697e1703b', hash_file( 'sha256', self::folder() . '/.htaccess' ), '.htaccess' );
		self::assertSame( '2c28df0c19f0089a3c8c92985c976602854b64b22283cf81c3ed5108360969a3', hash_file( 'sha256', self::folder() . '/web.config' ), 'web.config' );
		self::assertSame( self::STEM, $files->stemOf( self::TOKEN ) );
		self::assertTrue( $files->keyHolds() );
	}

	public function test_a_file_is_found_sized_and_deleted_under_its_records_stem_then_the_keys_then_its_token(): void {
		$files = $this->files();
		self::assertNotNull( $files->path( 'notes.txt' ), 'the folder made' );
		self::record( self::HELD, self::RECORDED );
		$name = self::HELD . '.png';
		// By its token alone, as a file of 1.9.0's.
		copy( self::FIXTURE, self::folder() . '/' . $name );
		self::assertSame( self::folder() . '/' . $name, $files->found( $name ) );
		// The key's stem comes before the token.
		copy( self::FIXTURE, self::folder() . '/' . self::HELD_STEM . '.png' );
		self::assertSame( self::folder() . '/' . self::HELD_STEM . '.png', $files->found( $name ) );
		// The record's stem comes before both, and a file that is there is written in place.
		copy( self::FIXTURE, self::folder() . '/' . self::RECORDED . '.png' );
		self::assertSame( self::folder() . '/' . self::RECORDED . '.png', $files->found( $name ) );
		self::assertSame( self::folder() . '/' . self::RECORDED . '.png', $files->path( $name ) );
		self::assertSame( filesize( self::FIXTURE ), $files->size( $name ) );
		// A new file of the same graphic goes under the stem its record keeps, not the key's.
		self::assertSame( self::folder() . '/' . self::RECORDED . '.print.3.png', $files->path( self::HELD . '.print.3.png' ) );
		self::assertTrue( $files->delete( $name ) );
		self::assertSame( array( '.htaccess', 'index.php', 'name-key.txt', 'web.config' ), self::names(), 'all three names deleted' );
		self::assertNull( $files->found( $name ) );
		self::assertSame( 0, $files->size( $name ) );
	}

	public function test_print_files_are_listed_by_the_token_under_each_name_in_a_batch_and_outside_one(): void {
		$files = $this->files();
		self::assertNotNull( $files->path( 'notes.txt' ), 'the folder made' );
		self::record( self::HELD, self::RECORDED );
		foreach ( array( self::RECORDED . '.print.1.png', self::HELD_STEM . '.print.2.jpg', self::HELD . '.print.3.png', self::OLD . '.print.4.png', self::HELD_STEM . '.png', self::HELD_STEM . '.print.x.png' ) as $name ) {
			copy( self::FIXTURE, self::folder() . '/' . $name );
		}
		$named = array( self::HELD . '.print.1.png', self::HELD . '.print.2.jpg', self::HELD . '.print.3.png' );
		self::assertSame( $named, $files->prints( self::HELD ) );
		self::assertSame( $named, $files->batch( static fn(): array => $files->prints( self::HELD ) ) );
		self::assertSame( array( self::OLD . '.print.4.png' ), $files->prints( self::OLD ), 'a graphic with no record, by its token' );
		self::assertSame( array(), $files->prints( 'not-a-token' ) );
	}

	public function test_an_ordered_graphics_files_are_renamed_from_its_token_to_the_stem_given(): void {
		$files = $this->files();
		self::assertNotNull( $files->path( 'notes.txt' ), 'the folder made' );
		foreach ( array( self::OLD . '.png', self::OLD . '.print.4.png', self::OLD . '.txt' ) as $name ) {
			copy( self::FIXTURE, self::folder() . '/' . $name );
		}
		$files->keyed( self::OLD, self::RECORDED );
		self::assertSame( array( '.htaccess', self::OLD . '.txt', self::RECORDED . '.png', self::RECORDED . '.print.4.png', 'index.php', 'name-key.txt', 'web.config' ), self::names() );
	}

	public function test_another_key_is_told_by_the_mark_and_names_no_new_stem(): void {
		$files = $this->files();
		self::assertSame( self::STEM, $files->stemOf( self::TOKEN ) );
		update_option( 'cbuild_graphic_name_key', str_repeat( 'cd', 32 ) );
		self::assertFalse( $files->keyHolds() );
		self::assertNull( $files->stemOf( self::TOKEN ) );
		// Asked to, the folder takes the site's key as its own.
		self::assertTrue( $files->adopt() );
		self::assertSame( 'b601b3f00aa1a9b93b4c1f95407cfe35e3e75ccaf87b71ed34641b583f8be76b', file_get_contents( self::folder() . '/name-key.txt' ) );
		self::assertSame( '07d8cac26b1014f8bcd65b5eadcfd539', $files->stemOf( self::TOKEN ) );
	}

	public function test_old_files_are_named_as_they_are_stored(): void {
		$files = $this->files();
		$path  = (string) $files->path( self::TOKEN . '.png' );
		copy( self::FIXTURE, $path );
		copy( self::FIXTURE, self::folder() . '/' . self::OLD . '.print.4.png' );
		touch( $path, 1000 );
		touch( self::folder() . '/' . self::OLD . '.print.4.png', 1000 );
		$older = $files->older( 2000, 10 );
		sort( $older );
		self::assertSame( array( self::OLD . '.print.4.png', self::STEM . '.png' ), $older );
		self::assertSame( array(), $files->older( 1000, 10 ) );
	}
}
