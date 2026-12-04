<?php
/**
 * What a kit table says beyond what `Table` describes: a row action that asks first, an offer when empty, and short
 * headings.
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
 * A described table with four things more (the 1.6.0 audit's S6-1, D-1826), each a step that returns a copy:
 *
 * - asks(): a row action that asks first, with the row's own question and what it does to that row, then posts the
 *   row's id through the page's own form, as the server's page does with no script, such as Delete;
 * - offers(): under an empty table's words, the way to add its first row;
 * - headed(): a column's heading short, its whole name kept for a screen reader (D-1000);
 * - sortedBy(): a column sorted by a value its rows keep beside their words, such as a day kept as YYYY-MM-DD.
 *
 * A class of its own, not steps on `Table`, which a request that began on 1.6.0 can hold without them (D-1351, D-1352).
 *
 * @since 1.7.0
 */
final class TableExtras {

	/**
	 * What the script reads beyond the table's own description, keyed as it reads it.
	 *
	 * @var array<string, mixed>
	 */
	private array $extra = array();

	/**
	 * Each column's short heading, by id.
	 *
	 * @var array<string, string>
	 */
	private array $short = array();

	/**
	 * Each column sorted by a value its rows keep beside their words: the values, by the row's id, by column id.
	 *
	 * @var array<string, array<string, string>>
	 */
	private array $sorts = array();

	/**
	 * Each row's question and what it does to that row, by the row's id.
	 *
	 * @var array<string, array{question: string, said: string}>
	 */
	private array $asked = array();

	/**
	 * The table, with nothing more yet.
	 *
	 * @param Table $table The table.
	 */
	private function __construct( private Table $table ) {}

	/**
	 * The table, with nothing more yet.
	 *
	 * @since 1.7.0
	 *
	 * @param Table $table The table.
	 */
	public static function of( Table $table ): self {
		return new self( $table );
	}

	/**
	 * The table with a row action that asks first, then posts the row's id through the page's form.
	 *
	 * @since 1.7.0
	 *
	 * @param string                                                            $form  The id of the page's form it posts.
	 * @param string                                                            $field The name of the form's input the row's id is written into.
	 * @param array<string, array{question: string, said: string}>              $rows  Each row's question, and what it does to that row ('' to say nothing), by the row's id.
	 * @param array{label: string, gone: string, confirm: string, keep: string} $words The action's label, what is said of every row, and its two buttons, translated.
	 *
	 * @throws InvalidArgumentException No form or field.
	 */
	public function asks( string $form, string $field, array $rows, array $words ): self {
		if ( '' === $form || '' === $field ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" asks before it posts a form, and needs the form and its field.', $this->table->id ) ) );
		}
		$copy        = $this->with(
			'asks',
			array(
				'form'     => $form,
				'field'    => $field,
				'question' => 'question',
				'said'     => 'said',
				'words'    => $words,
			)
		);
		$copy->asked = $rows;
		return $copy;
	}

	/**
	 * What the table offers under its words where it is empty: the way to add its first row. Where the page's header
	 * has an action drawn for the same link (`data-cbuild-for`), the offer presses it.
	 *
	 * @since 1.7.0
	 *
	 * @param string $label The offer's words, translated.
	 * @param string $link  Where it goes with no script: an address, or `#` and the id of a part of the page.
	 *
	 * @throws InvalidArgumentException No words or no link.
	 */
	public function offers( string $label, string $link ): self {
		if ( '' === trim( $label ) || '' === $link ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" needs words and a link for its offer.', $this->table->id ) ) );
		}
		return $this->with(
			'offer',
			array(
				'label' => $label,
				'link'  => $link,
			)
		);
	}

	/**
	 * The table with a column's heading short, so it keeps to one line.
	 *
	 * @since 1.7.0
	 *
	 * @param string $column The column's id.
	 * @param string $short  The words shown, translated.
	 *
	 * @throws InvalidArgumentException A column the table has not.
	 */
	public function headed( string $column, string $short ): self {
		$this->known( $column );
		$copy                   = clone $this;
		$copy->short[ $column ] = $short;
		return $copy;
	}

	/**
	 * The table with a column sorted by a value each row keeps beside the words it shows, such as a day kept as
	 * YYYY-MM-DD under the day as the site writes it (D-1826). The value is under `sort-` and the column's id.
	 *
	 * @since 1.7.0
	 *
	 * @param string                $column The column's id.
	 * @param array<string, string> $values Each row's value, by the row's id; a row with none sorts as ''.
	 *
	 * @throws InvalidArgumentException A column the table has not.
	 */
	public function sortedBy( string $column, array $values ): self {
		$this->known( $column );
		$copy                   = clone $this;
		$copy->sorts[ $column ] = $values;
		return $copy;
	}

	/**
	 * The description the script reads: the table's own, each column's short heading and each row's question with it.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		$described = $this->table->toArray();
		$columns   = array();
		foreach ( self::columns( $described ) as $column ) {
			$id        = is_string( $column['id'] ?? null ) ? $column['id'] : '';
			$columns[] = array_merge(
				$column,
				isset( $this->short[ $id ] ) ? array( 'short' => $this->short[ $id ] ) : array(),
				isset( $this->sorts[ $id ] ) ? array( 'sortBy' => 'sort-' . $id ) : array()
			);
		}
		$described['columns'] = $columns;
		$rows                 = array();
		foreach ( is_array( $described['rows'] ?? null ) ? $described['rows'] : array() as $row ) {
			$rows[] = $this->rowOf( (array) $row );
		}
		$described['rows'] = $rows;
		return array_merge( $described, $this->extra );
	}

	/**
	 * The mount's start, with the description, as `TableMount::open()` writes a table's.
	 *
	 * @since 1.7.0
	 * @api Called by name from `templates/admin/spec-tables.php`, which the dead-code detector does not read (D-1196).
	 */
	public function open(): string {
		return MountShell::open( 'cbuild-table', $this->table->id, $this->toArray(), '' );
	}

	/**
	 * A row with what it keeps beside its words: its sort values, and its question where the table asks.
	 *
	 * @param array<mixed> $row The row, as the table describes it.
	 * @return array<mixed>
	 */
	private function rowOf( array $row ): array {
		$id = is_string( $row['id'] ?? null ) ? $row['id'] : '';
		foreach ( $this->sorts as $column => $values ) {
			$row[ 'sort-' . $column ] = $values[ $id ] ?? '';
		}
		if ( isset( $this->extra['asks'] ) ) {
			$row['question'] = $this->asked[ $id ]['question'] ?? '';
			$row['said']     = $this->asked[ $id ]['said'] ?? '';
		}
		return $row;
	}

	/**
	 * Refuses a column the table has not.
	 *
	 * @param string $column The column's id.
	 *
	 * @throws InvalidArgumentException A column the table has not.
	 */
	private function known( string $column ): void {
		if ( ! in_array( $column, array_column( self::columns( $this->table->toArray() ), 'id' ), true ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'The table "%s" has no column "%s".', $this->table->id, $column ) ) );
		}
	}

	/**
	 * A description's columns, each as `Table::toArray()` writes it.
	 *
	 * @param array<string, mixed> $described The description.
	 * @return list<array<mixed>>
	 */
	private static function columns( array $described ): array {
		$columns = array();
		foreach ( is_array( $described['columns'] ?? null ) ? $described['columns'] : array() as $column ) {
			if ( is_array( $column ) ) {
				$columns[] = $column;
			}
		}
		return $columns;
	}

	/**
	 * A copy that says one thing more.
	 *
	 * @param string $key   What, as the script reads it.
	 * @param mixed  $value Its value.
	 */
	private function with( string $key, mixed $value ): self {
		$copy                = clone $this;
		$copy->extra[ $key ] = $value;
		return $copy;
	}
}
