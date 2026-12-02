<?php
/**
 * WooCommerce > Settings > Builder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\Form\Mount;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Choices;
use CreativeBranding\SkateboardBuilder\Admin\Settings\TabForm;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Terms;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeMap;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\SettingsDraft;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use WC_Admin_Settings;
use WC_Settings_Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The shop's settings, through WooCommerce's settings API (spec: Admin, Settings): the attribute mapping, which
 * source wins, the build discount, where a fixed-product coupon lands, the state route's rate limit and proxy
 * header, and what a new kit's assembly starts from. WooCommerce checks `manage_woocommerce` and its nonce before it asks a tab to save
 * (includes/admin/class-wc-admin-settings.php:87 and :91 in 11.2.2); this checks both again, since any code can fire
 * the hook. What is sent goes to `Service\SettingsEditor`, which saves all of it or none. When it saves none, what
 * the person typed is shown again with each problem beside its line.
 *
 * From 1.5.0 the tab's form is drawn inside the admin kit (docs/ADMIN-KIT.md, D-608), which DataForm stands in front
 * of in four cards: Where specs come from and Builds open, New kits and Advanced: visitor requests shut with a summary.
 * The form with no script is the page, as it was.
 *
 * @since 0.3.0
 */
final class SettingsPage extends WC_Settings_Page {

	/**
	 * How many blank lines the mapping ends with. More appear after each save, so the form needs no script.
	 */
	public const BLANK_LINES = 3;

	/**
	 * The field each of the terms' problems is on.
	 */
	private const array FIELDS = array(
		SettingsEditor::DISCOUNT_INVALID => 'discount',
		SettingsEditor::COUPONS_INVALID  => 'coupons',
		SettingsEditor::ORDER_UNKNOWN    => 'recommended',
		SettingsEditor::RATE_INVALID     => 'rate',
		SettingsEditor::HEADER_INVALID   => 'header',
		SettingsEditor::FEE_INVALID      => 'fee',
		SettingsEditor::LEAD_TIME_LONG   => 'lead_time',
		SettingsEditor::RETURNS_LONG     => 'returns_notice',
	);

	/**
	 * What was sent and refused, to show again; null when nothing was.
	 *
	 * @var array{lines: list<array{attribute: string, spec: string, unit: string}>, order: list<string>, terms: array<string, string>|null, draft: SettingsDraft}|null
	 */
	private ?array $refused = null;

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param ShopSettings   $settings The shop's settings.
	 * @param SettingsEditor $editor   Checks and saves them.
	 */
	public function __construct( private ShopSettings $settings, private SettingsEditor $editor ) {
		$this->id    = 'cbuild';
		$this->label = __( 'Builder', 'creative-skateboard-builder' );
		parent::__construct();
		add_action( 'woocommerce_admin_field_cbuild_mapping', array( $this, 'mappingField' ), 10, 0 );
		add_action( 'woocommerce_admin_field_cbuild_order', array( $this, 'orderField' ), 10, 0 );
		add_action( 'woocommerce_admin_field_cbuild_terms', array( $this, 'termsField' ), 10, 1 );
	}

	/**
	 * The tab's fields: each group a heading, then the fields the plugin draws itself.
	 *
	 * @since 0.3.0
	 * @since 0.4.0 The builds, the visitors and the new kits.
	 *
	 * @param string $section_id The section; the tab has one.
	 * @return list<array<string, string>>
	 */
	protected function get_settings_for_section_core( $section_id ) {
		unset( $section_id );
		return array(
			...self::section(
				'cbuild_specs_settings',
				__( 'Where specs come from', 'creative-skateboard-builder' ),
				__( 'Where the builder reads each part\'s specs. Saving a change here reads every part again, in the background.', 'creative-skateboard-builder' ),
				array(
					array(
						'type' => 'cbuild_mapping',
						'id'   => 'cbuild_mapping',
					),
					array(
						'type' => 'cbuild_order',
						'id'   => 'cbuild_order',
					),
				)
			),
			...self::section(
				'cbuild_pricing_settings',
				__( 'Builds', 'creative-skateboard-builder' ),
				__( 'What every build is sold on, and the order each step lists its parts in.', 'creative-skateboard-builder' ),
				array( self::terms( 'pricing' ) )
			),
			...self::section(
				'cbuild_kits_settings',
				__( 'New kits', 'creative-skateboard-builder' ),
				__( 'What the assembly settings of a new kit start from. A kit that is already set up keeps its own.', 'creative-skateboard-builder' ),
				array( self::terms( 'kits' ) )
			),
			...self::section(
				'cbuild_requests_settings',
				__( 'Advanced: visitor requests', 'creative-skateboard-builder' ),
				__( 'The builder asks the shop for prices and stock as a visitor picks parts. The limit keeps one address from asking too often. The address is never stored: a scrambled form of it is kept for the minute it is counted in.', 'creative-skateboard-builder' ),
				array( self::terms( 'requests' ) )
			),
		);
	}

	/**
	 * One section of the tab: its heading, its fields and its end.
	 *
	 * @param string                      $id     The section's ID.
	 * @param string                      $title  Its heading.
	 * @param string                      $desc   What it says under the heading.
	 * @param list<array<string, string>> $fields The fields the plugin draws in it.
	 * @return list<array<string, string>>
	 */
	private static function section( string $id, string $title, string $desc, array $fields ): array {
		return array(
			array(
				'title' => $title,
				'type'  => 'title',
				'desc'  => $desc,
				'id'    => $id,
			),
			...$fields,
			array(
				'type' => 'sectionend',
				'id'   => $id,
			),
		);
	}

	/**
	 * The field that draws one group of the terms.
	 *
	 * @param string $group The group: `pricing`, `kits` or `requests`.
	 * @return array<string, string>
	 */
	private static function terms( string $group ): array {
		return array(
			'type'  => 'cbuild_terms',
			'id'    => 'cbuild_terms_' . $group,
			'group' => $group,
		);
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
	}

	/**
	 * The tab's form, as the admin kit describes it: what is saved, or what was sent and refused with each refusal on
	 * its field (D-608).
	 *
	 * @since 1.5.0
	 */
	public function form(): Form {
		$lines = array();
		if ( null !== $this->refused ) {
			foreach ( $this->refused['lines'] as $line ) {
				if ( '' !== $line['attribute'] . $line['spec'] . $line['unit'] ) {
					$lines[] = $line;
				}
			}
		} else {
			foreach ( $this->settings->attributeMapping() as $map ) {
				$lines[] = $map->toArray();
			}
		}
		$order = null !== $this->refused ? $this->refused['order'] : $this->settings->sourceOrder()->names();
		return TabForm::of( $this->refused['terms'] ?? self::typed( $this->settings->terms() ), $lines, $order, $this->errors() );
	}

	/**
	 * What was refused, by the field it is on: each line of the mapping by its number, the order, and each term.
	 */
	private function errors(): Errors {
		$errors = Errors::none();
		if ( null === $this->refused ) {
			return $errors;
		}
		$mapping = array();
		$terms   = array();
		foreach ( $this->refused['draft']->problems as $problem ) {
			$code = $problem['code'];
			if ( SettingsEditor::ORDER_INVALID === $code ) {
				$errors = $errors->with( 'order', self::problem( $code ) );
			} elseif ( isset( self::FIELDS[ $code ] ) ) {
				$terms[ self::FIELDS[ $code ] ] ??= self::problem( $code );
			} else {
				$line      = (int) $problem['line'];
				$mapping[] = 0 === $line
					? self::problem( $code )
					/* translators: 1: the line's number in the attribute mapping, 2: what is wrong with it. */
					: sprintf( __( 'Line %1$d: %2$s', 'creative-skateboard-builder' ), $line, self::problem( $code ) );
			}
		}
		if ( array() !== $mapping ) {
			$errors = $errors->with( 'mapping', implode( ' ', $mapping ) );
		}
		foreach ( $terms as $field => $message ) {
			$errors = $errors->with( $field, $message );
		}
		return $errors;
	}

	/**
	 * Draw one group of the terms: `pricing`, `requests` or `kits`.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $field The field as the tab lists it, with its `group`.
	 */
	public function termsField( mixed $field ): void {
		$group = is_array( $field ) ? ( $field['group'] ?? '' ) : '';
		$typed = $this->refused['terms'] ?? null;
		$wrong = array();
		foreach ( null !== $typed && null !== $this->refused ? $this->refused['draft']->problems : array() as $problem ) {
			if ( isset( self::FIELDS[ $problem['code'] ] ) ) {
				$wrong[ self::FIELDS[ $problem['code'] ] ] = self::problem( $problem['code'] );
			}
		}
		$rows = array();
		foreach ( Terms::rows( $typed ?? self::typed( $this->settings->terms() ) ) as $name => $row ) {
			if ( $row['group'] === $group ) {
				$rows[] = $row + array(
					'id'      => Terms::id( $name ),
					'name'    => Terms::name( $name ),
					'problem' => $wrong[ $name ] ?? '',
				);
			}
		}
		if ( array() !== $rows ) {
			require CBUILD_PATH . 'templates/admin/settings-terms.php';
		}
	}

	/**
	 * The terms as their fields show them: a decimal with the shop's separator.
	 *
	 * @param BuildTerms $terms The terms.
	 * @return array<string, string>
	 */
	private static function typed( BuildTerms $terms ): array {
		$stored   = $terms->toArray();
		$discount = $stored[ BuildTerms::DISCOUNT ];
		$assembly = $terms->assembly;
		$text     = static fn( mixed $value ): string => is_string( $value ) ? $value : '';
		return array(
			'discount'       => Labels::typed( $text( $discount ) ),
			'coupons'        => $terms->fixedCoupons,
			'recommended'    => $terms->recommendedOrder,
			'rate'           => (string) $terms->rateLimit,
			'header'         => $terms->proxyHeader,
			'default_on'     => true === ( $assembly['default_on'] ?? false ) ? '1' : '',
			'fee'            => Labels::typed( $text( $assembly['fee'] ?? '' ) ),
			'lead_time'      => $text( $assembly['lead_time'] ?? '' ),
			'returns_notice' => $text( $assembly['returns_notice'] ?? '' ),
		);
	}

	/**
	 * Draw the attribute mapping.
	 *
	 * @since 0.3.0
	 */
	public function mappingField(): void {
		$lines    = array();
		$problems = array();
		$units_at = array();
		if ( null !== $this->refused ) {
			$lines = $this->refused['lines'];
			foreach ( $this->refused['draft']->problems as $problem ) {
				if ( SettingsEditor::ORDER_INVALID === $problem['code'] || isset( self::FIELDS[ $problem['code'] ] ) ) {
					// The order's own field shows it.
					continue;
				}
				$problems[ $problem['line'] ][] = self::problem( $problem['code'] );
				if ( in_array( $problem['code'], array( SettingsEditor::UNIT_UNKNOWN, SettingsEditor::UNIT_NOT_MEASURE ), true ) ) {
					$units_at[ $problem['line'] ] = true;
				}
			}
		} else {
			foreach ( $this->settings->attributeMapping() as $map ) {
				$lines[] = $map->toArray();
			}
		}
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
		$order   = null !== $this->refused ? $this->refused['order'] : $this->settings->sourceOrder()->names();
		$problem = null !== $this->refused && null === $this->refused['draft']->order ? self::problem( SettingsEditor::ORDER_INVALID ) : '';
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
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		check_admin_referer( 'woocommerce-settings' );

		$lines = array();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitised in line().
		$sent = isset( $_POST['cbuild_mapping'] ) && is_array( $_POST['cbuild_mapping'] ) ? wp_unslash( $_POST['cbuild_mapping'] ) : array();
		foreach ( $sent as $line ) {
			$lines[] = self::line( $line );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each name is sanitised below.
		$places = isset( $_POST['cbuild_order'] ) && is_array( $_POST['cbuild_order'] ) ? wp_unslash( $_POST['cbuild_order'] ) : array();
		$order  = array();
		// The selects with no script post each place's source; the kit's fixed list posts a row of one column (D-608).
		foreach ( $places as $name ) {
			if ( is_array( $name ) ) {
				$name = $name['source'] ?? '';
			}
			$order[] = is_string( $name ) ? sanitize_key( $name ) : '';
		}

		$terms = null;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitised below.
		$typed = isset( $_POST['cbuild_terms'] ) && is_array( $_POST['cbuild_terms'] ) ? wp_unslash( $_POST['cbuild_terms'] ) : null;
		if ( null !== $typed ) {
			$terms = array();
			foreach ( array_keys( Terms::described() ) as $name ) {
				$value          = $typed[ $name ] ?? '';
				$value          = is_string( $value ) ? $value : '';
				$terms[ $name ] = 'returns_notice' === $name ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
			}
		}

		$draft = $this->editor->submit( $lines, $order, $terms, wc_get_price_decimal_separator() );
		if ( $draft->saved() ) {
			return;
		}
		$this->refused = compact( 'lines', 'order', 'terms', 'draft' );
		WC_Admin_Settings::add_error( __( 'The settings were not saved. Each problem is shown beside its field.', 'creative-skateboard-builder' ) );
	}

	/**
	 * One line of the mapping as it was sent, each field as plain text.
	 *
	 * @param mixed $line The line.
	 * @return array{attribute: string, spec: string, unit: string}
	 */
	private static function line( mixed $line ): array {
		$text = static function ( string $field ) use ( $line ): string {
			$value = is_array( $line ) ? ( $line[ $field ] ?? '' ) : '';
			return is_string( $value ) ? sanitize_text_field( $value ) : '';
		};
		return array(
			'attribute' => $text( 'attribute' ),
			'spec'      => $text( 'spec' ),
			'unit'      => $text( 'unit' ),
		);
	}

	/**
	 * The words for a problem's code.
	 *
	 * @param string $code The code.
	 */
	private static function problem( string $code ): string {
		$words = array(
			SettingsEditor::ATTRIBUTE_MISSING => __( 'Choose the attribute this spec is read from, or clear the line.', 'creative-skateboard-builder' ),
			SettingsEditor::SPEC_MISSING      => __( 'Choose the spec this attribute feeds, or clear the line.', 'creative-skateboard-builder' ),
			SettingsEditor::ATTRIBUTE_LONG    => __( 'The attribute\'s name is too long. Use 190 characters or fewer.', 'creative-skateboard-builder' ),
			SettingsEditor::SPEC_UNKNOWN      => __( 'Choose a spec from the list.', 'creative-skateboard-builder' ),
			SettingsEditor::UNIT_UNKNOWN      => __( 'Choose a unit from the list.', 'creative-skateboard-builder' ),
			SettingsEditor::UNIT_NOT_MEASURE  => __( 'This spec is not a length, so it has no unit. Set the unit to the spec\'s own.', 'creative-skateboard-builder' ),
			SettingsEditor::DUPLICATE         => __( 'This attribute already feeds this spec on a line above. Clear one of the two.', 'creative-skateboard-builder' ),
			SettingsEditor::TOO_MANY          => __( 'The mapping holds 50 lines at most. Clear some lines.', 'creative-skateboard-builder' ),
			SettingsEditor::ORDER_INVALID     => __( 'Put each source in one place: first, second and third.', 'creative-skateboard-builder' ),
			SettingsEditor::DISCOUNT_INVALID  => __( 'Enter a percentage below 100 with up to two decimals, or 0 for none.', 'creative-skateboard-builder' ),
			SettingsEditor::COUPONS_INVALID   => __( 'Choose where the coupon applies from the list.', 'creative-skateboard-builder' ),
			SettingsEditor::ORDER_UNKNOWN     => __( 'Choose the Recommended order from the list.', 'creative-skateboard-builder' ),
			/* translators: 1: the least the limit may be, such as 10. 2: the most it may be, such as 6000. */
			SettingsEditor::RATE_INVALID      => sprintf( __( 'Enter a whole number from %1$d to %2$d.', 'creative-skateboard-builder' ), BuildTerms::RATE_MIN, BuildTerms::RATE_MAX ),
			SettingsEditor::HEADER_INVALID    => __( 'Enter the header\'s name alone, such as X-Forwarded-For: letters, digits and hyphens, starting with a letter, 64 characters at most.', 'creative-skateboard-builder' ),
			SettingsEditor::FEE_INVALID       => __( 'Enter an amount with up to four decimals, or 0 for none.', 'creative-skateboard-builder' ),
			SettingsEditor::LEAD_TIME_LONG    => __( 'The lead time is too long. Use 200 characters or fewer.', 'creative-skateboard-builder' ),
			SettingsEditor::RETURNS_LONG      => __( 'The returns notice is too long. Use 1,000 characters or fewer.', 'creative-skateboard-builder' ),
		);
		return $words[ $code ] ?? $code;
	}
}
