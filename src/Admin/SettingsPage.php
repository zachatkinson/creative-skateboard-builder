<?php
/**
 * WooCommerce > Settings > Builder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\AssemblyShown;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Cards as KitCards;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\ShopChoice;
use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\Form\Mount;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Cards;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Choices;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Controls;
use CreativeBranding\SkateboardBuilder\Admin\Settings\GraphicTermFields;
use CreativeBranding\SkateboardBuilder\Admin\Settings\PrintTermFields;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Refused;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Submission;
use CreativeBranding\SkateboardBuilder\Admin\Settings\SwitchTermFields;
use CreativeBranding\SkateboardBuilder\Admin\Settings\TabForm;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Terms;
use CreativeBranding\SkateboardBuilder\Admin\Settings\UploadCap;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SiteCount;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeMap;
use CreativeBranding\SkateboardBuilder\Port\GraphicsUsed;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Port\ShopDefaults;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Port\ShopStanding;
use CreativeBranding\SkateboardBuilder\Service\GraphicCount;
use CreativeBranding\SkateboardBuilder\Service\RouteTerms;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use CreativeBranding\SkateboardBuilder\Service\SettingsFields;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\StaffCapability;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\NoGraphicDeckWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;
use WC_Admin_Settings;
use WC_Settings_Page;

/**
 * The shop's settings, through WooCommerce's settings API (spec: Admin, Settings): the attribute mapping, which
 * source wins, the build discount, where a fixed-product coupon lands, the state route's rate limit and proxy
 * header, what a new kit's assembly starts from, the kits' features (1.10.0), shoppers' own graphics (1.9.0) and their
 * proofs, approval and printing (1.10.0). WooCommerce checks `manage_woocommerce` and its nonce before it asks a tab
 * to save (includes/admin/class-wc-admin-settings.php:87 and :91 in 11.2.2); this checks both again, since any code can fire
 * the hook. What is sent goes to `Service\SettingsEditor`, which saves all of it or none. When it saves none, what
 * the person typed is shown again with each problem beside its line.
 *
 * From 1.5.0 the tab's form is drawn inside the admin kit (docs/ADMIN-KIT.md, D-608), which DataForm stands in front
 * of in its cards: Where specs come from and Builds open, New kits and Advanced: visitor requests shut with a summary,
 * and from 1.9.0 Shoppers' own graphics shut (D-2112), as are from 1.10.0 Kit features and Proofs, approval and
 * printing. `Settings\Cards` lists the seven in their order.
 * The form with no script is the page, as it was.
 *
 * The class answers WooCommerce's settings API for the tab and holds nothing else: the cards are `Settings\Cards`,
 * what was sent `Settings\Submission`, what was refused and where each refusal is shown `Settings\Refused` (the 1.6.0
 * cohesion review's §1.3, D-1181).
 *
 * @since 0.3.0
 */
final class SettingsPage extends WC_Settings_Page {

	/**
	 * How many blank lines the mapping ends with. More appear after each save, so the form needs no script.
	 */
	public const int BLANK_LINES = 3;

	/**
	 * What was sent and refused, to show again; null when nothing was.
	 *
	 * @var Refused|null
	 */
	private ?Refused $refused = null;

	/**
	 * Where the graphics' settings are read, as their save writes them; null where the page was built without it.
	 *
	 * @var GraphicTerms|null
	 */
	private ?GraphicTerms $graphics = null;

	/**
	 * Where the shop's defaults for the kits' switches are read (1.10.0, D-2492); null where the page was built without
	 * it, by the previous release's container during an update.
	 *
	 * @var ShopDefaults|null
	 */
	private ?ShopDefaults $switches = null;

	/**
	 * How many graphics no order holds the site keeps (1.10.0, #297, D-2732); null where the page was built without
	 * it, by the previous release's container during an update.
	 *
	 * @var GraphicCount|null
	 */
	private ?GraphicCount $count = null;

	/**
	 * Whether the shop offers a shopper's graphic (1.10.0, D-2770); null where the page was built without it.
	 *
	 * @var GraphicsUsed|null
	 */
	private ?GraphicsUsed $used = null;

	/**
	 * Where the printing's settings are read, from 1.11.0 (the 1.11.0 audit's ALL-A-2, D-3322); null where the page
	 * was built by 1.10.0's container, which reads the stored settings.
	 *
	 * @var PrintTerms|null
	 */
	private ?PrintTerms $printing = null;

	/**
	 * The kits that differ from the shop's defaults, from 1.14.0 (#391, D-4075); null where the page was built without
	 * it, by the previous release's container during an update, which lists the kits as 1.13.0 did.
	 *
	 * @var ShopStanding|null
	 */
	private ?ShopStanding $standing = null;

	/**
	 * Whether no deck takes a graphic and none is stored, read once a request.
	 *
	 * @var bool|null
	 */
	private ?bool $unused = null;

	/**
	 * The count, read once a request where the page shows it.
	 *
	 * @var SiteCount|null
	 */
	private ?SiteCount $counted = null;

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param ShopSettings   $settings The shop's settings.
	 * @param SettingsEditor $editor   Checks and saves them.
	 */
	public function __construct( private ShopSettings $settings, private SettingsEditor $editor ) {
		$this->id    = SettingsTab::ID;
		$this->label = __( 'Builder', 'creative-skateboard-builder' );
		parent::__construct();
		add_action( 'woocommerce_admin_field_' . Controls::MAPPING, array( $this, 'mappingField' ), 10, 0 );
		add_action( 'woocommerce_admin_field_' . Controls::ORDER, array( $this, 'orderField' ), 10, 0 );
		add_action( 'woocommerce_admin_field_' . Controls::TERMS, array( $this, 'termsField' ), 10, 1 );
	}

	/**
	 * The tab's fields: each card a section with its heading, then the fields the plugin draws itself.
	 *
	 * @since 0.3.0
	 * @since 0.4.0 The builds, the visitors and the new kits.
	 *
	 * @param string $section_id The section; the tab has one.
	 * @return list<array<string, string>>
	 */
	protected function get_settings_for_section_core( $section_id ) {
		unset( $section_id );
		$fields = array();
		foreach ( Cards::all() as $card => $about ) {
			$id     = 'cbuild_' . $card . '_settings';
			$fields = array(
				...$fields,
				array(
					'title' => $about['title'],
					'type'  => 'title',
					'desc'  => in_array( $card, array( GraphicTermFields::CARD, PrintTermFields::CARD ), true ) && $this->unused() ? NoGraphicDeckWords::line() : $about['desc'],
					'id'    => $id,
				),
				...( Cards::SPECS === $card ? array(
					array(
						'type' => Controls::MAPPING,
						'id'   => Controls::MAPPING,
					),
					array(
						'type' => Controls::ORDER,
						'id'   => Controls::ORDER,
					),
				) : array(
					array(
						'type'  => Controls::TERMS,
						'id'    => Controls::TERMS . '_' . $card,
						'group' => $card,
					),
				) ),
				array(
					'type' => 'sectionend',
					'id'   => $id,
				),
			);
		}
		return $fields;
	}

	/**
	 * The tab, inside the admin kit's mount.
	 *
	 * @since 1.5.0
	 */
	public function output(): void {
		echo Mount::open( $this->form() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Mount escapes the form's description and its summary.
		parent::output();
		echo Mount::close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Two closing tags.
		$this->kitsOwn();
	}

	/**
	 * The kits that set a feature of their own, each linked to its Build tab at the first, under the form with a script
	 * and without (1.10.0, D-2492): the shop's defaults do not reach those features.
	 *
	 * @since 1.10.0
	 */
	private function kitsOwn(): void {
		if ( null !== $this->standing ) {
			$this->kitsDiffering( $this->standing );
			return;
		}
		$kits = $this->switches?->overriding() ?? array();
		if ( array() === $kits ) {
			return;
		}
		$names = Terms::described();
		$rows  = array();
		foreach ( $kits as $kit ) {
			$rows[] = array(
				'name'    => $kit['name'],
				'edit'    => $kit['edit'] . '#' . KitCards::at( 'settings.' . $kit['own'][0] ),
				'differs' => ListWords::joined( array_map( static fn( string $key ): string => $names[ ShopSwitches::FIELD . $key ]['label'], $kit['own'] ) ),
			);
		}
		self::differing( $rows );
	}

	/**
	 * From 1.14.0 a card shut like the others, its summary how many kits differ from the shop's defaults, holding a
	 * table of each such kit and only how it differs, the kit linked to its Build tab (#391, D-4065, D-4075). A
	 * `<details>`, so it opens and shuts with no script. No kit differs, no card.
	 *
	 * @param ShopStanding $standing The kits that differ.
	 */
	private function kitsDiffering( ShopStanding $standing ): void {
		$kits = $standing->differing();
		if ( array() === $kits ) {
			return;
		}
		$described = SwitchTermFields::described();
		$rows      = array();
		foreach ( $kits as $kit ) {
			$said = array();
			foreach ( $kit['differs'] as $key => $value ) {
				$field  = $described[ ShopSwitches::FIELD . $key ];
				$said[] = sprintf(
					/* translators: 1: a kit feature, such as Ratings on cards. 2: the kit's value for it, such as Off. */
					_x( '%1$s: %2$s', 'a kit feature and its value', 'creative-skateboard-builder' ),
					$field['label'],
					( $field['options'] ?? array() )[ is_bool( $value ) ? ( $value ? '1' : '0' ) : $value ] ?? ''
				);
			}
			$rows[] = array(
				'name'    => $kit['name'],
				'edit'    => $kit['edit'] . '#' . KitCards::at( 'settings.' . array_key_first( $kit['differs'] ) ),
				'differs' => ListWords::joined( $said ),
			);
		}
		self::differing( $rows );
	}

	/**
	 * Draw the card, from 1.14.0 a `<details>` with how many kits differ as its summary (D-4075).
	 *
	 * @param list<array{name: string, edit: string, differs: string}> $rows Each kit: its name, its Build tab's address and how it differs, in words.
	 */
	private static function differing( array $rows ): void {
		$summary = sprintf(
			/* translators: %s: how many kits differ from the shop's defaults, such as 2. */
			_n( '%s kit differs from the shop\'s defaults', '%s kits differ from the shop\'s defaults', count( $rows ), 'creative-skateboard-builder' ),
			PlainNumber::of( count( $rows ) )
		);
		require CBUILD_PATH . 'templates/admin/settings-kits-differ.php';
	}

	/**
	 * This page, listing only how each kit differs from the shop's defaults (#391, D-4075). Called only from the
	 * container's additions (D-208), as `withGraphics()`.
	 *
	 * @since 1.14.0
	 *
	 * @param ShopStanding $standing The kits that differ.
	 */
	public function withStanding( ShopStanding $standing ): self {
		$this->standing = $standing;
		return $this;
	}

	/**
	 * The tab's form, as the admin kit describes it: what is saved, or what was sent and refused with each refusal on
	 * its field (D-608).
	 *
	 * @since 1.5.0
	 */
	public function form(): Form {
		$lines = array_values( array_filter( $this->lines(), static fn( array $line ): bool => '' !== $line['attribute'] . $line['spec'] . $line['unit'] ) );
		return TabForm::of( $this->terms(), $lines, $this->order(), $this->refused?->errors() ?? Errors::none(), self::uploadCap(), $this->counted(), $this->unused() );
	}

	/**
	 * Draw one card's terms: any of `Settings\Cards`' seven, such as `pricing`, `requests` or `kits`.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $field The field as the tab lists it, with its `group`, the card.
	 */
	public function termsField( mixed $field ): void {
		$card  = is_array( $field ) && is_string( $field['group'] ?? null ) ? $field['group'] : '';
		$wrong = $this->refused?->terms() ?? array();
		$all   = Terms::rows( $this->terms(), self::uploadCap(), GraphicTermFields::CARD === $card ? $this->counted() : null );
		$rows  = array();
		foreach ( Cards::terms( $card ) as $name ) {
			$rows[] = $all[ $name ] + array(
				'id'      => Controls::term( $name ),
				'name'    => Controls::termName( $name ),
				'problem' => $wrong[ $name ] ?? '',
			);
		}
		if ( array() !== $rows ) {
			require CBUILD_PATH . 'templates/admin/settings-terms.php';
		}
	}

	/**
	 * Draw the attribute mapping.
	 *
	 * @since 0.3.0
	 */
	public function mappingField(): void {
		$lines    = $this->lines();
		$problems = $this->refused?->lines() ?? array();
		$units_at = $this->refused?->units() ?? array();
		for ( $blank = 0; $blank < self::BLANK_LINES; $blank++ ) {
			$lines[] = array(
				'attribute' => '',
				'spec'      => '',
				'unit'      => '',
			);
		}
		$attributes = array();
		foreach ( wc_get_attribute_taxonomies() as $taxonomy ) {
			$attributes[ wc_attribute_taxonomy_name( $taxonomy->attribute_name ) ] = $taxonomy->attribute_label;
		}
		$specs = Choices::specs();
		$units = Choices::units();
		$max   = AttributeMap::MAX_NAME;
		require CBUILD_PATH . 'templates/admin/settings-mapping.php';
	}

	/**
	 * Draw which source wins.
	 *
	 * @since 0.3.0
	 */
	public function orderField(): void {
		$order   = $this->order();
		$problem = $this->refused?->order() ?? '';
		$sources = Choices::sources();
		$places  = array(
			__( 'First', 'creative-skateboard-builder' ),
			__( 'Second', 'creative-skateboard-builder' ),
			__( 'Third', 'creative-skateboard-builder' ),
		);
		require CBUILD_PATH . 'templates/admin/settings-order.php';
	}

	/**
	 * Save what was sent, or keep it to show again with what is wrong.
	 *
	 * @since 0.3.0
	 */
	public function save(): void {
		if ( ! StaffCapability::held() ) {
			return;
		}
		check_admin_referer( 'woocommerce-settings' );
		$sent  = Submission::sent();
		$draft = $this->editor->submit( $sent['lines'], $sent['order'], $sent['terms'], wc_get_price_decimal_separator() );
		if ( $draft->saved() ) {
			return;
		}
		$this->refused = new Refused( $sent['lines'], $sent['order'], $sent['terms'], $draft );
		WC_Admin_Settings::add_error( __( 'The settings were not saved. Each problem is shown beside its field.', 'creative-skateboard-builder' ) );
	}

	/**
	 * The mapping's lines the tab shows: as sent where the save refused them, blank ones too, else as stored.
	 *
	 * @return list<array{attribute: string, spec: string, unit: string}>
	 */
	private function lines(): array {
		if ( null !== $this->refused ) {
			return $this->refused->lines;
		}
		$lines = array();
		foreach ( $this->settings->attributeMapping() as $map ) {
			$lines[] = $map->toArray();
		}
		return $lines;
	}

	/**
	 * The sources the tab shows in their places: as sent where the save refused them, else as stored.
	 *
	 * @return list<string>
	 */
	private function order(): array {
		return $this->refused->order ?? $this->settings->sourceOrder()->names();
	}

	/**
	 * What each of the terms shows: as sent where the save refused them, else as stored.
	 *
	 * @return array<string, string>
	 */
	private function terms(): array {
		return ( $this->refused->terms ?? $this->shown( $this->settings->terms() ) ) + $this->graphicsShown() + SwitchTermFields::shown( $this->switches?->switches() ?? ShopChoice::shop() );
	}

	/**
	 * This page, reading the graphics' settings through `GraphicTerms` (the 1.9.0 release audit's COH-B2-12, D-2341).
	 * Called only from the container's additions (D-208). The page is the one WooCommerce was handed, with its hooks
	 * added in its constructor, so it is given the port itself, not copied.
	 *
	 * @since 1.9.0
	 *
	 * @param GraphicTerms $graphics Where the graphics' settings are read.
	 */
	public function withGraphics( GraphicTerms $graphics ): self {
		$this->graphics = $graphics;
		return $this;
	}

	/**
	 * This page, reading the shop's defaults for the kits' switches and the kits that set their own (1.10.0, D-2492).
	 * Called only from the container's additions (D-208), as `withGraphics()`.
	 *
	 * @since 1.10.0
	 *
	 * @param ShopDefaults $switches Where the shop's defaults are read.
	 */
	public function withSwitches( ShopDefaults $switches ): self {
		$this->switches = $switches;
		return $this;
	}

	/**
	 * This page, saying under Graphics the site keeps how many it keeps now (1.10.0, #297, D-2732). Called only from the
	 * container's additions (D-208), as `withGraphics()`.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicCount $count How many graphics no order holds the site keeps.
	 */
	public function withCount( GraphicCount $count ): self {
		$this->count = $count;
		return $this;
	}

	/**
	 * This page, its graphics' cards saying no deck takes a shopper's graphic yet while none does and none is stored
	 * (1.10.0, D-2770). Called only from the container's additions (D-208), as `withGraphics()`.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicsUsed $used Whether the shop offers one.
	 */
	public function withUsed( GraphicsUsed $used ): self {
		$this->used = $used;
		return $this;
	}

	/**
	 * This page, reading the printing's settings through `PrintTerms`, the port the save goes through (the 1.11.0
	 * audit's ALL-A-2, D-3322). Called only from the container's additions (D-208), as `withGraphics()`.
	 *
	 * @since 1.11.0
	 *
	 * @param PrintTerms $printing Where the printing's settings are read.
	 */
	public function withPrinting( PrintTerms $printing ): self {
		$this->printing = $printing;
		return $this;
	}

	/**
	 * Whether no deck takes a graphic and none is stored; false where the page was built without the answer.
	 */
	private function unused(): bool {
		$this->unused ??= null !== $this->used && ! $this->used->inUse();
		return $this->unused;
	}

	/**
	 * The count, read once a request; null where the page was built without it.
	 */
	private function counted(): ?SiteCount {
		if ( null === $this->counted && null !== $this->count ) {
			$this->counted = $this->count->now();
		}
		return $this->counted;
	}

	/**
	 * The graphics' settings as their fields show them (1.9.0, D-2112): as `GraphicTerms` reads them, the port their
	 * save goes through (COH-B2-12, D-2341). A page built without it, by 1.8.0's container during an update, reads
	 * the stored settings, so a save from it never writes the defaults over the shop's. From 1.10.0 the printing's
	 * settings follow, as stored or each one's default (D-2200), and from 1.11.0 through `PrintTerms` where the container
	 * gave it (D-3322).
	 *
	 * @return array<string, string>
	 */
	private function graphicsShown(): array {
		$stored = get_option( Options::SETTINGS, array() );
		return array_map( 'strval', ( $this->graphics?->settings() ?? GraphicSettings::read( $stored ) )->values + ( $this->printing?->settings() ?? PrintSettings::read( $stored ) )->values );
	}

	/**
	 * The most bytes the site takes in one upload, which holds a shopper's graphic below the Largest file where it is
	 * lower (D-2222), and whether the network's limit is the one that holds it: on a network, WordPress's
	 * `upload_size_limit_filter()` holds `wp_max_upload_size()` to the network's Max upload file size and the site's
	 * space left (WordPress 7.2, wp-includes/ms-functions.php:2706, hooked at ms-default-filters.php:103; D-2485, D-2486).
	 */
	private static function uploadCap(): UploadCap {
		$host = wp_max_upload_size();
		return new UploadCap( $host, is_multisite() && upload_size_limit_filter( PHP_INT_MAX ) <= $host );
	}

	/**
	 * The stored terms as their fields show them: a decimal with the shop's separator (C-41; in 1.7.0's first
	 * draft `Settings\Terms::shown()`, and from 0.4.0 to 1.6.0 `typed()`).
	 *
	 * @param BuildTerms $terms The terms.
	 * @return array<string, string>
	 */
	private function shown( BuildTerms $terms ): array {
		$stored   = $terms->toArray();
		$route    = RouteTerms::read( $stored );
		$assembly = $terms->assembly;
		$text     = static fn( mixed $value ): string => is_string( $value ) ? $value : '';
		return array(
			SettingsFields::DISCOUNT    => Labels::typed( $text( $stored[ BuildTerms::DISCOUNT ] ) ),
			SettingsFields::COUPONS     => $terms->fixedCoupons,
			SettingsFields::RECOMMENDED => $terms->recommendedOrder,
			SettingsFields::RATE        => (string) $route->rateLimit,
			SettingsFields::HEADER      => $route->proxyHeader,
		) + array_diff_key( AssemblyShown::values( $assembly, array() ), array_flip( array( 'assembly', 'lead_days' ) ) );
	}
}
