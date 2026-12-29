<?php
/**
 * Whether the request is a POST, read once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\PostRequest;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's FRT-211: My builds' forms and the overflowed upload each read the method. It covers the
 * reading and where the line is written; the forms' answers are SavedBuildActsTest's and OverflowedUploadTest's.
 */
#[CoversClass( PostRequest::class )]
final class PostRequestTest extends TestCase {

	protected function tearDown(): void {
		unset( $_SERVER['REQUEST_METHOD'] );
		parent::tearDown();
	}

	public function test_only_a_post_is_one(): void {
		self::assertFalse( PostRequest::is(), 'no method' );
		$_SERVER['REQUEST_METHOD'] = 'GET';
		self::assertFalse( PostRequest::is() );
		$_SERVER['REQUEST_METHOD'] = 'post';
		self::assertFalse( PostRequest::is(), 'as PHP gives it, in capitals' );
		$_SERVER['REQUEST_METHOD'] = 'POST';
		self::assertTrue( PostRequest::is() );
	}

	public function test_the_method_is_read_in_one_place(): void {
		self::assertSame( array( 'Support/PostRequest.php' ), SourceCode::holding( "\$_SERVER['REQUEST_METHOD']" ) );
	}
}
