<?php
/**
 * WooCommerce > Builder, Spec tables, on the admin kit.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\SpecTablesScreen;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Port\ChartNames;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * M15's spec tables screen (#156, D-641; docs/research/admin-ux-2026.md, "6. The spec tables"): the list of charts as a
 * table whose Delete asks once with how many parts take figures from the chart, and a chart as a card for its name and
 * a table of its sizes, added and edited in a modal, with the deck range one field whose narrowest is never wider, and
 * a size twice or a 101st refused there. The server's forms are the page with no script, and the server decides.
 */
final class SpecTablesFormTest extends IntegrationTestCase {

	private const FIELDS = array( 'cbuild_action', 'cbuild_table', 'cbuild_name', 'cbuild_rows', '_wpnonce' );

	public function tear_down(): void {
		foreach ( self::FIELDS as $field ) {
			unset( $_POST[ $field ], $_REQUEST[ $field ] );
		}
		unset( $_GET['table'], $_GET['delete'], $_GET['notice'] );
		delete_option( 'woocommerce_price_decimal_sep' );
		delete_option( Options::REINDEX );
		parent::tear_down();
	}

	private function screen(): SpecTablesScreen {
		return ( new SpecTablesScreen( $this->service( SpecTables::class ), $this->service( SpecTableEditor::class ) ) )->withNames( $this->service( ChartNames::class ) );
	}

	private function as( string $role ): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
	}

	/**
	 * A chart.
	 *
	 * @param string                    $name The maker.
	 * @param list<array<string, mixed>> $rows Its rows.
	 */
	private function chart( string $name, array $rows ): int {
		return $this->service( SpecTables::class )->create( $name, SpecTable::read( $rows ) );
	}

	/**
	 * Independent's chart: two sizes, one with a figure no column shows.
	 */
	private function independent(): int {
		return $this->chart(
			'Independent',
			array(
				array(
					'size'    => '149',
					'specs'   => array(
						'axle_width' => '8.5000',
						'deck_min'   => '8.3750',
						'deck_max'   => '8.7500',
						'baseplate'  => 'both',
						'set_size'   => '2',
					),
					'source'  => 'Independent, https://example.com/chart',
					'read_on' => '2026-11-10',
				),
				array(
					'size'    => '159',
					'specs'   => array( 'axle_width' => '8.7500' ),
					'source'  => '',
					'read_on' => '2026-11-12',
				),
			)
		);
	}

	/**
	 * Parts that name a chart in their own Part specs, as the product's form stores it (D-654): products, each with
	 * the size it names.
	 *
	 * @param int $table The chart's ID.
	 * @param int $count How many parts.
	 * @return list<int> The parts' IDs.
	 */
	private function naming( int $table, int $count ): array {
		$parts = array();
		for ( $n = 0; $n < $count; ++$n ) {
			$part = new \WC_Product_Simple();
			$part->set_name( 'Truck naming ' . $table . ' ' . $n );
			$part->set_status( 'publish' );
			$part->update_meta_data( Options::META_SPEC_TABLE, array( 'table' => $table, 'size' => '149' ) );
			$parts[] = $part->save();
		}
		return $parts;
	}

	/**
	 * Send a form, slashed as PHP's superglobals are in WordPress, with its nonce.
	 *
	 * @param array<string, mixed> $fields The form's fields.
	 * @return array{0: SpecTablesScreen, 1: string|null} The screen, and where it leads.
	 */
	private function send( array $fields ): array {
		foreach ( self::FIELDS as $field ) {
			unset( $_POST[ $field ], $_REQUEST[ $field ] );
		}
		foreach ( wp_slash( $fields ) as $name => $value ) {
			$_POST[ $name ] = $value;
		}
		$_REQUEST['_wpnonce'] = wp_create_nonce( SpecTablesScreen::NONCE );
		$screen               = $this->screen();
		return array( $screen, $screen->handle() );
	}

	/**
	 * What the page draws.
	 *
	 * @param SpecTablesScreen          $screen The screen.
	 * @param array<string, int|string> $query  The address's arguments.
	 */
	private static function drawn( SpecTablesScreen $screen, array $query = array() ): string {
		unset( $_GET['table'], $_GET['delete'], $_GET['notice'] );
		foreach ( $query as $name => $value ) {
			$_GET[ $name ] = (string) $value;
		}
		ob_start();
		$screen->render();
		return (string) ob_get_clean();
	}

	/**
	 * A field of a form, as the script reads it.
	 *
	 * @param array<string, mixed> $form The form, as toArray() gives it.
	 * @param string               $id   The field's id.
	 * @return array<string, mixed>
	 */
	private static function field( array $form, string $id ): array {
		foreach ( $form['fields'] as $field ) {
			if ( $id === $field['id'] ) {
				return $field;
			}
		}
		self::fail( "No field {$id}." );
	}

	/**
	 * The list's description, as the page prints it for the admin kit beside the server's table (D-1826).
	 *
	 * @param string $page The page.
	 * @return array<string, mixed>
	 */
	private static function listed( string $page ): array {
		self::assertSame( 1, preg_match( '#<div class="cbuild-table" data-cbuild-table="cbuild-charts"><script type="application/json" class="cbuild-table__description">(.*?)</script>#s', $page, $found ) );
		$list = json_decode( $found[1], true );
		self::assertIsArray( $list );
		return $list;
	}

	/**
	 * The charts the list's description holds, as the page prints it: each row with its id and count as numbers.
	 *
	 * @param SpecTablesScreen $screen The screen.
	 * @return list<array<string, mixed>>
	 */
	private static function charts( SpecTablesScreen $screen ): array {
		$rows = self::listed( self::drawn( $screen ) )['rows'];
		self::assertIsArray( $rows );
		return array_map(
			static fn( array $row ): array => array_merge(
				$row,
				array(
					'id'    => (int) $row['id'],
					'parts' => (int) $row['parts'],
					'lose'  => $row['said'],
				)
			),
			array_values( $rows )
		);
	}

	/**
	 * A form's description as the page prints it for the admin kit, or null where the page has no such form.
	 *
	 * @param SpecTablesScreen          $screen The screen.
	 * @param string                    $id     The form's id.
	 * @param array<string, int|string> $query  The address's arguments.
	 * @return array<string, mixed>|null
	 */
	private static function described( SpecTablesScreen $screen, string $id, array $query = array() ): ?array {
		$dom = new \DOMDocument();
		$dom->loadHTML( '<!doctype html><html><body>' . self::drawn( $screen, $query ) . '</body></html>', LIBXML_NOERROR );
		foreach ( ( new \DOMXPath( $dom ) )->query( '//script[@class="cbuild-form__description"]' ) ?: array() as $script ) {
			$json = json_decode( (string) $script->textContent, true );
			if ( is_array( $json ) && $id === ( $json['id'] ?? null ) ) {
				return $json;
			}
		}
		return null;
	}

	public function test_the_list_names_each_chart_with_its_sizes_the_parts_that_name_it_and_the_last_day_it_was_read(): void {
		$this->as( 'shop_manager' );
		$indy    = $this->independent();
		$thunder = $this->chart( 'Thunder </script><b>', array( array( 'size' => '147' ) ) );
		$this->naming( $indy, 3 );
		$this->naming( $thunder, 1 );
		// Ten hours behind UTC: a day read at midnight UTC would be said as the day before.
		update_option( 'timezone_string', 'Pacific/Honolulu' );

		$page = self::drawn( $this->screen() );
		$list = self::listed( $page );
		$byId = array_column( $list['rows'], null, 'id' );
		self::assertSame(
			array(
				'id'       => (string) $indy,
				'maker'    => 'Independent',
				'sizes'    => '2',
				'parts'    => '3',
				'read'      => 'November 12, 2026',
				'url'       => admin_url( 'admin.php?page=cbuild&table=' . $indy ),
				'sort-read' => '2026-11-12',
				'question' => 'Delete the chart Independent?',
				'said'     => '3 parts name this chart and will lose its figures.',
			),
			$byId[ $indy ],
			'the last day a size was read, said as the site writes dates'
		);
		self::assertSame( '1 part names this chart and will lose its figures.', $byId[ $thunder ]['said'] );
		self::assertSame( '', $byId[ $thunder ]['read'], 'a chart no size of which was read says no day' );
		self::assertSame( '', $byId[ $thunder ]['sort-read'], 'and sorts as no day' );
		self::assertSame( 'sort-read', array_column( $list['columns'], 'sortBy', 'id' )['read'] ?? null, 'Read on sorts by the day as kept (D-1826)' );
		self::assertStringNotContainsString( '</script><b>', $page, "a maker's name cannot end the description early" );
		$columns = array_column( $list['columns'], null, 'id' );
		self::assertSame( array( 'maker', 'sizes', 'parts', 'read' ), array_keys( $columns ) );
		self::assertSame( 'Parts', $columns['parts']['short'], 'Parts using it, headed short (D-1000)' );
		self::assertSame( 'Actions for %s', $list['menu'], "each row's menu, named by its chart (D-801)" );
		self::assertSame( 'A chart gives trucks their axle width and deck range by size, so they are checked against each deck.', $list['empty'] );
		self::assertSame( 'cbuild-chart-delete', $list['asks']['form'], "each Delete posts the page's own form (D-1826)" );

		// With no script the server's table is the list, with the same columns and a way to delete each chart.
		self::assertStringContainsString( '<th scope="col">Parts using it</th>', $page );
		self::assertStringContainsString( '<th scope="col">Read on</th>', $page );
		self::assertStringContainsString( '<td>3</td>', $page );
		// With no script the day is said as the site writes dates (the 1.6.0 audit's S6-24); the script's table formats
		// the day it is sent as it is stored.
		self::assertStringContainsString( '<td>November 12, 2026</td>', $page );
		self::assertStringNotContainsString( '<td>2026-11-12</td>', $page );
		self::assertStringContainsString( 'href="' . esc_url( admin_url( 'admin.php?page=cbuild&table=' . $indy . '&delete=1' ) ) . '"', $page );
		self::assertMatchesRegularExpression( '#<form method="post" action="[^"]*" id="cbuild-chart-delete" hidden>\s*<input type="hidden" name="_wpnonce" value="[0-9a-f]{10}" />#', $page, "the script sends the server's own delete form" );
		self::assertSame( 1, substr_count( $page, 'id="_wpnonce"' ), 'one nonce has an id: the add form\'s' );

		$this->as( 'subscriber' );
		self::assertSame( '', self::drawn( $this->screen() ), 'nothing for who cannot manage the shop' );
	}

	// The 1.6.0 audit's S3-28: the list reads the charts once, not again for its description.
	public function test_the_list_reads_the_charts_once(): void {
		$this->as( 'shop_manager' );
		$this->independent();
		$tables  = $this->service( SpecTables::class );
		$counted = new class( $tables ) implements SpecTables {
			/**
			 * How many times all() was asked.
			 *
			 * @var int
			 */
			public int $reads = 0;

			/**
			 * Counts the reads of another store.
			 *
			 * @param SpecTables $inner The store.
			 */
			public function __construct( private SpecTables $inner ) {}

			public function find( int ...$ids ): array {
				return $this->inner->find( ...$ids );
			}

			public function create( string $name, SpecTable $table, string $seed = '' ): int {
				return $this->inner->create( $name, $table, $seed );
			}

			public function hasSeed( string $seed ): bool {
				return $this->inner->hasSeed( $seed );
			}

			public function seeded( string $seed ): ?array {
				return $this->inner->seeded( $seed );
			}

			public function all(): array {
				++$this->reads;
				return $this->inner->all();
			}

			public function update( int $id, string $name, SpecTable $table ): void {
				$this->inner->update( $id, $name, $table );
			}

			public function delete( int $id ): void {
				$this->inner->delete( $id );
			}
		};
		$page    = self::drawn( ( new SpecTablesScreen( $counted, $this->service( SpecTableEditor::class ) ) )->withNames( $this->service( ChartNames::class ) ) );
		self::assertStringContainsString( 'Independent', $page );
		self::assertSame( 1, $counted->reads );
	}

	public function test_delete_asks_once_saying_how_many_parts_name_the_chart(): void {
		$this->as( 'shop_manager' );
		$id = $this->independent();
		self::assertSame( 'No part names this chart.', self::charts( $this->screen() )[0]['lose'] );

		$this->naming( $id, 12 );
		$ask = self::drawn( $this->screen(), array( 'table' => $id, 'delete' => 1 ) );
		self::assertStringContainsString( '<p>12 parts name this chart and will lose its figures.</p>', $ask, 'the page that asks with no script says it too' );
		self::assertStringContainsString( 'A deleted chart cannot be brought back.', $ask );
	}

	// D-710: in the request that replaces 1.4.0's files with these, 1.4.0's container builds the screen from these
	// files with 1.4.0's constructor, which has no ChartNames, and only this release's container gives it one
	// (D-208). Such a copy is built, counts nothing and claims no count: Delete asks without saying how many parts
	// name the chart, and still says what deleting does.
	public function test_a_copy_built_with_the_constructor_of_1_4_0_asks_before_delete_without_a_count(): void {
		$this->as( 'shop_manager' );
		$id = $this->independent();
		$this->naming( $id, 12 );
		$before = new SpecTablesScreen( $this->service( SpecTables::class ), $this->service( SpecTableEditor::class ) );

		$charts = self::charts( $before );
		self::assertSame( array( $id ), array_column( $charts, 'id' ) );
		self::assertSame( 0, $charts[0]['parts'] );
		self::assertSame( '', $charts[0]['lose'], 'no count it did not make, and no "No part names this chart."' );
		$ask = self::drawn( $before, array( 'table' => $id, 'delete' => 1 ) );
		self::assertStringContainsString( 'Delete the chart Independent?', $ask );
		self::assertStringNotContainsString( 'name this chart and will lose', $ask );
		self::assertStringNotContainsString( 'No part names this chart.', $ask );
		self::assertStringContainsString( 'A deleted chart cannot be brought back.', $ask );

		$counted = $before->withNames( $this->service( ChartNames::class ) );
		self::assertNotSame( $before, $counted, 'a copy, the one built before untouched' );
		self::assertSame( '', self::charts( $before )[0]['lose'] );
		self::assertSame( 12, self::charts( $counted )[0]['parts'] );
		self::assertSame( '12 parts name this chart and will lose its figures.', self::charts( $counted )[0]['lose'] );
		self::assertSame( 12, self::charts( $this->service( SpecTablesScreen::class ) )[0]['parts'], "this release's container gives it the count" );
	}

	// Zach, 29 November (D-654): "Parts using it" counts every part that names the chart in its own Part specs, from
	// its meta, whether or not the index takes a figure from it; a variation that names it itself counts, one that
	// takes its product's does not count again; the trash and another chart's parts are left out; each part once.
	public function test_the_parts_that_name_a_chart_are_counted_from_their_meta(): void {
		$this->as( 'shop_manager' );
		$id    = $this->independent();
		$other = $this->chart( 'Thunder', array( array( 'size' => '147' ) ) );
		$this->naming( $id, 1 );
		$this->naming( $other, 2 );

		$truck = new \WC_Product_Variable();
		$truck->set_name( 'Variable truck' );
		$truck->set_status( 'publish' );
		$truck->update_meta_data( Options::META_SPEC_TABLE, array( 'table' => $id, 'size' => '149' ) );
		$truck->save();
		foreach ( array( '159', '' ) as $size ) {
			$variation = new \WC_Product_Variation();
			$variation->set_parent_id( $truck->get_id() );
			$variation->set_status( 'publish' );
			if ( '' !== $size ) {
				// Names the chart itself, with its own size.
				$variation->update_meta_data( Options::META_SPEC_TABLE, array( 'table' => $id, 'size' => $size ) );
			}
			$variation->save();
		}
		$binned = new \WC_Product_Simple();
		$binned->set_name( 'Binned truck' );
		$binned->update_meta_data( Options::META_SPEC_TABLE, array( 'table' => $id, 'size' => '149' ) );
		$binned->save();
		wp_trash_post( $binned->get_id() );
		$sized = new \WC_Product_Simple();
		$sized->set_name( 'A size alone' );
		$sized->update_meta_data( Options::META_SPEC_TABLE, array( 'table' => 0, 'size' => '149' ) );
		$sized->save();

		$parts = array_column( self::charts( $this->screen() ), 'parts', 'id' );
		self::assertSame( 3, $parts[ $id ] ?? null, 'the simple truck, the variable truck and the variation that names it' );
		self::assertSame( 2, $parts[ $other ] ?? null );
	}

	public function test_the_add_form_is_the_makers_name_with_its_refusal_on_the_field(): void {
		$this->as( 'shop_manager' );
		$form = self::described( $this->screen(), 'cbuild-chart-add' );
		self::assertNotNull( $form );
		self::assertSame( 'cbuild-chart-add', $form['id'] );
		self::assertSame( array(), $form['cards'], "no card: the page's heading is the form's" );
		$name = self::field( $form, 'name' );
		self::assertSame( 'cbuild_name', $name['name'] );
		self::assertSame( array( 'required' => true, 'maxLength' => 190 ), $name['rules'] );
		self::assertSame( array(), $form['errors'] );

		[ $screen ] = $this->send(
			array(
				'cbuild_action' => 'add',
				'cbuild_name'   => ' ',
			)
		);
		self::assertSame( array( 'name' => "Type the maker's name." ), self::described( $screen, 'cbuild-chart-add' )['errors'] ?? null );
		$page = self::drawn( $screen );
		self::assertStringContainsString( 'cbuild-form__summary', $page, "the kit's summary names the refusal" );
		self::assertStringContainsString( '<a href="#cbuild-name" data-cbuild-field="name">Maker&#039;s name: Type the maker&#039;s name.</a>', $page );
		self::assertStringNotContainsString( 'Nothing was saved.', $page, 'the summary is the one notice of a refusal' );
	}

	public function test_a_chart_is_a_card_for_its_name_and_a_table_of_its_sizes_with_the_deck_range_one_field(): void {
		update_option( 'woocommerce_price_decimal_sep', ',' );
		$this->as( 'shop_manager' );
		$id   = $this->independent();
		$form = self::described( $this->screen(), 'cbuild-chart', array( 'table' => $id ) );
		self::assertNotNull( $form );
		self::assertNull( self::described( $this->screen(), 'cbuild-chart', array( 'table' => $id + 999 ) ), 'no form for a chart that is not there' );
		// The page adds the kit's own words to a form with a list (Mount); the form is the same.
		self::assertSame( array_diff_key( $form, array( 'kit' => true ) ), json_decode( (string) wp_json_encode( $this->screen()->form( $id )?->toArray() ), true ), "the previous release's container reads the same form (D-208)" );
		self::assertNull( $this->screen()->form( $id + 999 ) );

		self::assertSame( 'cbuild-chart', $form['id'] );
		self::assertTrue( $form['leave'], 'the page warns before it is left with a change' );
		self::assertSame( array( array( 'chart', array( 'name' ) ), array( 'sizes', array( 'sizes' ) ) ), array_map( static fn( array $card ): array => array( $card['id'], $card['fields'] ), $form['cards'] ) );
		self::assertSame( array( false, false ), array_column( $form['cards'], 'collapsible' ), 'a card of one field has no toggle (Should 3)' );
		self::assertSame( 'Independent', self::field( $form, 'name' )['value'] );

		$sizes = self::field( $form, 'sizes' );
		self::assertSame( 'rows', $sizes['type'] );
		self::assertSame( 'cbuild_rows', $sizes['name'] );
		self::assertSame( 100, $sizes['max'], 'Add is turned off at 100 sizes' );
		self::assertSame(
			array( '[size]', '[specs][axle_width]', '[specs][deck_min]', '[specs][deck_max]', '[specs][truck_height]', '[specs][max_wheel]', '[specs][baseplate]', '[source]', '[read_on]', '[specs][set_size]' ),
			array_column( $sizes['columns'], 'name' ),
			'posted as the form with no script posts them'
		);
		self::assertSame( array( 'set_size' ), $sizes['carried'], 'a figure no column shows rides with its row' );
		self::assertSame( array( 'required' => true, 'maxLength' => 40 ), $sizes['columns'][0]['rules'] );
		self::assertSame( 'select', $sizes['columns'][6]['control'] );
		self::assertSame( array( '', 'new_school', 'old_school', 'both' ), array_column( $sizes['columns'][6]['elements'], 'value' ) );
		self::assertSame( 'Not set', $sizes['columns'][6]['elements'][0]['label'] );
		self::assertSame( 'date', $sizes['columns'][8]['type'] );
		self::assertSame( array( 'maxLength' => 200 ), $sizes['columns'][7]['rules'] );
		self::assertSame( array( 'size' ), $sizes['distinct']['columns'], 'a size twice is refused in the modal' );
		self::assertSame( array( 'title' => 'size', 'columns' => array( 'axle_width' ) ), $sizes['narrow'], 'a phone shows the size and its axle width (D-792)' );
		// As core's tables are (D-1000): the size the title, short headings with their units, the figures at their end,
		// a source's addresses as links, compact rows.
		self::assertSame( array( 'title' => 'size' ), $sizes['titled'] );
		self::assertSame(
			array(
				'axle_width'   => 'Axle (in)',
				'deck_range'   => 'Deck (in)',
				'truck_height' => 'Height (mm)',
				'max_wheel'    => 'Wheel (mm)',
				'baseplate'    => 'Baseplate',
			),
			$sizes['headed']
		);
		self::assertSame( 'Largest wheel without risers (mm)', $sizes['columns'][5]['label'], 'the label stays the name' );
		self::assertSame( array( 'axle_width', 'deck_range', 'truck_height', 'max_wheel' ), $sizes['figures'] );
		self::assertSame( array( 'source' ), $sizes['linking'] );
		self::assertTrue( $sizes['compact'] );
		self::assertSame( 'Another row has this size. Give each size one row.', $sizes['distinct']['message'] );
		self::assertSame(
			array(
				'id'        => 'deck_range',
				// With its unit, as each measure's column is named (the M15 walkthrough's #22).
				'label'     => 'Deck range (in)',
				'from'      => 'deck_min',
				'to'        => 'deck_max',
				'message'   => 'The narrowest deck is wider than the widest deck.',
				'words'     => array(
					'both' => '%1$s to %2$s',
					'from' => 'From %s',
					'to'   => 'Up to %s',
				),
				'separator' => ',',
			),
			$sizes['range']
		);
		self::assertSame(
			array(
				array(
					'size'         => '149',
					'axle_width'   => '8,5',
					'deck_min'     => '8,375',
					'deck_max'     => '8,75',
					'truck_height' => '',
					'max_wheel'    => '',
					'baseplate'    => 'both',
					'source'       => 'Independent, https://example.com/chart',
					'read_on'      => '2026-11-10',
					'set_size'     => '2',
				),
				array(
					'size'         => '159',
					'axle_width'   => '8,75',
					'deck_min'     => '',
					'deck_max'     => '',
					'truck_height' => '',
					'max_wheel'    => '',
					'baseplate'    => '',
					'source'       => '',
					'read_on'      => '2026-11-12',
					'set_size'     => '',
				),
			),
			$sizes['rows'],
			'the sizes as saved, as a person types them, and no blank rows: the table adds them'
		);
		foreach ( array_merge( $form['fields'], $sizes['columns'] ) as $field ) {
			self::assertLessThanOrEqual( 140, mb_strlen( (string) ( $field['description'] ?? '' ) ), "{$field['id']}'s help is 140 characters at most" );
		}
		self::assertLessThanOrEqual( 140, mb_strlen( (string) $form['cards'][1]['description'] ) );

		$page = self::drawn( $this->screen(), array( 'table' => $id ) );
		self::assertStringContainsString( '<div class="cbuild-form" data-cbuild-form="cbuild-chart">', $page );
		self::assertMatchesRegularExpression( '#<div class="cbuild-form__server">.*id="cbuild-row-1-size".*</div></div>\s*<p class="submit">#s', $page, "the server's rows are inside the kit, and Save chart after it" );
		self::assertSame( 1, substr_count( $page, 'id="cbuild-name"' ), 'the controls keep their ids' );
	}

	public function test_what_the_kit_posts_saves_as_the_form_with_no_script_does(): void {
		$this->as( 'shop_manager' );
		$id = $this->independent();
		// The kit posts each row as it stands, every column, a carried one only where it holds a value (rows.ts).
		[ , $next ] = $this->send(
			array(
				'cbuild_action' => 'save',
				'cbuild_table'  => (string) $id,
				'cbuild_name'   => 'Independent',
				'cbuild_rows'   => array(
					array(
						'size'    => '159',
						'specs'   => array(
							'axle_width'   => '8.75',
							'deck_min'     => '',
							'deck_max'     => '',
							'truck_height' => '',
							'max_wheel'    => '',
							'baseplate'    => '',
						),
						'source'  => '',
						'read_on' => '2026-11-12',
					),
					array(
						'size'    => '149',
						'specs'   => array(
							'axle_width'   => '8.5',
							'deck_min'     => '8 3/8',
							'deck_max'     => '8.75',
							'truck_height' => '',
							'max_wheel'    => '',
							'baseplate'    => 'both',
							'set_size'     => '2',
						),
						'source'  => 'Independent, https://example.com/chart',
						'read_on' => '2026-11-10',
					),
				),
			)
		);
		self::assertSame( admin_url( 'admin.php?page=cbuild&table=' . $id . '&notice=saved' ), $next );
		$rows = $this->service( SpecTables::class )->all()[ $id ]['table']->toArray();
		self::assertSame( array( '159', '149' ), array_column( $rows, 'size' ), 'in the order the table holds them' );
		self::assertSame(
			array(
				'axle_width' => '8.5000',
				'deck_min'   => '8.3750',
				'deck_max'   => '8.7500',
				'baseplate'  => 'both',
				'set_size'   => '2',
			),
			$rows[1]['specs'],
			'the carried figure kept'
		);
	}

	public function test_a_refused_chart_names_each_problem_on_its_field_in_one_summary(): void {
		$this->as( 'shop_manager' );
		$this->chart( 'Thunder', array( array( 'size' => '147' ) ) );
		$id                = $this->independent();
		[ $screen, $next ] = $this->send(
			array(
				'cbuild_action' => 'save',
				'cbuild_table'  => (string) $id,
				'cbuild_name'   => 'thunder',
				'cbuild_rows'   => array(
					array(
						'size'  => '149',
						'specs' => array(
							'deck_min' => '8.6',
							'deck_max' => '8.375',
						),
					),
					array(
						'size'  => '',
						'specs' => array(),
					),
					array(
						'size'  => '149',
						'specs' => array( 'axle_width' => 'wide' ),
					),
				),
			)
		);
		self::assertNull( $next );
		$form = self::described( $screen, 'cbuild-chart', array( 'table' => $id ) );
		self::assertNotNull( $form );
		self::assertSame( 'Another chart has this name. Give this one a name of its own.', $form['errors']['name'] );
		self::assertSame(
			'Row 1: The narrowest deck is wider than the widest deck. Check the two figures on this row. Row 2: Axle width: "wide" is not a measurement. Use a number, or a fraction such as 8 1/4. Row 2: This size is on a row above. Clear one of the two.',
			$form['errors']['sizes'],
			"each row by its place in the table, which holds no blank row"
		);
		self::assertSame( array( '149', '149' ), array_column( self::field( $form, 'sizes' )['rows'], 'size' ), 'the rows as they were typed' );
		self::assertSame( 'thunder', self::field( $form, 'name' )['value'] );

		$page = self::drawn( $screen, array( 'table' => $id ) );
		self::assertStringContainsString( '2 fields need a change before the form can be saved.', $page );
		self::assertStringContainsString( '<a href="#cbuild-row-1-size" data-cbuild-field="sizes">Sizes: Row 1:', $page, "with no script the link goes to the server's first row" );
		self::assertStringNotContainsString( 'Nothing was saved.', $page );

		$many = array();
		for ( $size = 1; $size <= 101; $size++ ) {
			$many[] = array( 'size' => (string) $size );
		}
		[ $screen ] = $this->send(
			array(
				'cbuild_action' => 'save',
				'cbuild_table'  => (string) $id,
				'cbuild_name'   => 'Independent',
				'cbuild_rows'   => $many,
			)
		);
		self::assertSame( 'A chart holds 100 sizes at most. Clear some rows.', self::described( $screen, 'cbuild-chart', array( 'table' => $id ) )['errors']['sizes'] ?? null, 'the 101st size, on the list' );
	}

	// The 1.9.0 audit's ALL-E1 (D-2378): a plugin that stops WordPress saving the chart, here through
	// wp_insert_post_empty_content (wp-includes/post.php), gives the form its problem with the rows as typed and one line in
	// the log, not a critical error page.
	public function test_a_chart_wordpress_refuses_to_save_keeps_the_rows_and_logs_one_line(): void {
		$this->as( 'shop_manager' );
		$id     = $this->independent();
		$logger = new class() implements \WC_Logger_Interface {
			/**
			 * The lines written.
			 *
			 * @var list<array{level: string, message: string}>
			 */
			public array $entries = array();
			public function add( $handle, $message, $level = \WC_Log_Levels::NOTICE ) {}
			public function log( $level, $message, $context = array() ) {
				$this->entries[] = array(
					'level'   => $level,
					'message' => $message,
				);
			}
			public function emergency( $message, $context = array() ) {}
			public function alert( $message, $context = array() ) {}
			public function critical( $message, $context = array() ) {}
			public function error( $message, $context = array() ) {}
			public function warning( $message, $context = array() ) {}
			public function notice( $message, $context = array() ) {}
			public function info( $message, $context = array() ) {}
			public function debug( $message, $context = array() ) {}
		};
		add_filter( 'woocommerce_logging_class', static fn() => $logger );
		add_filter( 'wp_insert_post_empty_content', '__return_true' );
		try {
			[ $screen, $next ] = $this->send(
				array(
					'cbuild_action' => 'save',
					'cbuild_table'  => (string) $id,
					'cbuild_name'   => 'Independent',
					'cbuild_rows'   => array( array( 'size' => '159' ) ),
				)
			);
		} finally {
			remove_filter( 'wp_insert_post_empty_content', '__return_true' );
		}
		self::assertNull( $next );
		$form = self::described( $screen, 'cbuild-chart', array( 'table' => $id ) );
		self::assertNotNull( $form );
		self::assertSame( 'WordPress did not save the chart, and the rows are still here. Save them again, and if it happens again, look in WooCommerce > Status > Logs for why.', $form['errors']['name'] );
		self::assertSame( array( '159' ), array_column( self::field( $form, 'sizes' )['rows'], 'size' ), 'the rows as they were typed' );
		self::assertCount( 1, $logger->entries );
		self::assertSame( 'error', $logger->entries[0]['level'] );
	}

	public function test_a_hostile_post_saves_nothing_and_echoes_nothing_unescaped(): void {
		$this->as( 'shop_manager' );
		$id     = $this->independent();
		$before = $this->service( SpecTables::class )->all()[ $id ]['table']->toArray();
		$post   = self::factory()->post->create( array( 'post_title' => 'A post' ) );
		delete_option( Options::REINDEX );

		// A table that is a post, rows that are no rows, a key no spec has, arrays for text, and markup throughout.
		[ , $other ] = $this->send(
			array(
				'cbuild_action' => 'save',
				'cbuild_table'  => (string) $post,
				'cbuild_name'   => 'Renamed',
				'cbuild_rows'   => array( array( 'size' => '1' ) ),
			)
		);
		self::assertNull( $other );
		self::assertSame( 'A post', get_post( $post )->post_title );

		[ $screen, $next ] = $this->send(
			array(
				'cbuild_action' => 'save',
				'cbuild_table'  => array( (string) $id ),
				'cbuild_name'   => 'Independent',
				'cbuild_rows'   => array( array( 'size' => '1' ) ),
			)
		);
		self::assertNull( $next, 'a table that is no ID is no chart' );

		[ $screen, $next ] = $this->send(
			array(
				'cbuild_action' => 'save',
				'cbuild_table'  => (string) $id,
				'cbuild_name'   => '<img src=x onerror=alert(1)>',
				'cbuild_rows'   => array(
					'not a row',
					array(
						'size'    => array( '149' ),
						'specs'   => 'axle_width',
						'source'  => array( 'x' ),
						'read_on' => '"><script>alert(1)</script>',
					),
					array(
						'size'  => '</script><script>alert(1)</script>',
						'specs' => array(
							'not_a_spec' => '9',
							'axle_width' => array( '8' ),
							'deck_min'   => '"><b>',
						),
					),
				),
			)
		);
		self::assertNull( $next );
		self::assertSame( $before, $this->service( SpecTables::class )->all()[ $id ]['table']->toArray(), 'nothing saved' );
		$page = self::drawn( $screen, array( 'table' => $id ) );
		self::assertStringNotContainsString( '<script>alert', $page );
		self::assertStringNotContainsString( '<img', $page );
		self::assertStringNotContainsString( '<b>', $page );
		self::assertStringNotContainsString( 'not_a_spec', $page, 'a key no spec has is dropped, not carried' );
		self::assertFalse( get_option( Options::REINDEX ), 'a refused save asks for no reindex' );
	}
}
