<?php
/**
 * A posted list is read in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\PostedList;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's SRV-85 (D-4161): `isset`, `is_array` and `wp_unslash` on a posted array were written at each
 * reader, where D-3571 and D-3980 gave posted text one home.
 */
#[CoversClass( PostedList::class )]
final class PostedListTest extends TestCase {

	protected function tearDown(): void {
		unset( $_POST['cbuild_list'] );
	}

	public function test_a_posted_list_is_unslashed_and_anything_else_is_none(): void {
		self::assertNull( PostedList::of( 'cbuild_list' ), 'not sent' );
		$_POST['cbuild_list'] = 'a';
		self::assertNull( PostedList::of( 'cbuild_list' ), 'text, not a list' );
		$_POST['cbuild_list'] = array( 'k' => "it\\'s", 2 => array( "a\\\"b" ) );
		self::assertSame( array( 'k' => "it's", 2 => array( 'a"b' ) ), PostedList::of( 'cbuild_list' ) );
	}

	// The storefront's two readers are the storefront lane's (SavedBuildForms, CompareView's query): see the handback.
	public function test_no_admin_or_service_file_reads_a_posted_list_itself(): void {
		self::assertSame( array( 'Support/PostedList.php' ), array_values( array_filter( SourceCode::holding( 'is_array( $_POST[' ), static fn( string $file ): bool => ! str_starts_with( $file, 'Front/' ) ) ) );
	}
}
