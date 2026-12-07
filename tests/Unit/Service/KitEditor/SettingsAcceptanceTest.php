<?php
/**
 * Which of the Build tab's settings are saved, and what is wrong with the rest.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\DocumentProblems;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\SettingsAcceptance;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018): a refusal that is no one field's, which KitEditorTest never sent, refuses the settings whole.
 */
final class SettingsAcceptanceTest extends TestCase {

	public function test_a_refusal_that_is_no_one_fields_refuses_the_settings_and_is_named_once(): void {
		$schemas  = new class() implements DocumentSchemas {
			public function refusal( string $name, mixed $document ): ?string {
				return 'not an object';
			}
		};
		$accepted = new SettingsAcceptance( new DocumentProblems( $schemas ) );
		self::assertSame(
			array(
				null,
				array(
					array(
						'document' => Codes::SETTINGS,
						'code'     => Codes::SCHEMA,
						'path'     => '',
						'values'   => array( 'schema' => 'not an object' ),
					),
				),
			),
			$accepted->settled( array( 'schema_version' => 1 ), array( 'schema_version' => 1 ), null )
		);
	}

	public function test_a_field_refused_that_is_not_put_back_alone_refuses_the_settings_though_the_kit_has_it_right(): void {
		$schemas  = new class() implements DocumentSchemas {
			public function refusal( string $name, mixed $document ): ?string {
				return null;
			}
		};
		[ $saving, $problems ] = ( new SettingsAcceptance( new DocumentProblems( $schemas ) ) )->settled( array( 'schema_version' => 1, 'start_button' => 'yes' ), array( 'schema_version' => 1, 'start_button' => true ), null );
		self::assertNull( $saving );
		self::assertSame( array( 'start_button' ), array_column( $problems, 'path' ) );
	}
}
