<?php
/**
 * The Part specs panel's look, kept only for the previous release.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecsLayout;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * C-37: PartSpecsLayout was a methodless class carved out for the size gate. Each constant moves to what reads it, the
 * styles to their stylesheet (D-1313) and the pairs to SpecsForm. From 1.10.0 the class is empty, kept only because
 * 1.9.0's container lists it (D-2582).
 */
final class PartSpecsLayoutTest extends TestCase {

	public function test_nothing_of_this_release_reads_the_layout(): void {
		// Every file of src/, read by SourceCode, comments left out.
		$readers = array_values( array_filter( SourceCode::holding( 'PartSpecsLayout' ), static fn( string $file ): bool => 'PartSpecsLayout.php' !== basename( $file ) ) );
		self::assertSame( array(), $readers );
	}

	// D-2582: 1.9.0's code reads neither constant (reaches.json), so both go; 1.9.0's container still lists the class
	// (services.json), with no member, so it stays, empty.
	public function test_the_class_keeps_no_member(): void {
		$class = new \ReflectionClass( PartSpecsLayout::class );
		self::assertSame( array(), $class->getConstants() );
		self::assertSame( array(), $class->getMethods() );
	}
}
