<?php
/**
 * The settings document from the Build tab's fields.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\SettingsDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * S2-5 (the 1.6.0 audit, D-1174): who decides assembly is stored as any of the domain's choices, so a choice the
 * domain gains is never refused by a copy of the list.
 */
final class SettingsDocumentTest extends TestCase {

	/**
	 * Each choice the domain has.
	 *
	 * @return iterable<string, array{AssemblyChoice}>
	 */
	public static function choices(): iterable {
		foreach ( AssemblyChoice::cases() as $choice ) {
			yield $choice->value => array( $choice );
		}
	}

	#[DataProvider( 'choices' )]
	public function test_each_assembly_choice_is_stored_as_sent( AssemblyChoice $choice ): void {
		$document = SettingsDocument::from( array( 'assembly' => ' ' . $choice->value . ' ' ), null, '.' );
		self::assertSame( $choice->value, $document['assembly'] ?? null );
	}

	public function test_anything_else_keeps_the_kits_choice_or_leaves_it_out(): void {
		self::assertSame( 'always', SettingsDocument::from( array( 'assembly' => 'sometimes' ), array( 'assembly' => 'always' ), '.' )['assembly'] ?? null );
		self::assertSame( 'always', SettingsDocument::from( array(), array( 'assembly' => 'always' ), '.' )['assembly'] ?? null );
		self::assertArrayNotHasKey( 'assembly', SettingsDocument::from( array( 'assembly' => 'Shopper' ), null, '.' ) );
	}

	public function test_each_box_is_stored_where_sent_and_kept_where_not(): void {
		$boxes = array( 'swaps', 'guide', 'picks', 'ratings', 'view_3d', 'tricks', 'ar', 'save_build', 'build_link' );
		$sent  = array();
		$kept  = array();
		foreach ( $boxes as $at => $box ) {
			$sent[ $box ] = 0 === $at % 2 ? '1' : '0';
			$kept[ $box ] = 0 !== $at % 2;
		}
		$document = SettingsDocument::from( $sent, null, '.' );
		foreach ( $boxes as $at => $box ) {
			self::assertSame( 0 === $at % 2, $document[ $box ] ?? null, $box . ' as sent' );
		}
		self::assertSame( $kept, array_intersect_key( SettingsDocument::from( array(), $kept, '.' ), $kept ), 'each kept where not sent' );
		self::assertSame( array( 'schema_version', 'start_button' ), array_keys( SettingsDocument::from( array(), null, '.' ) ), 'none stored: left out' );
	}
}
