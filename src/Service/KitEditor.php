<?php
/**
 * What the Build tab sends, checked and made into the kit's documents.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\LayoutDocument;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Notes;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\PictureDocument;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\PresetCheck;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Reading;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\RulesDocument;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\SettingsDocument;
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
 * @since 0.4.0
 */
final class KitEditor {

	/**
	 * The kit's four documents, by the names this service and the schemas know them by. Where each is stored is
	 * the caller's to know.
	 *
	 * @since 0.4.0
	 */
	public const SLOTS    = 'slots';
	public const RULES    = 'rules';
	public const PRESETS  = 'presets';
	public const ASSEMBLY = 'assembly';
	public const PICTURE  = 'picture';
	public const LAYOUT   = 'layout';

	/**
	 * The kit's settings from 1.2.0 on: the Builder page, the start button and the width guide (D-354). A new kit
	 * setting goes in this document, which the release before never reads, never as a new key in an older one.
	 *
	 * @since 1.2.0
	 */
	public const SETTINGS = 'settings';

	/**
	 * The picture's wheelbase anchor is outside what a deck has: 10 to 20 in.
	 *
	 * @since 0.7.0
	 */
	public const WHEELBASE_RANGE = 'picture_wheelbase_range';

	/**
	 * A width guide's row names a deck width outside 5 to 12 in (#114).
	 *
	 * @since 1.2.0
	 */
	public const GUIDE_WIDTH = 'width_guide_width_range';

	/**
	 * A width guide names a shoe size twice (#114).
	 *
	 * @since 1.2.0
	 */
	public const GUIDE_SHOE_TWICE = 'width_guide_shoe_twice';

	/**
	 * A wheel guide's row names a wheel size outside 40 to 90 mm (#134).
	 *
	 * @since 1.3.0
	 */
	public const WHEEL_SIZE = 'wheel_guide_size_range';

	/**
	 * The assembly time is not a count of business days or a range of them, the fewer first (#142).
	 *
	 * @since 1.2.0
	 */
	public const LEAD_DAYS_FORM = 'settings_lead_days_form';

	/**
	 * The assembly time names more than 60 business days (#142).
	 *
	 * @since 1.2.0
	 */
	public const LEAD_DAYS_RANGE = 'settings_lead_days_range';

	/**
	 * The settings' fields refused alone where wrong (D-385). The start button is a box, which is never wrong.
	 */
	private const OWN_FIELDS = array( 'width_guide', 'wheel_guide', 'builder_page', 'lead_days', 'slot_questions' );

	/**
	 * A document the domain read and its schema still refused. The schemas and the domain agree
	 * (`KitSchemasTest`), so this is a guard and not a path a person should meet.
	 *
	 * @since 0.4.0
	 */
	public const SCHEMA = 'document_schema';

	/**
	 * Presets were sent for a kit that has no slots that read, stored or sent.
	 *
	 * @since 0.4.0
	 */
	public const NO_SLOTS = 'presets_without_slots';

	/**
	 * The slots sent would be saved beside presets that are not being saved with them, and a stored preset names
	 * a slot they leave out, or leaves empty one a build must now have.
	 *
	 * @since 0.4.0
	 */
	public const LEAVE_PRESETS = 'slots_leave_presets';

	/**
	 * A preset names a part its slot does not take, or one the rules block beside the preset's other parts.
	 *
	 * @since 0.4.0
	 */
	public const NOT_IN_SLOT = 'preset_part_not_in_slot';
	public const BLOCKED     = 'preset_part_blocked';

	/**
	 * A note, not a refusal: parts in a slot that takes more than one unit have no set size, so R7 cannot say how
	 * many a build takes and they are not offered (D-062).
	 *
	 * @since 0.4.0
	 */
	public const SET_SIZE = 'set_size_missing';

	/**
	 * The settings name a Builder page the tab does not offer: not a published page that holds the kit's Builder
	 * block, nor the one the kit has (1.2.0, #113).
	 *
	 * @since 1.2.0
	 */
	public const BUILDER_PAGE = 'layout_builder_page_not_offered';

	/**
	 * The slots the rules read, which a new slot may be made as. Any other new slot gets its key from its label.
	 *
	 * @since 0.4.0
	 */
	public const KINDS = array( SlotKey::DECK, SlotKey::TRUCKS, SlotKey::WHEELS, SlotKey::RISERS, SlotKey::BEARINGS, SlotKey::HARDWARE, SlotKey::GRIP, SlotKey::SPACERS );

	/**
	 * What reads the documents.
	 *
	 * @var Reading
	 */
	private Reading $reading;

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
	 */
	public function __construct( Kits $kits, DocumentSchemas $schemas ) {
		$this->reading = new Reading( $schemas, self::OWN_FIELDS );
		$this->presets = new PresetCheck( $kits, $this->reading );
		$this->notes   = new Notes( $kits );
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
		[ $built, $asking ] = self::built( $sent, $stored, $separator );

		$problems = array();
		$inForce  = array();
		foreach ( array( self::SLOTS, self::RULES, self::ASSEMBLY, self::PICTURE, self::LAYOUT ) as $key ) {
			$inForce[ $key ] = $stored[ $key ] ?? null;
			if ( ! isset( $built[ $key ] ) ) {
				continue;
			}
			$found = $this->reading->problems( $key, $built[ $key ] );
			if ( array() === $found ) {
				$inForce[ $key ] = $built[ $key ];
			}
			$problems = array( ...$problems, ...$found );
		}
		// The settings are checked field by field, and nothing else of the kit is read beside them.
		$saving = null;
		if ( isset( $built[ self::SETTINGS ] ) ) {
			[ $saving, $found ] = $this->reading->settled( $built[ self::SETTINGS ], $stored[ self::SETTINGS ] ?? null, $pages );
			$problems           = array( ...$problems, ...$found );
		}

		$parts     = array();
		$unoffered = array();
		if ( is_array( $sent['presets'] ?? null ) ) {
			[ $presets, $found, $unoffered, $parts ] = $this->presets->check( $sent['presets'], $stored[ self::PRESETS ] ?? null, $inForce );
			if ( null !== $presets ) {
				$built[ self::PRESETS ] = $presets;
			}
			$problems = array( ...$problems, ...$found );
		}

		$slotsRefused = in_array( self::SLOTS, array_column( $problems, 'document' ), true );
		$problems     = array( ...$problems, ...self::leaving( $built, $stored[ self::PRESETS ] ?? null, $problems, $slotsRefused ) );

		// Slots refused keep the kit's questions: a new slot's key is made only once it is saved (D-652). Settings that
		// were not sent and change nothing else are not written.
		if ( null !== $asking && null !== $saving && $slotsRefused ) {
			$saving = Reading::kept( $saving, $stored[ self::SETTINGS ] ?? null, 'slot_questions' );
			if ( ! is_array( $sent['settings'] ?? null ) ) {
				$saving = null;
				unset( $built[ self::SETTINGS ] );
			}
		}

		[ $documents, $refused ] = self::sorted( $built, $problems, $saving );
		return new KitDraft( $documents, $refused, $problems, $this->notes->of( $inForce, $parts ), $unoffered );
	}

	/**
	 * The settings field a problem's path is in: its key before the first "." or "[", "width_guide" for
	 * "width_guide.rows[0].from" (D-385). The editor refuses that field alone, and the Build tab names it.
	 *
	 * @since 1.2.0
	 *
	 * @param string $path A problem's path in the settings.
	 */
	public static function fieldOf( string $path ): string {
		return (string) preg_replace( '/[.\[].*\z/s', '', $path );
	}

	/**
	 * A key for a new slot the rules do not read, from its label: lower-case letters, digits and underscores,
	 * starting with a letter, 32 at most. A label with nothing a key can hold gives `slot`.
	 *
	 * @since 0.4.0
	 * @api Kept for the update's request: the previous release's code may call it while this release's files are in
	 *      place (tests/Unit/PreviousContainerTest.php fails on a service method that is gone). SlotsDocument holds it.
	 *
	 * @param string $label The slot's label.
	 */
	public static function keyFrom( string $label ): string {
		return SlotsDocument::keyFrom( $label );
	}

	/**
	 * Each document sent, made by its translator, and the settings the slots' questions go in, or null where no slots
	 * were sent. Each slot's question (C1, D-652) is typed in its row and kept in the settings, by the key the row is
	 * saved with, so the slots document stays as 1.4.0 reads it. Settings not sent are the kit's, with the questions.
	 *
	 * @param array<mixed>                             $sent      The tab's fields.
	 * @param array<string, array<string, mixed>|null> $stored    The kit's documents as stored.
	 * @param string                                   $separator The shop's decimal separator.
	 * @return array{0: array<string, array<string, mixed>>, 1: array<string, mixed>|null}
	 */
	private static function built( array $sent, array $stored, string $separator ): array {
		$built     = array();
		$questions = null;
		if ( is_array( $sent['slots'] ?? null ) ) {
			$questions            = array();
			$built[ self::SLOTS ] = SlotsDocument::from( $sent['slots'], SlotsDocument::keysOf( $stored[ self::SLOTS ] ?? null ), $questions );
		}
		if ( is_array( $sent['rules'] ?? null ) ) {
			$built[ self::RULES ] = RulesDocument::from( $sent['rules'], $separator );
		}
		if ( is_array( $sent['assembly'] ?? null ) ) {
			$built[ self::ASSEMBLY ] = AssemblyFields::document( $sent['assembly'], $separator );
		}
		if ( is_array( $sent['picture'] ?? null ) ) {
			$built[ self::PICTURE ] = PictureDocument::from( $sent['picture'], $separator );
		}
		if ( is_array( $sent['layout'] ?? null ) ) {
			$built[ self::LAYOUT ] = LayoutDocument::from( $sent['layout'] );
		}
		if ( is_array( $sent['settings'] ?? null ) ) {
			$built[ self::SETTINGS ] = SettingsDocument::from( $sent['settings'], $stored[ self::SETTINGS ] ?? null, $separator );
		}
		if ( null === $questions ) {
			return array( $built, null );
		}
		$had    = $stored[ self::SETTINGS ] ?? array( 'schema_version' => 1 );
		$asking = $built[ self::SETTINGS ] ?? $had;
		unset( $asking['slot_questions'] );
		if ( array() !== $questions ) {
			$asking['slot_questions'] = $questions;
		}
		if ( isset( $built[ self::SETTINGS ] ) || $had !== $asking ) {
			$built[ self::SETTINGS ] = $asking;
		}
		return array( $built, $asking );
	}

	/**
	 * Slots that are to be saved beside presets that are not: the presets that stay are the stored ones, and the pair
	 * must still read, or the kit is one no shopper can open.
	 *
	 * @param array<string, array<string, mixed>>                                                      $built        The documents made.
	 * @param array<string, mixed>|null                                                                $staying      The presets as stored.
	 * @param list<array{document: string, code: string, path: string, values: array<string, string>}> $problems     What is wrong so far.
	 * @param bool                                                                                     $slotsRefused Whether the slots are refused.
	 * @return list<array{document: string, code: string, path: string, values: array<string, string>}>
	 */
	private static function leaving( array $built, ?array $staying, array $problems, bool $slotsRefused ): array {
		$presetsRefused = in_array( self::PRESETS, array_column( $problems, 'document' ), true );
		if ( ! isset( $built[ self::SLOTS ] ) || $slotsRefused || null === $staying || ( ! $presetsRefused && isset( $built[ self::PRESETS ] ) ) ) {
			return array();
		}
		try {
			// The slots and the presets alone are in question, so the rules are the defaults, which always read.
			Kit::fromDocuments( $built[ self::SLOTS ], RuleSettings::DEFAULTS, $staying, PresetCheck::NO_ASSEMBLY );
		} catch ( InvalidDocument ) {
			return array( Reading::problem( self::SLOTS, self::LEAVE_PRESETS, 'slots' ) );
		}
		return array();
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
			$documents[ self::SETTINGS ] = $saving;
		}
		return array( $documents, $refused );
	}
}
