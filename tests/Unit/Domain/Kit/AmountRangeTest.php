<?php
/**
 * An amount a document gave, held between two ends.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\AmountRange;
use CreativeBranding\SkateboardBuilder\Domain\Kit\DocumentError;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Fields;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's DOM-28: the common width and a guide's row each wrote "out of range" themselves.
 */
final class AmountRangeTest extends TestCase {

	public function test_the_ends_are_kept_and_none_passes(): void {
		$fields = Fields::document( array( 'schema_version' => 1 ) );
		foreach ( array( null, 10, 15, 20 ) as $amount ) {
			AmountRange::hold( $fields, 'size', $amount, 10, 20 );
		}
		$this->addToAssertionCount( 4 );
	}

	public function test_one_past_either_end_is_refused_at_its_field(): void {
		$fields = Fields::document(
			array(
				'schema_version' => 1,
				'rows'           => array( array( 'to' => '1' ) ),
			)
		)->rows( 'rows', 1 )[0];
		foreach ( array( 9, 21 ) as $amount ) {
			try {
				AmountRange::hold( $fields, 'to', $amount, 10, 20 );
				self::fail( $amount . ' is out of range' );
			} catch ( InvalidDocument $refused ) {
				self::assertSame( array( DocumentError::OutOfRange, 'rows[0].to' ), array( $refused->reason, $refused->path ), (string) $amount );
			}
		}
	}

	public function test_no_other_class_writes_the_range_refusal(): void {
		// LeadDays holds two numbers typed in one field to its most, with no document's field to name.
		self::assertSame( array( 'Domain/Kit/AmountRange.php', 'Domain/Kit/LeadDays.php' ), SourceCode::matching( '/\|\|\s*\$\w+\s*>\s*[\w:$>-]+\s*\)\s*\)?\s*\{\s*\$refused\s*=\s*InvalidDocument::because\(\s*DocumentError::OutOfRange/' ) );
	}
}
