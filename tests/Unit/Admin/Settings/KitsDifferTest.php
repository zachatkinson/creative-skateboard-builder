<?php
/**
 * The settings tab's card of the kits that differ from the shop's defaults.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Settings\KitsDiffer;
use CreativeBranding\SkateboardBuilder\Admin\Settings\SwitchTermFields;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Terms;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-102 (D-4156): the card is its own class, out of `SettingsPage`, which answers WooCommerce's
 * settings API and holds nothing else.
 */
#[CoversClass( KitsDiffer::class )]
final class KitsDifferTest extends TestCase {

	public function test_the_summary_counts_the_kits(): void {
		self::assertSame( '2 kits differ from the shop\'s defaults', KitsDiffer::summary( 2 ) );
		self::assertSame( '1 kit differs from the shop\'s defaults', KitsDiffer::summary( 1 ) );
	}

	public function test_both_row_builders_give_each_kit_its_name_its_first_differences_address_and_its_words(): void {
		$standing = KitsDiffer::standing(
			array(
				7 => array(
					'name'    => 'Kit',
					'edit'    => 'https://shop.example.com/edit?post=7',
					'differs' => array( 'guide' => false ),
				),
			)
		);
		$old      = KitsDiffer::overriding(
			array(
				7 => array(
					'name' => 'Kit',
					'edit' => 'https://shop.example.com/edit?post=7',
					'own'  => array( 'guide' ),
				),
			)
		);
		self::assertSame( array( 'name', 'edit', 'differs' ), array_keys( $standing[0] ?? array() ) );
		self::assertSame( array_keys( $standing[0] ?? array() ), array_keys( $old[0] ?? array() ) );
		self::assertSame( $standing[0]['edit'] ?? null, $old[0]['edit'] ?? null, 'each linked at its first difference' );
		self::assertStringStartsWith( 'https://shop.example.com/edit?post=7#', $standing[0]['edit'] ?? '' );
		self::assertStringEndsWith( ': Off', $standing[0]['differs'] ?? '' );
		self::assertSame( array(), KitsDiffer::standing( array() ) );
	}

	public function test_each_kit_that_differs_is_a_row_linked_at_its_first_difference_and_each_value_said_as_its_field_shows_it(): void {
		$fields = SwitchTermFields::described();
		$rows   = KitsDiffer::standing(
			array(
				7 => array(
					'name'    => 'Street kit',
					'edit'    => 'https://shop.example.com/edit?post=7',
					'differs' => array(
						'board_view' => BoardView::Solid->value,
						'guide'      => true,
					),
				),
				9 => array(
					'name'    => 'Park kit',
					'edit'    => 'https://shop.example.com/edit?post=9',
					'differs' => array( 'ratings' => false ),
				),
			)
		);
		self::assertSame(
			array(
				array(
					'name'    => 'Street kit',
					'edit'    => 'https://shop.example.com/edit?post=7#cbuild-kit-settings-board_view',
					'differs' => $fields['switch_board_view']['label'] . ': 3D view: the board opens in 3D and ' . $fields['switch_guide']['label'] . ': On',
				),
				array(
					'name'    => 'Park kit',
					'edit'    => 'https://shop.example.com/edit?post=9#cbuild-kit-settings-ratings',
					'differs' => $fields['switch_ratings']['label'] . ': Off',
				),
			),
			$rows
		);
	}

	public function test_each_kit_that_sets_its_own_features_is_a_row_naming_them_by_their_labels(): void {
		$names = Terms::described();
		$rows  = KitsDiffer::overriding(
			array(
				7 => array(
					'name' => 'Street kit',
					'edit' => 'https://shop.example.com/edit?post=7',
					'own'  => array( 'picks', 'ratings' ),
				),
				9 => array(
					'name' => 'Park kit',
					'edit' => 'https://shop.example.com/edit?post=9',
					'own'  => array( 'guide' ),
				),
			)
		);
		self::assertSame(
			array(
				array(
					'name'    => 'Street kit',
					'edit'    => 'https://shop.example.com/edit?post=7#cbuild-kit-settings-picks',
					'differs' => $names['switch_picks']['label'] . ' and ' . $names['switch_ratings']['label'],
				),
				array(
					'name'    => 'Park kit',
					'edit'    => 'https://shop.example.com/edit?post=9#cbuild-kit-settings-guide',
					'differs' => $names['switch_guide']['label'],
				),
			),
			$rows
		);
	}
}
