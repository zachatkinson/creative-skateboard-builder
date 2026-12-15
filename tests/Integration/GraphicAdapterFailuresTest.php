<?php
/**
 * The graphics' adapters where the library, the file or the database fails them (the release audit's TEST-7).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\GdPrintSheet;
use CreativeBranding\SkateboardBuilder\Adapter\GraphicImagickEditor;
use CreativeBranding\SkateboardBuilder\Adapter\PostGraphics;
use CreativeBranding\SkateboardBuilder\Adapter\WpGraphicImages;
use CreativeBranding\SkateboardBuilder\Adapter\WpPrintImages;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;
use CreativeBranding\SkateboardBuilder\Port\GraphicNotKept;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\SrgbFile;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\ImageMagick;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use DateTimeImmutable;

/**
 * The merged coverage of 12 December 2026 had these lines of `GdPrintSheet`, `GraphicImagickEditor`, `PostGraphics`,
 * `WpGraphicImages` and `WpPrintImages` at 0: what each answers where the original can't be read, the profile is not
 * there, the editor's work throws or can't resize, and WordPress does not record the post. The graphics' list keeps no
 * editor but WordPress's own (D-2100), so each failure is brought about through a filter WordPress's editor asks.
 * Left unreached: GD answering false as it allocates a colour, turns an image or writes it (`GdPrintSheet::sheet()` and
 * `saved()`), and a post gone between WordPress making it and reading it (`PostGraphics::graphic()`), which nothing
 * a test can give them brings about.
 */
final class GraphicAdapterFailuresTest extends IntegrationTestCase {

	private const FIXTURES = __DIR__ . '/../Fixtures/graphics/';

	/**
	 * The files this test made, deleted after it.
	 *
	 * @var list<string>
	 */
	private array $made = array();

	public function tear_down(): void {
		foreach ( $this->made as $file ) {
			wp_delete_file( $file );
		}
		parent::tear_down();
	}

	public function test_a_print_file_is_not_made_from_an_original_gd_cannot_read_or_without_the_profile(): void {
		$layout = PrintLayout::of( new GraphicLine( str_repeat( 'a', 32 ), 1, 2, new Placement( 0, 0, 215900, 0 ), 300, 215900, 825500 ), new ArtSize( 40, 30 ), 72, 125 );
		self::assertNotNull( $layout );
		$profile = (string) ( new SrgbFile() )->bytes();
		self::assertNotSame( '', $profile );
		$to = $this->path( 'print.png' );
		self::assertFalse( GdPrintSheet::write( get_temp_dir() . 'cbuild-no-such-file.png', $layout, $to, 'png', $profile ), 'no file' );
		self::assertFileDoesNotExist( $to );
		self::assertTrue( GdPrintSheet::write( self::FIXTURES . 'plain.png', $layout, $to, 'png', $profile ), 'and made from one it reads' );
		self::assertFileExists( $to );
		wp_delete_file( $to );

		self::assertFalse( ( new WpPrintImages( new SrgbFile( get_temp_dir() . 'cbuild-no-such-profile.icc' ) ) )->make( self::FIXTURES . 'plain.png', $layout, $to, 'png' ), 'no profile to embed' );
		self::assertFileDoesNotExist( $to );
		self::assertFalse( ( new WpPrintImages() )->make( get_temp_dir() . 'cbuild-no-such-file.png', $layout, $to, 'png' ), 'no original' );
		self::assertFileDoesNotExist( $to );
	}

	public function test_imagemagicks_editor_forgets_nothing_before_it_loads_or_where_the_profile_is_not_one(): void {
		ImageMagick::required();
		self::assertTrue( GraphicImagickEditor::test(), 'WordPress takes the site\'s ImageMagick as an editor' );
		$editor = new GraphicImagickEditor( self::FIXTURES . 'p3.png' );
		self::assertFalse( $editor->forget(), 'nothing loaded' );
		self::assertTrue( $editor->load() );
		$junk = $this->path( 'junk.icc' );
		file_put_contents( $junk, 'not a profile' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- the test's own file.
		self::assertFalse( $editor->forget( new SrgbFile( $junk ) ), 'ImageMagick refuses the bytes, and the editor answers, not throws' );
		self::assertTrue( $editor->forget(), 'and with the shipped profile it is turned' );
	}

	public function test_work_that_throws_inside_the_editor_is_logged_by_its_class_and_leaves_no_file(): void {
		// WordPress's editor asks this filter as it turns the image upright, before anything is saved.
		$throws = static function (): never {
			throw new \RuntimeException( 'could not read /srv/shop/private/upload.png' );
		};
		add_filter( 'wp_image_maybe_exif_rotate', $throws );
		$logger = new FakeLogger();
		$to     = $this->path( 'saved.png' );
		$view   = $this->path( 'view.webp' );
		try {
			self::assertNull( ( new WpGraphicImages( $logger ) )->encode( self::FIXTURES . 'plain.png', $to, GraphicType::Png, array( 'image/webp' => $view ) ) );
		} finally {
			remove_filter( 'wp_image_maybe_exif_rotate', $throws );
		}
		self::assertFileDoesNotExist( $to );
		self::assertFileDoesNotExist( $view );
		self::assertSame( array( 'graphic_editor_threw_runtimeexception' => true ), $logger->keys, 'by the class thrown' );
		self::assertStringNotContainsString( '/srv/shop', (string) wp_json_encode( $logger->lines ), 'never what it said, which names a path' );
	}

	public function test_a_graphic_is_kept_without_its_display_copy_where_the_editor_cannot_resize_or_save_one(): void {
		// Longer than the display copy's longest side.
		$long  = $this->path( 'long.png' );
		$image = imagecreatetruecolor( 20, 1700 );
		self::assertNotFalse( $image );
		self::assertTrue( imagepng( $image, $long ) );
		$to = $this->path( 'saved.png' );

		// WordPress's editor can't work out the smaller size.
		add_filter( 'image_resize_dimensions', '__return_false' );
		$logger = new FakeLogger();
		$view   = $this->path( 'view.png' );
		try {
			self::assertNotNull( ( new WpGraphicImages( $logger ) )->encode( $long, $to, GraphicType::Png, array( 'image/png' => $view ) ) );
		} finally {
			remove_filter( 'image_resize_dimensions', '__return_false' );
		}
		self::assertFileExists( $to, 'the graphic is kept' );
		self::assertFileDoesNotExist( $view );
		self::assertSame( array( 'graphic_view_resize' => true ), $logger->keys );
		self::assertSame( array( Logger::WARNING ), array_column( $logger->lines, 'level' ) );

		// A type no editor writes is passed over, and with none saved the log says so.
		$logger = new FakeLogger();
		$none   = $this->path( 'view.none' );
		self::assertNotNull( ( new WpGraphicImages( $logger ) )->encode( self::FIXTURES . 'plain.png', $to, GraphicType::Png, array( 'image/x-cbuild-none' => $none ) ) );
		self::assertFileDoesNotExist( $none );
		self::assertSame( array( 'graphic_view_not_saved' => true ), $logger->keys );
	}

	public function test_a_record_wordpress_does_not_make_is_not_kept_and_text_that_is_no_token_finds_and_removes_nothing(): void {
		$store = $this->service( GraphicStore::class );
		self::assertInstanceOf( PostGraphics::class, $store );
		$graphic = new Graphic( bin2hex( random_bytes( 16 ) ), 'user:1', GraphicType::Png, 40, 30, 100, new DateTimeImmutable( '@1765500000' ), 0 );
		add_filter( 'wp_insert_post_empty_content', '__return_true' );
		try {
			$store->add( $graphic );
			self::fail( 'A graphic WordPress did not record was said to be kept.' );
		} catch ( GraphicNotKept $refused ) {
			self::assertSame( 'The graphic was not recorded.', $refused->getMessage() );
		} finally {
			remove_filter( 'wp_insert_post_empty_content', '__return_true' );
		}
		self::assertNull( $store->find( $graphic->token ), 'nothing recorded' );

		$store->add( $graphic );
		self::assertNull( $store->find( 'not-a-token' ) );
		$store->remove( 'not-a-token' );
		$store->remove( strtoupper( $graphic->token ) );
		self::assertNotNull( $store->find( $graphic->token ), 'text that is no token removes nothing' );
		$store->remove( $graphic->token );
		self::assertNull( $store->find( $graphic->token ) );
		// One this request has not read, made as another request would have, is looked for by its token and removed.
		$token = bin2hex( random_bytes( 16 ) );
		$id    = wp_insert_post(
			array(
				'post_type'   => GraphicKeys::POST_TYPE,
				'post_status' => 'private',
				'post_name'   => $token,
			)
		);
		self::assertIsInt( $id );
		$store->remove( $token );
		self::assertNull( get_post( $id ), 'removed by its token' );
	}

	/**
	 * A path in the temp folder, deleted after the test.
	 *
	 * @param string $name The file's name.
	 */
	private function path( string $name ): string {
		$path         = get_temp_dir() . 'cbuild-failures-' . bin2hex( random_bytes( 4 ) ) . '-' . $name;
		$this->made[] = $path;
		return $path;
	}
}
