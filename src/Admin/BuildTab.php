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
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Fields;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Guides;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Layout;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Page;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Picture;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Presets;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Refusals;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Rules;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Save;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Slots;
use CreativeBranding\SkateboardBuilder\Admin\Form\Assets;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\Form\Mount;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;
use CreativeBranding\SkateboardBuilder\Front\BuilderPlace;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\KitEditor;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\StoredKit;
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
	 * The tab's styles, on a handle of the plugin's own beside WooCommerce's admin style sheet. WooCommerce floats a field's label into a column
	 * 150 pixels wide, which these labels do not fit, least of all at phone width or in translation, so each label
	 * stands above its field. Then a row's outline, a slot's card with its 24 pixel moves, a group's heading 34 pixels
	 * high, and the list of what was not saved.
	 */
	private const STYLES = '.cbuild-kit .cbuild-kit-group{margin:0 12px 12px;padding:0 0 8px;border:1px solid #c3c4c7}'
		. '.cbuild-kit .cbuild-kit-group>legend:not(.screen-reader-text){float:none;width:auto;margin:0;margin-inline-start:8px;padding:0 4px;font-weight:600}'
		. '.cbuild-kit h3{margin:0;padding:12px}'
		. '.cbuild-kit p.form-field{margin:0;padding:6px 12px!important}'
		. '.cbuild-kit p.form-field label{float:none;display:block;width:auto;margin:0 0 4px}'
		. '.cbuild-kit p.form-field input.checkbox{float:none;margin:0;margin-inline-end:6px}'
		. '.cbuild-kit p.form-field input.checkbox+label{display:inline}'
		. '.cbuild-kit p.form-field .short,.cbuild-kit p.form-field .select2-container{float:none;max-width:30em;box-sizing:border-box}'
		// The full width is for every field but a list that takes one option. Select2 sets its box's width inline.
		. '.cbuild-kit p.form-field .short:not(select:not([multiple])),.cbuild-kit p.form-field .select2-container{width:100%!important}'
		// A list cannot wrap its option: one is as wide as its longest option, 30em at the least, up to the field's
		// width, so no option is cut short where there is room (the walkthrough of M12, finding 9; D-387). Its
		// selector outranks WooCommerce's widths for the panel's fields, 0,4,1 at most, without a forced priority.
		. '.cbuild-kit p.form-field select.short:not([multiple]){width:auto;min-width:min(30em,100%);max-width:100%}'
		// WooCommerce floats every list in a fieldset of the panel (`.options_group fieldset ul`), and with it the list a
		// search for several holds, which then spilled out of its box over the next field (#200).
		. '.cbuild-kit p.form-field .select2-selection__rendered{float:none}'
		. '.cbuild-kit p.form-field .description{display:block;clear:both;margin:4px 0 0}'
		// A slot is a card as DataForm draws one, closed to one line: the handle and its two arrows, 24 pixel targets
		// (WCAG 2.5.8), at the heading's start, and the heading itself the fold's summary, its label and how many a build
		// takes, with DataForm's chevron at its end (the admin styling research's Should 5, D-1065).
		. '.cbuild-kit .options_group fieldset.cbuild-kit-slot{position:relative;margin:0 12px 8px;padding:0;border:1px solid #dbdbdb;border-radius:8px;min-inline-size:0}'
		. '.cbuild-kit .cbuild-kit-slot>.cbuild-kit-moves{position:absolute;inset-block-start:0;inset-inline-start:0;z-index:1;display:flex;gap:4px;align-items:center;block-size:48px;margin:0;padding:0 8px}'
		. '.cbuild-kit-handle{cursor:move;inline-size:24px;block-size:24px;font-size:20px;line-height:24px;text-align:center;color:#757575}'
		. '.cbuild-kit-move{display:inline-flex;align-items:center;justify-content:center;inline-size:24px;block-size:24px;margin:0;padding:0;border:0;border-radius:2px;background:none;color:var(--wp-admin-theme-color,#3858e9);cursor:pointer}'
		. '.cbuild-kit-move:hover:not(:disabled){background:#f0f0f0}'
		. '.cbuild-kit-move:focus-visible{outline:2px solid var(--wp-admin-theme-color,#3858e9);outline-offset:0}'
		. '.cbuild-kit-move:disabled{color:#949494;cursor:default}'
		. '.cbuild-kit .cbuild-kit-slot>.cbuild-kit-fold>summary{display:flex;align-items:center;gap:8px;min-block-size:48px;box-sizing:border-box;padding:12px 16px;list-style:none}'
		. '.cbuild-kit .cbuild-kit-row>.cbuild-kit-fold>summary{padding-inline-start:104px}'
		. '.cbuild-kit .cbuild-kit-slot>.cbuild-kit-fold>summary::-webkit-details-marker{display:none}'
		. '.cbuild-kit-slot__name{flex:1 1 auto;min-inline-size:0}'
		. '.cbuild-kit-slot__count{font-weight:400;color:#757575;white-space:nowrap}'
		. '.cbuild-kit .cbuild-kit-slot>.cbuild-kit-fold>summary::after{content:"";flex:none;inline-size:8px;block-size:8px;margin-inline:4px;border:solid currentColor;border-width:0 1.5px 1.5px 0;transform:translateY(-2px) rotate(45deg)}'
		. '.cbuild-kit .cbuild-kit-slot>.cbuild-kit-fold[open]>summary::after{transform:translateY(2px) rotate(-135deg)}'
		. '.cbuild-kit .cbuild-kit-slot>.cbuild-kit-fold[open]>summary{border-block-end:1px solid #dbdbdb}'
		// A phone drags nothing with jQuery UI, which hears no touch, so the handle goes and the label has its room.
		. '@media (max-width:782px){.cbuild-kit .cbuild-kit-slot .cbuild-kit-handle{display:none}.cbuild-kit .cbuild-kit-row>.cbuild-kit-fold>summary{padding-inline-start:76px}}'
		. '.cbuild-kit-problems{margin:0 12px 12px;padding:8px 12px;border-inline-start:4px solid #d63638;background:#fcf0f1}'
		// A field not saved is marked where it is, in WordPress's error red and twice as thick, so it is seen apart from
		// the fields that saved by its border's weight as well as its colour (WCAG 1.4.1, 3.3.1; D-386). Focus keeps
		// WordPress's own ring.
		. '.cbuild-kit [aria-invalid="true"]:not(:focus){border-color:#d63638;box-shadow:0 0 0 1px #d63638}'
		. '.cbuild-kit summary{padding:8px 12px;cursor:pointer;font-weight:600}'
		// A section the admin kit shows in its card as drawn (D-609): the card's heading names it, and the card is its box.
		. '.cbuild-kit .cbuild-form__drawn>.options_group{border:0;padding:0}'
		. '.cbuild-kit .cbuild-form__drawn>.options_group>h3{display:none}';

	/**
	 * Fields that take more than one line.
	 */
	private const LINES = array( 'help', 'returns_notice' );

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
	 * Style the tab and load its script.
	 *
	 * @since 0.4.0
	 */
	public function styles(): void {
		// A handle of the plugin's own with no file, not one another enqueues: WordPress prints what is added to it
		// and asks for nothing (D-450).
		wp_register_style( self::STYLE, false, array(), CBUILD_VERSION );
		wp_add_inline_style( self::STYLE, self::STYLES );
		wp_enqueue_style( self::STYLE );
		// The script and the admin kit, on a kit's screen alone: any other product's tab holds no field (D-609). A
		// product saved as a kit for the first time is shown again, as one.
		global $post;
		$product = $post instanceof WP_Post ? wc_get_product( $post->ID ) : null;
		if ( ! $product instanceof WC_Product || ! $product->is_type( Options::PRODUCT_TYPE_KIT ) ) {
			return;
		}
		// A preset's Photo opens the media library's modal, whose scripts come before this one (D-252).
		wp_enqueue_media();
		// A checkout that was never built has no script; the tab saves without it, and the zip is checked for it.
		Assets::enqueue( 'build-tab', CBUILD_PATH, CBUILD_URL, self::SCRIPT_AFTER );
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
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return $tabs;
		}
		$tabs[ self::PANEL ] = array(
			'label'    => __( 'Build', 'creative-skateboard-builder' ),
			'target'   => self::PANEL,
			'class'    => array( 'show_if_' . Options::PRODUCT_TYPE_KIT ),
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
		if ( ! $product_object instanceof WC_Product || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$marker   = self::FIELD . '[' . self::END . ']';
		$sections = $product_object->is_type( Options::PRODUCT_TYPE_KIT ) ? $this->sections( $product_object ) : array();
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
		if ( ! $product instanceof WC_Product || ! $product->is_type( Options::PRODUCT_TYPE_KIT ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce checks woocommerce_meta_nonce before it fires this hook (includes/admin/class-wc-admin-meta-boxes.php:228).
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitised in clean().
		$sent = isset( $_POST[ self::FIELD ] ) && is_array( $_POST[ self::FIELD ] ) ? self::clean( wp_unslash( $_POST[ self::FIELD ] ) ) : null;
		// phpcs:enable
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
		$stored = StoredKit::named( $product );
		$kept   = get_transient( Save::transient( $product->get_id() ) );
		delete_transient( Save::transient( $product->get_id() ) );
		$refused             = is_array( $kept ) && is_array( $kept['refused'] ?? null ) ? $kept['refused'] : array();
		[ $listed, $errors ] = $this->listed( is_array( $kept ) && is_array( $kept['problems'] ?? null ) ? $kept['problems'] : array() );

		// A kit never saved as one, with no slots stored, is new: its 3D view starts ticked (D-476). Every kit a shop sells
		// has its slots stored, so one saved before 1.4.0 keeps the 3D view off, settings row or none.
		$unsaved = ! isset( $stored[ KitEditor::SLOTS ] );
		$shown   = array();
		foreach ( array_keys( Options::kitDocumentNames() ) as $name ) {
			$typed          = $refused[ $name ] ?? null;
			$shown[ $name ] = is_array( $typed ) ? $typed : ( $stored[ $name ] ?? $this->fresh( $name, $unsaved ) );
		}
		$this->shown = $shown;
		$known       = array_column( Cards::rows( $stored[ KitEditor::SLOTS ] ?? null, 'slots' ), 'key' );

		$sections = array();
		foreach ( $this->groups( $shown, $known, $product->get_id(), new Fields( $errors ) ) as $name => $section ) {
			// The settings document (1.2.0, D-354) is shown in three sections: the Builder page and the start button in
			// Layout, the width guide in a section of its own, and the assembly time in Assembly (#142). Each lists the
			// problems in its own fields, and is shown as typed where the settings were refused for one of them.
			$own      = Cards::GUIDE === $name || Cards::WHEELS === $name;
			$problems = $own ? array() : ( $listed[ $name ] ?? array() );
			$typed    = isset( $refused[ $name ] );
			if ( KitEditor::LAYOUT === $name || $own || KitEditor::ASSEMBLY === $name ) {
				$own      = array_values( array_filter( $listed[ KitEditor::SETTINGS ] ?? array(), static fn( array $problem ): bool => Cards::home( $problem['field'] ) === $name ) );
				$problems = array( ...$problems, ...$own );
				$typed    = $typed || ( isset( $refused[ KitEditor::SETTINGS ] ) && array() !== $own );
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
		$settings = $shown[ KitEditor::SETTINGS ];
		$guides   = new Guides( $fields );
		return array(
			KitEditor::SLOTS    => array(
				__( 'Slots', 'creative-skateboard-builder' ),
				__( 'The parts a build is made of, in the order the builder asks for them. The deck comes first, since every other part is checked against it. What may fill a slot: a product in every category and brand named here that also has each attribute value named, and any product named itself. A slot\'s key is made when it is first saved and does not change, since builds and orders store it.', 'creative-skateboard-builder' ),
				( new Slots( $fields ) )->groups( $shown[ KitEditor::SLOTS ], $known, Presets::naming( $shown[ KitEditor::PRESETS ] ), self::questions( $settings ) ),
			),
			KitEditor::RULES    => array(
				__( 'Rules', 'creative-skateboard-builder' ),
				__( 'What the builder checks before it offers a part. A rule that is off checks nothing. A measurement takes a decimal or a fraction: 0.25 or 1/4.', 'creative-skateboard-builder' ),
				( new Rules( $fields ) )->groups( $shown[ KitEditor::RULES ] ),
			),
			KitEditor::PRESETS  => array(
				__( 'Presets', 'creative-skateboard-builder' ),
				__( 'Up to six builds a shopper can start from. Each is saved only when its parts are ones its slots take and the rules let them go together. Leave a preset\'s name and parts empty to have none.', 'creative-skateboard-builder' ),
				( new Presets( $fields ) )->groups( $shown[ KitEditor::PRESETS ], $shown[ KitEditor::SLOTS ], $shown[ KitEditor::LAYOUT ] ),
			),
			KitEditor::ASSEMBLY => array(
				__( 'Assembly', 'creative-skateboard-builder' ),
				__( 'What the shop charges to put a build together, and what the shopper is told of it.', 'creative-skateboard-builder' ),
				( new Assembly( $fields ) )->groups( $shown[ KitEditor::ASSEMBLY ], $settings ),
			),
			KitEditor::PICTURE  => array(
				__( 'Picture', 'creative-skateboard-builder' ),
				__( 'How the picture of a build stacks its parts, seen from underneath with the nose up. Layer 1 is drawn first, at the bottom. A part with no layer image shows its labelled photo instead.', 'creative-skateboard-builder' ),
				( new Picture( $fields ) )->groups( $shown[ KitEditor::PICTURE ], $shown[ KitEditor::SLOTS ] ),
			),
			KitEditor::LAYOUT   => array(
				__( 'Layout', 'creative-skateboard-builder' ),
				__( 'How the builder is laid out on a desktop, which search its steps use, and where shoppers find it. A phone always shows the board above the step.', 'creative-skateboard-builder' ),
				$this->layout( $fields )->groups( $shown[ KitEditor::LAYOUT ], $settings, $kit ),
			),
			Cards::GUIDE        => array(
				__( 'Width guide', 'creative-skateboard-builder' ),
				__( 'Under the deck step\'s question "What width do you ride?", "Not sure of your width?" opens a table of shoe sizes and the deck widths each rides.', 'creative-skateboard-builder' ),
				$guides->width( $settings ),
			),
			Cards::WHEELS       => array(
				__( 'Wheel guide', 'creative-skateboard-builder' ),
				__( 'Before the first step, "Help me choose" asks where the shopper skates and recommends wheels in these sizes, and its ready builds have them. Leave a style empty for the builder\'s sizes, from published wheel guides.', 'creative-skateboard-builder' ),
				$guides->wheels( $settings ),
			),
		);
	}

	/**
	 * The Layout card, with the Builder page where this release's container gave the tab its place (D-208).
	 *
	 * @param Fields $fields Draws the fields, with what was not saved.
	 */
	private function layout( Fields $fields ): Layout {
		return new Layout( $fields, null === $this->place ? null : new Page( $fields, $this->place ) );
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
		$settings = $shown[ KitEditor::SETTINGS ] ?? array();
		$cards    = array(
			Slots::form(),
			Rules::form( $shown[ KitEditor::RULES ] ?? array() ),
			Presets::form( $shown[ KitEditor::PRESETS ] ?? null ),
			Assembly::form( $shown[ KitEditor::ASSEMBLY ] ?? array(), $settings ),
			Picture::form( $shown[ KitEditor::PICTURE ] ?? array(), $shown[ KitEditor::SLOTS ] ?? array() ),
			$this->layout( new Fields() )->form( $shown[ KitEditor::LAYOUT ] ?? array(), $settings, $kit ),
			Guides::widthForm( $settings ),
			Guides::wheelsForm( $settings ),
		);
		$form     = Form::of(
			self::FORM,
			array_merge( ...array_column( $cards, 'fields' ) ),
			array_column( $cards, 'card' )
		);
		return $form->failed( Refusals::onForm( $form, $this->kept ) )->listedByHost();
	}

	/**
	 * What a new kit's tab starts from: the seven parts of a complete, the rules as seeded, no presets, and assembly
	 * as the shop's settings have it for a new kit, and from 1.4.0 the 3D view on where the kit is new (D-476).
	 *
	 * @param string $name    The document's name.
	 * @param bool   $unsaved Whether the kit has none of its tab saved: no slots stored.
	 * @return array<string, mixed>
	 */
	private function fresh( string $name, bool $unsaved = false ): array {
		return match ( true ) {
			KitEditor::RULES === $name    => RuleSettings::DEFAULTS,
			KitEditor::ASSEMBLY === $name => $this->settings->terms()->assembly,
			// On for new kits, Zach said on 26 Nov (D-476).
			KitEditor::SETTINGS === $name && $unsaved => array(
				'schema_version' => 1,
				'view_3d'        => true,
			),
			in_array( $name, array( KitEditor::PICTURE, KitEditor::LAYOUT, KitEditor::SETTINGS ), true ) => array( 'schema_version' => 1 ),
			KitEditor::SLOTS === $name    => Slots::fresh(),
			default                       => array(),
		};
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

	/**
	 * What was sent, each value as plain text. A field that takes lines keeps them.
	 *
	 * @param mixed $value What was sent, unslashed.
	 * @param bool  $lines Whether the value may hold more than one line.
	 * @return ($value is array ? array<mixed> : string)
	 */
	private static function clean( mixed $value, bool $lines = false ): array|string {
		if ( is_array( $value ) ) {
			$cleaned = array();
			foreach ( $value as $key => $inner ) {
				$cleaned[ $key ] = self::clean( $inner, in_array( $key, self::LINES, true ) );
			}
			return $cleaned;
		}
		if ( ! is_string( $value ) ) {
			return '';
		}
		return $lines ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
	}
}
