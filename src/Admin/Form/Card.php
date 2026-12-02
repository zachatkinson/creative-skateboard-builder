<?php
/**
 * One card of an admin form: one idea, its fields, open or closed.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

use InvalidArgumentException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * M15's principle 4: one idea per card, most used first, rare settings in a closed card that shows in its summary what
 * it holds. The summary is a field of the form, often a read-only one written for it, as DataForm's card layout names
 * fields, not text (docs/research/admin-handbooks-2026.md). A closed card with a field the server refused opens
 * (Form::failed()).
 *
 * @since 1.5.0
 */
final class Card {

	/**
	 * Whether the card starts open.
	 *
	 * @var bool
	 */
	private bool $open = true;

	/**
	 * The id of the field a closed card shows as its summary (DataForm's card `summary`), or '' for none.
	 *
	 * @var string
	 */
	public string $summary = '';

	/**
	 * A sentence under the card's heading, or '' for none.
	 *
	 * @var string
	 */
	private string $help = '';

	/**
	 * Whether the card can be collapsed: not where it is always open (DataForm's card `isCollapsible`).
	 *
	 * @var bool
	 */
	private bool $collapsible = true;

	/**
	 * Pairs of its fields drawn side by side (DataForm's row layout), each where the first of it stands.
	 *
	 * @var list<array{string, string}>
	 */
	private array $pairs = array();

	/**
	 * A card.
	 *
	 * @param string       $id     Its id.
	 * @param string       $label  Its heading.
	 * @param list<string> $fields Its fields' ids, in order.
	 */
	private function __construct(
		public readonly string $id,
		private readonly string $label,
		public readonly array $fields,
	) {}

	/**
	 * A card, open.
	 *
	 * @since 1.5.0
	 *
	 * @param string       $id     Its id.
	 * @param string       $label  Its heading, translated.
	 * @param list<string> $fields Its fields' ids, in order: one at least.
	 *
	 * @throws InvalidArgumentException A card with no fields.
	 */
	public static function of( string $id, string $label, array $fields ): self {
		if ( array() === $fields ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The card "%s" has no field.', $id ) ) );
		}
		return new self( $id, $label, $fields );
	}

	/**
	 * The card, closed until opened.
	 *
	 * @since 1.5.0
	 *
	 * @param string $summary The id of the field shown as its summary while it is closed: a field of the form.
	 */
	public function closed( string $summary ): self {
		$copy              = clone $this;
		$copy->open        = false;
		$copy->summary     = $summary;
		$copy->collapsible = true;
		return $copy;
	}

	/**
	 * The card always open, with no toggle: for a card of one or two fields, where collapsing hides nothing worth
	 * hiding (the admin styling research's Should 3, D-1063).
	 *
	 * @since 1.6.0
	 */
	public function alwaysOpen(): self {
		$copy              = $this->opened();
		$copy->summary     = '';
		$copy->collapsible = false;
		return $copy;
	}

	/**
	 * The card with a sentence under its heading, for what belongs to the card and to none of its fields (D-609).
	 *
	 * @since 1.5.0
	 *
	 * @param string $help The sentence, translated, held as a field's help is (Field::HELP_LIMIT, D-740): a longer
	 *                     translation from elsewhere is drawn whole.
	 */
	public function help( string $help ): self {
		$copy       = clone $this;
		$copy->help = $help;
		return $copy;
	}

	/**
	 * The card with short related fields drawn side by side, such as a deck's width and length: each pair a row of
	 * DataForm's, where the first of it stands (the admin styling research's Should 6, D-1066). A pair with a field
	 * the card does not hold is left out, so one list serves a card that holds a part of a group.
	 *
	 * @since 1.6.0
	 *
	 * @param list<array{string, string}> $pairs The pairs, by field id.
	 */
	public function paired( array $pairs ): self {
		$copy        = clone $this;
		$copy->pairs = array_values( array_filter( $pairs, fn( array $pair ): bool => array() === array_diff( $pair, $this->fields ) ) );
		return $copy;
	}

	/**
	 * The card, open.
	 *
	 * @since 1.5.0
	 */
	public function opened(): self {
		$copy       = clone $this;
		$copy->open = true;
		return $copy;
	}

	/**
	 * The card as the script reads it.
	 *
	 * @since 1.5.0
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		$card = array(
			'id'     => $this->id,
			'label'  => $this->label,
			'fields' => $this->fields,
			'open'   => $this->open,
		);
		if ( ! $this->open ) {
			$card['summary'] = $this->summary;
		}
		if ( ! $this->collapsible ) {
			$card['collapsible'] = false;
		}
		if ( '' !== $this->help ) {
			$card['description'] = $this->help;
		}
		if ( array() !== $this->pairs ) {
			$card['pairs'] = $this->pairs;
		}
		return $card;
	}
}
