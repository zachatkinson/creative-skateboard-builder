<?php
/**
 * What the Build tab sends, checked and made into the kit's documents: the editor, its fakes and the documents it is handed.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;
use CreativeBranding\SkateboardBuilder\Service\KitDraft;
use CreativeBranding\SkateboardBuilder\Service\KitEditor;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;

/**
 * What the Build tab sends, checked and made into the kit's documents: the editor, its fakes and the documents it is handed.
 */
trait KitEditorFixture {

	private const SLOTS    = Codes::SLOTS;

	private const RULES    = Codes::RULES;

	private const PRESETS  = Codes::PRESETS;

	private const ASSEMBLY = Codes::ASSEMBLY;

	private InMemoryKits $kits;

	/**
	 * What the schemas refuse, by the document's name: none unless a test says so.
	 *
	 * @var array<string, string>
	 */
	private array $schemaRefuses = array();

	private KitEditor $editor;

	protected function setUp(): void {
		$this->kits = new InMemoryKits();
		// Each slot's sources are one category, numbered from 1 in the kit's order, and these are its parts.
		$this->kits->found = array(
			'1' => array( Builds::deck(), Builds::deck( '8.0', 101 ) ),
			'2' => array( Builds::truck( '149' ), Builds::truck( '129' ) ),
			'3' => array( Builds::wheel( '54' ) ),
			'4' => array( Builds::riser( '0.125' ) ),
			'5' => array( Builds::bearings() ),
			'6' => array( Builds::bolts() ),
			'7' => array( Builds::grip() ),
		);
		$refuses           = &$this->schemaRefuses;
		$this->editor      = new KitEditor(
			$this->kits,
			new class( $refuses ) implements DocumentSchemas {
				/**
				 * @param array<string, string> $refuses What to refuse.
				 */
				public function __construct( private array &$refuses ) {}
				public function refusal( string $key, mixed $document ): ?string {
					return $this->refuses[ $key ] ?? null;
				}
			}, new ShopFit()
		);
	}

	/**
	 * The stored documents of the spec's kit, each slot with its category.
	 *
	 * @return array<string, array<string, mixed>|null>
	 */
	private static function stored(): array {
		$slots = KitDocuments::slots();
		foreach ( array_keys( $slots['slots'] ) as $at ) {
			$slots['slots'][ $at ]['sources'] = array( 'categories' => array( $at + 1 ) );
		}
		return array(
			self::SLOTS    => $slots,
			self::RULES    => KitDocuments::rules(),
			self::PRESETS  => KitDocuments::presets(),
			self::ASSEMBLY => KitDocuments::assembly(),
		);
	}

	/**
	 * The tab as it would send the stored kit back unchanged: every value text, as a form sends it.
	 *
	 * @return array<string, mixed>
	 */
	private static function sent(): array {
		$rows = array();
		foreach ( self::stored()[ self::SLOTS ]['slots'] as $at => $slot ) {
			$row = array(
				'key'        => $slot['key'],
				'label'      => $slot['label'],
				'help'       => '',
				'units'      => (string) $slot['units'],
				'categories' => array( (string) ( $at + 1 ) ),
			);
			if ( $slot['required'] ) {
				$row['required'] = '1';
			}
			$rows[] = $row;
		}
		return array(
			'slots'    => $rows,
			'rules'    => array(
				'r1' => array(
					'enabled'         => '1',
					'range_tolerance' => '0',
					'axle_fit'        => '0.25',
					'axle_warn'       => '0.5',
				),
				'r2' => array( 'enabled' => '1' ),
				'r3' => array(
					'enabled' => '1',
					'limits'  => array(
						'low'  => '53',
						'mid'  => '56',
						'high' => '56',
					),
					'risers'  => array(
						array(
							'over'  => '2',
							'riser' => '0.25',
						),
						array(
							'over'  => '6',
							'riser' => '0.5',
						),
					),
				),
				'r4' => array( 'enabled' => '1' ),
				'r5' => array( 'enabled' => '1' ),
				'r6' => array(
					'enabled'      => '1',
					'check_length' => '1',
				),
			),
			'presets'  => array(),
			'assembly' => array(
				'default_on'     => '1',
				'fee'            => '0',
				'lead_time'      => '',
				'returns_notice' => '',
			),
		);
	}

	/**
	 * Each problem as `document code path`.
	 *
	 * @return list<string>
	 */
	private static function problems( KitDraft $draft ): array {
		return array_map( static fn( array $problem ): string => $problem['document'] . ' ' . $problem['code'] . ' ' . $problem['path'], $draft->problems );
	}
}
