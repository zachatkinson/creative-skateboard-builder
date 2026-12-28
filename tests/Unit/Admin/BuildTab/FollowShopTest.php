<?php
/**
 * The Build tab's one step that puts every feature of a kit on the shop's defaults.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Fields;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\FollowShop;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use PHPUnit\Framework\TestCase;

/**
 * Cowork's 1.10.0 review, #347 (D-3270): ticked on a save, Use the shop's defaults sends every feature as Shop default
 * whatever its own list says; unticked, the lists decide; the box itself is never stored. It reads ticked while every
 * feature follows the shop.
 */
final class FollowShopTest extends TestCase {

	public function test_ticked_every_feature_is_sent_as_shop_default_and_the_box_is_taken_out(): void {
		$sent = FollowShop::sent(
			array(
				'slots'    => array( 'kept' ),
				'settings' => array(
					'follow_shop' => '1',
					'guide'       => '0',
					'board_view'  => '2d',
					'lead_days'   => '2',
				),
			)
		);
		self::assertSame( array( 'kept' ), $sent['slots'] );
		$settings = $sent['settings'];
		self::assertIsArray( $settings );
		self::assertArrayNotHasKey( 'follow_shop', $settings );
		foreach ( ShopSwitches::SWITCHES as $key ) {
			self::assertSame( ShopSwitches::SHOP, $settings[ $key ] ?? null, $key );
		}
		self::assertSame( '2', $settings['lead_days'], 'the rest is left as sent' );
		self::assertCount( count( ShopSwitches::SWITCHES ) + 1, $settings );
	}

	public function test_unticked_or_anything_but_a_tick_the_lists_decide(): void {
		foreach ( array( '0', '', 'on', 'yes', '11' ) as $sent ) {
			self::assertSame(
				array( 'settings' => array( 'guide' => '0' ) ),
				FollowShop::sent( array( 'settings' => array( 'follow_shop' => $sent, 'guide' => '0' ) ) ),
				'"' . $sent . '"'
			);
		}
		self::assertSame( array( 'settings' => array( 'guide' => '0' ) ), FollowShop::sent( array( 'settings' => array( 'guide' => '0' ) ) ) );
		self::assertSame( array( 'slots' => array() ), FollowShop::sent( array( 'slots' => array() ) ), 'no settings sent: nothing added' );
		self::assertSame( array( 'settings' => 'x', 'slots' => array() ), FollowShop::sent( array( 'settings' => 'x', 'slots' => array() ) ), 'nor where they are not a list, the rest sent as it is' );
	}

	public function test_the_box_reads_ticked_while_every_feature_follows_the_shop(): void {
		$every = array( ShopSwitches::FOLLOWS => ShopSwitches::SWITCHES );
		$one   = array( ShopSwitches::FOLLOWS => array_slice( ShopSwitches::SWITCHES, 1 ) );
		self::assertSame( '1', FollowShop::field( $every )->toArray()['value'] );
		self::assertSame( '', FollowShop::field( $one )->toArray()['value'] );
		self::assertSame( '', FollowShop::field( array() )->toArray()['value'] );
		$box = FollowShop::box( new Fields(), $every );
		self::assertSame( array( 'cbuild-kit-settings-follow_shop', 'cbuild_kit[settings][follow_shop]', 'checkbox', '1', 'Use the shop\'s defaults' ), array( $box['id'], $box['name'], $box['type'], $box['value'], $box['label'] ) );
		self::assertArrayNotHasKey( 'unticked', $box, 'unticked, it sends nothing' );
		self::assertStringStartsWith( 'Ticked, every feature in this card and the 3D view card follows the shop\'s defaults', (string) ( $box['note'] ?? '' ), 'with no script, its note says what it does' );
		self::assertSame( '', FollowShop::box( new Fields(), $one )['value'] );
		$field = FollowShop::field( $every );
		self::assertSame( array( 'follow_shop', 'cbuild_kit[settings][follow_shop]', 'toggle', 'cbuild-kit-settings-follow_shop' ), array( $field->toArray()['id'], $field->toArray()['name'] ?? null, $field->toArray()['control'] ?? null, $field->controlId() ) );
		self::assertStringStartsWith( 'Every feature in this card and the 3D view card', (string) ( $field->toArray()['description'] ?? '' ) );
	}

	// The 1.14.0 audit's ADM-212: a list that gives way to the box reads FollowShop::hidden(), not its own copy.
	public function test_no_list_writes_the_rule_hidden_gives(): void {
		self::assertSame( array(), \CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode::holding( 'visibleWhen( FollowShop::KEY' ) );
	}
}
