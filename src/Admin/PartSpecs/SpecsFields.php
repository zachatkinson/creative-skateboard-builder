<?php
/**
 * The Part specs panel's specs as the admin kit describes them, from plain values.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use Closure;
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The specs' form (D-621): the groups a kit's slot needs of the part, and any group that holds a value, each a card,
 * and the Picture card around the server's Layer image field (D-1066). SpecsForm reads the part's values from
 * elsewhere through WooCommerce's CRUD and hands them here, so the form is unit tested apart from the product
 * (TEST-1, D-2141).
 *
 * @phpstan-import-type Group from SpecsForm
 *
 * @since 1.9.0 Until 1.8.0, part of `SpecsForm::of()`.
 */
final class SpecsFields {

	/**
	 * The specs' form, or null where the panel draws none of its fields. Where no slot says what kind of part it is,
	 * as before the shop's first kit or in a kit's own slot alone, every group is shown, those holding nothing shut
	 * (D-105, D-621). The values in use from elsewhere, and which source wins, are asked only for a form drawn.
	 *
	 * @since 1.9.0
	 *
	 * @param string                                                $id      The form's id.
	 * @param list<Group>                                           $groups  The panel's groups of fields.
	 * @param Errors                                                $errors  What the last save refused, by field.
	 * @param array{id: string, open: bool}|null                    $layer   The Layer image field, its control's id and
	 *                                                                       whether its card is open.
	 * @param Closure(): array{array<string, Reading>, SourceOrder} $lookups The values in use from elsewhere, by spec,
	 *                                                                            and which source wins.
	 */
	public static function of( string $id, array $groups, Errors $errors, ?array $layer, Closure $lookups ): ?Form {
		$known = in_array( true, array_column( $groups, 'kind' ), true );
		$shown = $known ? array_filter( $groups, static fn( array $group ): bool => $group['open'] ) : $groups;
		if ( array() === $shown && null === $layer ) {
			return null;
		}
		[ $readings, $order ] = $lookups();
		$fields               = array();
		$cards                = array();
		foreach ( $shown as $group ) {
			$ids = array();
			foreach ( $group['fields'] as $field ) {
				$fields[] = self::field( $field, $readings[ $field['key'] ] ?? null, $order );
				$ids[]    = $field['key'];
			}
			$card    = Card::of( 'group_' . $ids[0], $group['label'], $ids )->paired( SpecsForm::PAIRS );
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
		// A source outranks the field only where it is another: an order holds each source once.
		if ( $order->rank( $reading->origin ) < $order->rank( Origin::Field ) ) {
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
