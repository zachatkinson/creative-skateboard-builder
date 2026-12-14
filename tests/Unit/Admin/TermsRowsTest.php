<?php
/**
 * The shop's terms' rows, as their template draws them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-D-14: a row with no `max` sets no `maxlength`, on a textarea as on a text field, as
 * `maxlength="0"` refuses every keystroke.
 */
final class TermsRowsTest extends TestCase {

	/**
	 * The rows drawn.
	 *
	 * @param list<array<string, mixed>> $rows The fields.
	 */
	private static function drawn( array $rows ): string {
		ob_start();
		require __DIR__ . '/../../../templates/admin/settings-terms.php';
		return (string) ob_get_clean();
	}

	/**
	 * A row of the type given.
	 *
	 * @param string   $type The row's type.
	 * @param int|null $max  Its most characters, or null for none.
	 * @return array<string, mixed>
	 */
	private static function row( string $type, ?int $max ): array {
		return array(
			'id'      => 'cbuild-terms-' . $type,
			'name'    => 'cbuild[' . $type . ']',
			'label'   => 'A ' . $type,
			'type'    => $type,
			'value'   => '',
			'note'    => '',
			'problem' => '',
		) + ( null === $max ? array() : array( 'max' => $max ) );
	}

	public function test_a_row_with_no_most_sets_no_maxlength(): void {
		foreach ( array( 'textarea', 'text' ) as $type ) {
			self::assertStringNotContainsString( 'maxlength', self::drawn( array( self::row( $type, null ) ) ), $type );
			self::assertStringContainsString( 'maxlength="300"', self::drawn( array( self::row( $type, 300 ) ) ), $type );
		}
	}
}
