<?php
/**
 * The admin kit's table of records: what a screen lists, described once for the script's DataViews.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Admin\Form\Table;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * D-630: a table the script draws with DataViews in front of the server's own, searched, filtered, paged, its view
 * kept, its rows linked, and an action on the rows picked that posts through the server's form.
 */
final class TableTest extends TestCase {

	/**
	 * A table of findings, as the Catalogue check lists them.
	 */
	private static function findings(): Table {
		return Table::of(
			'cbuild-findings',
			'What the check found',
			array(
				'part' => 'Part',
				'kind' => 'Kind',
				'says' => 'What to fix',
			)
		)
			->linked( 'part', 'link' )
			->searched( array( 'part' ), 'Search by name or SKU' )
			->filtered(
				'kind',
				array(
					'out'  => 'Keeps a part out',
					'kept' => 'Kept out on purpose',
				),
				array( 'out' )
			)
			->opens( 'part', 'Fix' )
			->kept( 'check' )
			->paged( 50 )
			->empty( 'Nothing keeps a part out of the builder.' );
	}

	public function test_a_table_describes_its_columns_rows_search_filters_links_and_view_for_the_script(): void {
		$table = self::findings()->listed(
			array(
				array(
					'id'   => '1',
					'part' => 'Katie 7.75 (DK-1)',
					'link' => 'https://shop.test/wp-admin/post.php?post=7&action=edit#cbuild_part_specs',
					'kind' => 'out',
					'says' => 'It names a maker\'s chart that is no longer there.',
				),
				array(
					'id'   => '2',
					'part' => 'Background work',
					'kind' => 'out',
				),
			)
		);
		self::assertSame(
			array(
				'id'      => 'cbuild-findings',
				'label'   => 'What the check found',
				'columns' => array(
					array(
						'id'     => 'part',
						'label'  => 'Part',
						'search' => true,
						'link'   => 'link',
					),
					array(
						'id'       => 'kind',
						'label'    => 'Kind',
						'search'   => false,
						'elements' => array(
							array(
								'value' => 'out',
								'label' => 'Keeps a part out',
							),
							array(
								'value' => 'kept',
								'label' => 'Kept out on purpose',
							),
						),
						'shown'    => array( 'out' ),
					),
					array(
						'id'     => 'says',
						'label'  => 'What to fix',
						'search' => false,
					),
				),
				'rows'    => array(
					array(
						'id'   => '1',
						'part' => 'Katie 7.75 (DK-1)',
						'kind' => 'out',
						'says' => 'It names a maker\'s chart that is no longer there.',
						'link' => 'https://shop.test/wp-admin/post.php?post=7&action=edit#cbuild_part_specs',
					),
					array(
						'id'   => '2',
						'part' => 'Background work',
						'kind' => 'out',
						'says' => '',
						'link' => '',
					),
				),
				'perPage' => 50,
				'menu'    => 'Actions for %s',
				'search'  => 'Search by name or SKU',
				'opens'   => array(
					'column' => 'part',
					'label'  => 'Fix',
				),
				'kept'    => 'check',
				'empty'   => 'Nothing keeps a part out of the builder.',
			),
			$table->toArray()
		);
		self::assertSame( 0, $table->beyond() );
		// What a phone's width shows (the M15 walkthrough's #3, D-792).
		self::assertArrayNotHasKey( 'narrow', $table->toArray(), 'every column, unless the screen says' );
		self::assertSame(
			array(
				'title'       => 'part',
				'description' => 'says',
				'columns'     => array( 'kind' ),
			),
			$table->narrow( 'part', 'says', array( 2 => 'kind' ) )->toArray()['narrow']
		);
		self::assertSame(
			array(
				'title'   => 'part',
				'columns' => array(),
			),
			$table->narrow( 'part' )->toArray()['narrow'],
			'nothing under the title unless the screen says'
		);
		// Each button named for a screen reader by its row, where the screen gives the words (the M15 walkthrough's #19).
		self::assertSame(
			array(
				'column' => 'part',
				'label'  => 'Fix',
				'named'  => 'Fix %s',
			),
			$table->opens( 'part', 'Fix', 'Fix %s' )->toArray()['opens']
		);
		self::assertSame( 20, Table::of( 'cbuild-x', 'X', array( 'a' => 'A' ) )->toArray()['perPage'], 'twenty a page, unless the screen says' );
	}

	// Must 1 of docs/research/admin-styling-2026.md (D-1000): the title column at every width, and a column of
	// sentences held between two widths.
	public function test_a_table_has_a_title_column_at_every_width_and_columns_of_sentences_held_between_widths(): void {
		$table = Table::of(
			'cbuild-findings',
			'What the check found',
			array(
				'part' => 'Part',
				'sku'  => 'SKU',
				'says' => 'What to fix',
				'kind' => 'Kind',
			)
		);
		self::assertArrayNotHasKey( 'titled', $table->toArray(), 'no title, unless the screen says' );
		self::assertArrayNotHasKey( 'sized', $table->toArray(), 'no column held, unless the screen says' );
		self::assertSame(
			array(
				'title'       => 'part',
				'description' => 'sku',
			),
			$table->titled( 'part', 'sku' )->toArray()['titled']
		);
		self::assertSame( array( 'title' => 'part' ), $table->titled( 'part' )->toArray()['titled'], 'nothing under the title unless the screen says' );
		self::assertSame(
			array(
				'says' => array(
					'minWidth' => '16rem',
					'maxWidth' => '24rem',
				),
				'kind' => array(
					'minWidth' => '8rem',
					'maxWidth' => '8rem',
				),
			),
			$table->sized( 'says', '16rem', '24rem' )->sized( 'kind', '8rem', '8rem' )->toArray()['sized'],
			'each column held, a narrowest the same as its widest among them'
		);
		self::assertSame(
			array(
				'minWidth' => '1.5rem',
				'maxWidth' => '10rem',
			),
			$table->sized( 'says', '1.5rem', '10rem' )->toArray()['sized']['says'],
			'a fraction of a rem, and a widest compared as a number, not as words'
		);
		self::assertArrayNotHasKey( 'titled', $table->toArray(), 'the table it was called on is as it was' );
	}

	public function test_the_rows_picked_are_posted_under_a_name_by_the_servers_button_after_one_question(): void {
		$words = array(
			'label'   => 'Offer in the builder again',
			'lead'    => 'The parts picked go back into the builder.',
			'count'   => 'Parts picked: %s',
			'confirm' => 'Offer them again',
			'cancel'  => 'Cancel',
		);
		$table = self::findings()->picked( 'cbuild_parts[]', 'cbuild-offer', 'kind', array( 'kept' ), $words );
		self::assertSame(
			array(
				'name'   => 'cbuild_parts[]',
				'submit' => 'cbuild-offer',
				'column' => 'kind',
				'values' => array( 'kept' ),
				'words'  => $words,
			),
			$table->toArray()['picked'] ?? null
		);
	}

	public function test_the_script_is_given_at_most_its_limit_of_rows_and_the_rest_are_counted(): void {
		$rows  = array_map(
			static fn( int $row ): array => array(
				'id' => (string) $row,
				'a'  => 'x',
			),
			range( 1, Table::ROWS_LIMIT + 3 )
		);
		$table = Table::of( 'cbuild-x', 'X', array( 'a' => 'A' ) )->listed( $rows );
		self::assertCount( Table::ROWS_LIMIT, $table->toArray()['rows'] );
		self::assertSame( 3, $table->beyond() );
		self::assertSame( 'And 3 more.', $table->toArray()['footnote'] ?? null, 'the table says how many more itself (C-50)' );
		self::assertSame( 'Actions for %s', $table->toArray()['menu'] );
	}

	public function test_one_row_past_the_limit_is_said_and_none_is_not(): void {
		$rows = static fn( int $count ): array => array_map(
			static fn( int $row ): array => array(
				'id' => (string) $row,
				'a'  => 'x',
			),
			range( 1, $count )
		);
		$table = Table::of( 'cbuild-x', 'X', array( 'a' => 'A' ) );
		self::assertSame( 'And 1 more.', $table->listed( $rows( Table::ROWS_LIMIT + 1 ) )->toArray()['footnote'] ?? null );
		self::assertArrayNotHasKey( 'footnote', $table->listed( $rows( Table::ROWS_LIMIT ) )->toArray(), 'every row given: nothing to say' );
	}

	public function test_a_table_is_immutable(): void {
		$bare = Table::of( 'cbuild-x', 'X', array( 'a' => 'A' ) );
		$bare->paged( 50 )->searched( array( 'a' ), 'Search' )->listed(
			array(
				array(
					'id' => '1',
					'a'  => 'x',
				),
			)
		);
		self::assertSame(
			array(
				'id'      => 'cbuild-x',
				'label'   => 'X',
				'columns' => array(
					array(
						'id'     => 'a',
						'label'  => 'A',
						'search' => false,
					),
				),
				'rows'    => array(),
				'perPage' => 20,
				'menu'    => 'Actions for %s',
			),
			$bare->toArray()
		);
	}

	public function test_each_step_leaves_the_table_it_was_called_on_as_it_was(): void {
		$bare  = Table::of( 'cbuild-x', 'X', array( 'a' => 'A' ) );
		$was   = $bare->toArray();
		$steps = array(
			'listed'   => static fn( Table $table ): Table => $table->listed( array( array( 'id' => '1' ) ) ),
			'searched' => static fn( Table $table ): Table => $table->searched( array( 'a' ), 'Search' ),
			'filtered' => static fn( Table $table ): Table => $table->filtered( 'a', array( 'x' => 'X' ) ),
			'linked'   => static fn( Table $table ): Table => $table->linked( 'a', 'href' ),
		);
		foreach ( $steps as $step => $take ) {
			self::assertNotSame( $was, $take( $bare )->toArray(), $step . ' changes the copy' );
			self::assertSame( $was, $bare->toArray(), $step . ' leaves the table it was called on' );
		}
	}

	public function test_a_page_holds_from_five_to_a_hundred_rows(): void {
		$one = Table::of( 'cbuild-x', 'X', array( 'a' => 'A' ) );
		self::assertSame( 5, $one->paged( 5 )->toArray()['perPage'] );
		self::assertSame( 100, $one->paged( 100 )->toArray()['perPage'] );
	}

	public function test_the_script_is_given_values_as_words_and_lists_as_lists(): void {
		$table = Table::of( 'cbuild-x', 'X', array( 'size' => 'Size' ) )
			->filtered(
				'size',
				array(
					'8'  => 'Eight',
					'10' => 'Ten',
				),
				array( 3 => '10' )
			)
			->picked( 'ids[]', 'go', 'size', array( 2 => '8' ), self::words( 'Picked: %s' ) );
		$described = $table->toArray();
		self::assertSame(
			array(
				'id'       => 'size',
				'label'    => 'Size',
				'search'   => false,
				'elements' => array(
					array(
						'value' => '8',
						'label' => 'Eight',
					),
					array(
						'value' => '10',
						'label' => 'Ten',
					),
				),
				'shown'    => array( '10' ),
			),
			$described['columns'][0] ?? null
		);
		self::assertSame( array( '8' ), $described['picked']['values'] ?? null );
	}

	/**
	 * Tables the kit can't draw, and what each refusal names.
	 *
	 * @return array<string, array{0: \Closure(): mixed, 1: string}>
	 */
	public static function refused(): array {
		$one = static fn(): Table => Table::of( 'cbuild-x', 'X', array( 'a' => 'A' ) );
		return array(
			'an id that is no slug'            => array( static fn() => Table::of( 'Findings', 'X', array( 'a' => 'A' ) ), 'slug' ),
			'an id that ends in no slug'       => array( static fn() => Table::of( 'cbuild-X', 'X', array( 'a' => 'A' ) ), '"cbuild-X"' ),
			'a column that ends in no slug'    => array( static fn() => Table::of( 'cbuild-x', 'X', array( 'aB' => 'A' ) ), '"aB"' ),
			'a column that is a number'        => array( static fn() => Table::of( 'cbuild-x', 'X', array( '7' => 'Seven' ) ), '"7"' ),
			'no label'                         => array( static fn() => Table::of( 'cbuild-x', ' ', array( 'a' => 'A' ) ), 'label' ),
			'no column'                        => array( static fn() => Table::of( 'cbuild-x', 'X', array() ), 'column' ),
			'a column named id'                => array( static fn() => Table::of( 'cbuild-x', 'X', array( 'id' => 'ID' ) ), '"id"' ),
			'a column that is no slug'         => array( static fn() => Table::of( 'cbuild-x', 'X', array( 'A b' => 'A' ) ), '"A b"' ),
			'a row with no id'                 => array( static fn() => $one()->listed( array( array( 'a' => 'x' ) ) ), 'id of its own' ),
			'two rows with one id'             => array(
				static fn() => $one()->listed(
					array(
						array( 'id' => '1' ),
						array( 'id' => '1' ),
					)
				),
				'"1"',
			),
			'a row with a column it has not'   => array(
				static fn() => $one()->listed(
					array(
						array(
							'id' => '1',
							'b'  => 'x',
						),
					)
				),
				'"b"',
			),
			'a search on a column it has not'  => array( static fn() => $one()->searched( array( 'b' ), 'Search' ), '"b"' ),
			'a filter on a column it has not'  => array( static fn() => $one()->filtered( 'b', array( 'x' => 'X' ) ), '"b"' ),
			'a filter opened to a value it has not' => array( static fn() => $one()->filtered( 'a', array( 'x' => 'X' ), array( 'y' ) ), '"y"' ),
			'a link named as a column'         => array( static fn() => $one()->linked( 'a', 'a' ), '"a"' ),
			'a link named id'                  => array( static fn() => $one()->linked( 'a', 'id' ), '"id"' ),
			'a link that starts with no letter' => array( static fn() => $one()->linked( 'a', '1href' ), '"1href"' ),
			'a link that ends in no slug'      => array( static fn() => $one()->linked( 'a', 'hrefX' ), '"hrefX"' ),
			'a link on a column it has not'    => array( static fn() => $one()->linked( 'b', 'href' ), 'no column "b"' ),
			'an action opening a column it has not' => array( static fn() => $one()->opens( 'b', 'Fix' ), 'no column "b"' ),
			'rows picked by a column it has not' => array( static fn() => $one()->picked( 'ids[]', 'go', 'b', array( 'x' ), self::words( 'Picked: %s' ) ), 'no column "b"' ),
			'an action opening an unlinked column' => array( static fn() => $one()->opens( 'a', 'Fix' ), 'links nowhere' ),
			'a phone title it has not'         => array( static fn() => $one()->narrow( 'b' ), 'no column "b"' ),
			'a phone column under it it has not' => array( static fn() => $one()->narrow( 'a', 'b' ), 'no column "b"' ),
			'a phone column beside it it has not' => array( static fn() => $one()->narrow( 'a', '', array( 'b' ) ), 'no column "b"' ),
			'a phone column named twice'       => array( static fn() => $one()->narrow( 'a', 'a' ), 'twice' ),
			'a title it has not'               => array( static fn() => $one()->titled( 'b' ), 'no column "b"' ),
			'a title with under it a column it has not' => array( static fn() => $one()->titled( 'a', 'b' ), 'no column "b"' ),
			'a title under itself'             => array( static fn() => $one()->titled( 'a', 'a' ), 'under itself' ),
			'a column held it has not'         => array( static fn() => $one()->sized( 'b', '1rem', '2rem' ), 'no column "b"' ),
			'a column held in pixels'          => array( static fn() => $one()->sized( 'a', '16px', '2rem' ), '"16px"' ),
			'a column held to no width'        => array( static fn() => $one()->sized( 'a', '1rem', 'rem' ), '"rem"' ),
			'a column held to words around a width' => array( static fn() => $one()->sized( 'a', ' 1rem', '2rem' ), '" 1rem"' ),
			'a column held to a width with more after it' => array( static fn() => $one()->sized( 'a', '1rem', '2rem;' ), '"2rem;"' ),
			'a column held narrower than its narrowest' => array( static fn() => $one()->sized( 'a', '10rem', '9rem' ), 'narrower than its narrowest' ),
			'buttons named with no %s'         => array( static fn() => $one()->linked( 'a', 'href' )->opens( 'a', 'Fix', 'Fix it' ), 'one %s' ),
			'buttons named with two %s'        => array( static fn() => $one()->linked( 'a', 'href' )->opens( 'a', 'Fix', 'Fix %s %s' ), 'one %s' ),
			'rows picked with no button'       => array( static fn() => $one()->picked( 'ids[]', '', 'a', array( 'x' ), self::words( 'Picked: %s' ) ), 'button' ),
			'rows picked with no values'       => array( static fn() => $one()->picked( 'ids[]', 'go', 'a', array(), self::words( 'Picked: %s' ) ), 'values' ),
			'rows picked counted with no %s'   => array( static fn() => $one()->picked( 'ids[]', 'go', 'a', array( 'x' ), self::words( 'Picked' ) ), '%s' ),
			'four rows a page'                 => array( static fn() => $one()->paged( 4 ), '5 to 100' ),
			'a hundred and one rows a page'    => array( static fn() => $one()->paged( 101 ), '5 to 100' ),
		);
	}

	/**
	 * An action's words with this count.
	 *
	 * @param string $count How many are picked, as a pattern.
	 * @return array{label: string, lead: string, count: string, confirm: string, cancel: string}
	 */
	private static function words( string $count ): array {
		return array(
			'label'   => 'Go',
			'lead'    => 'Sure?',
			'count'   => $count,
			'confirm' => 'Go',
			'cancel'  => 'Cancel',
		);
	}

	/**
	 * A table the kit can't draw is refused where it is written.
	 *
	 * @param \Closure(): mixed $make     Makes it.
	 * @param string            $mentions What the refusal names.
	 */
	#[DataProvider( 'refused' )]
	public function test_a_table_that_cannot_be_drawn_is_refused_where_it_is_written( \Closure $make, string $mentions ): void {
		try {
			$make();
		} catch ( InvalidArgumentException $refused ) {
			self::assertStringContainsString( $mentions, html_entity_decode( $refused->getMessage(), ENT_QUOTES ) );
			return;
		}
		self::fail( 'The table was not refused.' );
	}

	public function test_the_footnote_and_the_close_are_kept_for_the_previous_release(): void {
		$table = Table::of( 'cbuild-x', 'X', array( 'a' => 'A' ) );
		self::assertSame( 'And 3 more.', $table->footnote( 'And 3 more.' )->toArray()['footnote'], '1.6.0\'s ImportScreen sets its own words (D-1610)' );
		self::assertArrayNotHasKey( 'footnote', $table->toArray(), 'a copy: the table it was asked of keeps none' );
		self::assertSame( \CreativeBranding\SkateboardBuilder\Admin\Form\Mount::close(), Table::close(), '1.6.0\'s check and import templates end the mount with it' );
		self::assertSame( '</div></div>', Table::close() );
	}
}
