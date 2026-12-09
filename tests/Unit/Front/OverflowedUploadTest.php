<?php
/**
 * The plain upload PHP emptied for its size.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\OverflowedUpload;
use PHPUnit\Framework\TestCase;

/**
 * Audit #4, spec review S2 (D-2222): a file over the host's post_max_size empties the request, and the plain form's
 * address still says it was the form's.
 */
final class OverflowedUploadTest extends TestCase {

	/**
	 * The request's globals as they were.
	 *
	 * @var array{0: array<mixed>, 1: array<mixed>, 2: array<mixed>, 3: array<mixed>}
	 */
	private array $was;

	protected function setUp(): void {
		$this->was                 = array( $_GET, $_POST, $_FILES, $_SERVER );
		$_GET                      = array( OverflowedUpload::SENT => '1' );
		$_POST                     = array();
		$_FILES                    = array();
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_SERVER['CONTENT_LENGTH'] = '20971520';
	}

	protected function tearDown(): void {
		[ $_GET, $_POST, $_FILES, $_SERVER ] = $this->was;
	}

	public function test_the_forms_post_that_php_emptied_is_known(): void {
		self::assertSame( 'cbuild_graphic_sent', OverflowedUpload::SENT );
		self::assertTrue( OverflowedUpload::is() );
		$_SERVER['REQUEST_URI'] = '/kit/?a=1&cbuild_graphic_sent=1';
		self::assertSame( '/kit/?a=1&cbuild_graphic_said=cbuild_graphic_bytes', OverflowedUpload::back(), 'back where it came from, unmarked, saying the file is too large' );
		$_GET = array();
		self::assertNull( OverflowedUpload::back() );
	}

	public function test_any_other_request_is_not(): void {
		$_GET = array();
		self::assertFalse( OverflowedUpload::is(), 'not the form\'s address' );
		$_GET  = array( OverflowedUpload::SENT => '1' );
		$_POST = array( 'cbuild_graphic_ask' => 'upload' );
		self::assertFalse( OverflowedUpload::is(), 'fields came' );
		$_POST  = array();
		$_FILES = array( 'cbuild_graphic_file' => array() );
		self::assertFalse( OverflowedUpload::is(), 'a file came' );
		$_FILES                    = array();
		$_SERVER['REQUEST_METHOD'] = 'GET';
		self::assertFalse( OverflowedUpload::is(), 'not a POST' );
		unset( $_SERVER['REQUEST_METHOD'] );
		self::assertFalse( OverflowedUpload::is(), 'no method' );
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_SERVER['CONTENT_LENGTH'] = '0';
		self::assertFalse( OverflowedUpload::is(), 'no body' );
		$_SERVER['CONTENT_LENGTH'] = 'lots';
		self::assertFalse( OverflowedUpload::is(), 'a length that is no number' );
		unset( $_SERVER['CONTENT_LENGTH'] );
		self::assertFalse( OverflowedUpload::is(), 'no length' );
		$_SERVER['CONTENT_LENGTH'] = '1';
		self::assertTrue( OverflowedUpload::is(), 'one byte is a body' );
	}
}
