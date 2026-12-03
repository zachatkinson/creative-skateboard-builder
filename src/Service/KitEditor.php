<?php
/**
 * What the Build tab sends, checked and made into the kit's documents.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\DocumentProblems;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\LayoutDocument;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Notes;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\PictureDocument;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\PresetCheck;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\PresetsDocument;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\RulesDocument;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\SettingsAcceptance;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\SettingsDocument;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\SlotQuestions;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\SlotsDocument;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Build tab's sections become the kit's documents here (spec: Admin, The kit's Build tab). Each is
 * built from what was typed, read by the domain, which says what is wrong and where, and then held to its schema.
 * One that fails is not saved and the rest are. Presets are held to the slots and rules that will be in force once
 * the save is done, and are saved only when the rules accept every one. The tab, and anything else that edits a
 * kit, calls this one service; it stores nothing itself.
 *
 * It drives the draft and holds nothing else: the documents' names and codes are `KitEditor\Codes`, what is wrong with
 * a document `DocumentProblems`, which settings are saved `SettingsAcceptance`, the slots' questions `SlotQuestions`,
 * and the presets against the kit `PresetCheck` (the 1.6.0 cohesion review's §1.4, D-1182).
 *
 * @since 0.4.0
 */
final class KitEditor {

	/**
	 * The kit's slots document, as 1.6.0 named it here. The documents' names and the problems' codes below are each
	 * `KitEditor\Codes`' since 1.7.0 (D-1182), and the slots' kinds `KitEditor\SlotsDocument::KINDS`.
	 *
	 * @since 0.4.0
	 * @api 1.6.0's Build tab (BuildTab, Cards, Presets, Refusals, Save, Slots) and Sentences read these constants, and
	 *      a request that began on 1.6.0 still runs them on this release's KitEditor (D-208, D-1610). They go in 1.8.0.
	 */
	public const SLOTS = Codes::SLOTS;

	/**
	 * `Codes::RULES`.
	 *
	 * @api As `SLOTS`.
	 */
	public const RULES = Codes::RULES;

	/**
	 * `Codes::PRESETS`.
	 *
	 * @api As `SLOTS`.
	 */
	public const PRESETS = Codes::PRESETS;

	/**
	 * `Codes::ASSEMBLY`.
	 *
	 * @api As `SLOTS`.
	 */
	public const ASSEMBLY = Codes::ASSEMBLY;

	/**
	 * `Codes::PICTURE`.
	 *
	 * @api As `SLOTS`.
	 */
	public const PICTURE = Codes::PICTURE;

	/**
	 * `Codes::LAYOUT`.
	 *
	 * @api As `SLOTS`.
	 */
	public const LAYOUT = Codes::LAYOUT;

	/**
	 * `Codes::SETTINGS`.
	 *
	 * @api As `SLOTS`.
	 */
	public const SETTINGS = Codes::SETTINGS;

	/**
	 * `Codes::WHEELBASE_RANGE`.
	 *
	 * @api As `SLOTS`.
	 */
	public const WHEELBASE_RANGE = Codes::WHEELBASE_RANGE;

	/**
	 * `Codes::GUIDE_WIDTH`.
	 *
	 * @api As `SLOTS`.
	 */
	public const GUIDE_WIDTH = Codes::GUIDE_WIDTH;

	/**
	 * `Codes::GUIDE_SHOE_TWICE`.
	 *
	 * @api As `SLOTS`.
	 */
	public const GUIDE_SHOE_TWICE = Codes::GUIDE_SHOE_TWICE;

	/**
	 * `Codes::WHEEL_SIZE`.
	 *
	 * @api As `SLOTS`.
	 */
	public const WHEEL_SIZE = Codes::WHEEL_SIZE;

	/**
	 * `Codes::LEAD_DAYS_FORM`.
	 *
	 * @api As `SLOTS`.
	 */
	public const LEAD_DAYS_FORM = Codes::LEAD_DAYS_FORM;

	/**
	 * `Codes::LEAD_DAYS_RANGE`.
	 *
	 * @api As `SLOTS`.
	 */
	public const LEAD_DAYS_RANGE = Codes::LEAD_DAYS_RANGE;

	/**
	 * `Codes::NO_SLOTS`.
	 *
	 * @api As `SLOTS`.
	 */
	public const NO_SLOTS = Codes::NO_SLOTS;

	/**
	 * `Codes::LEAVE_PRESETS`.
	 *
	 * @api As `SLOTS`.
	 */
	public const LEAVE_PRESETS = Codes::LEAVE_PRESETS;

	/**
	 * `Codes::NOT_IN_SLOT`.
	 *
	 * @api As `SLOTS`.
	 */
	public const NOT_IN_SLOT = Codes::NOT_IN_SLOT;

	/**
	 * `Codes::BLOCKED`.
	 *
	 * @api As `SLOTS`.
	 */
	public const BLOCKED = Codes::BLOCKED;

	/**
	 * `Codes::BUILDER_PAGE`.
	 *
	 * @api As `SLOTS`.
	 */
	public const BUILDER_PAGE = Codes::BUILDER_PAGE;

	/**
	 * `SlotsDocument::KINDS`.
	 *
	 * @api As `SLOTS`.
	 */
	public const KINDS = SlotsDocument::KINDS;

	/**
	 * What is wrong with a document.
	 *
	 * @var DocumentProblems
	 */
	private DocumentProblems $problems;

	/**
	 * Which settings are saved.
	 *
	 * @var SettingsAcceptance
	 */
	private SettingsAcceptance $settings;

	/**
	 * What holds the presets to the kit.
	 *
	 * @var PresetCheck
	 */
	private PresetCheck $presets;

	/**
	 * What notes the kit as it will stand.
	 *
	 * @var Notes
	 */
	private Notes $notes;

	/**
	 * Constructor.
	 *
	 * @since 0.4.0
	 *
	 * @param Kits            $kits    Finds the parts a slot's sources take.
	 * @param DocumentSchemas $schemas The documents' schemas.
	 * @param ShopFit         $fit     The shop's one fit engine, from 1.7.0 (S2-22, D-1630); one of its own when built with 1.6.0's arguments.
	 */
	public function __construct( Kits $kits, DocumentSchemas $schemas, private ShopFit $fit = new ShopFit() ) {
		$this->problems = new DocumentProblems( $schemas );
		$this->settings = new SettingsAcceptance( $this->problems );
		$this->presets  = new PresetCheck( $kits, $this->problems, $this->fit->engine );
		$this->notes    = new Notes( $kits, $this->fit->engine );
	}

	/**
	 * Sort what was sent. A section that was not sent, or is not a list of fields, is left as it is stored.
	 *
	 * @since 0.4.0
	 *
	 * @param array<mixed>                             $sent      The tab's fields: `slots`, `rules`, `presets` and `assembly`.
	 * @param array<string, array<string, mixed>|null> $stored    The kit's documents as stored, by name; null where there is none.
	 * @param string                                   $separator The shop's decimal separator.
	 * @param list<int>|null                           $pages     The pages the settings' Builder page may be, from
	 *                                                            1.2.0: those that hold the kit's Builder block. The
	 *                                                            one it has is kept too. Null checks none.
	 */
	public function draft( array $sent, array $stored, string $separator = '.', ?array $pages = null ): KitDraft {
		[ $built, $questions ] = self::built( $sent, $stored, $separator );
		$asking                = null;
		if ( null !== $questions ) {
			[ $built, $asking ] = SlotQuestions::into( $built, $stored[ Codes::SETTINGS ] ?? null, $questions );
		}
		$presets = $built[ Codes::PRESETS ] ?? null;
		unset( $built[ Codes::PRESETS ] );

		$problems = array();
		$inForce  = array();
		foreach ( array( Codes::SLOTS, Codes::RULES, Codes::ASSEMBLY, Codes::PICTURE, Codes::LAYOUT ) as $key ) {
			$inForce[ $key ] = $stored[ $key ] ?? null;
			if ( ! isset( $built[ $key ] ) ) {
				continue;
			}
			$found = $this->problems->problems( $key, $built[ $key ] );
			if ( array() === $found ) {
				$inForce[ $key ] = $built[ $key ];
			}
			$problems = array( ...$problems, ...$found );
		}
		// The settings are checked field by field, and nothing else of the kit is read beside them.
		$saving = null;
		if ( isset( $built[ Codes::SETTINGS ] ) ) {
			[ $saving, $found ] = $this->settings->settled( $built[ Codes::SETTINGS ], $stored[ Codes::SETTINGS ] ?? null, $pages );
			$problems           = array( ...$problems, ...$found );
		}

		$parts     = array();
		$unoffered = array();
		if ( null !== $presets ) {
			[ $keeping, $found, $unoffered, $parts ] = $this->presets->check( $presets, $stored[ Codes::PRESETS ] ?? null, $inForce );
			if ( null !== $keeping ) {
				$built[ Codes::PRESETS ] = $keeping;
			}
			$problems = array( ...$problems, ...$found );
		}

		$slotsRefused = in_array( Codes::SLOTS, array_column( $problems, 'document' ), true );
		$problems     = array( ...$problems, ...PresetCheck::leaving( $built, $stored[ Codes::PRESETS ] ?? null, $problems, $slotsRefused ) );

		// Slots refused keep the kit's questions: a new slot's key is made only once it is saved (D-652). Settings that
		// were not sent and change nothing else are not written.
		if ( null !== $asking && null !== $saving && $slotsRefused ) {
			$saving = SlotQuestions::whenSlotsRefused( $saving, $stored[ Codes::SETTINGS ] ?? null, is_array( $sent['settings'] ?? null ) );
			if ( null === $saving ) {
				unset( $built[ Codes::SETTINGS ] );
			}
		}

		[ $documents, $refused ] = self::sorted( $built, $problems, $saving );
		return new KitDraft( $documents, $refused, $problems, $this->notes->of( $inForce, $parts ), $unoffered );
	}

	/**
	 * The settings field a problem's path is in.
	 *
	 * @since 1.2.0
	 * @api Kept for the update's request: the previous release's code may call it while this release's files are in
	 *      place (tests/Unit/PreviousContainerTest.php fails on a service method that is gone). `Codes` holds it.
	 *
	 * @param string $path A problem's path in the settings.
	 */
	public static function fieldOf( string $path ): string {
		return Codes::fieldOf( $path );
	}

	/**
	 * Each document sent, made by its translator, and the slots' questions, or null where no slots were sent. A section
	 * that was not sent, or is not a list of fields, makes no document.
	 *
	 * @param array<mixed>                             $sent      The tab's fields.
	 * @param array<string, array<string, mixed>|null> $stored    The kit's documents as stored.
	 * @param string                                   $separator The shop's decimal separator.
	 * @return array{0: array<string, array<string, mixed>>, 1: array<string, string>|null}
	 */
	private static function built( array $sent, array $stored, string $separator ): array {
		$built     = array();
		$questions = null;
		if ( is_array( $sent['slots'] ?? null ) ) {
			$questions             = array();
			$built[ Codes::SLOTS ] = SlotsDocument::from( $sent['slots'], SlotsDocument::keysOf( $stored[ Codes::SLOTS ] ?? null ), $questions );
		}
		$translators = array(
			Codes::RULES    => static fn( array $fields ): array => RulesDocument::from( $fields, $separator ),
			Codes::ASSEMBLY => static fn( array $fields ): array => AssemblyFields::document( $fields, $separator ),
			Codes::PICTURE  => static fn( array $fields ): array => PictureDocument::from( $fields, $separator ),
			Codes::LAYOUT   => static fn( array $fields ): array => LayoutDocument::from( $fields ),
			Codes::SETTINGS => static fn( array $fields ): array => SettingsDocument::from( $fields, $stored[ Codes::SETTINGS ] ?? null, $separator ),
			Codes::PRESETS  => static fn( array $fields ): array => PresetsDocument::from( $fields ),
		);
		foreach ( $translators as $key => $translate ) {
			if ( is_array( $sent[ $key ] ?? null ) ) {
				$built[ $key ] = $translate( $sent[ $key ] );
			}
		}
		return array( $built, $questions );
	}

	/**
	 * The documents to save and the ones refused. The settings' fields that read are saved beside the ones refused,
	 * which keep what the kit has (D-385).
	 *
	 * @param array<string, array<string, mixed>>                                                      $built    The documents made.
	 * @param list<array{document: string, code: string, path: string, values: array<string, string>}> $problems What is wrong.
	 * @param array<string, mixed>|null                                                                $saving   The settings to save, or none.
	 * @return array{0: array<string, array<string, mixed>>, 1: array<string, array<string, mixed>>}
	 */
	private static function sorted( array $built, array $problems, ?array $saving ): array {
		$documents = array();
		$refused   = array();
		foreach ( $built as $key => $document ) {
			if ( in_array( $key, array_column( $problems, 'document' ), true ) ) {
				$refused[ $key ] = $document;
			} else {
				$documents[ $key ] = $document;
			}
		}
		if ( null !== $saving ) {
			$documents[ Codes::SETTINGS ] = $saving;
		}
		return array( $documents, $refused );
	}
}
