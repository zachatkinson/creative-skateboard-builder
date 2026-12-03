<?php
/**
 * How the shop owner changes a list's rows, described once for the script's table and modal.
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
 * What a list's Add button and modal say, whether its rows move and what a move says, whether it is a fixed set, and
 * the columns whose values keep its rows apart (docs/ADMIN-KIT.md). `Rows::editedBy()` checks the columns it names.
 * Each method returns new edits. The strings arrive translated.
 *
 * @since 1.7.0
 */
final class RowEdits {

	/**
	 * What it says, keyed as the script reads it.
	 *
	 * @var array<string, mixed>
	 */
	private array $said = array( 'ordered' => false );

	/**
	 * The columns whose values keep the rows apart.
	 *
	 * @var list<string>
	 */
	private array $apart = array();

	/**
	 * A list's rows, added to, edited in a modal and removed with an Undo, in no order that matters.
	 *
	 * @since 1.7.0
	 */
	public static function of(): self {
		return new self();
	}

	/**
	 * The list's words, translated.
	 *
	 * @since 1.7.0
	 *
	 * @param string $add  Its Add button, such as "Add a mapping".
	 * @param string $edit Its modal's title for a row, such as "Edit the mapping".
	 * @param string $none What it says with no rows: what a row is for, and the first step.
	 * @param string $full What it says once it holds its most rows, such as "The mapping holds 50 lines at most.".
	 */
	public function words( string $add, string $edit, string $none, string $full ): self {
		return $this->with(
			'words',
			array(
				'add'   => $add,
				'edit'  => $edit,
				'empty' => $none,
				'full'  => $full,
			)
		);
	}

	/**
	 * The rows in an order that matters: each moves up and down, and a screen reader hears where it went, as the Build
	 * tab's Slots say it (#203).
	 *
	 * @since 1.7.0
	 *
	 * @param string $moved Where a moved row now is, translated: `%1$s` the words its first column shows, `%2$d` its
	 *                      place from 1, `%3$d` how many rows there are. "%1$s is now layer %2$d of %3$d.".
	 */
	public function ordered( string $moved ): self {
		return $this->with( 'ordered', true )->with( 'moved', $moved );
	}

	/**
	 * The rows as a fixed set, in an order that matters: none is added, edited or removed, and each moves up and down
	 * (D-608).
	 *
	 * @since 1.7.0
	 *
	 * @param string $moved Where a moved row now is, as ordered() takes it.
	 */
	public function fixed( string $moved ): self {
		return $this->ordered( $moved )->with( 'fixed', true );
	}

	/**
	 * The rows kept apart: the modal refuses a row whose values in these columns are another row's (D-608). The server
	 * still refuses a duplicate it is sent.
	 *
	 * @since 1.7.0
	 *
	 * @param list<string> $columns The columns' ids: one at least.
	 * @param string       $message What the modal says, translated.
	 *
	 * @throws InvalidArgumentException No column.
	 */
	public function distinct( array $columns, string $message ): self {
		if ( array() === $columns ) {
			throw new InvalidArgumentException( 'A list keeps its rows apart by one column at least.' );
		}
		$copy        = $this->with(
			'distinct',
			array(
				'columns' => array_values( $columns ),
				'message' => $message,
			)
		);
		$copy->apart = array_values( $columns );
		return $copy;
	}

	/**
	 * The columns that keep the rows apart: none unless distinct() named them.
	 *
	 * @since 1.7.0
	 *
	 * @return list<string>
	 */
	public function apart(): array {
		return $this->apart;
	}

	/**
	 * The edits as the script reads them.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		return $this->said;
	}

	/**
	 * A copy with one more thing said.
	 *
	 * @param string $key   What, as the script reads it.
	 * @param mixed  $value Its value.
	 */
	private function with( string $key, mixed $value ): self {
		$copy               = clone $this;
		$copy->said[ $key ] = $value;
		return $copy;
	}
}
