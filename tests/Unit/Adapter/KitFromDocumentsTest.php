<?php
/**
 * A kit read from its documents.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\KitFromDocuments;
use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): each document its schema accepts, the optional three only where the kit has them, and a kit only
 * where the documents agree (D-099, S4-5).
 */
#[CoversClass( KitFromDocuments::class )]
final class KitFromDocumentsTest extends TestCase {

	/**
	 * The schemas, refusing the document named.
	 *
	 * @param list<string> $asked The documents asked about, filled.
	 */
	private static function schemas( string $refused, array &$asked ): DocumentSchemas {
		return new class( $refused, $asked ) implements DocumentSchemas {
			/**
			 * @param list<string> $asked The documents asked about.
			 */
			public function __construct( private string $refused, private array &$asked ) {}

			public function refusal( string $name, mixed $document ): ?string {
				$this->asked[] = $name;
				return $name === $this->refused ? 'refused' : null;
			}
		};
	}

	/**
	 * A kit's documents, with any replaced.
	 *
	 * @param array<string, array<string, mixed>|null> $changed The documents replaced, by meta key.
	 * @return array<string, array<string, mixed>|null>
	 */
	private static function documents( array $changed = array() ): array {
		return $changed + array(
			Options::META_KIT_SLOTS    => KitDocuments::slots(),
			Options::META_KIT_RULES    => KitDocuments::rules(),
			Options::META_KIT_PRESETS  => KitDocuments::presets(),
			Options::META_KIT_ASSEMBLY => KitDocuments::assembly(),
			Options::META_KIT_PICTURE  => null,
			Options::META_KIT_LAYOUT   => null,
			Options::META_KIT_SETTINGS => null,
		);
	}

	public function test_documents_the_schemas_accept_make_the_kit_and_the_optional_three_are_not_asked_about_unless_held(): void {
		$asked = array();

		$kit = KitFromDocuments::of( self::documents(), self::schemas( '', $asked ) );

		self::assertSame( array( 'deck', 'trucks', 'wheels', 'risers', 'bearings', 'hardware', 'grip' ), array_map( static fn( $slot ): string => $slot->key, array_values( $kit?->slots->all() ?? array() ) ) );
		self::assertSame( array( 'slots', 'rules', 'presets', 'assembly' ), $asked );
	}

	/**
	 * Each document's name and meta key.
	 *
	 * @return array<string, array{string, string}>
	 */
	public static function named(): array {
		$named = array();
		foreach ( Options::kitDocumentNames() as $name => $key ) {
			$named[ $name ] = array( $name, $key );
		}
		return $named;
	}

	#[DataProvider( 'named' )]
	public function test_a_document_its_schema_refuses_is_no_kit( string $name, string $key ): void {
		$asked = array();

		self::assertNull( KitFromDocuments::of( self::documents( array( $key => array( 'schema_version' => 1 ) ) ), self::schemas( $name, $asked ) ) );
		self::assertSame( $name, $asked[ count( $asked ) - 1 ] ?? null, 'the first refusal ends it' );
	}

	// The 1.14.0 audit's TUNIT-17: every schema passes these, so it is the kit that cannot read them: a version it
	// does not know, or presets that pick from a slot the kit does not have.
	#[DataProvider( 'named' )]
	public function test_documents_every_schema_passes_and_the_kit_cannot_read_are_no_kit( string $name, string $key ): void {
		$asked     = array();
		$disagrees = 'presets' === $name
			? array(
				'schema_version' => 1,
				'presets'        => array(
					array(
						'key'   => 'p',
						'label' => 'P',
						'picks' => array( 'sail' => 1 ),
					),
				),
			)
			: array( 'schema_version' => 99 );

		self::assertNull( KitFromDocuments::of( self::documents( array( $key => $disagrees ) ), self::schemas( '', $asked ) ) );
		self::assertContains( $name, $asked, 'its schema was asked and passed it: the kit is what refused it' );
	}
}
