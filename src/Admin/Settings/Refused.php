<?php
/**
 * What the Settings tab sent and its save refused.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Service\SettingsDraft;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What was sent, to show again, and each problem routed once to the field it is on: the order's own, a term's by its
 * name, and the mapping's by its line. The page's three fields and the admin kit's form each ask here (the 1.6.0
 * cohesion review's §1.3, D-1181).
 *
 * @since 1.7.0
 */
final readonly class Refused {

	/**
	 * The field each of the terms' problems is on.
	 */
	private const array TERMS = array(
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
	 * Each problem's words where it is shown.
	 *
	 * @var array{order: string, terms: array<string, string>, lines: array<int, list<string>>, units: array<int, true>}
	 */
	private array $routed;

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param list<array{attribute: string, spec: string, unit: string}> $lines The mapping's lines as sent, blank ones too, numbered from 1 as the problems are.
	 * @param list<string>                                               $order The sources as sent.
	 * @param array<string, string>|null                                 $terms The terms as sent, or null where they were not.
	 * @param SettingsDraft                                              $draft What the save found.
	 */
	public function __construct( public array $lines, public array $order, public ?array $terms, SettingsDraft $draft ) {
		$routed = array(
			'order' => null === $draft->order ? ProblemWords::of( SettingsEditor::ORDER_INVALID ) : '',
			'terms' => array(),
			'lines' => array(),
			'units' => array(),
		);
		foreach ( $draft->problems as $problem ) {
			$code = $problem['code'];
			// The order's own field says its problem, from the order the save could not read.
			if ( SettingsEditor::ORDER_INVALID === $code ) {
				continue;
			}
			$words = ProblemWords::of( $code );
			if ( isset( self::TERMS[ $code ] ) ) {
				$routed['terms'][ self::TERMS[ $code ] ] ??= $words;
			} else {
				$routed['lines'][ (int) $problem['line'] ][] = $words;
				if ( SettingsEditor::UNIT_UNKNOWN === $code || SettingsEditor::UNIT_NOT_MEASURE === $code ) {
					$routed['units'][ (int) $problem['line'] ] = true;
				}
			}
		}
		$this->routed = $routed;
	}

	/**
	 * What is wrong with the order, or ''.
	 *
	 * @since 1.7.0
	 */
	public function order(): string {
		return $this->routed['order'];
	}

	/**
	 * What is wrong with each term, by its name.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, string>
	 */
	public function terms(): array {
		return $this->routed['terms'];
	}

	/**
	 * What is wrong with each line of the mapping, by its number; 0 for the mapping as a whole.
	 *
	 * @since 1.7.0
	 *
	 * @return array<int, list<string>>
	 */
	public function lines(): array {
		return $this->routed['lines'];
	}

	/**
	 * The lines whose unit is what is wrong, by number.
	 *
	 * @since 1.7.0
	 *
	 * @return array<int, true>
	 */
	public function units(): array {
		return $this->routed['units'];
	}

	/**
	 * The same, by the admin kit's field: the order, each term, and the mapping in one message, each line named.
	 *
	 * @since 1.7.0
	 */
	public function errors(): Errors {
		$errors  = '' === $this->order() ? Errors::none() : Errors::none()->with( 'order', $this->order() );
		$mapping = array();
		foreach ( $this->lines() as $line => $words ) {
			foreach ( $words as $said ) {
				$mapping[] = 0 === $line
					? $said
					/* translators: 1: the line's number in the attribute mapping, 2: what is wrong with it. */
					: sprintf( __( 'Line %1$d: %2$s', 'creative-skateboard-builder' ), $line, $said );
			}
		}
		if ( array() !== $mapping ) {
			$errors = $errors->with( 'mapping', implode( ' ', $mapping ) );
		}
		foreach ( $this->terms() as $field => $message ) {
			$errors = $errors->with( $field, $message );
		}
		return $errors;
	}
}
