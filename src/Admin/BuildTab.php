<?php
/**
 * The Build tab on a kit's product screen.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Assembly;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Cards;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\CardTitles;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Fields;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Fresh;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\HeldDocuments;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\KeptRefusal;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\ThreeCard;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\WheelGuideCard;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\WidthGuideCard;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Layout;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Page;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Picture;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\PostedTab;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\NamedProducts;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\NamedTerms;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Presets;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\RefusalPlaces;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Rules;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Save;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Slots;
use CreativeBranding\SkateboardBuilder\Admin\Form\KitAssets;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\Form\Mount;
use CreativeBranding\SkateboardBuilder\Front\BuilderPlace;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\KitEditor;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Service\UnsavedTypes;
use CreativeBranding\SkateboardBuilder\Support\KitType;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A kit's slots, rules, presets and assembly settings, on a tab of its product data box (spec: Admin, The kit's
 * Build tab). The tab sends fields, `Service\KitEditor` makes them the kit's documents and says what is wrong,
 * and what passes goes onto the product WooCommerce is about to write, so it is stored with the same save. A section
 * that is refused is not saved: the notices name each problem with a link to its field, and the tab shows the section
 * once more as it was typed.
 *
 * Only a kit's screen holds the fields. Any other product's form gets a sentence in their place, so the tab adds
 * nothing to a form that is already long (issue #23).
 *
 * From 1.5.0 the tab's form is drawn inside the admin kit (docs/ADMIN-KIT.md, D-609), which DataForm stands in front
 * of in a card per section: Slots open, the rest shut with a summary, and a card with a refusal opened. Slots and
 * Presets are shown in their cards as the server draws them, with WooCommerce's own searches. The form with no
 * script is the page, as it was.
 *
 * From 1.6.0 each card is a class of its own in `Admin\BuildTab`, with the save path and the refusal wording apart
 * from the drawing (D-895, D-1061). This class keeps the tab, its panel and its save's hook, and puts the cards in order.
 *
 * @since 0.4.0
 */
final class BuildTab {

	/**
	 * The panel's ID, which the tab opens and the screen's script finds.
	 *
	 * @since 0.4.0
	 */
	public const PANEL = 'cbuild_build';

	/**
	 * The name the tab's fields are sent under.
	 *
	 * @since 0.4.0
	 */
	public const FIELD = 'cbuild_kit';

	/**
	 * The panel's last field. PHP keeps the first `max_input_vars` fields of a form and drops the rest with no error,
	 * and a field that is not sent reads as a choice: a rule off, a slot or a preset gone. A post without this one was
	 * cut short, and none of it is saved (Claude in Cowork's review of milestone 4, D-122).
	 */
	public const END = 'end';

	/**
	 * The tab's script, built from assets/src/admin/build-tab.ts, runs after these of the product screen's: jQuery UI's
	 * sortable drags a slot's row, WooCommerce's searches are drawn, so the script names each by its label (#200),
	 * WooCommerce's product screen shows the tabs, and the media library's modal chooses a preset's photo (D-252). The
	 * admin kit loads it, on a kit's screen alone (D-609).
	 */
	private const SCRIPT_AFTER = array( 'jquery', 'jquery-ui-sortable', 'wp-a11y', 'wc-enhanced-select', 'wc-admin-product-meta-boxes', 'media-views' );

	/**
	 * The form's id, which the admin kit's mount carries.
	 */
	private const FORM = 'cbuild-kit-build';

	/**
	 * The tab's style handle, the plugin's own (D-450).
	 */
	private const STYLE = 'cbuild-build-tab';

	/**
	 * The kit's documents as the tab shows them, by name, once sections() has read them.
	 *
	 * @var array<string, array<mixed>>
	 */
	private array $shown = array();

	/**
	 * What was not saved, as sections() read it: each problem's field, its sentence, and its sentence without the
	 * field's name, for the admin kit's summary, which names the field itself (D-609).
	 *
	 * @var list<array{field: string, text: string, said: string}>
	 */
	private array $kept = array();

	/**
	 * Constructor.
	 *
	 * @since 0.4.0
	 *
	 * @param KitEditor    $editor   Checks what is sent.
	 * @param ShopSettings $settings The shop's settings, for what a new kit's assembly starts from.
	 */
	public function __construct( private KitEditor $editor, private ShopSettings $settings ) {}

	/**
	 * Which pages hold a kit's builder, for the Builder page (1.2.0, #113): none in a copy an earlier release's
	 * container built, whose tab has no Builder page and keeps the kit's as it is (D-208).
	 *
	 * @var BuilderPlace|null
	 */
	private ?BuilderPlace $place = null;

	/**
	 * The same tab, with the Builder page (#113, D-348). Only this release's container calls it (D-208).
	 *
	 * @since 1.2.0
	 *
	 * @param BuilderPlace $place Which pages hold a kit's builder.
	 */
	public function withPlace( BuilderPlace $place ): self {
		$tab        = clone $this;
		$tab->place = $place;
		return $tab;
	}

	/**
	 * The types the shop takes that no editor saves, for the Your own graphic switch (#294): none in a copy an earlier
	 * release's container built, which says nothing of it (D-208).
	 *
	 * @var UnsavedTypes|null
	 */
	private ?UnsavedTypes $editors = null;

	/**
	 * The types `$editors` gave, once a panel: the Layout card is built for the page with no script and for the admin
	 * kit, and the editors are asked once (#294's lane audit, 5, D-2733).
	 *
	 * @var list<GraphicType>|null
	 */
	private ?array $unsaved = null;

	/**
	 * The same tab, saying beside the Your own graphic switch where no image editor of the site can save a type the
	 * shop takes (#294, D-2731). Only this release's container calls it (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param UnsavedTypes $editors The types the shop takes that no editor saves.
	 */
	public function withEditors( UnsavedTypes $editors ): self {
		$tab          = clone $this;
		$tab->editors = $editors;
		return $tab;
	}

	/**
	 * Style the tab and load its script.
	 *
	 * @since 0.4.0
	 */
	public function styles(): void {
		InlineStyles::add( self::STYLE, array(), InlineStyles::BUILD_TAB );
		// The script and the admin kit, on a kit's screen alone: any other product's tab holds no field (D-609). A
		// product saved as a kit for the first time is shown again, as one.
		global $post;
		$product = $post instanceof WP_Post ? wc_get_product( $post->ID ) : null;
		if ( ! $product instanceof WC_Product || ! KitType::is( $product ) ) {
			return;
		}
		// A preset's Photo opens the media library's modal, whose scripts come before this one (D-252).
		wp_enqueue_media();
		// A checkout that was never built has no script; the tab saves without it, and the zip is checked for it.
		KitAssets::enqueue( 'build-tab', CBUILD_PATH, CBUILD_URL, self::SCRIPT_AFTER );
	}

	/**
	 * The tab, on kits alone.
	 *
	 * @since 0.4.0
	 *
	 * @param array<mixed> $tabs The product data box's tabs.
	 * @return array<mixed>
	 */
	public function tab( array $tabs ): array {
		// Drawn for who can save it: the save below takes nothing from anyone else.
		if ( ! Capability::held() ) {
			return $tabs;
		}
		$tabs[ self::PANEL ] = array(
			'label'    => __( 'Build', 'creative-skateboard-builder' ),
			'target'   => self::PANEL,
			'class'    => array_map( static fn( string $type ): string => 'show_if_' . $type, Options::productTypes() ),
			'priority' => 15,
		);
		return $tabs;
	}

	/**
	 * The tab's panel, for the product on the screen.
	 *
	 * @since 0.4.0
	 */
	public function panel(): void {
		global $product_object;
		if ( ! $product_object instanceof WC_Product || ! Capability::held() ) {
			return;
		}
		$marker   = self::FIELD . '[' . self::END . ']';
		$sections = KitType::is( $product_object ) ? $this->sections( $product_object ) : array();
		// The admin kit stands in front of the sections, which are its form with no script (D-609).
		$mount = array() === $sections ? array( '', '' ) : array( Mount::open( $this->form( $product_object->get_id() ) ), Mount::close() );
		include CBUILD_PATH . 'templates/admin/build-tab.php';
	}

	/**
	 * Save the tab into the kit WooCommerce is about to write.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $product The product.
	 */
	public function save( mixed $product ): void {
		// Any code can fire the hook, so the capability is checked here as well as by WooCommerce.
		if ( ! $product instanceof WC_Product || ! KitType::is( $product ) || ! Capability::held() ) {
			return;
		}
		$sent = PostedTab::read();
		if ( null === $sent ) {
			return;
		}
		( new Save( $this->editor, $this->place ) )->save( $product, $sent );
	}

	/**
	 * The tab's sections, each with its groups of fields.
	 *
	 * @param WC_Product $product The kit.
	 * @return list<array{id: string, title: string, intro: string, refused: bool, problems: list<array{error: string, field: string, text: string}>, groups: list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>, hidden?: bool, remove?: string}>, add: string}>
	 */
	private function sections( WC_Product $product ): array {
		$stored                 = HeldDocuments::of( $product );
		[ $refused, $problems ] = KeptRefusal::take( $product->get_id() );
		[ $listed, $errors ]    = $this->listed( $problems );

		// A kit never saved as one, with no slots stored, is new: its 3D view starts ticked (D-476). Every kit a shop sells
		// has its slots stored, so one saved before 1.4.0 keeps the 3D view off, settings row or none.
		$unsaved = ! isset( $stored[ Codes::SLOTS ] );
		$shown   = array();
		foreach ( array_keys( Options::kitDocumentNames() ) as $name ) {
			$typed          = $refused[ $name ] ?? null;
			$shown[ $name ] = is_array( $typed ) ? $typed : ( $stored[ $name ] ?? Fresh::document( $name, $unsaved, $this->settings->terms()->assembly ) );
		}
		$this->shown = $shown;
		$known       = array_column( Cards::rows( $stored[ Codes::SLOTS ] ?? null, 'slots' ), 'key' );
		// Every product the Slots and Presets cards name, read together before they draw (ALL-A-2, D-2970).
		_prime_post_caches( NamedProducts::ids( $shown[ Codes::SLOTS ], $shown[ Codes::PRESETS ] ), true, true );
		// And every term the Slots card names: a slot's one category, brand or value no longer asks a query of its own
		// (the 1.11.0 audit's ALL-A-6, D-3313).
		_prime_term_caches( NamedTerms::ids( $shown[ Codes::SLOTS ] ) );

		$sections = array();
		foreach ( $this->groups( $shown, $known, $product->get_id(), new Fields( $errors ) ) as $name => $section ) {
			// The settings document (1.2.0, D-354) is shown in three sections: the Builder page and the start button in
			// Layout, the width guide in a section of its own, and the assembly time in Assembly (#142). Each lists the
			// problems in its own fields, and is shown as typed where the settings were refused for one of them.
			$own      = Cards::GUIDE === $name || Cards::WHEELS === $name;
			$problems = $own ? array() : ( $listed[ $name ] ?? array() );
			$typed    = isset( $refused[ $name ] );
			if ( Codes::LAYOUT === $name || $own || Codes::ASSEMBLY === $name ) {
				$own      = array_values( array_filter( $listed[ Codes::SETTINGS ] ?? array(), static fn( array $problem ): bool => Cards::home( $problem['field'] ) === $name ) );
				$problems = array( ...$problems, ...$own );
				$typed    = $typed || ( isset( $refused[ Codes::SETTINGS ] ) && array() !== $own );
			}
			$sections[] = array(
				'id'       => Cards::IDS . '-' . $name,
				'title'    => $section[0],
				'intro'    => $section[1],
				'refused'  => $typed,
				'problems' => $problems,
				'groups'   => $section[2],
				'add'      => Cards::GUIDE === $name ? __( 'Add a row', 'creative-skateboard-builder' ) : '',
			);
		}
		return $sections;
	}

	/**
	 * The problems kept from the save, by the document they are in, as each section lists them, and what was not saved,
	 * by the ID of the field or of the row it belongs to: the ID of the sentence that says why. What was not saved is
	 * kept for the admin kit's form as well.
	 *
	 * @param array<mixed> $problems The problems the save kept.
	 * @return array{array<string, list<array{error: string, field: string, text: string}>>, array<string, string>}
	 */
	private function listed( array $problems ): array {
		$errors     = array();
		$this->kept = array();
		$listed     = array();
		foreach ( $problems as $problem ) {
			if ( is_array( $problem ) && is_string( $problem['document'] ?? null ) && is_string( $problem['field'] ?? null ) && is_string( $problem['error'] ?? null ) && is_string( $problem['text'] ?? null ) ) {
				$this->kept[]                     = array(
					'field' => $problem['field'],
					'text'  => $problem['text'],
					'said'  => is_string( $problem['said'] ?? null ) ? $problem['said'] : $problem['text'],
				);
				$errors[ $problem['field'] ]    ??= $problem['error'];
				$listed[ $problem['document'] ][] = array(
					'error' => $problem['error'],
					'field' => $problem['field'],
					'text'  => $problem['text'],
				);
			}
		}
		return array( $listed, $errors );
	}

	/**
	 * Each section's heading, its introduction and its groups of fields, by its name, in the tab's order.
	 *
	 * @param array<string, array<mixed>> $shown  The kit's documents as the tab shows them.
	 * @param list<mixed>                 $known  The keys the stored kit's slots have.
	 * @param int                         $kit    The kit's ID.
	 * @param Fields                      $fields Draws the fields, with what was not saved.
	 * @return array<string, array{string, string, list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>, hidden?: bool, remove?: string}>}>
	 */
	private function groups( array $shown, array $known, int $kit, Fields $fields ): array {
		$settings = $shown[ Codes::SETTINGS ];
		return array(
			Codes::SLOTS    => array(
				CardTitles::of( Codes::SLOTS ),
				__( 'The parts a build is made of, in the order the builder asks for them. The deck comes first, since every other part is checked against it. What may fill a slot: a product in every category and brand named here that also has each attribute value named, and any product named itself. A slot\'s key is made when it is first saved and does not change, since builds and orders store it.', 'creative-skateboard-builder' ),
				( new Slots( $fields ) )->groups( $shown[ Codes::SLOTS ], $known, Presets::naming( $shown[ Codes::PRESETS ] ), self::questions( $settings ) ),
			),
			Codes::RULES    => array(
				CardTitles::of( Codes::RULES ),
				__( 'What the builder checks before it offers a part. A rule that is off checks nothing. A measurement takes a decimal or a fraction: 0.25 or 1/4.', 'creative-skateboard-builder' ),
				( new Rules( $fields ) )->groups( $shown[ Codes::RULES ] ),
			),
			Codes::PRESETS  => array(
				CardTitles::of( Codes::PRESETS ),
				__( 'Up to six builds a shopper can start from. Each is saved only when its parts are ones its slots take and the rules let them go together. Leave a preset\'s name and parts empty to have none.', 'creative-skateboard-builder' ),
				( new Presets( $fields ) )->groups( $shown[ Codes::PRESETS ], $shown[ Codes::SLOTS ], $shown[ Codes::LAYOUT ] ),
			),
			Codes::ASSEMBLY => array(
				CardTitles::of( Codes::ASSEMBLY ),
				__( 'What the shop charges to put a build together, and what the shopper is told of it.', 'creative-skateboard-builder' ),
				( new Assembly( $fields ) )->groups( $shown[ Codes::ASSEMBLY ], $settings ),
			),
			Codes::PICTURE  => array(
				CardTitles::of( Codes::PICTURE ),
				__( 'How the picture of a build stacks its parts, seen from underneath with the nose up. Layer 1 is drawn first, at the bottom. A part with no layer image shows its labelled photo instead.', 'creative-skateboard-builder' ),
				( new Picture( $fields ) )->groups( $shown[ Codes::PICTURE ], $shown[ Codes::SLOTS ] ),
			),
			Codes::LAYOUT   => array(
				CardTitles::of( Codes::LAYOUT ),
				__( 'How the builder is laid out on a desktop, which search its steps use, and where shoppers find it. A phone always shows the board above the step.', 'creative-skateboard-builder' ),
				$this->layout( $fields )->groups( $shown[ Codes::LAYOUT ], $settings, $kit ),
			),
			Cards::GUIDE    => array(
				WidthGuideCard::title(),
				__( 'Under the deck step\'s question "What width do you ride?", "Not sure of your width?" opens a table of shoe sizes and the deck widths each rides.', 'creative-skateboard-builder' ),
				( new WidthGuideCard( $fields ) )->groups( $settings ),
			),
			Cards::WHEELS   => array(
				WheelGuideCard::title(),
				__( 'Before the first step, "Help me choose" asks where the shopper skates and recommends wheels in these sizes, and its suggested builds have them. Leave a style empty for the builder\'s sizes, from published wheel guides.', 'creative-skateboard-builder' ),
				( new WheelGuideCard( $fields ) )->groups( $settings ),
			),
		);
	}

	/**
	 * The Layout card, with the Builder page where this release's container gave the tab its place (D-208).
	 *
	 * @param Fields $fields Draws the fields, with what was not saved.
	 */
	private function layout( Fields $fields ): Layout {
		$this->unsaved ??= $this->editors?->unsaved() ?? array();
		return new Layout( $fields, null === $this->place ? null : new Page( $fields, $this->place ), $this->unsaved );
	}

	/**
	 * The tab's form, as the admin kit describes it (D-609; docs/research/admin-ux-2026.md, "2. The kit's Build tab"): a
	 * card per section, in the tab's order, Slots open and the rest shut with what they hold, and a card with a refusal
	 * opened. Slots and Presets are shown as the server draws them, since their fields are WooCommerce's own searches,
	 * which DataForm can't draw yet; the rest is DataForm's, each field writing into the control the tab drew for it,
	 * which keeps its id. It reads what sections() read.
	 *
	 * @param int $kit The kit's ID.
	 */
	private function form( int $kit ): Form {
		$shown    = $this->shown;
		$settings = $shown[ Codes::SETTINGS ] ?? array();
		$cards    = array(
			Slots::form(),
			Rules::form( $shown[ Codes::RULES ] ?? array() ),
			Presets::form( $shown[ Codes::PRESETS ] ?? null ),
			Assembly::form( $shown[ Codes::ASSEMBLY ] ?? array(), $settings ),
			Picture::form( $shown[ Codes::PICTURE ] ?? array(), $shown[ Codes::SLOTS ] ?? array() ),
			$this->layout( new Fields() )->form( $shown[ Codes::LAYOUT ] ?? array(), $settings, $kit ),
			ThreeCard::form( $settings ),
			WidthGuideCard::form( $settings ),
			WheelGuideCard::form( $settings ),
		);
		$form     = Form::of(
			self::FORM,
			array_merge( ...array_column( $cards, 'fields' ) ),
			array_column( $cards, 'card' )
		);
		return $form->failed( RefusalPlaces::onForm( $form, $this->kept ) )->listedByHost();
	}

	/**
	 * Each slot's question in the settings to show, by the slot's key (C1, D-652). Anything else there is passed over.
	 *
	 * @param array<mixed>|null $settings The settings document to show.
	 * @return array<string, string>
	 */
	private static function questions( ?array $settings ): array {
		$asked = array();
		foreach ( is_array( $settings['slot_questions'] ?? null ) ? $settings['slot_questions'] : array() as $key => $question ) {
			if ( is_string( $question ) ) {
				$asked[ (string) $key ] = $question;
			}
		}
		return $asked;
	}
}
