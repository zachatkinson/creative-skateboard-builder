<?php
/**
 * What the graphics route keeps of an upload: the image saved again, cleaned, renamed and in sRGB.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\WpGraphicImages;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\SrgbFile;
use CreativeBranding\SkateboardBuilder\Support\SrgbProfile;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\OwnGdEditor;
use CreativeBranding\SkateboardBuilder\Tests\Support\OwnImagickEditor;

/**
 * Spec: Your own graphic, Uploads (A1). The hostile files are each refused or neutralised, with GD alone, Imagick
 * alone and a plugin's editor in their place; colours are turned to sRGB through their profile; a name sent is never
 * the file's; and the folder refuses the web (D-2100, D-2237, D-2696).
 */
final class GraphicCleaningTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\UploadsGraphics;

	/**
	 * @return iterable<string, array{string}>
	 */
	public static function editors(): iterable {
		yield 'GD alone' => array( 'WP_Image_Editor_GD' );
		yield 'Imagick alone' => array( 'WP_Image_Editor_Imagick' );
		// #294 (D-2730): an image plugin's own editor in the place of WordPress's, as on the demo.
		yield 'a plugin\'s GD in its place' => array( OwnGdEditor::class );
		yield 'a plugin\'s Imagick in its place' => array( OwnImagickEditor::class );
	}

	/**
	 * @dataProvider editors
	 *
	 * @param string $editor The one editor offered.
	 */
	public function test_each_hostile_file_is_refused_or_saved_again_without_what_it_hid( string $editor ): void {
		add_filter( 'wp_image_editors', static fn(): array => array( $editor ) );

		// Each sent as graphic.png, so its type is read from its content (SPEC: Uploads (A1), Types). The PDF and the
		// animated WebP are spec review M3's.
		$hostile = array(
			'svg.png'       => 'cbuild_graphic_type',
			'image.gif'     => 'cbuild_graphic_type',
			'document.pdf'  => 'cbuild_graphic_type',
			'animated.webp' => 'cbuild_graphic_type',
			'bomb.png'      => 'cbuild_graphic_pixels',
		);
		foreach ( $hostile as $file => $code ) {
			$refused = $this->upload( $this->copy( $file ) );
			self::assertSame( $code, $refused->get_data()['code'] ?? null, $file );
		}
		$big = $this->copy( 'plain.png' );
		file_put_contents( $big, str_repeat( "\0", 25 * 1048576 ), FILE_APPEND ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A file over 25 MB, the default (D-3080), made for the test.
		self::assertAnswered( 413, $this->upload( $big ) );
		self::assertSame( 'cbuild_graphic_bytes', $this->upload( $big )->get_data()['code'] ?? null, 'over 25 MB' );
		self::assertSame( 0, self::records(), 'nothing refused is kept' );

		foreach ( array( 'payload.png' => 'cbuild-payload', 'polyglot.jpg' => 'cbuild-polyglot', 'exif.jpg' => 'cbuild-camera-secret' ) as $file => $hidden ) {
			$taken = $this->upload( $this->copy( $file ) );
			self::assertAnswered( 201, $taken, $file );
			$saved = (string) file_get_contents( self::stored( $taken->get_data()['token'] . '.' . pathinfo( $file, PATHINFO_EXTENSION ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The saved file, read back.
			self::assertStringNotContainsString( $hidden, $saved, $file . ' kept what it hid' );
			self::assertStringNotContainsString( '<?php', $saved, $file );
			self::assertSame( array( 40, 30 ), array( $taken->get_data()['width'], $taken->get_data()['height'] ), $file );
		}
		$exif = $this->upload( $this->copy( 'exif.jpg' ) )->get_data();
		self::assertStringNotContainsString( 'Exif', (string) file_get_contents( self::stored( $exif['token'] . '.jpg' ) ), 'no Exif segment is left' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The saved file, read back.
	}

	// Spec review S4 (D-2237): a Display P3 photo of rgb(180, 120, 80) is turned to sRGB through its profile under
	// Imagick, (190, 117, 72) as macOS's own sRGB profile gives it within a level, and its profile goes. GD cannot read a
	// profile: it keeps the numbers, read as sRGB's, which D-2237 records.
	public function test_a_wide_gamut_photo_keeps_its_colours_under_imagick_and_its_numbers_under_gd(): void {
		$expected = array(
			'WP_Image_Editor_Imagick' => array( 190, 117, 72 ),
			'WP_Image_Editor_GD'      => array( 180, 120, 80 ),
		);
		foreach ( $expected as $editor => $colour ) {
			$only = static fn(): array => array( $editor );
			add_filter( 'wp_image_editors', $only );
			$taken = $this->upload( $this->copy( 'p3.png' ) );
			remove_filter( 'wp_image_editors', $only );
			self::assertAnswered( 201, $taken, $editor );
			$saved = self::stored( $taken->get_data()['token'] . '.png' );
			self::assertStringNotContainsString( 'iCCP', (string) file_get_contents( $saved ), $editor . ' kept a profile' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The saved file, read back.
			$image = imagecreatefrompng( $saved );
			self::assertNotFalse( $image );
			// An editor may save a one-colour image with a palette, whose pixel is an index: read its colour.
			$pixel = imagecolorsforindex( $image, (int) imagecolorat( $image, 20, 15 ) );
			$read  = array( $pixel['red'], $pixel['green'], $pixel['blue'] );
			foreach ( $colour as $channel => $value ) {
				self::assertEqualsWithDelta( $value, $read[ $channel ], 1, $editor . ': ' . implode( ', ', $read ) );
			}
		}
	}

	// A4's audit, Routes F6 (D-2696): a CMYK JPEG with no profile, as print shops are often sent, is turned to sRGB under
	// Imagick by its numbers, (180, 120, 80) from cmyk(0, 33.3, 55.6, 29.4) %, and saved with three channels.
	public function test_a_cmyk_jpeg_with_no_profile_is_saved_as_srgb_under_imagick(): void {
		$only = static fn(): array => array( 'WP_Image_Editor_Imagick' );
		add_filter( 'wp_image_editors', $only );
		$taken = $this->upload( $this->copy( 'cmyk.jpg' ) );
		remove_filter( 'wp_image_editors', $only );
		self::assertAnswered( 201, $taken );
		$saved = self::stored( $taken->get_data()['token'] . '.jpg' );
		$size  = getimagesize( $saved );
		self::assertIsArray( $size );
		self::assertSame( 3, $size['channels'] ?? null, 'sRGB, not CMYK' );
		$image = imagecreatefromjpeg( $saved );
		self::assertNotFalse( $image );
		$pixel = imagecolorsforindex( $image, (int) imagecolorat( $image, 20, 15 ) );
		$read  = array( $pixel['red'], $pixel['green'], $pixel['blue'] );
		foreach ( array( 180, 120, 80 ) as $channel => $value ) {
			self::assertEqualsWithDelta( $value, $read[ $channel ], 3, implode( ', ', $read ) );
		}
	}

	// A4's audit, Routes F6 (D-2696, D-2224): a graphic with a profile, where the plugin's own sRGB profile is missing
	// from the install, is not saved: its colours can't be turned, and nothing is left of it. #294's lane audit, 4
	// (D-2735): the images are given a profile's path that isn't there, as their constructor takes it, not the tracked
	// file moved in the mounted checkout, which a killed run left moved; the shipped one, given no path, is read.
	public function test_a_graphic_with_a_profile_is_refused_where_the_shipped_srgb_profile_is_missing(): void {
		$only = static fn(): array => array( 'WP_Image_Editor_Imagick' );
		add_filter( 'wp_image_editors', $only );
		$to = get_temp_dir() . 'cbuild-graphic-test.png';
		try {
			$missing = new SrgbFile( CBUILD_PATH . 'data/no-such-profile.icc' );
			self::assertNull( $missing->bytes() );
			self::assertNull( ( new WpGraphicImages( new FakeLogger(), $missing ) )->encode( $this->copy( 'p3.png' ), $to, GraphicType::Png, array() ) );
			self::assertFileDoesNotExist( $to, 'nothing left of it' );
			self::assertFileExists( CBUILD_PATH . SrgbProfile::FILE, 'the shipped profile was not touched' );
			self::assertNotNull( ( new WpGraphicImages( new FakeLogger() ) )->encode( $this->copy( 'p3.png' ), $to, GraphicType::Png, array() ), 'with the shipped profile, given no path, it is saved' );
		} finally {
			remove_filter( 'wp_image_editors', $only );
			wp_delete_file( $to );
		}
	}

	public function test_a_name_sent_is_never_the_files_name(): void {
		$taken = $this->upload( $this->copy( 'plain.png' ), '../../../../wp-config.php' );
		self::assertAnswered( 201, $taken );
		$token = (string) $taken->get_data()['token'];
		self::assertMatchesRegularExpression( '/\A[0-9a-f]{32}\z/', $token );
		self::assertFileExists( self::stored( $token . '.png' ) );
		$stem  = substr( basename( self::stored( $token . '.png' ) ), 0, 32 );
		$files = array( '.htaccess', $stem . '-view.webp', $stem . '.png', 'index.php', 'name-key.txt', 'web.config' );
		sort( $files );
		self::assertSame( $files, self::files() );
	}

	public function test_the_folder_refuses_the_web_on_apache_and_iis(): void {
		$this->upload( $this->copy( 'plain.png' ) );
		$folder = self::folder();
		self::assertStringContainsString( 'Require all denied', (string) file_get_contents( $folder . '/.htaccess' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The folder's rules.
		self::assertStringContainsString( 'Deny from all', (string) file_get_contents( $folder . '/.htaccess' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The folder's rules.
		self::assertStringContainsString( '<deny users="*"', (string) file_get_contents( $folder . '/web.config' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The folder's rules.
		self::assertFileExists( $folder . '/index.php' );
		self::assertStringStartsWith( Options::UPLOADS_FOLDER, substr( $folder, strlen( wp_get_upload_dir()['basedir'] ) + 1 ) );
	}
}
