<?php
/**
 * Who may import and export, and the files an upload may be.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\RequestUploads;
use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use CreativeBranding\SkateboardBuilder\Port\UploadRefused;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\ImportScreenFixture;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * Spec, Admin, Import and export: specs as CSV, a row per part, keyed on the ID or the SKU; an import first shows
 * what it would change and any rows it can't read, and writes nothing until confirmed. Audit, Security: a capability
 * and a nonce on every action. Held here: who may import and export, and the files an upload may be.
 */
final class ImportScreenAccessTest extends IntegrationTestCase {

	use ImportScreenFixture;

	public function test_who_cannot_manage_the_shop_does_nothing_and_sees_nothing_and_a_form_needs_its_nonce(): void {
		$part = self::part( 'A' );
		$this->signedInAs( 'shop_manager' );
		$this->read( "id,wheelbase\n{$part->get_id()},14\n" );
		$token = (string) $this->service( SpecImport::class )->state()?->token;
		$owner = get_current_user_id();
		self::assertStringContainsString( 'value="confirm"', self::drawn( $this->screen() ) );
		self::assertStringNotContainsString( 'Another person', self::drawn( $this->screen() ) );

		// Another manager sees the file and may put it away, and may not confirm what they did not send.
		$this->signedInAs( 'shop_manager' );
		$page = self::drawn( $this->screen() );
		self::assertStringContainsString( 'Another person sent this file, and only they can confirm it.', $page );
		self::assertStringContainsString( '1 part would change.', $page );
		self::assertStringNotContainsString( 'value="confirm"', $page );
		self::assertStringContainsString( 'value="discard"', $page );
		self::post(
			array(
				'cbuild_action' => 'confirm',
				'cbuild_token'  => $token,
			)
		);
		self::assertSame( ImportScreen::url( array( 'notice' => 'stale' ) ), $this->screen()->handle() );
		self::assertSame( array(), self::waiting( Options::JOB_IMPORT ) );

		// An editor can edit products, and still may not import or export.
		$this->signedInAs( 'editor' );
		foreach ( array( 'export', 'read', 'discard', 'confirm' ) as $action ) {
			self::post(
				array(
					'cbuild_action' => $action,
					'cbuild_token'  => $token,
				)
			);
			self::assertNull( $this->screen( "id,wheelbase\n{$part->get_id()},15\n" )->handle(), $action );
			self::assertNull( $this->screen()->download(), $action );
		}
		self::assertSame( '', self::drawn( $this->screen() ) );
		self::assertSame( ImportState::WAITING, $this->service( SpecImport::class )->state()?->status );
		self::assertSame( $token, $this->service( SpecImport::class )->state()?->token );

		wp_set_current_user( $owner );
		foreach ( array( 'export', 'read', 'discard', 'confirm' ) as $action ) {
			foreach ( array( 'handle', 'download' ) as $method ) {
				self::post(
					array(
						'cbuild_action' => $action,
						'cbuild_token'  => $token,
					),
					false
				);
				try {
					$this->screen()->$method();
					self::fail( "$action went through $method() without its nonce." );
				} catch ( \WPDieException $stopped ) {
					self::assertStringContainsString( 'expired', $stopped->getMessage() );
				}
			}
		}
		self::assertSame( ImportState::WAITING, $this->service( SpecImport::class )->state()?->status );
		self::assertSame( array(), self::waiting( Options::JOB_IMPORT ) );
	}

	public function test_an_upload_is_refused_unless_it_is_a_csv_file_php_itself_received(): void {
		$uploads = new RequestUploads();
		$refused = static function ( ?array $file ) use ( $uploads ): string {
			unset( $_FILES[ ImportScreen::FILE ] );
			if ( null !== $file ) {
				$_FILES[ ImportScreen::FILE ] = $file;
			}
			try {
				$uploads->csv( ImportScreen::FILE, 100 );
			} catch ( UploadRefused $why ) {
				return $why->getMessage();
			}
			return '';
		};
		$path = (string) wp_tempnam( 'specs.csv' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A file of the test's own.
		file_put_contents( $path, "id,wheelbase\n1,14\n" );
		$file = array(
			'name'     => 'specs.csv',
			'type'     => 'text/csv',
			'tmp_name' => $path,
			'error'    => UPLOAD_ERR_OK,
			'size'     => 18,
		);

		self::assertSame( UploadRefused::MISSING, $refused( null ) );
		self::assertSame( UploadRefused::MISSING, $refused( array( 'error' => UPLOAD_ERR_NO_FILE ) + $file ) );
		self::assertSame( UploadRefused::BIG, $refused( array( 'error' => UPLOAD_ERR_INI_SIZE ) + $file ) );
		self::assertSame( UploadRefused::BIG, $refused( array( 'error' => UPLOAD_ERR_FORM_SIZE ) + $file ) );
		self::assertSame( UploadRefused::BIG, $refused( array( 'size' => 101 ) + $file ) );
		self::assertSame( UploadRefused::FAILED, $refused( array( 'error' => UPLOAD_ERR_PARTIAL ) + $file ) );
		self::assertSame( UploadRefused::NOT_CSV, $refused( array( 'name' => 'specs.php' ) + $file ) );
		self::assertSame( UploadRefused::NOT_CSV, $refused( array( 'name' => 'specs.csv.php' ) + $file ) );
		// A path a request names, which PHP did not itself receive as an upload, is not read.
		self::assertSame( UploadRefused::FAILED, $refused( array( 'size' => 100 ) + $file ) );
		self::assertSame( UploadRefused::FAILED, $refused( array( 'tmp_name' => ABSPATH . 'wp-config.php' ) + $file ) );
		wp_delete_file( $path );
	}
}
