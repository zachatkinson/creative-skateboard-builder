<?php
/**
 * WooCommerce > Settings > Builder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Assembly as AssemblyCard;
use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\Form\Mount;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Assembly;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeMap;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\SettingsDraft;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use CreativeBranding\SkateboardBuilder\Support\Cast;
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
			array(
				'title' => __( 'Where specs come from', 'creative-skateboard-builder' ),
				'type'  => 'title',
				'desc'  => __( 'Where the builder reads each part\'s specs. Saving a change here reads every part again, in the background.', 'creative-skateboard-builder' ),
				'id'    => 'cbuild_specs_settings',
			),
			array(
				'type' => 'cbuild_mapping',
				'id'   => 'cbuild_mapping',
			),
			array(
				'type' => 'cbuild_order',
				'id'   => 'cbuild_order',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'cbuild_specs_settings',
			),
			array(
				'title' => __( 'Builds', 'creative-skateboard-builder' ),
				'type'  => 'title',
				'desc'  => __( 'What every build is sold on, and the order each step lists its parts in.', 'creative-skateboard-builder' ),
				'id'    => 'cbuild_pricing_settings',
			),
			array(
				'type'  => 'cbuild_terms',
				'id'    => 'cbuild_terms_pricing',
				'group' => 'pricing',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'cbuild_pricing_settings',
			),
			array(
				'title' => __( 'New kits', 'creative-skateboard-builder' ),
				'type'  => 'title',
				'desc'  => __( 'What the assembly settings of a new kit start from. A kit that is already set up keeps its own.', 'creative-skateboard-builder' ),
				'id'    => 'cbuild_kits_settings',
			),
			array(
				'type'  => 'cbuild_terms',
				'id'    => 'cbuild_terms_kits',
				'group' => 'kits',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'cbuild_kits_settings',
			),
			array(
				'title' => __( 'Advanced: visitor requests', 'creative-skateboard-builder' ),
				'type'  => 'title',
				'desc'  => __( 'The builder asks the shop for prices and stock as a visitor picks parts. The limit keeps one address from asking too often. The address is never stored: a scrambled form of it is kept for the minute it is counted in.', 'creative-skateboard-builder' ),
				'id'    => 'cbuild_requests_settings',
			),
			array(
				'type'  => 'cbuild_terms',
				'id'    => 'cbuild_terms_requests',
				'group' => 'requests',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'cbuild_requests_settings',
			),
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
		$typed = $this->refused['terms'] ?? null;
		$terms = $typed ?? self::typed( $this->settings->terms() );
		$rows  = $this->rows( $terms );
		$term  = static function ( string $name, string $type, string $help ) use ( $rows ): Field {
			$row = $rows[ $name ];
			return Field::of( $name, 'cbuild_terms[' . $name . ']', Cast::str( $row['label'] ), $type )
				->value( Cast::str( $row['value'] ) )
				->help( $help )
				->at( 'cbuild-terms-' . $name );
		};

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
		$specs   = array();
		$lengths = array();
		foreach ( SpecKey::cases() as $key ) {
			$specs[ $key->value ] = Labels::spec( $key );
			if ( null !== $key->unit() ) {
				$lengths[] = $key->value;
			}
		}
		$units = array( '' => __( 'The spec\'s own', 'creative-skateboard-builder' ) );
		foreach ( Unit::cases() as $unit ) {
			$units[ $unit->value ] = Labels::unit( $unit );
		}
		$sources = array();
		foreach ( Origin::cases() as $origin ) {
			$sources[ $origin->value ] = Labels::source( $origin );
		}
		$order = null !== $this->refused ? $this->refused['order'] : $this->settings->sourceOrder()->names();

		$fields = array(
			Field::rows(
				'mapping',
				'cbuild_mapping',
				__( 'Attribute mapping', 'creative-skateboard-builder' ),
				array(
					Field::of( 'attribute', '[attribute]', __( 'Attribute', 'creative-skateboard-builder' ), 'text' )
						->rules( required: true, maxLength: AttributeMap::MAX_NAME )
						->help( /* translators: A field's help, 140 characters at most. */ __( 'One of the shop\'s attributes, such as pa_width, or the name of an attribute a product has of its own.', 'creative-skateboard-builder' ) ),
					Field::of( 'spec', '[spec]', __( 'Spec', 'creative-skateboard-builder' ), 'text' )
						->control( 'select' )
						->choices( $specs )
						->rules( required: true ),
					Field::of( 'unit', '[unit]', __( 'Unit', 'creative-skateboard-builder' ), 'text' )
						->control( 'select' )
						->choices( $units )
						->help( /* translators: A field's help, 140 characters at most. */ __( 'What a value with no unit of its own is in.', 'creative-skateboard-builder' ) )
						->visibleWhen( 'spec', $lengths ),
				),
				SettingsEditor::MAX_LINES
			)
				->help( /* translators: A field's help, 140 characters at most. */ __( 'Read a spec from a product attribute the shop already fills in. A variation with no value of its own takes its parent\'s.', 'creative-skateboard-builder' ) )
				->words(
					__( 'Add a mapping', 'creative-skateboard-builder' ),
					__( 'Edit the mapping', 'creative-skateboard-builder' ),
					__( 'No attribute feeds a spec yet. Parts take their specs from their own fields and the makers\' charts. Add a mapping to read a spec, such as the deck\'s width, from an attribute.', 'creative-skateboard-builder' ),
					__( 'The mapping holds 50 lines at most.', 'creative-skateboard-builder' )
				)
				->distinct( array( 'attribute', 'spec' ), __( 'This attribute already feeds this spec.', 'creative-skateboard-builder' ) )
				->listed( $lines )
				->at( 'cbuild-mapping-1-attribute' ),
			Field::rows(
				'order',
				'cbuild_order',
				__( 'Which source wins', 'creative-skateboard-builder' ),
				array( Field::of( 'source', '[source]', __( 'Source', 'creative-skateboard-builder' ), 'text' )->control( 'select' )->choices( $sources ) ),
				count( $sources )
			)
				->help( /* translators: A field's help, 140 characters at most. */ __( 'Where two sources say different things, the one placed first is used, and the Catalogue check lists the part.', 'creative-skateboard-builder' ) )
				->words( '', '', '', '' )
				/* translators: 1: a source of a part's specs, such as The part's own field. 2: its new place in the order. 3: how many sources there are. */
				->fixed( __( '%1$s is now source %2$d of %3$d.', 'creative-skateboard-builder' ) )
				->listed( array_map( static fn( string $name ): array => array( 'source' => $name ), $order ) )
				->at( 'cbuild-order-0' ),
			$term( 'discount', 'text', /* translators: A field's help, 140 characters at most. */ __( 'Taken off each part of a build. 0 for none.', 'creative-skateboard-builder' ) )
				->suffix( '%' )
				->rules( maxLength: 5 ),
			$term( 'coupons', 'text', /* translators: A field's help, 140 characters at most. */ __( 'Where a coupon that takes a fixed amount off a product comes off, when the kit is one of its products.', 'creative-skateboard-builder' ) )
				->control( 'radio' )
				->choices( self::coupons() ),
			$term( 'recommended', 'text', /* translators: A field's help, 140 characters at most. */ __( 'How a step lists its parts until a shopper sorts them. The step\'s recommended part comes first either way.', 'creative-skateboard-builder' ) )
				->control( 'radio' )
				->choices( self::orders() ),
			$term( 'default_on', 'boolean', '' ),
			$term( 'fee', 'text', /* translators: A field's help, 140 characters at most. */ __( 'Charged once for a build that is put together. 0 for none.', 'creative-skateboard-builder' ) )
				->rules( maxLength: 14 ),
			$term( 'lead_time', 'text', /* translators: A field's help, 140 characters at most. */ __( 'How long putting a build together takes, such as 2 business days.', 'creative-skateboard-builder' ) )
				->rules( maxLength: Assembly::MAX_LEAD_TIME ),
			$term( 'returns_notice', 'text', /* translators: A field's help, 140 characters at most. */ __( 'Shown at the review to a shopper who chooses assembly.', 'creative-skateboard-builder' ) )
				->control( 'textarea' )
				->rules( maxLength: Assembly::MAX_RETURNS_NOTICE ),
			$term( 'rate', 'integer', /* translators: A field's help, 140 characters at most. */ __( 'An address that asks more often is told to wait until its minute ends.', 'creative-skateboard-builder' ) )
				->rules( required: true, min: 10, max: 6000 ),
			$term( 'header', 'text', /* translators: A field's help, 140 characters at most. */ __( 'Only behind a proxy that names the visitor\'s address, such as X-Forwarded-For. A visitor who can send it can get past the limit.', 'creative-skateboard-builder' ) )
				->rules( maxLength: 64 ),
			// What a shut card says it holds, in words with their units (the walkthrough of M15, finding 10).
			Field::says( 'kits_said', __( 'New kits', 'creative-skateboard-builder' ), self::kits( $rows ) ),
			Field::says( 'requests_said', __( 'Advanced: visitor requests', 'creative-skateboard-builder' ), self::requests( Cast::str( $rows['rate']['value'] ) ) ),
		);

		return Form::of(
			'cbuild-settings',
			$fields,
			array(
				Card::of( 'specs', __( 'Where specs come from', 'creative-skateboard-builder' ), array( 'mapping', 'order' ) )->alwaysOpen(),
				Card::of( 'builds', __( 'Builds', 'creative-skateboard-builder' ), array( 'discount', 'coupons', 'recommended' ) )->alwaysOpen(),
				Card::of( 'kits', __( 'New kits', 'creative-skateboard-builder' ), array( 'default_on', 'fee', 'lead_time', 'returns_notice' ) )->closed( 'kits_said' ),
				Card::of( 'requests', __( 'Advanced: visitor requests', 'creative-skateboard-builder' ), array( 'rate', 'header' ) )->closed( 'requests_said' ),
			)
		)->failed( $this->errors() )->leftToHost();
	}

	/**
	 * What New kits holds, as its shut card says it: the fee, and whether assembly is chosen at the start.
	 *
	 * @param array<string, array<string, mixed>> $rows The terms' rows, as shown.
	 */
	private static function kits( array $rows ): string {
		$fee   = Cast::str( $rows['fee']['value'] );
		$plain = str_replace( wc_get_price_decimal_separator(), '.', $fee );
		$price = is_numeric( $plain ) ? html_entity_decode( wp_strip_all_tags( wc_price( (float) $plain ) ), ENT_QUOTES, 'UTF-8' ) : $fee;
		return '1' === Cast::str( $rows['default_on']['value'] )
			/* translators: %s: the assembly fee, such as $15.00. */
			? sprintf( __( 'Chosen at the start, %s fee', 'creative-skateboard-builder' ), $price )
			/* translators: %s: the assembly fee, such as $15.00. */
			: sprintf( __( '%s fee', 'creative-skateboard-builder' ), $price );
	}

	/**
	 * What Advanced: visitor requests holds, as its shut card says it: the limit, with its unit.
	 *
	 * @param string $rate The limit, as shown.
	 */
	private static function requests( string $rate ): string {
		if ( 1 !== preg_match( '/\A\d{1,9}\z/', $rate ) ) {
			return $rate;
		}
		return sprintf(
			/* translators: %s: how many requests one address may make in a minute, such as 120. */
			_n( '%s request a minute from one address', '%s requests a minute from one address', (int) $rate, 'creative-skateboard-builder' ),
			number_format_i18n( (int) $rate )
		);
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
		foreach ( $this->rows( $typed ?? self::typed( $this->settings->terms() ) ) as $name => $row ) {
			if ( $row['group'] === $group ) {
				$rows[] = $row + array(
					'id'      => 'cbuild-terms-' . $name,
					'name'    => 'cbuild_terms[' . $name . ']',
					'problem' => $wrong[ $name ] ?? '',
				);
			}
		}
		if ( array() !== $rows ) {
			require CBUILD_PATH . 'templates/admin/settings-terms.php';
		}
	}

	/**
	 * The terms' fields, by name, each with its group, its label, its kind of control and what it shows.
	 *
	 * @param array<string, string> $shown What each field shows.
	 * @return array<string, array<string, mixed>>
	 */
	private function rows( array $shown ): array {
		return array(
			'discount'       => array(
				'group' => 'pricing',
				'label' => __( 'Build discount (%)', 'creative-skateboard-builder' ),
				'type'  => 'text',
				'value' => $shown['discount'] ?? '',
				'note'  => __( 'A percentage taken off each part of a build. 0 for none. Below 100, with up to two decimals.', 'creative-skateboard-builder' ),
				'max'   => 5,
			),
			'coupons'        => array(
				'group'   => 'pricing',
				'label'   => __( 'A fixed product discount coupon applies to', 'creative-skateboard-builder' ),
				'type'    => 'select',
				'value'   => $shown['coupons'] ?? '',
				'note'    => __( 'A coupon that takes a fixed amount off a product, where the kit is one of its products. On every part, the amount comes off each part of the build as well.', 'creative-skateboard-builder' ),
				'options' => self::coupons(),
			),
			'recommended'    => array(
				'group'   => 'pricing',
				'label'   => __( 'Recommended order', 'creative-skateboard-builder' ),
				'type'    => 'select',
				'value'   => $shown['recommended'] ?? '',
				'note'    => __( 'How each step of the builder lists its parts until a shopper sorts them. The step\'s recommended part comes first either way. The shop\'s own order is the one the Products screen\'s Sorting sets.', 'creative-skateboard-builder' ),
				'options' => self::orders(),
			),
			'rate'           => array(
				'group' => 'requests',
				'label' => __( 'Requests a minute from one address', 'creative-skateboard-builder' ),
				'type'  => 'text',
				'value' => $shown['rate'] ?? '',
				'note'  => __( 'A whole number from 10 to 6000. An address that asks more often is told to wait until its minute ends.', 'creative-skateboard-builder' ),
				'max'   => 4,
				'mode'  => 'numeric',
			),
			'header'         => array(
				'group' => 'requests',
				'label' => __( 'Trusted proxy header', 'creative-skateboard-builder' ),
				'type'  => 'text',
				'value' => $shown['header'] ?? '',
				'note'  => __( 'Leave this empty unless the shop is behind a proxy or a content delivery network that puts the visitor\'s address in a request header, such as X-Forwarded-For. Name the header only when every request passes through that proxy: a visitor who can send the header themselves can get past the limit.', 'creative-skateboard-builder' ),
				'max'   => 64,
			),
			'default_on'     => array(
				'group' => 'kits',
				'label' => __( 'Assembly is chosen when a build starts', 'creative-skateboard-builder' ),
				'type'  => 'checkbox',
				'value' => $shown['default_on'] ?? '',
				'note'  => '',
			),
			'fee'            => array(
				'group' => 'kits',
				/* translators: %s: the shop's currency symbol. */
				'label' => sprintf( __( 'Fee (%s)', 'creative-skateboard-builder' ), html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ),
				'type'  => 'text',
				'value' => $shown['fee'] ?? '',
				'note'  => __( 'Charged once for a build that is put together. 0 for none.', 'creative-skateboard-builder' ),
				'max'   => 14,
			),
			'lead_time'      => array(
				'group' => 'kits',
				'label' => AssemblyCard::timeLabel(),
				'type'  => 'text',
				'value' => $shown['lead_time'] ?? '',
				'note'  => __( 'How long putting a build together takes, such as 2 business days. The review says it after "Assembly time:".', 'creative-skateboard-builder' ),
				'max'   => Assembly::MAX_LEAD_TIME,
			),
			'returns_notice' => array(
				'group' => 'kits',
				'label' => __( 'Returns notice', 'creative-skateboard-builder' ),
				'type'  => 'textarea',
				'value' => $shown['returns_notice'] ?? '',
				'note'  => '',
				'max'   => Assembly::MAX_RETURNS_NOTICE,
			),
		);
	}

	/**
	 * Where a fixed product discount coupon may apply, and each choice's words.
	 *
	 * @return array<string, string>
	 */
	private static function coupons(): array {
		return array(
			BuildTerms::ON_KIT   => __( 'The kit alone', 'creative-skateboard-builder' ),
			BuildTerms::ON_PARTS => __( 'The kit and every part', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * The Recommended orders a shop may choose, and each choice's words (D-661).
	 *
	 * @return array<string, string>
	 */
	private static function orders(): array {
		return array(
			BuildTerms::ORDERS[0] => __( 'Featured, then by popularity', 'creative-skateboard-builder' ),
			BuildTerms::ORDERS[1] => __( 'The shop\'s own order', 'creative-skateboard-builder' ),
		);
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
		$specs = array();
		foreach ( SpecKey::cases() as $key ) {
			$specs[ $key->value ] = Labels::spec( $key );
		}
		$units = array();
		foreach ( Unit::cases() as $unit ) {
			$units[ $unit->value ] = Labels::unit( $unit );
		}
		$max = AttributeMap::MAX_NAME;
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
		$sources = array();
		foreach ( Origin::cases() as $origin ) {
			$sources[ $origin->value ] = Labels::source( $origin );
		}
		$places = array(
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
			foreach ( array_keys( $this->rows( array() ) ) as $name ) {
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
			SettingsEditor::RATE_INVALID      => __( 'Enter a whole number from 10 to 6000.', 'creative-skateboard-builder' ),
			SettingsEditor::HEADER_INVALID    => __( 'Enter the header\'s name alone, such as X-Forwarded-For: letters, digits and hyphens, starting with a letter, 64 characters at most.', 'creative-skateboard-builder' ),
			SettingsEditor::FEE_INVALID       => __( 'Enter an amount with up to four decimals, or 0 for none.', 'creative-skateboard-builder' ),
			SettingsEditor::LEAD_TIME_LONG    => __( 'The lead time is too long. Use 200 characters or fewer.', 'creative-skateboard-builder' ),
			SettingsEditor::RETURNS_LONG      => __( 'The returns notice is too long. Use 1,000 characters or fewer.', 'creative-skateboard-builder' ),
		);
		return $words[ $code ] ?? $code;
	}
}
