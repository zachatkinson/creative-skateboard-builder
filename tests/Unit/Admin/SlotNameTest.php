<?php
/**
 * SlotName: a slot's label, else its key.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\SlotName;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-207.
 */
final class SlotNameTest extends TestCase {

	public function test_a_slot_is_its_label_else_its_key(): void {
		self::assertSame( array( 'Trucks', 'trucks', 'trucks' ), array( SlotName::of( 'Trucks', 'trucks' ), SlotName::of( '', 'trucks' ), SlotName::of( null, 'trucks' ) ) );
	}

	public function test_no_other_file_of_the_admin_writes_the_rule(): void {
		$found = array_filter( SourceCode::matching( "/''\\s*===\\s*\\\$\\w*[lL]abel\\s*\\?\\s*\\\$/" ), static fn( string $file ): bool => str_starts_with( $file, 'Admin/' ) && 'Admin/SlotName.php' !== $file );
		self::assertSame( array(), array_values( $found ) );
	}
}
