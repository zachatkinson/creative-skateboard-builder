<?php
/**
 * The type of the graphic an order's email carries, on real WordPress.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Order\GraphicMail;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use DateTimeImmutable;
use DateTimeZone;

/**
 * #336 (D-3273): the emails carried the graphic's display copy as it is kept, WebP where the image editor writes it,
 * and Outlook for Windows desktop shows no WebP. The email's part is the graphic in its own type, PNG or JPEG, made
 * from the display copy at the email's size as the mail is sent, and nothing more is kept.
 */
final class GraphicMailPartTest extends IntegrationTestCase {

	/** The tokens this test records. */
	private const TOKENS = array(
		GraphicType::Png->value  => 'dddddddddddddddddddddddddddddddd',
		GraphicType::Jpeg->value => 'eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee',
	);

	public function tear_down(): void {
		$files = $this->service( GraphicFiles::class );
		foreach ( self::TOKENS as $token ) {
			foreach ( array( '-view.webp', '-view.png', '-view.jpg' ) as $end ) {
				$path = $files->path( $token . $end );
				if ( null !== $path && file_exists( $path ) ) {
					wp_delete_file( $path );
				}
			}
		}
		reset_phpmailer_instance();
		parent::tear_down();
	}

	/**
	 * A graphic of this type recorded, its display copy a WebP of this size.
	 *
	 * @param GraphicType $type   The graphic's own type.
	 * @param int         $width  The copy's width.
	 * @param int         $height The copy's height.
	 */
	private function webp( GraphicType $type, int $width, int $height ): string {
		$token = self::TOKENS[ $type->value ];
		$this->service( GraphicStore::class )->add( new Graphic( $token, GraphicOwner::session( str_repeat( '0', 32 ) )->key, $type, $width, $height, 1000, new DateTimeImmutable( '2026-12-14 12:00:00', new DateTimeZone( 'UTC' ) ), 0 ) );
		$path = $this->service( GraphicFiles::class )->path( $token . '-view.webp' );
		self::assertIsString( $path );
		$image = imagecreatetruecolor( $width, $height );
		self::assertNotFalse( $image );
		self::assertTrue( imagewebp( $image, $path ) );
		return $token;
	}

	/**
	 * The parts the mail carries once the graphic's picture is in its body.
	 *
	 * @param string $token The graphic.
	 * @return list<array<int, mixed>>
	 */
	private function sent( string $token ): array {
		$mail = $this->service( GraphicMail::class );
		$img  = $mail->img( $token, 'Your graphic', 'cbuild-email-graphic', 300 );
		self::assertIsString( $img );
		reset_phpmailer_instance();
		$mailer       = tests_retrieve_phpmailer_instance();
		$mailer->Body = '<p>' . $img . '</p>'; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's own.
		$mail->attach( $mailer );
		return array_values( $mailer->getAttachments() );
	}

	public function test_the_email_carries_the_graphic_in_its_own_type_where_its_display_copy_is_webp(): void {
		$opened = 0;
		$count  = static function ( mixed $editors ) use ( &$opened ): mixed {
			++$opened;
			return $editors;
		};
		foreach ( array( GraphicType::Png, GraphicType::Jpeg ) as $type ) {
			$token  = $this->webp( $type, 425, 1600 );
			$folder = dirname( (string) $this->service( GraphicFiles::class )->path( $token . '-view.webp' ) );
			$before = scandir( $folder );
			$opened = 0;
			add_filter( 'wp_image_editors', $count );
			try {
				$parts = $this->sent( $token );
			} finally {
				remove_filter( 'wp_image_editors', $count );
			}
			// A copy an earlier test left in the request's memo would skip the editor, and the checks of what is kept
			// below would hold of nothing (the 1.13.0 audit's T2-2).
			self::assertSame( 1, $opened, $type->value . ': made in this test, not an earlier one\'s copy' );
			self::assertCount( 1, $parts, $type->value );
			[ $bytes, $file, , , $said, $string, $disposition, $cid ] = $parts[0];
			self::assertSame( array( 'inline', 'cbuild-graphic-' . $token ), array( $disposition, $cid ) );
			self::assertSame( $type->value, $said, 'the part is said to be the graphic\'s own type, not WebP' );
			self::assertTrue( $string, 'made as the mail is sent, nothing more kept' );
			self::assertIsString( $bytes );
			$read = getimagesizefromstring( $bytes );
			self::assertIsArray( $read );
			self::assertSame( $type->value, $read['mime'], 'and is one' );
			self::assertSame( array( 159, 600 ), array( $read[0], $read[1] ), 'at twice the largest box the email draws, its shape kept' );
			self::assertStringEndsWith( '.' . $type->extension(), (string) $file );
			self::assertSame( $before, scandir( $folder ), 'no other file of the graphic is kept' );
			self::assertSame( array(), glob( get_temp_dir() . 'cbuild-mail-*' ), 'nor left in the temporary folder' );
		}
	}

	// The 1.11.0 release audit's P-4 (D-3555): an order's emails, the shopper's and the shop's, each carry the graphic, and
	// its copy is made once a request, not opened and encoded again for each.
	public function test_the_copy_is_made_once_for_every_email_of_the_request(): void {
		$token  = $this->webp( GraphicType::Png, 425, 1600 );
		$opened = 0;
		$count  = static function ( mixed $editors ) use ( &$opened ): mixed {
			++$opened;
			return $editors;
		};
		add_filter( 'wp_image_editors', $count );
		$first  = $this->sent( $token );
		$second = $this->sent( $token );
		remove_filter( 'wp_image_editors', $count );
		self::assertSame( 1, $opened, 'one image editor opened' );
		self::assertCount( 1, $second );
		self::assertSame( $first[0][0], $second[0][0], 'the same bytes' );
		self::assertSame( GraphicType::Png->value, $second[0][4] );
	}

	// ROT-S-14: the part is added on phpmailer_init alone. A mailer that answers pre_wp_mail, or a wp_mail() of its own,
	// never fires it, so the email carried a bare part name as a broken image. Such an email carries no picture of it.
	public function test_an_email_another_mailer_may_send_carries_no_picture_of_the_graphic(): void {
		$token = $this->webp( GraphicType::Png, 425, 1600 );
		$mail  = $this->service( GraphicMail::class );
		$other = static fn( mixed $sent ): mixed => $sent;
		add_filter( 'pre_wp_mail', $other );
		try {
			self::assertNull( $mail->img( $token, 'Your graphic', 'cbuild-email-graphic', 300 ) );
		} finally {
			remove_filter( 'pre_wp_mail', $other );
		}
		self::assertIsString( $mail->img( $token, 'Your graphic', 'cbuild-email-graphic', 300 ), 'core\'s mailer sends it: carried' );
	}

	public function test_a_display_copy_already_in_the_graphics_own_type_is_carried_as_it_is(): void {
		$token = self::TOKENS[ GraphicType::Png->value ];
		$this->service( GraphicStore::class )->add( new Graphic( $token, GraphicOwner::session( str_repeat( '0', 32 ) )->key, GraphicType::Png, 60, 220, 1000, new DateTimeImmutable( '2026-12-14 12:00:00', new DateTimeZone( 'UTC' ) ), 0 ) );
		$path = $this->service( GraphicFiles::class )->path( $token . '-view.png' );
		self::assertIsString( $path );
		$image = imagecreatetruecolor( 60, 220 );
		self::assertNotFalse( $image );
		imagepng( $image, $path );
		$parts = $this->sent( $token );
		self::assertCount( 1, $parts );
		self::assertSame( array( $path, 'image/png', false ), array( $parts[0][0], $parts[0][4], $parts[0][5] ) );
	}
}
