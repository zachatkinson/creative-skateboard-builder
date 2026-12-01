<?php
/**
 * The Build tab on a kit's product screen.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\Form\Assets;
use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\Form\Mount;
use CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle;
use CreativeBranding\SkateboardBuilder\Domain\Guide\WheelGuide;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Assembly;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Preset;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitLayout;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SizeGuide;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Front\BuilderPlace;
use CreativeBranding\SkateboardBuilder\Front\WidthGuide;
use CreativeBranding\SkateboardBuilder\Front\Words;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\KitEditor;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\StoredKit;
use WC_Admin_Meta_Boxes;
use WC_Product;
use WP_Post;
use WP_Term;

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
 * Presets are shown in their cards as the server draws them, with WooCommerce's own search fields. The form with no
 * script is the page, as it was.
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
	 * The prefix of every control's ID. After it come the document's name and the field's path in the document, so
	 * a problem's path leads to its field.
	 */
	private const IDS = 'cbuild-kit';

	/**
	 * The board's views that include the 3D view, as the admin kit names them for a field shown only with it (D-690).
	 */
	private const SOLID = array( '3d', 'both' );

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
	 * stands above its field. Then a row's outline, its buttons in a line with targets 30 pixels high, a group's
	 * heading 34 pixels high, and the list of what was not saved.
	 */
	private const STYLES = '.cbuild-kit .cbuild-kit-group{margin:0 12px 12px;padding:0 0 8px;border:1px solid #c3c4c7}'
		. '.cbuild-kit .cbuild-kit-group>legend{float:none;width:auto;margin:0;margin-inline-start:8px;padding:0 4px;font-weight:600}'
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
		. '.cbuild-kit-moves{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:0;padding:8px 12px}'
		. '.cbuild-kit-moves .button{min-height:30px}'
		. '.cbuild-kit-handle{cursor:move;padding:6px}'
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
	 * How long a refused section is kept as typed, in seconds: until the screen is next shown, and an hour at most.
	 */
	private const KEPT = 3600;

	/**
	 * How many empty rows the riser suggestions end with.
	 */
	private const SPARE = 2;

	/**
	 * Fields that take more than one line.
	 */
	private const LINES = array( 'help', 'returns_notice' );

	/**
	 * The width guide's section, which is kept in the settings document (1.2.0, #114, D-354): its name after the prefix
	 * of every control's ID, as a problem's path gives it.
	 */
	private const GUIDE = 'settings-width_guide';

	/**
	 * The wheel guide's section, kept in the settings document (1.3.0, #134): its name after the prefix of every
	 * control's ID, as a problem's path gives it.
	 */
	private const WHEELS = 'settings-wheel_guide';

	/**
	 * The assembly time's field, kept in the settings document (1.2.0, #142) and shown in the Assembly section beside
	 * the lead time: its name after the prefix of every control's ID.
	 */
	private const DAYS = 'settings-lead_days';

	/**
	 * What was not saved, by the ID of the field or of the row it belongs to: the ID of the sentence that says why.
	 *
	 * @var array<string, string>
	 */
	private array $errors = array();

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
		if ( is_array( $sent['slots'] ?? null ) ) {
			// A row ticked to be removed is not sent on.
			$sent['slots'] = array_filter( $sent['slots'], static fn( mixed $row ): bool => ! is_array( $row ) || '' === ( $row['remove'] ?? '' ) );
		}
		if ( is_array( $sent['picture'] ?? null ) ) {
			$sent['picture']['layers'] = self::layers( $sent['picture']['layers'] ?? null );
		}

		$whole = '1' === ( $sent[ self::END ] ?? '' );
		unset( $sent[ self::END ] );

		$stored = StoredKit::named( $product );
		$draft  = $this->editor->draft( $sent, $stored, wc_get_price_decimal_separator(), $this->place?->pages( $product->get_id() ) );
		if ( ! $whole ) {
			// Cut short on its way here: nothing is saved, and what did arrive is kept as typed.
			$text     = __( 'The Build tab was not saved, since only part of this product\'s form reached the server. PHP\'s max_input_vars setting caps how many fields one save may send. Ask the host to raise it, then save again.', 'creative-skateboard-builder' );
			$typed    = array_replace( $draft->documents, $draft->refused );
			$problems = array();
			foreach ( array_keys( $typed ) as $name ) {
				$problems[] = array(
					'document' => $name,
					'field'    => self::section( $name ),
					'error'    => self::IDS . '-error-cut-' . $name,
					'text'     => $text,
				);
			}
			self::notice( self::PANEL, $text );
			PartlySaved::mark();
			set_transient(
				self::kept( $product->get_id() ),
				array(
					'refused'  => $typed,
					'problems' => $problems,
				),
				self::KEPT
			);
			return;
		}
		$keys = Options::kitDocumentNames();
		foreach ( $draft->documents as $name => $document ) {
			StoredKit::write( $product, $keys[ $name ], $document );
		}

		// The kit as the owner now sees it: what was saved, what was refused as typed, and what was left alone.
		$shown    = array_replace( $stored, $draft->documents, $draft->refused );
		$problems = array();
		foreach ( array_keys( $draft->refused ) as $name ) {
			if ( KitEditor::SETTINGS === $name && isset( $draft->documents[ $name ] ) ) {
				// The rest of the settings was saved: each field refused is named alone, and leads to itself (D-385).
				foreach ( self::refusedFields( $draft->problems ) as $field => $path ) {
					self::notice( self::id( KitEditor::SETTINGS, $path ), self::refusedField( $field ) );
				}
				continue;
			}
			self::notice( self::first( $name, $draft->problems ), self::refused( $name ) );
		}
		foreach ( $draft->problems as $at => $problem ) {
			$field      = self::id( $problem['document'], $problem['path'] );
			$text       = self::problem( $problem, $shown );
			$problems[] = array(
				'document' => $problem['document'],
				'field'    => $field,
				'error'    => self::IDS . '-error-' . $at,
				'text'     => $text,
				'said'     => self::said( $problem, $shown ),
			);
			self::notice( $field, $text );
		}
		if ( array() !== $draft->refused || array() !== $draft->problems ) {
			PartlySaved::mark();
		}
		if ( self::typedOver( $sent ) ) {
			self::notice(
				self::IDS . '-' . self::GUIDE . '-plugins',
				__( 'Width guide: the rows you typed were not saved, since "Use the builder\'s rows" is ticked. Untick it and save again to keep them.', 'creative-skateboard-builder' )
			);
		}
		foreach ( $draft->unoffered as $kept ) {
			$part = (int) ( $kept['values']['part'] ?? 0 );
			self::notice(
				self::id( KitEditor::PRESETS, $kept['path'] ),
				sprintf(
					/* translators: 1: a preset's name. 2: a product's name. 3: a slot's label, such as Trucks. */
					__( '%1$s holds %2$s, which the %3$s slot doesn\'t offer now. The preset is kept as it is, and its tile says so until the part is offered again.', 'creative-skateboard-builder' ),
					$kept['values']['preset'] ?? '',
					self::products( array( $part ) )[ $part ] ?? '',
					self::slotLabel( $shown, $kept['values']['slot'] ?? '' )
				)
			);
		}
		foreach ( $draft->notes as $note ) {
			$row = array_search( $note['slot'], array_column( self::rows( $shown[ KitEditor::SLOTS ] ?? null, 'slots' ), 'key' ), true );
			self::notice(
				self::IDS . '-slots' . ( false === $row ? '' : '-' . $row . '-units' ),
				sprintf(
					/* translators: 1: a number of parts. 2: a slot's label, such as Wheels. */
					_n(
						'%1$d part the %2$s slot takes has no set size, so the builder cannot tell how many a build needs and does not offer it. Fill in Number in a set on its Part specs.',
						'%1$d parts the %2$s slot takes have no set size, so the builder cannot tell how many a build needs and does not offer them. Fill in Number in a set on their Part specs.',
						$note['count'],
						'creative-skateboard-builder'
					),
					$note['count'],
					self::slotLabel( $shown, $note['slot'] )
				)
			);
		}

		$kept = self::kept( $product->get_id() );
		if ( array() === $draft->refused ) {
			delete_transient( $kept );
		} else {
			set_transient(
				$kept,
				array(
					'refused'  => $draft->refused,
					'problems' => $problems,
				),
				self::KEPT
			);
		}
	}

	/**
	 * The tab's sections, each with its groups of fields.
	 *
	 * @param WC_Product $product The kit.
	 * @return list<array{id: string, title: string, intro: string, refused: bool, problems: list<array{error: string, field: string, text: string}>, groups: list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>, hidden?: bool, remove?: string}>, add: string}>
	 */
	private function sections( WC_Product $product ): array {
		$stored = StoredKit::named( $product );
		$kept   = get_transient( self::kept( $product->get_id() ) );
		delete_transient( self::kept( $product->get_id() ) );
		$refused  = is_array( $kept ) && is_array( $kept['refused'] ?? null ) ? $kept['refused'] : array();
		$problems = is_array( $kept ) && is_array( $kept['problems'] ?? null ) ? $kept['problems'] : array();

		$this->errors = array();
		$this->kept   = array();
		$listed       = array();
		foreach ( $problems as $problem ) {
			if ( is_array( $problem ) && is_string( $problem['document'] ?? null ) && is_string( $problem['field'] ?? null ) && is_string( $problem['error'] ?? null ) && is_string( $problem['text'] ?? null ) ) {
				$this->kept[]                        = array(
					'field' => $problem['field'],
					'text'  => $problem['text'],
					'said'  => is_string( $problem['said'] ?? null ) ? $problem['said'] : $problem['text'],
				);
				$this->errors[ $problem['field'] ] ??= $problem['error'];
				$listed[ $problem['document'] ][]    = array(
					'error' => $problem['error'],
					'field' => $problem['field'],
					'text'  => $problem['text'],
				);
			}
		}

		// A kit never saved as one, with no slots stored, is new: its 3D view starts ticked (D-476). Every kit a shop sells
		// has its slots stored, so one saved before 1.4.0 keeps the 3D view off, settings row or none.
		$unsaved = ! isset( $stored[ KitEditor::SLOTS ] );
		$shown   = array();
		foreach ( array_keys( Options::kitDocumentNames() ) as $name ) {
			$typed          = $refused[ $name ] ?? null;
			$shown[ $name ] = is_array( $typed ) ? $typed : ( $stored[ $name ] ?? $this->fresh( $name, $unsaved ) );
		}
		$this->shown = $shown;
		$known       = array_column( self::rows( $stored[ KitEditor::SLOTS ] ?? null, 'slots' ), 'key' );

		$sections = array();
		foreach ( array(
			KitEditor::SLOTS    => array(
				__( 'Slots', 'creative-skateboard-builder' ),
				__( 'The parts a build is made of, in the order the builder asks for them. The deck comes first, since every other part is checked against it. What may fill a slot: a product in every category and brand named here that also has each attribute value named, and any product named itself. A slot\'s key is made when it is first saved and does not change, since builds and orders store it.', 'creative-skateboard-builder' ),
				$this->slots( $shown[ KitEditor::SLOTS ], $known, self::naming( $shown[ KitEditor::PRESETS ] ), self::questions( $shown[ KitEditor::SETTINGS ] ?? null ) ),
			),
			KitEditor::RULES    => array(
				__( 'Rules', 'creative-skateboard-builder' ),
				__( 'What the builder checks before it offers a part. A rule that is off checks nothing. A measurement takes a decimal or a fraction: 0.25 or 1/4.', 'creative-skateboard-builder' ),
				$this->rules( $shown[ KitEditor::RULES ] ),
			),
			KitEditor::PRESETS  => array(
				__( 'Presets', 'creative-skateboard-builder' ),
				__( 'Up to six builds a shopper can start from. Each is saved only when its parts are ones its slots take and the rules let them go together. Leave a preset\'s name and parts empty to have none.', 'creative-skateboard-builder' ),
				$this->presets( $shown[ KitEditor::PRESETS ], $shown[ KitEditor::SLOTS ], $shown[ KitEditor::LAYOUT ] ),
			),
			KitEditor::ASSEMBLY => array(
				__( 'Assembly', 'creative-skateboard-builder' ),
				__( 'What the shop charges to put a build together, and what the shopper is told of it.', 'creative-skateboard-builder' ),
				$this->assembly( $shown[ KitEditor::ASSEMBLY ], $shown[ KitEditor::SETTINGS ] ),
			),
			KitEditor::PICTURE  => array(
				__( 'Picture', 'creative-skateboard-builder' ),
				__( 'How the picture of a build stacks its parts, seen from underneath with the nose up. Layer 1 is drawn first, at the bottom. A part with no layer image shows its labelled photo instead.', 'creative-skateboard-builder' ),
				$this->picture( $shown[ KitEditor::PICTURE ], $shown[ KitEditor::SLOTS ] ),
			),
			KitEditor::LAYOUT   => array(
				__( 'Layout', 'creative-skateboard-builder' ),
				__( 'How the builder is laid out on a desktop, which search its steps use, and where shoppers find it. A phone always shows the board above the step.', 'creative-skateboard-builder' ),
				$this->layout( $shown[ KitEditor::LAYOUT ], $shown[ KitEditor::SETTINGS ], $product->get_id() ),
			),
			self::GUIDE         => array(
				__( 'Width guide', 'creative-skateboard-builder' ),
				__( 'Under the deck step\'s question "What width do you ride?", "Not sure of your width?" opens a table of shoe sizes and the deck widths each rides.', 'creative-skateboard-builder' ),
				$this->guide( $shown[ KitEditor::SETTINGS ] ),
			),
			self::WHEELS        => array(
				__( 'Wheel guide', 'creative-skateboard-builder' ),
				__( 'Before the first step, "Help me choose" asks where the shopper skates and recommends wheels in these sizes, and its ready builds have them. Leave a style empty for the builder\'s sizes, from published wheel guides.', 'creative-skateboard-builder' ),
				$this->wheels( $shown[ KitEditor::SETTINGS ] ),
			),
		) as $name => $section ) {
			// The settings document (1.2.0, D-354) is shown in three sections: the Builder page and the start button in
			// Layout, the width guide in a section of its own, and the assembly time in Assembly (#142). Each lists the
			// problems in its own fields, and is shown as typed where the settings were refused for one of them.
			$own      = self::GUIDE === $name || self::WHEELS === $name;
			$problems = $own ? array() : ( $listed[ $name ] ?? array() );
			$typed    = isset( $refused[ $name ] );
			if ( KitEditor::LAYOUT === $name || $own || KitEditor::ASSEMBLY === $name ) {
				$own      = array_values( array_filter( $listed[ KitEditor::SETTINGS ] ?? array(), static fn( array $problem ): bool => self::home( $problem['field'] ) === $name ) );
				$problems = array( ...$problems, ...$own );
				$typed    = $typed || ( isset( $refused[ KitEditor::SETTINGS ] ) && array() !== $own );
			}
			$sections[] = array(
				'id'       => self::IDS . '-' . $name,
				'title'    => $section[0],
				'intro'    => $section[1],
				'refused'  => $typed,
				'problems' => $problems,
				'groups'   => $section[2],
				'add'      => self::GUIDE === $name ? __( 'Add a row', 'creative-skateboard-builder' ) : '',
			);
		}
		return $sections;
	}

	/**
	 * The slots' rows, and an empty one for a new slot while the kit has room.
	 *
	 * @param array<mixed>                $document The slots document to show.
	 * @param list<mixed>                 $known    The keys the stored kit's slots have.
	 * @param array<string, list<string>> $named    The names of the presets that name each slot, by its key.
	 * @param array<string, string>       $asked    Each slot's question, by its key, from the settings (C1, D-652).
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}>
	 */
	private function slots( array $document, array $known, array $named, array $asked ): array {
		$rows = self::rows( $document, 'slots' );
		if ( count( $rows ) < Slots::MAX ) {
			$rows[] = array( 'units' => 1 );
		}
		$kinds  = array( '' => __( 'Something else', 'creative-skateboard-builder' ) ) + self::kinds();
		$groups = array();
		foreach ( $rows as $at => $row ) {
			$id      = self::IDS . '-slots-' . $at;
			$name    = self::FIELD . '[slots][' . $at . ']';
			$key     = self::text( $row, 'key' );
			$label   = self::text( $row, 'label' );
			$sources = is_array( $row['sources'] ?? null ) ? $row['sources'] : array();
			$new     = '' === $key && '' === $label;
			$fields  = array( $this->field( $id . '-hidden-key', $name . '[key]', '', 'hidden', $key ) );
			if ( ! in_array( $key, $known, true ) ) {
				$fields[] = $this->field(
					$id . '-key',
					$name . '[kind]',
					__( 'Kind of part', 'creative-skateboard-builder' ),
					'select',
					in_array( $key, KitEditor::KINDS, true ) ? $key : '',
					array(
						'options' => $kinds,
						'note'    => __( 'The rules check a deck, trucks, wheels and the rest by their kind. A kit takes one slot of each. It cannot be changed once the slot is saved.', 'creative-skateboard-builder' ),
					)
				);
			}
			$fields[] = $this->field(
				$id . '-label',
				$name . '[label]',
				__( 'Label', 'creative-skateboard-builder' ),
				'text',
				$label,
				array(
					'max'  => Slot::MAX_LABEL,
					'note' => $new ? __( 'Type a label to add a slot. Left empty, nothing is added.', 'creative-skateboard-builder' ) : '',
				)
			);
			// The step's own question, kept in the settings by the slot's key (the options audit's C1, D-652).
			$fields[] = $this->field(
				$id . '-question',
				$name . '[question]',
				__( 'Question', 'creative-skateboard-builder' ),
				'text',
				$asked[ $key ] ?? '',
				array(
					'max'  => KitSettings::MAX_QUESTION,
					/* translators: %d: the most characters a slot's question takes, 80. */
					'note' => sprintf( __( 'The heading of the slot\'s step, %d characters at most. Left empty, the builder asks in its own words, such as "Choose your deck".', 'creative-skateboard-builder' ), KitSettings::MAX_QUESTION ),
				)
			);
			$fields[] = $this->field( $id . '-help', $name . '[help]', __( 'Help text', 'creative-skateboard-builder' ), 'textarea', self::text( $row, 'help' ), array( 'max' => Slot::MAX_HELP ) );
			$fields[] = $this->field( $id . '-required', $name . '[required]', __( 'A build must have one', 'creative-skateboard-builder' ), 'checkbox', true === ( $row['required'] ?? false ) ? '1' : '' );
			$fields[] = $this->field(
				$id . '-units',
				$name . '[units]',
				__( 'Units per build', 'creative-skateboard-builder' ),
				'text',
				self::text( $row, 'units' ),
				array( 'note' => __( 'How many a build takes: 2 trucks, 4 wheels, 8 bearings. The builder adds as many of the part as cover it.', 'creative-skateboard-builder' ) )
			);
			$fields[] = $this->field(
				$id . '-sources-categories',
				$name . '[categories][]',
				__( 'Categories', 'creative-skateboard-builder' ),
				'search',
				self::terms( $sources['categories'] ?? null ),
				array(
					'class'    => 'wc-category-search',
					'multiple' => true,
					'data'     => array(
						'return_id'   => 'id',
						'placeholder' => __( 'Search for a category', 'creative-skateboard-builder' ),
					),
				)
			);
			if ( taxonomy_exists( 'product_brand' ) ) {
				$fields[] = $this->field(
					$id . '-sources-brands',
					$name . '[brands][]',
					__( 'Brands', 'creative-skateboard-builder' ),
					'search',
					self::terms( $sources['brands'] ?? null ),
					array(
						'class'    => 'wc-taxonomy-term-search',
						'multiple' => true,
						'data'     => array(
							'taxonomy'    => 'product_brand',
							'return_id'   => 'id',
							'placeholder' => __( 'Search for a brand', 'creative-skateboard-builder' ),
						),
					)
				);
			}
			$fields[] = $this->field(
				$id . '-sources-products',
				$name . '[products][]',
				__( 'Products', 'creative-skateboard-builder' ),
				'search',
				self::products( $sources['products'] ?? null ),
				array(
					'class'    => 'wc-product-search',
					'multiple' => true,
					'data'     => array(
						'action'      => 'woocommerce_json_search_products_and_variations',
						'placeholder' => __( 'Search for a product', 'creative-skateboard-builder' ),
					),
				)
			);
			$fields[] = $this->field(
				$id . '-default',
				$name . '[default]',
				__( 'Default part', 'creative-skateboard-builder' ),
				'search',
				self::products( array( $row['default'] ?? null ) ),
				array(
					'class' => 'wc-product-search',
					'data'  => array(
						'action'      => 'woocommerce_json_search_products_and_variations',
						'allow_clear' => 'true',
						'placeholder' => __( 'None', 'creative-skateboard-builder' ),
					),
				)
			);
			$presets  = $named[ $key ] ?? array();
			if ( array() !== $presets ) {
				// A slot a preset names is not removed: the preset must let it go first, and the tab says which (D-609).
				$fields[] = $this->field(
					$id . '-kept',
					'',
					'',
					'static',
					sprintf(
						/* translators: %s: the names of the presets that name a slot, such as "Street" or "Street" and "Park". */
						_n(
							'The preset %s names this slot, so it cannot be removed. Take the slot out of that preset first.',
							'The presets %s name this slot, so it cannot be removed. Take the slot out of those presets first.',
							count( $presets ),
							'creative-skateboard-builder'
						),
						Words::joined(
							array_map(
								/* translators: %s: a preset's name, quoted. */
								static fn( string $name ): string => sprintf( __( '"%s"', 'creative-skateboard-builder' ), $name ),
								$presets
							)
						)
					)
				);
			} elseif ( ! $new ) {
				$fields[] = $this->field(
					$id . '-remove',
					$name . '[remove]',
					__( 'Remove this slot when the kit is saved', 'creative-skateboard-builder' ),
					'checkbox',
					'',
					array( 'note' => __( 'A preset that names the slot must let it go first.', 'creative-skateboard-builder' ) )
				);
			}

			$chosen = array();
			foreach ( is_array( $sources['attributes'] ?? null ) ? $sources['attributes'] : array() as $attribute ) {
				if ( is_array( $attribute ) && is_string( $attribute['taxonomy'] ?? null ) ) {
					$chosen[ $attribute['taxonomy'] ] = $attribute['terms'] ?? null;
				}
			}
			$more = array();
			foreach ( wc_get_attribute_taxonomies() as $attribute ) {
				$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
				$more[]   = $this->field(
					$id . '-sources-attributes-' . $taxonomy,
					$name . '[attributes][' . $taxonomy . '][]',
					/* translators: %s: a product attribute's name, such as Width. */
					sprintf( __( '%s values', 'creative-skateboard-builder' ), $attribute->attribute_label ),
					'search',
					self::terms( $chosen[ $taxonomy ] ?? null ),
					array(
						'class'    => 'wc-taxonomy-term-search',
						'multiple' => true,
						'data'     => array(
							'taxonomy'             => $taxonomy,
							'return_id'            => 'id',
							'minimum_input_length' => '1',
							'placeholder'          => __( 'Search for a value', 'creative-skateboard-builder' ),
						),
					)
				);
			}

			$groups[] = array(
				'id'     => $id,
				// The empty row is the way to add a slot, so it says so, and stays last with no Move buttons (the walkthrough
				// of M15, finding 15; D-774).
				/* translators: %s: a slot's label, such as Trucks. */
				'legend' => $new ? __( 'Add a slot', 'creative-skateboard-builder' ) : sprintf( __( 'Slot: %s', 'creative-skateboard-builder' ), '' === $label ? $key : $label ),
				'moves'  => ! $new,
				'fold'   => __( 'Settings', 'creative-skateboard-builder' ),
				'open'   => self::wrong( array( ...$fields, ...$more ) ),
				'fields' => $fields,
				'more'   => $more,
			);
		}
		return $groups;
	}

	/**
	 * The rules, a group each, with R7 and R8 said and not set.
	 *
	 * @param array<mixed> $document The rules document to show.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}>
	 */
	private function rules( array $document ): array {
		$id     = self::IDS . '-rules';
		$name   = self::FIELD . '[rules]';
		$rule   = static fn( string $key ): array => is_array( $document[ $key ] ?? null ) ? $document[ $key ] : array();
		$switch = fn( string $key ): array => $this->field( $id . '-' . $key . '-enabled', $name . '[' . $key . '][enabled]', __( 'Check this rule', 'creative-skateboard-builder' ), 'checkbox', true === ( $rule( $key )['enabled'] ?? false ) ? '1' : '' );
		$text   = fn( string $key, string $field, string $label, mixed $value, string $note = '' ): array => $this->field( $id . '-' . $key . '-' . str_replace( '.', '-', $field ), $name . '[' . $key . '][' . str_replace( '.', '][', $field ) . ']', $label, 'text', self::measure( $value ), array( 'note' => $note ) );

		$r1 = $rule( 'r1' );
		$r3 = $rule( 'r3' );
		$r6 = $rule( 'r6' );

		$limits = is_array( $r3['limits'] ?? null ) ? $r3['limits'] : array();
		$third  = array(
			$switch( 'r3' ),
			$text( 'r3', 'limits.low', __( 'Largest wheel on a low truck (mm)', 'creative-skateboard-builder' ), $limits['low'] ?? '', __( 'Used where a truck gives no figure of its own.', 'creative-skateboard-builder' ) ),
			$text( 'r3', 'limits.mid', __( 'Largest wheel on a mid truck (mm)', 'creative-skateboard-builder' ), $limits['mid'] ?? '' ),
			$text( 'r3', 'limits.high', __( 'Largest wheel on a high truck (mm)', 'creative-skateboard-builder' ), $limits['high'] ?? '' ),
		);
		$risers = self::rows( $r3, 'risers' );
		$spare  = min( RuleSettings::MAX_RISER_STEPS, count( $risers ) + self::SPARE );
		for ( $at = 0; $at < $spare; ++$at ) {
			$row = $risers[ $at ] ?? array();
			/* translators: %d: a row's number. */
			$third[] = $text( 'r3', 'risers.' . $at . '.over', sprintf( __( 'Suggestion %d: for a wheel over the limit by up to (mm)', 'creative-skateboard-builder' ), $at + 1 ), $row['over'] ?? '' );
			/* translators: %d: a row's number. */
			$third[] = $text( 'r3', 'risers.' . $at . '.riser', sprintf( __( 'Suggestion %d: the riser to suggest (in)', 'creative-skateboard-builder' ), $at + 1 ), $row['riser'] ?? '' );
		}

		$groups = array(
			array(
				self::ruleName( 'r1' ),
				'r1',
				array(
					$switch( 'r1' ),
					$text( 'r1', 'range_tolerance', __( 'Allowed outside the maker\'s deck range (in)', 'creative-skateboard-builder' ), $r1['range_tolerance'] ?? '', __( 'A truck fits a deck inside the range its maker publishes. 0 holds to the range.', 'creative-skateboard-builder' ) ),
					$text( 'r1', 'axle_fit', __( 'With no range: the axle fits within (in)', 'creative-skateboard-builder' ), $r1['axle_fit'] ?? '', __( 'How far the axle\'s width may be from the deck\'s.', 'creative-skateboard-builder' ) ),
					$text( 'r1', 'axle_warn', __( 'With no range: the axle warns within (in)', 'creative-skateboard-builder' ), $r1['axle_warn'] ?? '', __( 'Further than this and the truck is not offered.', 'creative-skateboard-builder' ) ),
				),
			),
			array( self::ruleName( 'r2' ), 'r2', array( $switch( 'r2' ) ) ),
			array( self::ruleName( 'r3' ), 'r3', $third ),
			array( self::ruleName( 'r4' ), 'r4', array( $switch( 'r4' ) ) ),
			array( self::ruleName( 'r5' ), 'r5', array( $switch( 'r5' ) ) ),
			array(
				self::ruleName( 'r6' ),
				'r6',
				array(
					$switch( 'r6' ),
					$this->field( $id . '-r6-check_length', $name . '[r6][check_length]', __( 'Check the sheet\'s length as well as its width', 'creative-skateboard-builder' ), 'checkbox', true === ( $r6['check_length'] ?? false ) ? '1' : '' ),
				),
			),
			array(
				__( 'Quantities', 'creative-skateboard-builder' ),
				'r7',
				array( $this->field( $id . '-r7', '', '', 'static', __( 'Always checked. Each slot says how many units a build takes, and each part how many it holds in a set. Saving the kit says which parts have no set size.', 'creative-skateboard-builder' ) ) ),
			),
			array(
				__( 'Wheelbase and deck length', 'creative-skateboard-builder' ),
				'r8',
				array( $this->field( $id . '-r8', '', '', 'static', __( 'No rule. These change how a board turns, not whether its parts fit. The builder shows them on a deck where they are known.', 'creative-skateboard-builder' ) ) ),
			),
		);
		return array_values(
			array_map(
				static fn( array $group ): array => array(
					'id'     => $id . '-' . $group[1],
					'legend' => $group[0],
					'moves'  => false,
					'fold'   => '',
					'open'   => true,
					'fields' => $group[2],
					'more'   => array(),
				),
				$groups
			)
		);
	}

	/**
	 * Show ready builds, then six presets, the empty ones after those the kit has. The switch is kept in the layout
	 * document (1.1.0, #104), so turning it off keeps the presets as they are; it is shown here, beside them.
	 *
	 * @param array<mixed> $document The presets document to show.
	 * @param array<mixed> $slots    The slots document shown beside it.
	 * @param array<mixed> $layout   The layout document shown with them. A kit saved before 1.1.0 has no switch in it,
	 *                               and shows its ready builds.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}>
	 */
	private function presets( array $document, array $slots, array $layout ): array {
		$rows   = self::rows( $document, 'presets' );
		$groups = array(
			array(
				'id'     => self::IDS . '-presets-shown',
				'legend' => '',
				'moves'  => false,
				'fold'   => '',
				'open'   => true,
				'fields' => array(
					$this->field(
						self::IDS . '-layout-show-presets',
						self::FIELD . '[layout][show_presets]',
						__( 'Show ready builds', 'creative-skateboard-builder' ),
						'checkbox',
						false !== ( $layout['show_presets'] ?? true ) ? '1' : '',
						array( 'note' => __( 'The presets a shopper can start from, under "Start from a ready build". A preset with a part that is gone, sold out or no longer fits is left out, and the Catalogue check lists it. Off, the presets are kept as they are.', 'creative-skateboard-builder' ) )
					),
				),
				'more'   => array(),
			),
		);
		$shown  = max( Kit::MAX_PRESETS, count( $rows ) );
		for ( $at = 0; $at < $shown; ++$at ) {
			$row   = $rows[ $at ] ?? array();
			$id    = self::IDS . '-presets-' . $at;
			$name  = self::FIELD . '[presets][' . $at . ']';
			$picks = is_array( $row['picks'] ?? null ) ? $row['picks'] : array();
			/* translators: %d: a preset's number, 1 to 6. */
			$legend = sprintf( __( 'Preset %d', 'creative-skateboard-builder' ), $at + 1 );
			$fields = array(
				$this->field( $id . '-name', $name . '[name]', __( 'Name', 'creative-skateboard-builder' ), 'text', self::text( $row, 'name' ), array( 'max' => Preset::MAX_NAME ) ),
				$this->field( $id . '-description', $name . '[description]', __( 'Description', 'creative-skateboard-builder' ), 'text', self::text( $row, 'description' ), array( 'max' => Preset::MAX_DESCRIPTION ) ),
				$this->field(
					$id . '-image',
					$name . '[image]',
					__( 'Photo', 'creative-skateboard-builder' ),
					'text',
					self::text( $row, 'image' ),
					array(
						'note'   => __( 'A rider photo for its tile, by its ID in the media library. Without one, the tile shows the build’s picture.', 'creative-skateboard-builder' ),
						'choose' => array(
							'title'   => __( 'Choose a photo', 'creative-skateboard-builder' ),
							'label'   => sprintf(
								/* translators: %s: a preset's name, or "Preset 2" for one with none. */
								__( 'Choose a photo for %s', 'creative-skateboard-builder' ),
								'' !== self::text( $row, 'name' ) ? self::text( $row, 'name' ) : $legend
							),
							'preview' => (string) wp_get_attachment_image_url( (int) self::text( $row, 'image' ), 'thumbnail' ),
						),
					)
				),
			);
			foreach ( self::rows( $slots, 'slots' ) as $slot ) {
				$key = self::text( $slot, 'key' );
				if ( '' === $key ) {
					continue;
				}
				$label    = self::text( $slot, 'label' );
				$fields[] = $this->field(
					$id . '-picks-' . $key,
					$name . '[picks][' . $key . ']',
					'' === $label ? $key : $label,
					'search',
					self::products( array( $picks[ $key ] ?? null ) ),
					array(
						'class' => 'wc-product-search',
						'data'  => array(
							'action'      => 'woocommerce_json_search_products_and_variations',
							'allow_clear' => 'true',
							'placeholder' => __( 'None', 'creative-skateboard-builder' ),
						),
					)
				);
			}
			$groups[] = array(
				'id'     => $id,
				'legend' => $legend,
				'moves'  => false,
				'fold'   => __( 'Name and parts', 'creative-skateboard-builder' ),
				'open'   => array() !== $row || self::wrong( $fields ),
				'fields' => $fields,
				'more'   => array(),
			);
		}
		return $groups;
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
		$rules    = $shown[ KitEditor::RULES ] ?? array();
		$assembly = $shown[ KitEditor::ASSEMBLY ] ?? array();
		$layout   = $shown[ KitEditor::LAYOUT ] ?? array();
		$settings = $shown[ KitEditor::SETTINGS ] ?? array();
		$name     = static fn( string $path ): string => self::FIELD . '[' . str_replace( '.', '][', $path ) . ']';
		$id       = static fn( string $path ): string => self::IDS . '-' . str_replace( '.', '-', $path );
		$ticked   = static fn( mixed $value ): string => true === $value ? '1' : '';
		$rule     = static fn( string $key ): array => is_array( $rules[ $key ] ?? null ) ? $rules[ $key ] : array();
		$text     = static fn( string $field, string $path, string $label, mixed $value ): Field => Field::of( $field, $name( $path ), $label, 'text' )->value( self::measure( $value ) )->at( $id( $path ) );
		$switch   = static fn( string $field, string $path, string $label, string $value ): Field => Field::of( $field, $name( $path ), $label, 'boolean' )->control( 'toggle' )->value( $value )->at( $id( $path ) );
		$when     = static fn( Field $field, string $on ): Field => $field->visibleWhen( $on, array( 'true' ) );
		// The units after the fields, in the shop's language: "po" for inches in French (D-802).
		$inches      = Labels::sign( Unit::Inch );
		$millimetres = Labels::sign( Unit::Millimetre );

		$fields = array( Field::drawn( 'slots', __( 'Slots', 'creative-skateboard-builder' ), self::IDS . '-' . KitEditor::SLOTS ) );

		// Rules: a switch each, by what it checks, its settings shown while it is on.
		$on = 0;
		foreach ( array( 'r1', 'r2', 'r3', 'r4', 'r5', 'r6' ) as $key ) {
			$enabled  = true === ( $rule( $key )['enabled'] ?? false );
			$on      += $enabled ? 1 : 0;
			$fields[] = $switch( $key . '_on', 'rules.' . $key . '.enabled', self::ruleName( $key ), $enabled ? '1' : '' );
			if ( 'r1' === $key ) {
				$r1       = $rule( 'r1' );
				$fields[] = $when( $text( 'r1_range', 'rules.r1.range_tolerance', __( 'Allowed outside the maker\'s deck range', 'creative-skateboard-builder' ), $r1['range_tolerance'] ?? '' )->suffix( $inches )->help( /* translators: A field's help, 140 characters at most. */ __( 'A truck fits a deck inside the range its maker publishes. 0 holds to the range.', 'creative-skateboard-builder' ) ), 'r1_on' );
				$fields[] = $when( $text( 'r1_fit', 'rules.r1.axle_fit', __( 'With no range: the axle fits within', 'creative-skateboard-builder' ), $r1['axle_fit'] ?? '' )->suffix( $inches )->help( /* translators: A field's help, 140 characters at most. */ __( 'How far the axle\'s width may be from the deck\'s.', 'creative-skateboard-builder' ) ), 'r1_on' );
				$fields[] = $when( $text( 'r1_warn', 'rules.r1.axle_warn', __( 'With no range: the axle warns within', 'creative-skateboard-builder' ), $r1['axle_warn'] ?? '' )->suffix( $inches )->help( /* translators: A field's help, 140 characters at most. */ __( 'Further than this and the truck is not offered.', 'creative-skateboard-builder' ) ), 'r1_on' );
			}
			if ( 'r3' === $key ) {
				$limits   = is_array( $rule( 'r3' )['limits'] ?? null ) ? $rule( 'r3' )['limits'] : array();
				$fields[] = $when( $text( 'r3_low', 'rules.r3.limits.low', __( 'Largest wheel on a low truck', 'creative-skateboard-builder' ), $limits['low'] ?? '' )->suffix( $millimetres )->help( /* translators: A field's help, 140 characters at most. */ __( 'Used where a truck gives no figure of its own.', 'creative-skateboard-builder' ) ), 'r3_on' );
				$fields[] = $when( $text( 'r3_mid', 'rules.r3.limits.mid', __( 'Largest wheel on a mid truck', 'creative-skateboard-builder' ), $limits['mid'] ?? '' )->suffix( $millimetres ), 'r3_on' );
				$fields[] = $when( $text( 'r3_high', 'rules.r3.limits.high', __( 'Largest wheel on a high truck', 'creative-skateboard-builder' ), $limits['high'] ?? '' )->suffix( $millimetres ), 'r3_on' );
				$risers   = array_map(
					static fn( array $row ): array => array(
						'over'  => self::measure( $row['over'] ?? '' ),
						'riser' => self::measure( $row['riser'] ?? '' ),
					),
					array_values( array_filter( self::rows( $rule( 'r3' ), 'risers' ), static fn( array $row ): bool => '' !== self::text( $row, 'over' ) . self::text( $row, 'riser' ) ) )
				);
				$fields[] = $when(
					Field::rows(
						'r3_risers',
						$name( 'rules.r3.risers' ),
						__( 'Riser suggestions', 'creative-skateboard-builder' ),
						array(
							Field::of( 'over', '[over]', __( 'For a wheel over the limit by up to', 'creative-skateboard-builder' ), 'text' )->suffix( $millimetres )->rules( required: true ),
							Field::of( 'riser', '[riser]', __( 'The riser to suggest', 'creative-skateboard-builder' ), 'text' )->suffix( $inches )->rules( required: true ),
						),
						RuleSettings::MAX_RISER_STEPS
					)
						->help( /* translators: A field's help, 140 characters at most. */ __( 'For a wheel a little over the limit, the riser that lets it fit. Smallest first.', 'creative-skateboard-builder' ) )
						->words(
							__( 'Add a suggestion', 'creative-skateboard-builder' ),
							__( 'Edit the suggestion', 'creative-skateboard-builder' ),
							__( 'No riser is suggested yet. Add a suggestion to offer a riser for a wheel a little over the limit.', 'creative-skateboard-builder' ),
							/* translators: %d: the most riser suggestions a kit takes, 6. */
							sprintf( __( 'The rule holds %d suggestions at most.', 'creative-skateboard-builder' ), RuleSettings::MAX_RISER_STEPS )
						)
						/* translators: 1: how far over the limit a wheel is, in millimetres, such as 2. 2: the suggestion's new place in the list. 3: how many suggestions there are. */
						->ordered( __( 'The suggestion for %1$s is now %2$d of %3$d.', 'creative-skateboard-builder' ) )
						->listed( $risers )
						->at( $id( 'rules.r3.risers.0.over' ) ),
					'r3_on'
				);
			}
			if ( 'r6' === $key ) {
				$fields[] = $when( $switch( 'r6_length', 'rules.r6.check_length', __( 'Check the sheet\'s length as well as its width', 'creative-skateboard-builder' ), $ticked( $rule( 'r6' )['check_length'] ?? false ) ), 'r6_on' );
			}
		}
		$fields[] = Field::says(
			'rules_said',
			__( 'Rules', 'creative-skateboard-builder' ),
			/* translators: 1: how many of the rules are checked. 2: how many rules there are, 6. */
			sprintf( _n( '%1$d of %2$d rule checked', '%1$d of %2$d rules checked', 6, 'creative-skateboard-builder' ), $on, 6 )
		);

		$fields[] = Field::drawn( 'presets', __( 'Presets', 'creative-skateboard-builder' ), self::IDS . '-' . KitEditor::PRESETS );
		$presets  = count( array_filter( self::rows( $shown[ KitEditor::PRESETS ] ?? null, 'presets' ), static fn( array $row ): bool => '' !== self::text( $row, 'name' ) ) );
		$fields[] = Field::says(
			'presets_said',
			__( 'Presets', 'creative-skateboard-builder' ),
			0 === $presets
				? __( 'None yet', 'creative-skateboard-builder' )
				/* translators: %d: how many presets the kit has, 1 to 6. */
				: sprintf( _n( '%d preset', '%d presets', $presets, 'creative-skateboard-builder' ), $presets )
		);

		// Assembly, with the assembly time from the settings document (#142).
		$symbol = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
		$fee    = self::measure( $assembly['fee'] ?? '' );
		// From 1.5.0, who decides it (the options audit's B6, D-651); the start's choice matters only while the shopper does.
		$decides  = self::decides( $settings );
		$fields[] = Field::of( 'assembly', $name( 'settings.assembly' ), __( 'Who chooses assembly', 'creative-skateboard-builder' ), 'text' )
			->control( 'radio' )
			->choices( self::deciders() )
			->help( /* translators: A field's help, 140 characters at most. */ __( 'Always adds the fee to every build. Never leaves out assembly, its fee, the lead time and the returns notice.', 'creative-skateboard-builder' ) )
			->value( $decides )
			->at( self::IDS . '-settings-assembly' );
		$fields[] = $switch( 'default_on', 'assembly.default_on', __( 'Assembly is chosen when a build starts', 'creative-skateboard-builder' ), $ticked( $assembly['default_on'] ?? false ) )->visibleWhen( 'assembly', array( 'shopper' ) );
		/* translators: %s: the shop's currency symbol. */
		$fields[] = $text( 'fee', 'assembly.fee', sprintf( __( 'Fee (%s)', 'creative-skateboard-builder' ), $symbol ), $assembly['fee'] ?? '' )->help( /* translators: A field's help, 140 characters at most. */ __( 'Charged once for a build that is put together. 0 for none.', 'creative-skateboard-builder' ) );
		$fields[] = $text( 'lead_time', 'assembly.lead_time', __( 'Lead time', 'creative-skateboard-builder' ), self::text( $assembly, 'lead_time' ) )
			->rules( maxLength: Assembly::MAX_LEAD_TIME )
			->help( /* translators: A field's help, 140 characters at most. */ __( 'How long putting a build together takes, such as 2 business days.', 'creative-skateboard-builder' ) );
		$fields[] = Field::of( 'lead_days', $name( 'settings.lead_days' ), __( 'Assembly time in business days', 'creative-skateboard-builder' ), 'text' )
			->value( self::text( $settings, 'lead_days' ) )
			->help( /* translators: A field's help, 140 characters at most. */ __( 'Business days, such as 2 or 2-4, from 0 to 60, for a plugin that gives a delivery date. Shoppers do not see it.', 'creative-skateboard-builder' ) )
			->at( self::IDS . '-' . self::DAYS );
		$fields[] = Field::of( 'returns_notice', $name( 'assembly.returns_notice' ), __( 'Returns notice', 'creative-skateboard-builder' ), 'text' )
			->control( 'textarea' )
			->value( self::text( $assembly, 'returns_notice' ) )
			->rules( maxLength: Assembly::MAX_RETURNS_NOTICE )
			->help( /* translators: A field's help, 140 characters at most. */ __( 'Shown at the review to a shopper who chooses assembly.', 'creative-skateboard-builder' ) )
			->at( $id( 'assembly.returns_notice' ) );
		$price    = is_numeric( str_replace( wc_get_price_decimal_separator(), '.', $fee ) ) ? html_entity_decode( wp_strip_all_tags( wc_price( (float) str_replace( wc_get_price_decimal_separator(), '.', $fee ) ) ), ENT_QUOTES, 'UTF-8' ) : $fee;
		$fields[] = Field::says(
			'assembly_said',
			__( 'Assembly', 'creative-skateboard-builder' ),
			match ( true ) {
				'never' === $decides                          => __( 'Never assembled', 'creative-skateboard-builder' ),
				/* translators: %s: the assembly fee, such as $15.00. */
				'always' === $decides                         => sprintf( __( 'Always assembled, %s fee', 'creative-skateboard-builder' ), $price ),
				/* translators: %s: the assembly fee, such as $15.00. */
				true === ( $assembly['default_on'] ?? false ) => sprintf( __( 'Chosen at the start, %s fee', 'creative-skateboard-builder' ), $price ),
				/* translators: %s: the assembly fee, such as $15.00. */
				default                                       => sprintf( __( '%s fee', 'creative-skateboard-builder' ), $price ),
			}
		);

		// Picture: the layers as one list, only moved, so no slot takes two places.
		$drawn    = self::layerOrder( $shown[ KitEditor::PICTURE ] ?? array(), $shown[ KitEditor::SLOTS ] ?? array() );
		$fields[] = Field::rows(
			'layers',
			$name( 'picture.layers' ),
			__( 'Layers, from the bottom', 'creative-skateboard-builder' ),
			array( Field::of( 'slot', '[slot]', __( 'Slot', 'creative-skateboard-builder' ), 'text' )->control( 'select' )->choices( $drawn['labels'] ) ),
			max( 1, count( $drawn['order'] ) )
		)
			->help( /* translators: A field's help, 140 characters at most. */ __( 'The bottom layer is drawn first. A part with no layer image shows its labelled photo instead.', 'creative-skateboard-builder' ) )
			->words( '', '', __( 'No slot the picture draws yet. Add a deck, trucks, wheels or grip tape to the slots, and save.', 'creative-skateboard-builder' ), '' )
			/* translators: 1: a slot's label, such as Deck. 2: its new place among the picture's layers, from the bottom. 3: how many layers there are. */
			->fixed( __( '%1$s is now layer %2$d of %3$d, from the bottom.', 'creative-skateboard-builder' ) )
			->listed( array_map( static fn( string $slot ): array => array( 'slot' => $slot ), $drawn['order'] ) )
			->at( $id( 'picture.layers.' . ( $drawn['order'][0] ?? SlotKey::DECK ) ) );
		$fields[] = $text( 'wheelbase', 'picture.wheelbase', __( 'Wheelbase where a deck gives none', 'creative-skateboard-builder' ), is_string( $shown[ KitEditor::PICTURE ]['wheelbase'] ?? null ) ? $shown[ KitEditor::PICTURE ]['wheelbase'] : '' )
			->suffix( $inches )
			->help( /* translators: A field's help, 140 characters at most. */ __( 'From 10 to 20 in. Leave it empty for the usual on a deck of its width and length.', 'creative-skateboard-builder' ) );
		$fields[] = Field::says(
			'picture_said',
			__( 'Picture', 'creative-skateboard-builder' ),
			array() === $drawn['order']
				? __( 'None yet', 'creative-skateboard-builder' )
				/* translators: %s: the slots the picture draws, bottom first, such as "Grip tape, Deck and Trucks". */
				: sprintf( __( 'From the bottom: %s', 'creative-skateboard-builder' ), Words::joined( array_map( static fn( string $slot ): string => $drawn['labels'][ $slot ], $drawn['order'] ) ) )
		);

		// Layout, where shoppers find it, and what the builder shows.
		$chosen       = static fn( string $key, array $choices ): string => is_string( $layout[ $key ] ?? null ) ? $layout[ $key ] : $choices[0];
		$fields[]     = Field::of( 'stage_side', $name( 'layout.stage_side' ), __( 'Stage side on a desktop', 'creative-skateboard-builder' ), 'text' )
			->control( 'radio' )
			->choices(
				array(
					'left'  => __( 'Left', 'creative-skateboard-builder' ),
					'right' => __( 'Right', 'creative-skateboard-builder' ),
				)
			)
			->value( $chosen( 'stage_side', KitLayout::SIDES ) )
			->at( self::IDS . '-layout-stage-side' );
		$fields[]     = Field::of( 'board_size', $name( 'layout.board_size' ), __( 'Board size on a desktop', 'creative-skateboard-builder' ), 'text' )
			->control( 'radio' )
			->choices(
				array(
					'large'    => __( 'Large, 60% of the width', 'creative-skateboard-builder' ),
					'balanced' => __( 'Balanced, 50% of the width', 'creative-skateboard-builder' ),
				)
			)
			->value( $chosen( 'board_size', KitLayout::SIZES ) )
			->at( self::IDS . '-layout-board-size' );
		$fields[]     = Field::of( 'search', $name( 'layout.search' ), __( 'Search in the steps', 'creative-skateboard-builder' ), 'text' )
			->control( 'select' )
			->choices(
				array(
					'creative_search' => __( 'Creative Search where it is active, the builder\'s own otherwise', 'creative-skateboard-builder' ),
					'own'             => __( 'The builder\'s own always', 'creative-skateboard-builder' ),
				)
			)
			->help( /* translators: A field's help, 140 characters at most. */ __( 'Creative Search corrects typing errors and ranks matches. The builder\'s own matches the words as typed.', 'creative-skateboard-builder' ) )
			->value( $chosen( 'search', KitLayout::SEARCHES ) )
			->at( self::IDS . '-layout-search' );
		$fields[]     = Field::of( 'motion', $name( 'layout.motion' ), __( 'Motion', 'creative-skateboard-builder' ), 'text' )
			->control( 'select' )
			->choices(
				array(
					'playful' => __( 'Playful: parts move onto the board', 'creative-skateboard-builder' ),
					'subtle'  => __( 'Subtle: parts fade in, for every shopper', 'creative-skateboard-builder' ),
				)
			)
			->help( /* translators: A field's help, 140 characters at most. */ __( 'A shopper whose device asks for less motion always sees fades.', 'creative-skateboard-builder' ) )
			->value( $chosen( 'motion', KitLayout::MOTIONS ) )
			->at( self::IDS . '-layout-motion' );
		$layoutFields = array( 'stage_side', 'board_size', 'search', 'motion' );
		if ( null !== $this->place ) {
			$page    = $this->builderPage( $settings, $kit );
			$choices = array();
			foreach ( is_array( $page['options'] ?? null ) ? $page['options'] : array() as $value => $title ) {
				$choices[ (string) $value ] = is_string( $title ) ? $title : '';
			}
			$fields[]       = Field::of( 'builder_page', $name( 'settings.builder_page' ), __( 'Builder page', 'creative-skateboard-builder' ), 'text' )
				->control( 'select' )
				->choices( $choices )
				->help( /* translators: A field's help, 140 characters at most. */ __( 'The page shoppers build on. It lists the published pages that hold this kit\'s Builder block.', 'creative-skateboard-builder' ) )
				->value( is_scalar( $page['value'] ?? null ) ? (string) $page['value'] : '' )
				->at( self::IDS . '-settings-builder_page' );
			$layoutFields[] = 'builder_page';
		}
		$fields[]     = $switch( 'start_button', 'settings.start_button', __( 'Show "Build a complete with this deck" on its parts\' pages', 'creative-skateboard-builder' ), false !== ( $settings['start_button'] ?? true ) ? '1' : '' )
			->help( /* translators: A field's help, 140 characters at most. */ __( 'On the page of each part the kit\'s first slot offers.', 'creative-skateboard-builder' ) );
		$fields[]     = $switch( 'swaps', 'settings.swaps', __( 'Offer smart swaps', 'creative-skateboard-builder' ), false !== ( $settings['swaps'] ?? true ) ? '1' : '' )
			->help( /* translators: A field's help, 140 characters at most. */ __( 'Offers the same board for less, and a part for less or a better one, each checked to fit the build.', 'creative-skateboard-builder' ) );
		$layoutFields = array( ...$layoutFields, 'start_button', 'swaps' );
		foreach ( array(
			'guide'      => array( __( 'Help me choose', 'creative-skateboard-builder' ), /* translators: A field's help, 140 characters at most. */ __( 'A few optional questions at the builder\'s start that recommend ready builds.', 'creative-skateboard-builder' ) ),
			'picks'      => array( __( 'Ready-build picks on cards', 'creative-skateboard-builder' ), /* translators: A field's help, 140 characters at most. */ __( 'A card whose part a ready build uses says which, such as "Picked for Street".', 'creative-skateboard-builder' ) ),
			'ratings'    => array( __( 'Ratings on cards', 'creative-skateboard-builder' ), /* translators: A field's help, 140 characters at most. */ __( 'A card whose part has reviews shows its star and score, while WooCommerce\'s star ratings are on.', 'creative-skateboard-builder' ) ),
			'board_view' => array( '', '' ),
			'tricks'     => array( __( 'Trick buttons', 'creative-skateboard-builder' ), /* translators: A field's help, 140 characters at most. */ __( 'In the 3D view, buttons that play an ollie, a kickflip and three more tricks. None plays until it is pressed.', 'creative-skateboard-builder' ) ),
			// From 1.5.0, the review's Save build and the build's link (the options audit's S1 and S2, D-650).
			'save_build' => array( __( 'Save build', 'creative-skateboard-builder' ), /* translators: A field's help, 140 characters at most. */ __( 'At the review, saves the build to the shopper\'s My builds, or offers a way to sign in. Off, builds saved before stay.', 'creative-skateboard-builder' ) ),
			'build_link' => array( __( 'Link to this build', 'creative-skateboard-builder' ), /* translators: A field's help, 140 characters at most. */ __( 'At the review, the build\'s link with Copy link, to share it. Off, a link shared before still opens.', 'creative-skateboard-builder' ) ),
		) as $key => [ $label, $help ] ) {
			$layoutFields[] = $key;
			if ( 'board_view' === $key ) {
				// From 1.5.0 the board's view in place of the 3D view's switch (#156, D-690): the 2D picture, the 3D view or
				// both.
				$fields[] = Field::of( 'board_view', $name( 'settings.board_view' ), self::boardLabel(), 'text' )
					->control( 'radio' )
					->choices( self::boards() )
					->help( self::boardHelp() )
					->value( self::board( $settings )->value )
					->at( self::IDS . '-settings-board_view' );
				continue;
			}
			$value   = $settings[ $key ] ?? true;
			$switch_ = $switch( $key, 'settings.' . $key, $label, false === $value ? '' : '1' )->help( $help );
			// F53 (#192): shown the moment the board's view includes 3D, not after a save (D-690).
			$fields[] = 'tricks' === $key ? $switch_->visibleWhen( 'board_view', self::SOLID ) : $switch_;
			if ( 'tricks' === $key ) {
				// Where the 3D view opens (the options audit's T2, D-660): beside the trick buttons, shown as the 3D view is ticked.
				$fields[]       = Field::of( 'view_3d_opens', $name( 'settings.view_3d_opens' ), __( 'The 3D view opens on', 'creative-skateboard-builder' ), 'text' )
					->control( 'select' )
					->choices( self::opens() )
					->help( /* translators: A field's help, 140 characters at most. */ __( 'Where the camera starts each time the 3D view opens. Shoppers can still turn it and use every view button.', 'creative-skateboard-builder' ) )
					->value( self::opening( $settings ) )
					->at( self::IDS . '-settings-view_3d_opens' )
					->visibleWhen( 'board_view', self::SOLID );
				$layoutFields[] = 'view_3d_opens';
				// See it at real size (1.6.0, D-909): after where the view opens, shown as it is.
				$fields[]       = $switch( 'ar', 'settings.ar', self::arLabel(), false === ( $settings['ar'] ?? true ) ? '' : '1' )
					->help( self::arHelp() )
					->visibleWhen( 'board_view', self::SOLID );
				$layoutFields[] = 'ar';
			}
		}

		$fields[] = Field::says(
			'layout_said',
			__( 'Layout', 'creative-skateboard-builder' ),
			match ( self::board( $settings ) ) {
				BoardView::Flat  => __( 'The 2D picture', 'creative-skateboard-builder' ),
				BoardView::Solid => __( 'Opens in 3D', 'creative-skateboard-builder' ),
				BoardView::Both  => __( 'The 2D picture and View in 3D', 'creative-skateboard-builder' ),
			}
		);

		// Width guide: the shop's own rows shown while the builder's are not chosen.
		$guide    = is_array( $settings['width_guide'] ?? null ) ? $settings['width_guide'] : array();
		$plugins  = ! isset( $guide['rows'] );
		$shownOn  = false !== ( $guide['shown'] ?? true );
		$rows     = $plugins ? self::pluginRows() : self::rows( $guide, 'rows' );
		$fields[] = $switch( 'guide_shown', 'settings.width_guide.shown', __( 'Show the width guide', 'creative-skateboard-builder' ), $shownOn ? '1' : '' )
			->help( /* translators: A field's help, 140 characters at most. */ __( 'Off, the guide is left out of the page, and its rows are kept.', 'creative-skateboard-builder' ) );
		$fields[] = $switch( 'guide_plugins', 'settings.width_guide.plugins', __( 'Use the builder\'s rows', 'creative-skateboard-builder' ), $plugins ? '1' : '' )
			->help( /* translators: A field's help, 140 characters at most. */ __( 'By US shoe size, in the shopper\'s language. Turn it off to show and save rows of your own.', 'creative-skateboard-builder' ) );
		$fields[] = Field::rows(
			'guide_rows',
			$name( 'settings.width_guide.rows' ),
			__( 'Your rows', 'creative-skateboard-builder' ),
			array(
				Field::of( 'shoe', '[shoe]', __( 'Shoe size', 'creative-skateboard-builder' ), 'text' )->rules( required: true, maxLength: SizeGuide::MAX_SHOE ),
				Field::of( 'from', '[from]', __( 'Deck width from', 'creative-skateboard-builder' ), 'text' )->suffix( $inches )->rules( required: true ),
				Field::of( 'to', '[to]', __( 'Deck width to', 'creative-skateboard-builder' ), 'text' )->suffix( $inches )->help( /* translators: A field's help, 140 characters at most. */ __( 'Leave it empty for that width and wider.', 'creative-skateboard-builder' ) ),
			),
			SizeGuide::MAX_ROWS
		)
			->words(
				__( 'Add a row', 'creative-skateboard-builder' ),
				__( 'Edit the row', 'creative-skateboard-builder' ),
				__( 'The guide has no rows of your own yet. Add a row for each shoe size, the smallest first.', 'creative-skateboard-builder' ),
				/* translators: %d: the most rows the width guide takes, 12. */
				sprintf( __( 'The guide holds %d rows at most.', 'creative-skateboard-builder' ), SizeGuide::MAX_ROWS )
			)
			/* translators: 1: a US shoe size, such as 9. 2: the row's new place in the guide. 3: how many rows the guide has. */
			->ordered( __( 'Shoe size %1$s is now row %2$d of %3$d.', 'creative-skateboard-builder' ) )
			->listed(
				array_map(
					static fn( array $row ): array => array(
						'shoe' => self::text( $row, 'shoe' ),
						'from' => self::measure( $row['from'] ?? '' ),
						'to'   => self::measure( $row['to'] ?? '' ),
					),
					$rows
				)
			)
			->visibleWhen( 'guide_plugins', array( 'false' ) )
			->at( self::IDS . '-' . self::GUIDE . '-rows-0-shoe' );
		$fields[] = Field::says(
			'guide_said',
			__( 'Width guide', 'creative-skateboard-builder' ),
			match ( true ) {
				! $shownOn => __( 'Hidden', 'creative-skateboard-builder' ),
				$plugins   => __( 'The builder\'s rows', 'creative-skateboard-builder' ),
				/* translators: %d: how many rows of its own the width guide has. */
				default    => sprintf( _n( '%d row of your own', '%d rows of your own', count( $rows ), 'creative-skateboard-builder' ), count( $rows ) ),
			}
		);

		// Wheel guide: a pair of sizes a riding style, the builder's as placeholders.
		$wheels = array();
		$styles = array();
		$own    = 0;
		$kept   = array();
		foreach ( self::rows( is_array( $settings['wheel_guide'] ?? null ) ? $settings['wheel_guide'] : array(), 'rows' ) as $row ) {
			$kept[ self::text( $row, 'style' ) ] = $row;
		}
		foreach ( RidingStyle::cases() as $style ) {
			$row      = $kept[ $style->value ] ?? array();
			$span     = WheelGuide::plugins()->span( $style );
			$own     += array() === $row ? 0 : 1;
			$label    = Words::style( $style );
			$path     = 'settings.wheel_guide.' . $style->value;
			$wheels[] = $text( 'wheels_' . $style->value . '_from', $path . '.from', sprintf( /* translators: %s: a riding style, such as Street. */ __( '%s, smallest wheel', 'creative-skateboard-builder' ), $label ), $row['from'] ?? '' )
				->suffix( $millimetres )
				->placeholder( Labels::typed( $span->from->decimal() ) );
			$wheels[] = $text( 'wheels_' . $style->value . '_to', $path . '.to', sprintf( /* translators: %s: a riding style, such as Street. */ __( '%s, largest wheel', 'creative-skateboard-builder' ), $label ), $row['to'] ?? '' )
				->suffix( $millimetres )
				->placeholder( Labels::typed( ( $span->to ?? $span->from )->decimal() ) );
			$styles[] = 'wheels_' . $style->value . '_from';
			$styles[] = 'wheels_' . $style->value . '_to';
		}
		$fields   = array( ...$fields, ...$wheels );
		$fields[] = Field::says(
			'wheels_said',
			__( 'Wheel guide', 'creative-skateboard-builder' ),
			0 === $own
				? __( 'The builder\'s sizes', 'creative-skateboard-builder' )
				/* translators: %d: how many riding styles have wheel sizes of the kit's own. */
				: sprintf( _n( 'Your own sizes for %d style', 'Your own sizes for %d styles', $own, 'creative-skateboard-builder' ), $own )
		);

		$rulesFields = array( 'r1_on', 'r1_range', 'r1_fit', 'r1_warn', 'r2_on', 'r3_on', 'r3_low', 'r3_mid', 'r3_high', 'r3_risers', 'r4_on', 'r5_on', 'r6_on', 'r6_length' );
		$form        = Form::of(
			self::FORM,
			$fields,
			array(
				Card::of( 'slots_card', __( 'Slots', 'creative-skateboard-builder' ), array( 'slots' ) ),
				Card::of( 'rules_card', __( 'Rules', 'creative-skateboard-builder' ), $rulesFields )
					->help( /* translators: A card's help, under its heading, 140 characters at most. */ __( 'Quantities are always checked. Wheelbase and deck length change how a board turns, not whether it fits, so no rule checks them.', 'creative-skateboard-builder' ) )
					->closed( 'rules_said' ),
				Card::of( 'presets_card', __( 'Presets', 'creative-skateboard-builder' ), array( 'presets' ) )->closed( 'presets_said' ),
				Card::of( 'assembly_card', __( 'Assembly', 'creative-skateboard-builder' ), array( 'assembly', 'default_on', 'fee', 'lead_time', 'lead_days', 'returns_notice' ) )->closed( 'assembly_said' ),
				Card::of( 'picture_card', __( 'Picture', 'creative-skateboard-builder' ), array( 'layers', 'wheelbase' ) )->closed( 'picture_said' ),
				Card::of( 'layout_card', __( 'Layout', 'creative-skateboard-builder' ), $layoutFields )->closed( 'layout_said' ),
				Card::of( 'guide_card', __( 'Width guide', 'creative-skateboard-builder' ), array( 'guide_shown', 'guide_plugins', 'guide_rows' ) )->closed( 'guide_said' ),
				Card::of( 'wheels_card', __( 'Wheel guide', 'creative-skateboard-builder' ), $styles )
					->help( /* translators: A card's help, under its heading, 140 characters at most. */ __( 'Leave a style empty for the builder\'s sizes, from published wheel guides.', 'creative-skateboard-builder' ) )
					->closed( 'wheels_said' ),
			)
		);
		return $form->failed( $this->refusals( $form ) )->listedByHost();
	}

	/**
	 * What was not saved, each on the field of the form that holds it: the field whose control it names, or the list
	 * or the part the server drew that the control is in, or for a whole section the section's first field. The field's
	 * own control is named by its sentence without the field's name, which the summary says itself; anything deeper,
	 * such as a row of a list, keeps its whole sentence (D-609).
	 *
	 * @param Form $form The form, as yet with none.
	 */
	private function refusals( Form $form ): Errors {
		$homes = array();
		foreach ( $form->ids() as $field ) {
			$control = $form->control( $field );
			if ( null !== $control ) {
				$homes[ $control ] = $field;
			}
		}
		// The lists and the sections, by the start their controls share.
		$homes += array(
			self::IDS . '-rules-r3-risers'          => 'r3_risers',
			self::IDS . '-picture-layers'           => 'layers',
			self::IDS . '-' . self::GUIDE . '-rows' => 'guide_rows',
			self::IDS . '-' . self::GUIDE           => 'guide_shown',
			self::IDS . '-' . self::WHEELS          => 'wheels_' . RidingStyle::Street->value . '_from',
			self::IDS . '-' . KitEditor::RULES      => 'r1_on',
			self::IDS . '-' . KitEditor::ASSEMBLY   => 'default_on',
			self::IDS . '-' . KitEditor::PICTURE    => 'layers',
			self::IDS . '-' . KitEditor::LAYOUT     => 'stage_side',
			self::IDS . '-' . KitEditor::SETTINGS   => 'stage_side',
		);
		$errors = Errors::none();
		foreach ( $this->kept as $problem ) {
			$best = '';
			foreach ( array_keys( $homes ) as $control ) {
				if ( ( $problem['field'] === $control || str_starts_with( $problem['field'], $control . '-' ) ) && strlen( $control ) > strlen( $best ) ) {
					$best = $control;
				}
			}
			if ( '' !== $best ) {
				$errors = $errors->with( $homes[ $best ], $problem['field'] === $best ? $problem['said'] : $problem['text'] );
			}
		}
		return $errors;
	}

	/**
	 * A problem's sentence without the field's name it starts with, for the admin kit's summary, which says the field's
	 * label before it (D-609). Every sentence of a kit's problems starts with the field's name and a colon, or names no
	 * field.
	 *
	 * @param array{document: string, code: string, path: string, values: array<string, string>} $problem The problem.
	 * @param array<string, array<mixed>|null>                                                   $shown   The kit's documents as the tab will show them.
	 */
	private static function said( array $problem, array $shown ): string {
		$named = self::named( $problem['document'], $problem['path'], $shown );
		$text  = self::problem( $problem, $shown );
		if ( ! str_starts_with( $text, $named ) ) {
			return $text;
		}
		// The colon, after a no-break space in French.
		return (string) preg_replace( '/\A[\s\x{00A0}]*:\s*/u', '', substr( $text, strlen( $named ) ) );
	}

	/**
	 * A rule's plain name, by what it checks, in place of its number (D-609).
	 *
	 * @param string $key The rule's key, r1 to r6.
	 */
	private static function ruleName( string $key ): string {
		return match ( $key ) {
			'r1'    => __( 'Truck fits the deck\'s width', 'creative-skateboard-builder' ),
			'r2'    => __( 'Mounting holes match', 'creative-skateboard-builder' ),
			'r3'    => __( 'Wheels clear the trucks', 'creative-skateboard-builder' ),
			'r4'    => __( 'Bolts are long enough', 'creative-skateboard-builder' ),
			'r5'    => __( 'Bearings fit the wheels', 'creative-skateboard-builder' ),
			default => __( 'Grip tape covers the deck', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * The names of the presets that name each slot, by the slot's key (D-609).
	 *
	 * @param mixed $document The presets document to show.
	 * @return array<string, list<string>>
	 */
	private static function naming( mixed $document ): array {
		$named = array();
		foreach ( self::rows( $document, 'presets' ) as $at => $preset ) {
			$picks = is_array( $preset['picks'] ?? null ) ? $preset['picks'] : array();
			/* translators: %d: a preset's number, 1 to 6. */
			$name = '' === self::text( $preset, 'name' ) ? sprintf( __( 'Preset %d', 'creative-skateboard-builder' ), $at + 1 ) : self::text( $preset, 'name' );
			foreach ( $picks as $slot => $part ) {
				if ( is_string( $slot ) && ( is_int( $part ) ? $part > 0 : '' !== $part && null !== $part ) ) {
					$named[ $slot ][] = $name;
				}
			}
		}
		return $named;
	}

	/**
	 * The layers as the editor reads them, a number by slot: the admin kit's list posts each slot in its place (D-609),
	 * and the tab with no script a number by slot, which is kept as sent. A slot that comes twice keeps its first place;
	 * a row that names no slot is no layer.
	 *
	 * @param mixed $sent The layers sent.
	 * @return mixed
	 */
	private static function layers( mixed $sent ): mixed {
		if ( ! is_array( $sent ) || array() === $sent || ! array_is_list( $sent ) ) {
			return $sent;
		}
		$layers = array();
		foreach ( $sent as $at => $row ) {
			$slot = is_array( $row ) ? ( $row['slot'] ?? null ) : null;
			if ( is_string( $slot ) && '' !== $slot && ! isset( $layers[ $slot ] ) ) {
				$layers[ $slot ] = (string) ( $at + 1 );
			}
		}
		return $layers;
	}

	/**
	 * The slots the picture draws, in the order in force, with their labels: the document's order, then the slots it
	 * leaves out in the usual order.
	 *
	 * @param array<mixed> $document The picture document to show.
	 * @param array<mixed> $slots    The slots document to show.
	 * @return array{order: list<string>, labels: array<string, string>}
	 */
	private static function layerOrder( array $document, array $slots ): array {
		$drawn  = array();
		$labels = array();
		foreach ( self::rows( $slots, 'slots' ) as $row ) {
			$key = self::text( $row, 'key' );
			if ( in_array( $key, Layout::DRAWN, true ) ) {
				$drawn[]        = $key;
				$labels[ $key ] = '' === self::text( $row, 'label' ) ? $key : self::text( $row, 'label' );
			}
		}
		$order = is_array( $document['order'] ?? null ) ? array_values( array_intersect( array_filter( $document['order'], 'is_string' ), $drawn ) ) : array();
		foreach ( Layout::DRAWN as $key ) {
			if ( in_array( $key, $drawn, true ) && ! in_array( $key, $order, true ) ) {
				$order[] = $key;
			}
		}
		return array(
			'order'  => $order,
			'labels' => $labels,
		);
	}

	/**
	 * The section a settings field is shown in, by its control's ID: Width guide, Wheel guide, Assembly or Layout.
	 *
	 * @param string $field The control's ID.
	 */
	private static function home( string $field ): string {
		return match ( true ) {
			str_starts_with( $field, self::IDS . '-' . self::GUIDE ) => self::GUIDE,
			str_starts_with( $field, self::IDS . '-' . self::WHEELS ) => self::WHEELS,
			self::IDS . '-' . self::DAYS === $field => KitEditor::ASSEMBLY,
			default => KitEditor::LAYOUT,
		};
	}

	/**
	 * The assembly settings, with the assembly time from the settings document (#142).
	 *
	 * @param array<mixed> $document The assembly document to show.
	 * @param array<mixed> $settings The settings document to show.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}>
	 */
	private function assembly( array $document, array $settings ): array {
		$id   = self::IDS . '-assembly';
		$name = self::FIELD . '[assembly]';
		return array(
			array(
				'id'     => $id . '-fields',
				'legend' => '',
				'moves'  => false,
				'fold'   => '',
				'open'   => true,
				'fields' => array(
					// From 1.5.0, who decides it (B6, D-651).
					$this->field(
						self::IDS . '-settings-assembly',
						self::FIELD . '[settings][assembly]',
						__( 'Who chooses assembly', 'creative-skateboard-builder' ),
						'select',
						self::decides( $settings ),
						array(
							'options' => self::deciders(),
							'note'    => __( 'Always adds the fee to every build. Never leaves out assembly, its fee, the lead time and the returns notice.', 'creative-skateboard-builder' ),
						)
					),
					$this->field( $id . '-default_on', $name . '[default_on]', __( 'Assembly is chosen when a build starts', 'creative-skateboard-builder' ), 'checkbox', true === ( $document['default_on'] ?? false ) ? '1' : '' ),
					/* translators: %s: the shop's currency symbol. */
					$this->field( $id . '-fee', $name . '[fee]', sprintf( __( 'Fee (%s)', 'creative-skateboard-builder' ), html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ), 'text', self::measure( $document['fee'] ?? '' ), array( 'note' => __( 'Charged once for a build that is put together. 0 for none.', 'creative-skateboard-builder' ) ) ),
					$this->field(
						$id . '-lead_time',
						$name . '[lead_time]',
						__( 'Lead time', 'creative-skateboard-builder' ),
						'text',
						self::text( $document, 'lead_time' ),
						array(
							'max'  => Assembly::MAX_LEAD_TIME,
							'note' => __( 'How long putting a build together takes, such as 2 business days. The review says it after "Assembly time:".', 'creative-skateboard-builder' ),
						)
					),
					$this->field(
						self::IDS . '-' . self::DAYS,
						self::FIELD . '[settings][lead_days]',
						__( 'Assembly time in business days', 'creative-skateboard-builder' ),
						'text',
						self::text( $settings, 'lead_days' ),
						array(
							'class' => 'short',
							'note'  => __( 'A number of business days, such as 2, or a range, such as 2-4, from 0 to 60. Shoppers do not see it. A plugin that gives a delivery date can count it. Leave it empty for none.', 'creative-skateboard-builder' ),
						)
					),
					$this->field( $id . '-returns_notice', $name . '[returns_notice]', __( 'Returns notice', 'creative-skateboard-builder' ), 'textarea', self::text( $document, 'returns_notice' ), array( 'max' => Assembly::MAX_RETURNS_NOTICE ) ),
				),
				'more'   => array(),
			),
		);
	}

	/**
	 * Who decides assembly as the settings say it (1.5.0, B6, D-651): `shopper` where they say nothing or something else.
	 *
	 * @param array<mixed> $settings The settings document to show.
	 */
	private static function decides( array $settings ): string {
		$decides = $settings['assembly'] ?? null;
		return is_string( $decides ) && isset( self::deciders()[ $decides ] ) ? $decides : 'shopper';
	}

	/**
	 * The choices of who decides assembly, the shopper's first (1.5.0, B6, D-651).
	 *
	 * @return array<string, string>
	 */
	private static function deciders(): array {
		return array(
			'shopper' => __( 'The shopper chooses', 'creative-skateboard-builder' ),
			'always'  => __( 'Always assembled', 'creative-skateboard-builder' ),
			'never'   => __( 'Never assembled', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * The picture settings: a layer for each slot the picture draws, and where the trucks sit on a deck that gives
	 * no wheelbase (D-192).
	 *
	 * @param array<mixed> $document The picture document to show.
	 * @param array<mixed> $slots    The slots document to show.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}>
	 */
	private function picture( array $document, array $slots ): array {
		$id      = self::IDS . '-picture';
		$name    = self::FIELD . '[picture]';
		$layers  = self::layerOrder( $document, $slots );
		$order   = $layers['order'];
		$labels  = $layers['labels'];
		$numbers = array();
		foreach ( range( 1, max( 1, count( $order ) ) ) as $number ) {
			$numbers[ (string) $number ] = 1 === $number ? __( '1, the bottom', 'creative-skateboard-builder' ) : number_format_i18n( $number );
		}
		$fields = array();
		foreach ( $order as $at => $key ) {
			$fields[] = $this->field(
				$id . '-layers-' . $key,
				$name . '[layers][' . $key . ']',
				/* translators: %s: a slot's label, such as Trucks. */
				sprintf( __( '%s layer', 'creative-skateboard-builder' ), $labels[ $key ] ?? $key ),
				'select',
				(string) ( $at + 1 ),
				array( 'options' => $numbers )
			);
		}
		$fields[] = $this->field(
			$id . '-wheelbase',
			$name . '[wheelbase]',
			__( 'Wheelbase where a deck gives none (in)', 'creative-skateboard-builder' ),
			'text',
			self::measure( is_string( $document['wheelbase'] ?? null ) ? $document['wheelbase'] : '' ),
			array( 'note' => __( 'Where the picture puts the trucks on a deck whose wheelbase is not in its specs, from 10 to 20 in. Leave it empty for the usual on a deck of its width and length.', 'creative-skateboard-builder' ) )
		);
		return array(
			array(
				'id'     => $id . '-fields',
				'legend' => '',
				'moves'  => false,
				'fold'   => '',
				'open'   => true,
				'fields' => $fields,
				'more'   => array(),
			),
		);
	}

	/**
	 * The Layout section's fields (D-255): the stage's side and the board's size on a desktop, the steps' search, from
	 * 1.1.0 the motion, and from 1.2.0 where shoppers find the builder, kept in the settings document (D-354): the
	 * Builder page (#113, D-348) and whether the kit's parts' pages show "Build a complete with this deck" (#115, D-349).
	 * A kit saved before 1.2.0 has no settings, and shows the button.
	 *
	 * @param array<mixed> $document The layout document to show.
	 * @param array<mixed> $settings The settings document to show.
	 * @param int          $kit      The kit's ID.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}>
	 */
	private function layout( array $document, array $settings, int $kit ): array {
		$id      = self::IDS . '-layout';
		$name    = self::FIELD . '[layout]';
		$chosen  = static fn( string $key, array $choices ): string => is_string( $document[ $key ] ?? null ) ? $document[ $key ] : $choices[0];
		$fields  = array(
			$this->field(
				$id . '-stage-side',
				$name . '[stage_side]',
				__( 'Stage side on a desktop', 'creative-skateboard-builder' ),
				'select',
				$chosen( 'stage_side', KitLayout::SIDES ),
				array(
					'options' => array(
						'left'  => __( 'Left', 'creative-skateboard-builder' ),
						'right' => __( 'Right', 'creative-skateboard-builder' ),
					),
				)
			),
			$this->field(
				$id . '-board-size',
				$name . '[board_size]',
				__( 'Board size on a desktop', 'creative-skateboard-builder' ),
				'select',
				$chosen( 'board_size', KitLayout::SIZES ),
				array(
					'options' => array(
						'large'    => __( 'Large, 60% of the width', 'creative-skateboard-builder' ),
						'balanced' => __( 'Balanced, 50% of the width', 'creative-skateboard-builder' ),
					),
				)
			),
			$this->field(
				$id . '-search',
				$name . '[search]',
				__( 'Search in the steps', 'creative-skateboard-builder' ),
				'select',
				$chosen( 'search', KitLayout::SEARCHES ),
				array(
					'options' => array(
						'creative_search' => __( 'Creative Search where it is active, the builder\'s own otherwise', 'creative-skateboard-builder' ),
						'own'             => __( 'The builder\'s own always', 'creative-skateboard-builder' ),
					),
					'note'    => __( 'Creative Search corrects typing errors and ranks matches by how well they match. The builder\'s own search matches the words as typed.', 'creative-skateboard-builder' ),
				)
			),
			$this->field(
				$id . '-motion',
				$name . '[motion]',
				__( 'Motion', 'creative-skateboard-builder' ),
				'select',
				$chosen( 'motion', KitLayout::MOTIONS ),
				array(
					'options' => array(
						'playful' => __( 'Playful: parts move onto the board', 'creative-skateboard-builder' ),
						'subtle'  => __( 'Subtle: parts fade in, for every shopper', 'creative-skateboard-builder' ),
					),
					'note'    => __( 'A shopper whose device asks for less motion always sees fades.', 'creative-skateboard-builder' ),
				)
			),
		);
		$found   = null === $this->place ? array() : array( $this->builderPage( $settings, $kit ) );
		$found[] = $this->field(
			self::IDS . '-settings-start_button',
			self::FIELD . '[settings][start_button]',
			__( 'Show "Build a complete with this deck" on its parts\' pages', 'creative-skateboard-builder' ),
			'checkbox',
			false !== ( $settings['start_button'] ?? true ) ? '1' : '',
			array( 'note' => __( 'Puts "Build a complete with this deck" on the page of each part the kit\'s first slot offers. Where several kits offer a part, the one with the lowest menu order shows it, and the Products screen\'s Sorting sets that order. Off, the next of them shows it.', 'creative-skateboard-builder' ) )
		);
		// Smart swaps (#135, D-397): an unticked box sends 0, so a form that sends nothing keeps the kit's.
		$found[] = $this->field(
			self::IDS . '-settings-swaps',
			self::FIELD . '[settings][swaps]',
			__( 'Offer smart swaps', 'creative-skateboard-builder' ),
			'checkbox',
			false !== ( $settings['swaps'] ?? true ) ? '1' : '',
			array(
				'note'     => __( 'On the review and on the chosen card, offers the same board for less and a part for less or a better one in each slot, each checked to fit the build. Off, the builder offers none.', 'creative-skateboard-builder' ),
				'unticked' => '0',
			)
		);
		return array(
			array(
				'id'     => $id . '-fields',
				'legend' => '',
				'moves'  => false,
				'fold'   => '',
				'open'   => true,
				'fields' => $fields,
				'more'   => array(),
			),
			array(
				'id'     => $id . '-found',
				'legend' => __( 'Where shoppers find it', 'creative-skateboard-builder' ),
				'moves'  => false,
				'fold'   => '',
				'open'   => true,
				'fields' => $found,
				'more'   => array(),
			),
			array(
				'id'     => $id . '-shown',
				'legend' => __( 'Shown in the builder', 'creative-skateboard-builder' ),
				'moves'  => false,
				'fold'   => '',
				'open'   => true,
				'fields' => $this->switches( $settings ),
				'more'   => array(),
			),
		);
	}

	/**
	 * The Layout section's switches for what the builder shows (1.3.0, D-409): "Help me choose" at its start, and on
	 * the cards the ready builds that pick a part and its rating, kept in the settings document. Each is ticked for a
	 * kit that has none, as one saved before 1.3.0, and its box sends 0 unticked, so a form that sends none keeps the
	 * kit's. From 1.4.0 the 3D view, unticked for a kit that has none, and its trick buttons, ticked for one that has
	 * none and shown only once the kit's 3D view is saved on (#139, D-474); from 1.5.0 drawn hidden till then, so the
	 * admin kit shows them as the 3D view is ticked (F53, D-609). From 1.5.0 the review's Save build and the build's
	 * link, each ticked for a kit that has none (S1, S2, D-650).
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @return list<array<string, mixed>>
	 */
	private function switches( array $settings ): array {
		$fields = array();
		foreach ( array(
			'guide'      => array(
				__( 'Help me choose', 'creative-skateboard-builder' ),
				__( 'At the builder\'s start, offers a few optional questions that recommend ready builds. Off, the builder starts at its first step with no questions.', 'creative-skateboard-builder' ),
			),
			'picks'      => array(
				__( 'Ready-build picks on cards', 'creative-skateboard-builder' ),
				__( 'A card whose part a ready build uses says which, such as "Picked for Street". Off, no card says it.', 'creative-skateboard-builder' ),
			),
			'ratings'    => array(
				__( 'Ratings on cards', 'creative-skateboard-builder' ),
				__( 'A card whose part has reviews shows its star and score. Off, no card shows them. They are never shown while WooCommerce\'s star ratings are off.', 'creative-skateboard-builder' ),
			),
			'board_view' => array( '', '' ),
			'tricks'     => array(
				__( 'Trick buttons', 'creative-skateboard-builder' ),
				__( 'The 3D view offers buttons that play an ollie, a kickflip, a heelflip, a pop shove-it and a 360 flip. None plays until it is pressed.', 'creative-skateboard-builder' ),
			),
			'save_build' => array(
				__( 'Save build', 'creative-skateboard-builder' ),
				__( 'At the review, saves the build to the shopper\'s My builds, or offers a way to sign in. Off, builds saved before stay.', 'creative-skateboard-builder' ),
			),
			'build_link' => array(
				__( 'Link to this build', 'creative-skateboard-builder' ),
				__( 'At the review, the build\'s link with Copy link, to share it. Off, a link shared before still opens.', 'creative-skateboard-builder' ),
			),
		) as $key => [ $label, $note ] ) {
			if ( 'board_view' === $key ) {
				// From 1.5.0 the board's view in place of the 3D view's box (#156, D-690), read as the kit is: the 2D
				// picture where it says nothing, so an update changes no builder.
				$fields[] = $this->field(
					self::IDS . '-settings-board_view',
					self::FIELD . '[settings][board_view]',
					self::boardLabel(),
					'select',
					self::board( $settings )->value,
					array(
						'options' => self::boards(),
						'note'    => self::boardHelp() . ' ' . __( 'Save with the 3D view or both chosen to choose its trick buttons and where it opens.', 'creative-skateboard-builder' ),
					)
				);
				continue;
			}
			// The rest are on where the kit says nothing.
			$on       = $settings[ $key ] ?? true;
			$fields[] = $this->field(
				self::IDS . '-settings-' . $key,
				self::FIELD . '[settings][' . $key . ']',
				$label,
				'checkbox',
				false === $on ? '' : '1',
				array(
					'note'     => $note,
					'unticked' => '0',
					// Drawn always, so the admin kit shows it the moment the 3D view is ticked (F53, #192, D-609); with no
					// script it is hidden until the 3D view is saved on, and posts what the kit has (D-474).
					'hidden'   => 'tricks' === $key && ! self::board( $settings )->offers3d(),
				)
			);
			if ( 'tricks' === $key ) {
				// Where the 3D view opens (the options audit's T2, D-660), hidden as the trick buttons are.
				$fields[] = $this->field(
					self::IDS . '-settings-view_3d_opens',
					self::FIELD . '[settings][view_3d_opens]',
					__( 'The 3D view opens on', 'creative-skateboard-builder' ),
					'select',
					self::opening( $settings ),
					array(
						'options' => self::opens(),
						'note'    => __( 'Where the camera starts each time the 3D view opens. Shoppers can still turn it and use every view button.', 'creative-skateboard-builder' ),
						'hidden'  => ! self::board( $settings )->offers3d(),
					)
				);
				// See it at real size (1.6.0, D-909), hidden as the trick buttons are, posting what the kit has.
				$fields[] = $this->field(
					self::IDS . '-settings-ar',
					self::FIELD . '[settings][ar]',
					self::arLabel(),
					'checkbox',
					false === ( $settings['ar'] ?? true ) ? '' : '1',
					array(
						'note'     => self::arHelp(),
						'unticked' => '0',
						'hidden'   => ! self::board( $settings )->offers3d(),
					)
				);
			}
		}
		return $fields;
	}

	/**
	 * The places the 3D view may open on, by the names its buttons have (the options audit's T2, D-660).
	 *
	 * @return array<string, string>
	 */
	private static function opens(): array {
		return array(
			'build'   => __( 'The build, as Reset view shows it', 'creative-skateboard-builder' ),
			'graphic' => __( 'The graphic, as Graphic close-up shows it', 'creative-skateboard-builder' ),
			'top'     => __( 'The top, as Top shows it', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * Where the kit's 3D view opens: the place it stores, or the build for one it does not know or has none.
	 *
	 * @param array<mixed> $settings The settings document to show.
	 */
	private static function opening( array $settings ): string {
		$opens = $settings['view_3d_opens'] ?? null;
		return is_string( $opens ) && in_array( $opens, KitSettings::OPENS, true ) ? $opens : KitSettings::OPENS[0];
	}

	/**
	 * See it at real size's label (1.6.0, D-909), the same in the admin kit, the form without a script and a save's
	 * notice.
	 */
	private static function arLabel(): string {
		return __( 'See it at real size', 'creative-skateboard-builder' );
	}

	/**
	 * See it at real size's help (1.6.0, D-909).
	 */
	private static function arHelp(): string {
		/* translators: A field's help, 140 characters at most. */
		return __( 'On phones that can, a button in the 3D view shows the board in the room at its real size.', 'creative-skateboard-builder' );
	}

	/**
	 * Board view's label (1.5.0, #156, D-690).
	 */
	private static function boardLabel(): string {
		return __( 'Board view', 'creative-skateboard-builder' );
	}

	/**
	 * Board view's help (1.5.0, D-690).
	 */
	private static function boardHelp(): string {
		return /* translators: A field's help, 140 characters at most. */ __( 'The 3D view is drawn from the parts\' sizes, true to scale with shapes simplified. Where a browser can\'t show it, the 2D picture stays.', 'creative-skateboard-builder' );
	}

	/**
	 * The board's views, by the value `board_view` stores (1.5.0, #156, D-690).
	 *
	 * @return array<string, string>
	 */
	private static function boards(): array {
		return array(
			BoardView::Flat->value  => __( '2D picture', 'creative-skateboard-builder' ),
			BoardView::Solid->value => __( '3D view: the board opens in 3D', 'creative-skateboard-builder' ),
			BoardView::Both->value  => __( 'Both: the 2D picture with View in 3D', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * The kit's board view as the builder reads it (D-690): the one it stores where its `view_3d` agrees, otherwise the
	 * one `view_3d` stands for, the 2D picture where it has neither.
	 *
	 * @param array<mixed> $settings The settings document to show.
	 */
	private static function board( array $settings ): BoardView {
		$named = $settings['board_view'] ?? null;
		$on    = $settings['view_3d'] ?? null;
		return BoardView::read( is_string( $named ) ? BoardView::tryFrom( $named ) : null, is_bool( $on ) ? $on : null );
	}

	/**
	 * The Builder page (#113, D-348): the kit's own page, then each published page that holds the kit's Builder block.
	 * A page the kit has that is no longer one of them is listed too, said to be not in use, so that saving the tab
	 * keeps it and nothing changes while the owner is not looking.
	 *
	 * @param array<mixed> $document The settings document to show.
	 * @param int          $kit      The kit's ID.
	 * @return array<string, mixed>
	 */
	private function builderPage( array $document, int $kit ): array {
		$options = array( '' => __( 'The kit\'s own page', 'creative-skateboard-builder' ) );
		$pages   = null === $this->place ? array() : $this->place->pages( $kit );
		foreach ( $pages as $page ) {
			$options[ $page ] = self::pageTitle( $page );
		}
		$chosen = $document['builder_page'] ?? '';
		if ( is_int( $chosen ) && ! isset( $options[ $chosen ] ) ) {
			/* translators: %s: a page's title. */
			$options[ $chosen ] = sprintf( __( '%s (not in use now)', 'creative-skateboard-builder' ), self::pageTitle( $chosen ) );
		}
		return $this->field(
			self::IDS . '-settings-builder_page',
			self::FIELD . '[settings][builder_page]',
			__( 'Builder page', 'creative-skateboard-builder' ),
			'select',
			is_int( $chosen ) || is_string( $chosen ) ? (string) $chosen : '',
			array(
				'options' => $options,
				'note'    => __( 'The page shoppers build on. The kit\'s own page, "Build a complete with this deck" and the cart\'s Edit build send them there. The list holds the published pages that hold this kit\'s Builder block. A page that is taken down or loses the block is not used, and shoppers go to the kit\'s own page.', 'creative-skateboard-builder' ),
			)
		);
	}

	/**
	 * A page's title as a list shows it, or its number where it has none or is gone.
	 *
	 * @param int $page The page's ID.
	 */
	private static function pageTitle( int $page ): string {
		$title = get_post( $page ) instanceof WP_Post ? trim( wp_strip_all_tags( get_the_title( $page ) ) ) : '';
		/* translators: %d: a page's ID. */
		return '' === $title ? sprintf( __( 'Page %d', 'creative-skateboard-builder' ), $page ) : $title;
	}

	/**
	 * The Width guide section's fields (1.2.0, #114, D-350): whether the guide is shown, whether it has the builder's
	 * rows, and a group for each row, twelve at most. A kit with the builder's rows shows them in the rows, to start
	 * the shop's own from. The rows it has, and one empty one, are shown; the rest wait, hidden, for Add a row.
	 *
	 * @param array<mixed> $document The settings document to show.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>, hidden?: bool, remove?: string}>
	 */
	private function guide( array $document ): array {
		$id      = self::IDS . '-' . self::GUIDE;
		$name    = self::FIELD . '[settings][width_guide]';
		$guide   = is_array( $document['width_guide'] ?? null ) ? $document['width_guide'] : array();
		$plugins = ! isset( $guide['rows'] );
		$rows    = self::rows( $guide, 'rows' );
		if ( $plugins ) {
			$rows = self::pluginRows();
		}
		$groups = array(
			array(
				'id'     => $id . '-fields',
				'legend' => '',
				'moves'  => false,
				'fold'   => '',
				'open'   => true,
				'fields' => array(
					$this->field(
						$id . '-shown',
						$name . '[shown]',
						__( 'Show the width guide', 'creative-skateboard-builder' ),
						'checkbox',
						false !== ( $guide['shown'] ?? true ) ? '1' : '',
						array( 'note' => __( 'Off, the guide is left out of the page, and its rows are kept.', 'creative-skateboard-builder' ) )
					),
					$this->field(
						$id . '-plugins',
						$name . '[plugins]',
						__( 'Use the builder\'s rows', 'creative-skateboard-builder' ),
						'checkbox',
						$plugins ? '1' : '',
						array( 'note' => __( 'The builder\'s rows go by US shoe size and are shown in the shopper\'s language. Ticked, the rows below are not saved: untick it to save your own. With no rows, the guide has the builder\'s.', 'creative-skateboard-builder' ) )
					),
				),
				'more'   => array(),
			),
		);
		$shown  = count( $rows ) + 1;
		for ( $at = 0; $at < SizeGuide::MAX_ROWS; ++$at ) {
			$row = $rows[ $at ] ?? array();
			/* translators: %d: the row's number in the chart. */
			$legend   = sprintf( __( 'Row %d', 'creative-skateboard-builder' ), $at + 1 );
			$groups[] = array(
				'id'     => $id . '-rows-' . $at,
				'legend' => $legend,
				'moves'  => false,
				'fold'   => '',
				'open'   => true,
				'fields' => array(
					$this->field( $id . '-rows-' . $at . '-shoe', $name . '[rows][' . $at . '][shoe]', __( 'Shoe size', 'creative-skateboard-builder' ), 'text', self::text( $row, 'shoe' ), array( 'max' => SizeGuide::MAX_SHOE ) ),
					$this->field( $id . '-rows-' . $at . '-from', $name . '[rows][' . $at . '][from]', __( 'Deck width from (in)', 'creative-skateboard-builder' ), 'text', self::measure( $row['from'] ?? '' ) ),
					$this->field(
						$id . '-rows-' . $at . '-to',
						$name . '[rows][' . $at . '][to]',
						__( 'Deck width to (in)', 'creative-skateboard-builder' ),
						'text',
						self::measure( $row['to'] ?? '' ),
						array( 'note' => __( 'Leave it empty for that width and wider.', 'creative-skateboard-builder' ) )
					),
				),
				'more'   => array(),
				'hidden' => $at >= $shown,
				'remove' => __( 'Remove', 'creative-skateboard-builder' ),
			);
		}
		return $groups;
	}

	/**
	 * The Wheel guide section's fields (1.3.0, #134): a group a riding style, with its smallest and largest wheel. A
	 * style the kit gives no sizes shows empty fields, and its note says the builder's sizes it then has.
	 *
	 * @param array<mixed> $document The settings document to show.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}>
	 */
	private function wheels( array $document ): array {
		$id    = self::IDS . '-' . self::WHEELS;
		$name  = self::FIELD . '[settings][wheel_guide]';
		$rows  = array();
		$guide = is_array( $document['wheel_guide'] ?? null ) ? $document['wheel_guide'] : array();
		foreach ( self::rows( $guide, 'rows' ) as $row ) {
			$rows[ self::text( $row, 'style' ) ] = $row;
		}
		$groups = array();
		foreach ( RidingStyle::cases() as $style ) {
			$row      = $rows[ $style->value ] ?? array();
			$plugins  = WheelGuide::plugins()->span( $style );
			$groups[] = array(
				'id'     => $id . '-' . $style->value,
				'legend' => Words::style( $style ),
				'moves'  => false,
				'fold'   => '',
				'open'   => true,
				'fields' => array(
					$this->field( $id . '-' . $style->value . '-from', $name . '[' . $style->value . '][from]', __( 'Smallest wheel (mm)', 'creative-skateboard-builder' ), 'text', self::measure( $row['from'] ?? '' ) ),
					$this->field(
						$id . '-' . $style->value . '-to',
						$name . '[' . $style->value . '][to]',
						__( 'Largest wheel (mm)', 'creative-skateboard-builder' ),
						'text',
						self::measure( $row['to'] ?? '' ),
						/* translators: 1: the smallest wheel size the builder recommends, such as 50 mm. 2: the largest, such as 54 mm. */
						array( 'note' => sprintf( __( 'Leave both empty for the builder\'s %1$s to %2$s. Leave this one empty for the smallest alone.', 'creative-skateboard-builder' ), Words::measure( $plugins->from ), Words::measure( $plugins->to ?? $plugins->from ) ) )
					),
				),
				'more'   => array(),
			);
		}
		return $groups;
	}

	/**
	 * The plugin's rows of the width guide, as the editor starts from them.
	 *
	 * @return list<array{shoe: string, from: string, to: string}>
	 */
	private static function pluginRows(): array {
		return array_map(
			static fn( array $row ): array => array(
				'shoe' => $row['shoe'],
				'from' => $row['from']->decimal(),
				'to'   => null === $row['to'] ? '' : $row['to']->decimal(),
			),
			WidthGuide::defaults()
		);
	}

	/**
	 * Whether the width guide's rows were typed in while "Use the builder's rows" was ticked, so they are not saved. The
	 * script unticks the box as a row is typed in; without it, the rows come back as typed, and are held to the plugin's
	 * rows as the editor drew them. A row left empty is no row.
	 *
	 * @param array<mixed> $sent The tab's fields.
	 */
	private static function typedOver( array $sent ): bool {
		$settings = is_array( $sent['settings'] ?? null ) ? $sent['settings'] : array();
		$guide    = is_array( $settings['width_guide'] ?? null ) ? $settings['width_guide'] : array();
		if ( '' === self::text( $guide, 'plugins' ) || ! is_array( $guide['rows'] ?? null ) ) {
			return false;
		}
		$typed = array();
		foreach ( $guide['rows'] as $row ) {
			$row    = is_array( $row ) ? $row : array();
			$fields = array( self::text( $row, 'shoe' ), self::text( $row, 'from' ), self::text( $row, 'to' ) );
			if ( array( '', '', '' ) !== $fields ) {
				$typed[] = $fields;
			}
		}
		$drawn = array_map( static fn( array $row ): array => array( trim( $row['shoe'] ), self::measure( $row['from'] ), self::measure( $row['to'] ) ), self::pluginRows() );
		return $typed !== $drawn;
	}

	/**
	 * A field as the template draws it.
	 *
	 * @param string                    $id    The control's ID.
	 * @param string                    $name  The name it is sent under.
	 * @param string                    $label Its label.
	 * @param string                    $type  `text`, `textarea`, `checkbox`, `select`, `search`, `hidden` or `static`.
	 * @param string|array<int, string> $value Its value; for a search field, what is chosen, by ID.
	 * @param array<string, mixed>      $more  `options`, `note`, `class`, `multiple`, `data` and `max`, where it has them.
	 * @return array<string, mixed>
	 */
	private function field( string $id, string $name, string $label, string $type, string|array $value, array $more = array() ): array {
		$error = $this->errors[ $id ] ?? '';
		foreach ( $this->errors as $field => $sentence ) {
			// A problem deeper than a field, an ID in a list of them, is the field's.
			if ( '' === $error && str_starts_with( $field, $id . '-' ) && 'hidden' !== $type ) {
				$error = $sentence;
			}
		}
		return $more + array(
			'id'       => $id,
			'name'     => $name,
			'label'    => $label,
			'type'     => $type,
			'value'    => $value,
			'error'    => $error,
			'options'  => array(),
			'note'     => '',
			'class'    => '',
			'multiple' => false,
			'data'     => array(),
			'max'      => 0,
			'choose'   => array(),
		);
	}

	/**
	 * Whether any of these fields was not saved.
	 *
	 * @param list<array<string, mixed>> $fields The fields.
	 */
	private static function wrong( array $fields ): bool {
		foreach ( $fields as $field ) {
			if ( '' !== ( $field['error'] ?? '' ) ) {
				return true;
			}
		}
		return false;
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
		if ( KitEditor::RULES === $name ) {
			return RuleSettings::DEFAULTS;
		}
		if ( KitEditor::ASSEMBLY === $name ) {
			return $this->settings->terms()->assembly;
		}
		if ( KitEditor::SETTINGS === $name && $unsaved ) {
			// On for new kits, Zach said on 26 Nov (D-476).
			return array(
				'schema_version' => 1,
				'view_3d'        => true,
			);
		}
		if ( KitEditor::PICTURE === $name || KitEditor::LAYOUT === $name || KitEditor::SETTINGS === $name ) {
			return array( 'schema_version' => 1 );
		}
		if ( KitEditor::SLOTS !== $name ) {
			return array();
		}
		$labels = self::kinds();
		$slots  = array();
		foreach ( array(
			SlotKey::DECK     => array( true, 1 ),
			SlotKey::TRUCKS   => array( true, 2 ),
			SlotKey::WHEELS   => array( true, 4 ),
			SlotKey::RISERS   => array( false, 2 ),
			SlotKey::BEARINGS => array( true, 8 ),
			SlotKey::HARDWARE => array( true, 8 ),
			SlotKey::GRIP     => array( true, 1 ),
		) as $key => $slot ) {
			$slots[] = array(
				'key'      => $key,
				'label'    => $labels[ $key ],
				'required' => $slot[0],
				'units'    => $slot[1],
			);
		}
		return array( 'slots' => $slots );
	}

	/**
	 * The kinds of part the rules read, by slot key.
	 *
	 * @return array<string, string>
	 */
	private static function kinds(): array {
		return array(
			SlotKey::DECK     => __( 'Deck', 'creative-skateboard-builder' ),
			SlotKey::TRUCKS   => __( 'Trucks', 'creative-skateboard-builder' ),
			SlotKey::WHEELS   => __( 'Wheels', 'creative-skateboard-builder' ),
			SlotKey::RISERS   => __( 'Risers', 'creative-skateboard-builder' ),
			SlotKey::BEARINGS => __( 'Bearings', 'creative-skateboard-builder' ),
			SlotKey::HARDWARE => __( 'Hardware', 'creative-skateboard-builder' ),
			SlotKey::GRIP     => __( 'Grip tape', 'creative-skateboard-builder' ),
			SlotKey::SPACERS  => __( 'Spacers', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * A problem as a sentence that names its field.
	 *
	 * @param array{document: string, code: string, path: string, values: array<string, string>} $problem The problem.
	 * @param array<string, array<mixed>|null>                                                   $shown   The kit's documents as the tab will show them.
	 */
	private static function problem( array $problem, array $shown ): string {
		$values = $problem['values'];
		$part   = (int) ( $values['part'] ?? 0 );
		return Sentences::kit(
			$problem['code'],
			self::named( $problem['document'], $problem['path'], $shown ),
			array(
				'preset'  => $values['preset'] ?? '',
				'slot'    => self::slotLabel( $shown, $values['slot'] ?? '' ),
				'part'    => $part > 0 ? ( self::products( array( $part ) )[ $part ] ?? '' ) : '',
				'rule'    => strtoupper( $values['rule'] ?? '' ),
				'message' => $values['message'] ?? '',
			)
		);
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
	 * A field's name as the notices say it: where it is, then its label.
	 *
	 * @param string                           $document The document's name.
	 * @param string                           $path     The field's path in the document.
	 * @param array<string, array<mixed>|null> $shown    The kit's documents as the tab will show them.
	 */
	private static function named( string $document, string $path, array $shown ): string {
		$labels = array(
			'key'                => __( 'Kind of part', 'creative-skateboard-builder' ),
			'label'              => __( 'Label', 'creative-skateboard-builder' ),
			'help'               => __( 'Help text', 'creative-skateboard-builder' ),
			'question'           => __( 'Question', 'creative-skateboard-builder' ),
			'units'              => __( 'Units per build', 'creative-skateboard-builder' ),
			'default'            => __( 'Default part', 'creative-skateboard-builder' ),
			'sources.categories' => __( 'Categories', 'creative-skateboard-builder' ),
			'sources.brands'     => __( 'Brands', 'creative-skateboard-builder' ),
			'sources.products'   => __( 'Products', 'creative-skateboard-builder' ),
			'sources.attributes' => __( 'Attribute values', 'creative-skateboard-builder' ),
			'name'               => __( 'Name', 'creative-skateboard-builder' ),
			'description'        => __( 'Description', 'creative-skateboard-builder' ),
			'fee'                => __( 'Fee', 'creative-skateboard-builder' ),
			'lead_time'          => __( 'Lead time', 'creative-skateboard-builder' ),
			'lead_days'          => __( 'Assembly time in business days', 'creative-skateboard-builder' ),
			'returns_notice'     => __( 'Returns notice', 'creative-skateboard-builder' ),
			'range_tolerance'    => __( 'Allowed outside the maker\'s deck range', 'creative-skateboard-builder' ),
			'axle_fit'           => __( 'The axle fits within', 'creative-skateboard-builder' ),
			'axle_warn'          => __( 'The axle warns within', 'creative-skateboard-builder' ),
			'limits.low'         => __( 'Largest wheel on a low truck', 'creative-skateboard-builder' ),
			'limits.mid'         => __( 'Largest wheel on a mid truck', 'creative-skateboard-builder' ),
			'limits.high'        => __( 'Largest wheel on a high truck', 'creative-skateboard-builder' ),
			'over'               => __( 'Wheel over the limit by up to', 'creative-skateboard-builder' ),
			'riser'              => __( 'The riser to suggest', 'creative-skateboard-builder' ),
			'wheelbase'          => __( 'Wheelbase where a deck gives none', 'creative-skateboard-builder' ),
			'start_button'       => __( 'Show "Build a complete with this deck" on its parts\' pages', 'creative-skateboard-builder' ),
			'builder_page'       => __( 'Builder page', 'creative-skateboard-builder' ),
			'swaps'              => __( 'Offer smart swaps', 'creative-skateboard-builder' ),
			'stage_side'         => __( 'Stage side on a desktop', 'creative-skateboard-builder' ),
			'board_size'         => __( 'Board size on a desktop', 'creative-skateboard-builder' ),
			'search'             => __( 'Search in the steps', 'creative-skateboard-builder' ),
			'motion'             => __( 'Motion', 'creative-skateboard-builder' ),
			'show_presets'       => __( 'Show ready builds', 'creative-skateboard-builder' ),
			'width_guide'        => __( 'Width guide', 'creative-skateboard-builder' ),
			'width_guide.rows'   => __( 'Width guide', 'creative-skateboard-builder' ),
			'width_guide.shown'  => __( 'Show the width guide', 'creative-skateboard-builder' ),
			'wheel_guide'        => __( 'Wheel guide', 'creative-skateboard-builder' ),
			'wheel_guide.rows'   => __( 'Wheel guide', 'creative-skateboard-builder' ),
			'guide'              => __( 'Help me choose', 'creative-skateboard-builder' ),
			'picks'              => __( 'Ready-build picks on cards', 'creative-skateboard-builder' ),
			'ratings'            => __( 'Ratings on cards', 'creative-skateboard-builder' ),
			'view_3d'            => __( '3D view', 'creative-skateboard-builder' ),
			'board_view'         => __( 'Board view', 'creative-skateboard-builder' ),
			'tricks'             => __( 'Trick buttons', 'creative-skateboard-builder' ),
			'ar'                 => self::arLabel(),
			'assembly'           => __( 'Who chooses assembly', 'creative-skateboard-builder' ),
			'save_build'         => __( 'Save build', 'creative-skateboard-builder' ),
			'build_link'         => __( 'Link to this build', 'creative-skateboard-builder' ),
		);
		$found  = array();
		if ( 1 === preg_match( '/\Awheel_guide\.([a-z]+)\.(from|to)\z/', $path, $found ) && null !== RidingStyle::tryFrom( $found[1] ) ) {
			$label = 'from' === $found[2] ? __( 'Smallest wheel', 'creative-skateboard-builder' ) : __( 'Largest wheel', 'creative-skateboard-builder' );
			/* translators: 1: a riding style, such as Street. 2: a field's label, such as Smallest wheel. */
			return sprintf( __( 'Wheel guide, %1$s, %2$s', 'creative-skateboard-builder' ), Words::style( RidingStyle::from( $found[1] ) ), $label );
		}
		if ( 1 === preg_match( '/\Awidth_guide\.rows\[(\d+)\]\.?(.*)\z/', $path, $found ) ) {
			$label = array(
				'shoe' => __( 'Shoe size', 'creative-skateboard-builder' ),
				'from' => __( 'Deck width from', 'creative-skateboard-builder' ),
				'to'   => __( 'Deck width to', 'creative-skateboard-builder' ),
			)[ $found[2] ] ?? '';
			if ( '' === $label ) {
				/* translators: %d: a row's number in the width guide, 1 to 12. */
				return sprintf( __( 'Width guide, row %d', 'creative-skateboard-builder' ), (int) $found[1] + 1 );
			}
			/* translators: 1: a row's number in the width guide, 1 to 12. 2: a field's label, such as Shoe size. */
			return sprintf( __( 'Width guide, row %1$d, %2$s', 'creative-skateboard-builder' ), (int) $found[1] + 1, $label );
		}
		if ( 1 === preg_match( '/\A(slots|presets)\[(\d+)\]\.?(.*)\z/', $path, $found ) ) {
			$at    = (int) $found[2];
			$row   = self::rows( $shown[ $document ] ?? null, $found[1] )[ $at ] ?? array();
			$field = (string) preg_replace( '/\[\d+\].*\z/', '', $found[3] );
			if ( 'presets' === $found[1] ) {
				$label = str_starts_with( $field, 'picks.' ) ? self::slotLabel( $shown, substr( $field, 6 ) ) : ( $labels[ $field ] ?? '' );
				if ( '' === $label ) {
					/* translators: %d: a preset's number, 1 to 6. */
					return sprintf( __( 'Preset %d', 'creative-skateboard-builder' ), $at + 1 );
				}
				/* translators: 1: a preset's number. 2: a field's label, such as Name, or a slot's, such as Trucks. */
				return sprintf( __( 'Preset %1$d, %2$s', 'creative-skateboard-builder' ), $at + 1, $label );
			}
			$slot  = self::text( $row, 'label' );
			$label = $labels[ $field ] ?? '';
			if ( '' === $slot ) {
				if ( '' === $label ) {
					/* translators: %d: a slot's place in the list. */
					return sprintf( __( 'Slot %d', 'creative-skateboard-builder' ), $at + 1 );
				}
				/* translators: 1: a slot's place in the list. 2: a field's label, such as Units per build. */
				return sprintf( __( 'Slot %1$d, %2$s', 'creative-skateboard-builder' ), $at + 1, $label );
			}
			if ( '' === $label ) {
				/* translators: %s: a slot's label, such as Trucks. */
				return sprintf( __( 'The %s slot', 'creative-skateboard-builder' ), $slot );
			}
			/* translators: 1: a slot's label, such as Trucks. 2: a field's label, such as Units per build. */
			return sprintf( __( 'The %1$s slot, %2$s', 'creative-skateboard-builder' ), $slot, $label );
		}
		if ( 1 === preg_match( '/\A(r[1-6])\.(.+)\z/', $path, $found ) ) {
			$field = (string) preg_replace( '/\Arisers\[\d+\]\./', '', $found[2] );
			/* translators: 1: a rule's name, such as Wheels clear the trucks. 2: a setting's label. */
			return sprintf( __( '%1$s, %2$s', 'creative-skateboard-builder' ), self::ruleName( $found[1] ), $labels[ $field ] ?? $found[2] );
		}
		return $labels[ $path ] ?? self::title( $document );
	}

	/**
	 * A section's name.
	 *
	 * @param string $document The document's name.
	 */
	private static function title( string $document ): string {
		return match ( $document ) {
			KitEditor::SLOTS   => __( 'Slots', 'creative-skateboard-builder' ),
			KitEditor::RULES   => __( 'Rules', 'creative-skateboard-builder' ),
			KitEditor::PRESETS => __( 'Presets', 'creative-skateboard-builder' ),
			KitEditor::PICTURE => __( 'Picture', 'creative-skateboard-builder' ),
			KitEditor::LAYOUT, KitEditor::SETTINGS => __( 'Layout', 'creative-skateboard-builder' ),
			default            => __( 'Assembly', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * That a section was not saved.
	 *
	 * @param string $document The document's name.
	 */
	private static function refused( string $document ): string {
		return match ( $document ) {
			KitEditor::SLOTS   => __( 'The kit\'s slots were not saved. The Build tab shows them as you typed them, with what to put right.', 'creative-skateboard-builder' ),
			KitEditor::RULES   => __( 'The kit\'s rules were not saved. The Build tab shows them as you typed them, with what to put right.', 'creative-skateboard-builder' ),
			KitEditor::PRESETS => __( 'The kit\'s presets were not saved. The Build tab shows them as you typed them, with what to put right.', 'creative-skateboard-builder' ),
			KitEditor::PICTURE => __( 'The kit\'s picture settings were not saved. The Build tab shows them as you typed them, with what to put right.', 'creative-skateboard-builder' ),
			KitEditor::LAYOUT  => __( 'The kit\'s layout was not saved. The Build tab shows it as you chose it, with what to put right.', 'creative-skateboard-builder' ),
			KitEditor::SETTINGS => __( 'The kit\'s Builder page, the button on its parts\' pages, its width guide and its assembly time in business days were not saved. The Build tab shows them as you chose them, with what to put right.', 'creative-skateboard-builder' ),
			default            => __( 'The kit\'s assembly settings were not saved. The Build tab shows them as you typed them, with what to put right.', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * The settings' fields refused, each with the path of its first problem (D-385).
	 *
	 * @param list<array{document: string, code: string, path: string, values: array<string, string>}> $problems What the save found.
	 * @return array<string, string>
	 */
	private static function refusedFields( array $problems ): array {
		$fields = array();
		foreach ( $problems as $problem ) {
			if ( KitEditor::SETTINGS === $problem['document'] ) {
				$fields[ KitEditor::fieldOf( $problem['path'] ) ] ??= $problem['path'];
			}
		}
		return $fields;
	}

	/**
	 * That one of the settings' fields was not saved, while the rest was (D-385).
	 *
	 * @param string $field The field's key in the settings.
	 */
	private static function refusedField( string $field ): string {
		return match ( $field ) {
			'builder_page' => __( 'The kit\'s Builder page was not saved. The Build tab shows it as you chose it, with what to put right.', 'creative-skateboard-builder' ),
			'width_guide'  => __( 'The kit\'s width guide was not saved. The Build tab shows it as you typed it, with what to put right.', 'creative-skateboard-builder' ),
			'wheel_guide'  => __( 'The kit\'s wheel guide was not saved. The Build tab shows it as you typed it, with what to put right.', 'creative-skateboard-builder' ),
			'lead_days'    => __( 'The kit\'s assembly time in business days was not saved. The Build tab shows it as you typed it, with what to put right.', 'creative-skateboard-builder' ),
			'slot_questions' => __( 'The slots\' questions were not saved. The Build tab shows them as you typed them.', 'creative-skateboard-builder' ),
			// A field the editor never refuses alone: the sentence for the whole settings is true of it.
			default        => self::refused( KitEditor::SETTINGS ),
		};
	}

	/**
	 * A slot's label, or its key where it has none.
	 *
	 * @param array<string, array<mixed>|null> $shown The kit's documents as the tab will show them.
	 * @param string                           $key   The slot's key.
	 */
	private static function slotLabel( array $shown, string $key ): string {
		foreach ( self::rows( $shown[ KitEditor::SLOTS ] ?? null, 'slots' ) as $slot ) {
			if ( self::text( $slot, 'key' ) === $key && '' !== self::text( $slot, 'label' ) ) {
				return self::text( $slot, 'label' );
			}
		}
		return $key;
	}

	/**
	 * The section a document's notice leads to. The settings document (D-354) is shown in three: the Width guide where
	 * each of its problems is the guide's, Assembly where each is the assembly time's (#142), and Layout otherwise.
	 *
	 * @param string                                                                                   $document The document's name.
	 * @param list<array{document: string, code: string, path: string, values: array<string, string>}> $problems What the save found.
	 */
	private static function section( string $document, array $problems = array() ): string {
		if ( KitEditor::SETTINGS !== $document ) {
			return self::IDS . '-' . $document;
		}
		$paths = array_column( array_filter( $problems, static fn( array $problem ): bool => KitEditor::SETTINGS === $problem['document'] ), 'path' );
		$homes = array_unique( array_map( static fn( string $path ): string => self::home( self::id( KitEditor::SETTINGS, $path ) ), $paths ) );
		return self::IDS . '-' . ( 1 === count( $homes ) ? $homes[ array_key_first( $homes ) ] : KitEditor::LAYOUT );
	}

	/**
	 * Where a section's notice leads: its first refused field, which the tab shows as typed (the walkthrough of M15,
	 * finding 7; D-772), or the section where none is named. The section itself is the server's, behind the admin kit,
	 * and a link to it led nowhere.
	 *
	 * @param string                                                                                   $document The document's name.
	 * @param list<array{document: string, code: string, path: string, values: array<string, string>}> $problems What the save found.
	 */
	private static function first( string $document, array $problems ): string {
		foreach ( $problems as $problem ) {
			if ( $document === $problem['document'] ) {
				return self::id( $document, $problem['path'] );
			}
		}
		return self::section( $document, $problems );
	}

	/**
	 * A notice after the save, which leads to its field.
	 *
	 * @param string $field The field's ID.
	 * @param string $text  The sentence.
	 */
	private static function notice( string $field, string $text ): void {
		// WooCommerce prints its notices through wp_kses_post(), and what was typed is in these.
		WC_Admin_Meta_Boxes::add_error( sprintf( '<a href="#%s">%s</a>', esc_attr( $field ), esc_html( $text ) ) );
	}

	/**
	 * A control's ID from its document and its path there: `slots[2].units` is `cbuild-kit-slots-2-units`.
	 *
	 * @param string $document The document's name.
	 * @param string $path     The field's path in the document.
	 */
	private static function id( string $document, string $path ): string {
		$path = str_starts_with( $path, $document . '[' ) || $path === $document ? substr( $path, strlen( $document ) ) : $path;
		$tail = trim( (string) preg_replace( '/[\[\].]+/', '-', $path ), '-' );
		return self::IDS . '-' . $document . ( '' === $tail ? '' : '-' . $tail );
	}

	/**
	 * The transient a kit's refused sections are kept in for the person who sent them.
	 *
	 * @param int $kit The kit's ID.
	 */
	private static function kept( int $kit ): string {
		return Options::TRANSIENT_PREFIX . 'kit_draft_' . $kit . '_' . get_current_user_id();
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

	/**
	 * A document's list of rows, each a row; none where the document has no such list.
	 *
	 * @param mixed  $document The document.
	 * @param string $named    The list's name.
	 * @return list<array<mixed>>
	 */
	private static function rows( mixed $document, string $named ): array {
		$rows = is_array( $document ) && is_array( $document[ $named ] ?? null ) ? $document[ $named ] : array();
		return array_values( array_filter( $rows, 'is_array' ) );
	}

	/**
	 * A field of a row as text; a number as its digits.
	 *
	 * @param array<mixed> $row  The row.
	 * @param string       $name The field.
	 */
	private static function text( array $row, string $name ): string {
		$value = $row[ $name ] ?? '';
		return is_string( $value ) || is_int( $value ) ? (string) $value : '';
	}

	/**
	 * A measure or an amount as its field shows it: a decimal takes the shop's separator, anything else is as typed.
	 *
	 * @param mixed $value The document's value.
	 */
	private static function measure( mixed $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}
		return 1 === preg_match( '/\A\d+(\.\d+)?\z/', $value ) ? Labels::typed( $value ) : $value;
	}

	/**
	 * The names of the terms a list of IDs holds, by ID; one that is gone shows its number.
	 *
	 * @param mixed $ids The IDs.
	 * @return array<int, string>
	 */
	private static function terms( mixed $ids ): array {
		$names = array();
		$ids   = is_array( $ids ) ? array_values( array_filter( $ids, static fn( mixed $id ): bool => is_int( $id ) && $id > 0 ) ) : array();
		if ( count( $ids ) > 1 ) {
			_prime_term_caches( $ids );
		}
		foreach ( $ids as $id ) {
			$term         = get_term( $id );
			$names[ $id ] = $term instanceof WP_Term ? $term->name : '#' . $id;
		}
		return $names;
	}

	/**
	 * The names of the products a list of IDs holds, by ID; one that is gone shows its number.
	 *
	 * @param mixed $ids The IDs.
	 * @return array<int, string>
	 */
	private static function products( mixed $ids ): array {
		$names = array();
		$ids   = is_array( $ids ) ? array_values( array_filter( $ids, static fn( mixed $id ): bool => is_int( $id ) && $id > 0 ) ) : array();
		// Read together, so a slot's long list of products asks no query a product (the M9 audit's minor 11).
		if ( count( $ids ) > 1 ) {
			_prime_post_caches( $ids, true, true );
		}
		foreach ( $ids as $id ) {
			$product      = wc_get_product( $id );
			$names[ $id ] = $product instanceof WC_Product ? wp_strip_all_tags( $product->get_formatted_name() ) : '#' . $id;
		}
		return $names;
	}
}
