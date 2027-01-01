<?php
/**
 * The owner's words, as other plugins would have them said.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says the owner's own words as another plugin would have them said: a slot's label, a preset's name and the kit's
 * other texts, each through its filter (S3-8). An answer that is no text leaves the owner's words as they are. The
 * carts, the order and the builder all say them, so they are words of their own, not the state answer's (the 1.8.0
 * release audit's COH-13, D-2055).
 *
 * @since 1.8.0 Replaces `Front\StateAnswer\OwnerWords`, its 1.7.0 name, an alias of this class from 1.10.0 until 1.12.0, when the alias was removed (D-2055, D-2581, D-3686).
 */
final class OwnerWords {
	/**
	 * A slot's label, as another plugin would have it said (spec: French and other languages). An answer that is no
	 * text leaves the owner's words as they are, here and in the two methods below. A label left as the plugin's own
	 * name for its kind is said as the kind, in the shopper's language (#448, D-4293).
	 *
	 * @since 0.5.0 Public, for the cart's sentences.
	 * @since 1.16.0 A label left as the plugin's own name for its kind is said through `SlotKindWords`.
	 *
	 * @param string $label The owner's label.
	 * @param string $slot  The slot's key.
	 * @param int    $kit   The kit product's ID.
	 */
	public static function label( string $label, string $slot, int $kit ): string {
		/**
		 * Filter a slot's label as a shopper reads it. The label is the shop owner's own words, so no translation file
		 * holds it: a translation plugin answers here.
		 *
		 * @since 0.4.0
		 * @since 1.16.0 A label left as the plugin's own English name for its kind, such as Deck, comes translated.
		 *
		 * @param string $label The label the owner typed, or its kind's name in the shopper's language where the owner
		 *                      kept the plugin's own.
		 * @param string $slot  The slot's key, such as trucks.
		 * @param int    $kit   The kit product's ID.
		 */
		$named = SlotKindWords::said( $label, $slot );
		$said  = apply_filters( 'cbuild_slot_label', $named, $slot, $kit );
		return is_string( $said ) ? $said : $named;
	}

	/**
	 * A preset's name, as another plugin would have it said.
	 *
	 * @since 1.7.0
	 *
	 * @param string $name     The owner's name for it.
	 * @param int    $position Where the preset stands among the kit's, from 0.
	 * @param int    $kit      The kit product's ID.
	 */
	public static function preset( string $name, int $position, int $kit ): string {
		/**
		 * Filter a preset's name as a shopper reads it.
		 *
		 * @since 0.4.0
		 *
		 * @param string $name     The name the owner typed.
		 * @param int    $position Where the preset stands among the kit's, from 0.
		 * @param int    $kit      The kit product's ID.
		 */
		$said = apply_filters( 'cbuild_preset_label', $name, $position, $kit );
		return is_string( $said ) ? $said : $name;
	}

	/**
	 * Another of the owner's texts, as another plugin would have it said.
	 *
	 * @since 1.7.0
	 *
	 * @param string $text  The owner's words.
	 * @param string $field Which text it is.
	 * @param int    $kit   The kit product's ID.
	 * @param string $of    The slot's key or the preset's position, for a text that belongs to one.
	 */
	public static function text( string $text, string $field, int $kit, string $of = '' ): string {
		/**
		 * Filter one of a kit's texts as a shopper reads it: a slot's help, a preset's description, the lead time or
		 * the returns notice, and from 1.5.0 the deck step's lead, the review's Add to cart and a step's question.
		 *
		 * @since 0.4.0
		 * @since 1.5.0 `step_lead`, the line that opens the deck step until a width is chosen, `add_to_cart`, the
		 *              review's and the bar's button (not Save changes, which replaces a build in the cart), and
		 *              `slot_question`, a step's heading: the slot's own question, or the plugin's "Choose your deck".
		 *
		 * @param string $text  The text the owner typed, or for `step_lead` and `add_to_cart` the plugin's own words,
		 *                      and for `slot_question` the slot's question or, where it has none, the plugin's.
		 * @param string $field Which text: `slot_help`, `preset_description`, `lead_time`, `returns_notice`,
		 *                      `step_lead`, `add_to_cart` or `slot_question`.
		 * @param int    $kit   The kit product's ID.
		 * @param string $of    A slot's key for `slot_help`, `step_lead` and `slot_question`, a preset's position
		 *                      from 0 for `preset_description`, and an empty string otherwise.
		 */
		$said = apply_filters( 'cbuild_kit_text', $text, $field, $kit, $of );
		return is_string( $said ) ? $said : $text;
	}
}
