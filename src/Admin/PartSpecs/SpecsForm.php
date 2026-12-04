<?php
/**
 * The Part specs panel's specs, as the admin kit describes them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\FittedHelp;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SourceOrder;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The specs' form as the admin kit describes it (D-621): the groups a kit's slot needs of the part, and any group
 * that holds a value, each a card, and the Picture card around the server's Layer image field (D-1066).
 *
 * @phpstan-type Group array{label: string, open: bool, kind: bool, fields: list<array{key: string, id: string, name: string, label: string, value: string, note: string, options: array<int|string, string>|null, charts: array<string, array<string, string>>}>}
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, part of `PartSpecsPanel`.
 */
final class SpecsForm {

	/**
	 * The measurements a card draws side by side, where both are in it: a deck's width and length, its nose and tail,
	 * the deck widths a truck fits, a truck's height and its class, a wheel's diameter and width, and a sheet of grip's
	 * width and length (the admin styling research's Should 6, D-1066).
	 *
	 * @since 1.7.0 In 1.6.0, a constant of the panel's layout class.
	 *
	 * @var list<array{string, string}>
	 */
	public const array PAIRS = array(
		array( 'deck_width', 'deck_length' ),
		array( 'nose_length', 'tail_length' ),
		array( 'deck_min', 'deck_max' ),
		array( 'truck_height', 'height_class' ),
		array( 'wheel_diameter', 'wheel_width' ),
		array( 'grip_width', 'grip_length' ),
	);

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param PanelLookups $part What the panel looks up for the parts it draws.
	 */
	public function __construct( private PanelLookups $part ) {}

	/**
	 * The specs' form, or null where the panel draws none of its fields. Where no slot says what kind of part it is,
	 * as before the shop's first kit or in a kit's own slot alone, every group is shown, those holding nothing shut
	 * (D-105, D-621).
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product                         $product The product or variation.
	 * @param string                             $id      The form's id.
	 * @param list<Group>                        $groups  The panel's groups of fields.
	 * @param Errors                             $errors  What the last save refused, by field.
	 * @param array{id: string, open: bool}|null $layer   The Layer image field, its control's id and whether its card is
	 *                                                    open; the Picture card is the server's part around it.
	 */
	public function of( WC_Product $product, string $id, array $groups, Errors $errors, ?array $layer ): ?Form {
		$known = in_array( true, array_column( $groups, 'kind' ), true );
		$shown = $known ? array_values( array_filter( $groups, static fn( array $group ): bool => $group['open'] ) ) : $groups;
		if ( array() === $shown && null === $layer ) {
			return null;
		}
		$readings = $this->part->elsewhere( $product );
		$order    = $this->part->order();
		$fields   = array();
		$cards    = array();
		foreach ( $shown as $group ) {
			$ids = array();
			foreach ( $group['fields'] as $field ) {
				$fields[] = self::field( $field, $readings[ $field['key'] ] ?? null, $order );
				$ids[]    = $field['key'];
			}
			$card    = Card::of( 'group_' . $ids[0], $group['label'], $ids )->paired( self::PAIRS );
			$cards[] = $group['open'] ? $card : $card->closed( '' );
		}
		if ( null !== $layer ) {
			// The Picture, a card of the kit's like the groups, its thumbnail and buttons as the server drew them, since
			// the Media Library's modal is WordPress's own (the admin styling research's Should 6, D-1066).
			$fields[] = Field::drawn( 'picture', __( 'Picture', 'creative-skateboard-builder' ), $layer['id'] . '-picture' );
			$card     = Card::of( 'picture', __( 'Picture', 'creative-skateboard-builder' ), array( 'picture' ) );
			$cards[]  = $layer['open'] ? $card : $card->closed( '' );
		}
		return Form::of( $id, $fields, $cards )->failed( $errors )->listedByHost();
	}

	/**
	 * One field of the specs' form. A measure is text, since it takes 8 1/4, with its unit after it. Where the value
	 * in use comes from elsewhere and the field is empty, a source that outranks the part's own field wins whatever is
	 * typed, so the field is shown turned off with its value and where it comes from; any other is the placeholder of
	 * a field that can still be filled in, as a variation's parent's value is (D-621).
	 *
	 * @param array{key: string, id: string, name: string, label: string, value: string, note: string, options: array<int|string, string>|null, charts: array<string, array<string, string>>} $field   The field, as the template draws it.
	 * @param Reading|null                                                                                                                                                                    $reading The value in use from elsewhere, or null.
	 * @param SourceOrder                                                                                                                                                                     $order   Which source wins.
	 */
	private static function field( array $field, ?Reading $reading, SourceOrder $order ): Field {
		$key  = SpecKey::tryFrom( $field['key'] );
		$made = Field::of( $field['key'], $field['name'], null === $key ? $field['label'] : Labels::spec( $key ), 'text' )
			->value( $field['value'] )
			->at( $field['id'] );
		if ( null !== $field['options'] ) {
			$made = $made->control( 'select' )->choices( self::choices( $field['options'], $field['charts'] ) );
		}
		$unit = null === $key ? null : Labels::short( $key );
		if ( null !== $unit ) {
			$made = $made->suffix( $unit );
		}
		if ( null === $key || null === $reading || '' !== $field['value'] ) {
			return FittedHelp::on( $made, $field['note'] );
		}
		$text = null === $key->unit() ? $reading->text : Labels::typed( $reading->text );
		if ( Origin::Field !== $reading->origin && $order->rank( $reading->origin ) < $order->rank( Origin::Field ) ) {
			return $made->value( $text )->readOnly( $field['note'] );
		}
		return FittedHelp::on( null === $field['options'] ? $made->placeholder( $text ) : $made, $field['note'] );
	}

	/**
	 * A list's choices: Not set where it has no empty choice of its own, its options, then each chart's sizes.
	 *
	 * @param array<int|string, string>            $options The options.
	 * @param array<string, array<string, string>> $charts  Each chart's sizes, by the value that names one.
	 * @return array<string, string>
	 */
	private static function choices( array $options, array $charts ): array {
		$choices = isset( $options[''] ) ? array() : array( '' => __( 'Not set', 'creative-skateboard-builder' ) );
		foreach ( $options as $value => $words ) {
			$choices[ (string) $value ] = $words;
		}
		foreach ( $charts as $chart => $sizes ) {
			foreach ( $sizes as $value => $size ) {
				/* translators: 1: a truck maker's chart, such as Independent. 2: a size in it, such as 149. */
				$choices[ (string) $value ] = sprintf( __( '%1$s, size %2$s', 'creative-skateboard-builder' ), $chart, $size );
			}
		}
		return $choices;
	}
}
