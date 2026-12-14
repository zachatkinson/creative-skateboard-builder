<?php
/**
 * A kit put onto the shop's defaults in one step, on real WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab;
use CreativeBranding\SkateboardBuilder\Admin\BuildTabHooks;
use CreativeBranding\SkateboardBuilder\Admin\SettingsPage;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Front\BuilderPlace;
use CreativeBranding\SkateboardBuilder\Port\ShopDefaults;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\KitEditor;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;

/**
 * Cowork's 1.10.0 review, #347 (D-3270): a kit set up before 1.10.0 keeps each feature as its own (D-2495, D-2542), so
 * the shop's defaults reach none of it until its Build tab says Shop default on each of twelve lists. The Layout card
 * has one box, Use the shop's defaults, that puts every feature onto them, and the settings screen says why a kit
 * isn't on them and where the box is.
 */
final class KitFollowsShopTest extends IntegrationTestCase {

	public function tear_down(): void {
		unset( $_POST[ BuildTab::FIELD ], $GLOBALS['product_object'] );
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		parent::tear_down();
	}

	private function hooks(): BuildTabHooks {
		$tab = ( new BuildTab( $this->service( KitEditor::class ), $this->service( ShopSettings::class ) ) )->withPlace( $this->service( BuilderPlace::class ) );
		return new BuildTabHooks( static fn(): BuildTab => $tab );
	}

	/**
	 * The tab's panel as a later request draws it.
	 *
	 * @param \WC_Product $product The kit.
	 */
	private function panel( \WC_Product $product ): string {
		clean_post_cache( $product->get_id() );
		$GLOBALS['product_object'] = wc_get_product( $product->get_id() );
		ob_start();
		$this->hooks()->panel();
		return (string) ob_get_clean();
	}

	/**
	 * The admin kit's form, as the script reads it from the panel.
	 *
	 * @param string $panel The panel.
	 * @return array{fields: list<array<string, mixed>>, cards: list<array<string, mixed>>}
	 */
	private static function described( string $panel ): array {
		self::assertSame( 1, preg_match( '#<script type="application/json" class="cbuild-form__description">(.*?)</script>#s', $panel, $found ) );
		$described = json_decode( $found[1], true );
		self::assertIsArray( $described );
		/** @var array{fields: list<array<string, mixed>>, cards: list<array<string, mixed>>} $described */
		return $described;
	}

	/**
	 * Each field of the admin kit's form, by its id.
	 *
	 * @param string $panel The panel.
	 * @return array<string, array<string, mixed>>
	 */
	private static function fields( string $panel ): array {
		return array_column( self::described( $panel )['fields'], null, 'id' );
	}

	/**
	 * Send the tab's settings, as a shop manager, and let the save run.
	 *
	 * @param \WC_Product          $kit      The kit.
	 * @param array<string, mixed> $settings The settings sent.
	 */
	private function send( \WC_Product $kit, array $settings ): void {
		$slots = array();
		foreach ( KitDocuments::slots()['slots'] as $slot ) {
			$slots[] = array(
				'key'   => $slot['key'],
				'label' => $slot['label'],
				'units' => (string) $slot['units'],
			) + ( $slot['required'] ? array( 'required' => '1' ) : array() );
		}
		$_POST[ BuildTab::FIELD ] = wp_slash(
			array(
				'slots'        => $slots,
				'settings'     => $settings,
				BuildTab::END  => '1',
			)
		);
		$this->hooks()->save( $kit );
		$kit->save();
	}

	/**
	 * The kit's settings document as the database holds it.
	 *
	 * @param int $id The kit's ID.
	 * @return array<string, mixed>
	 */
	private static function written( int $id ): array {
		clean_post_cache( $id );
		$document = json_decode( (string) get_post_meta( $id, Options::META_KIT_SETTINGS, true ), true );
		self::assertIsArray( $document );
		return $document;
	}

	public function test_one_box_in_the_layout_card_puts_every_feature_on_the_shops_defaults(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		// A kit as the update to 1.10.0 left it: every switch its own (D-2542), two of them off.
		$kit = KitFactory::kit(
			'Kit set up before 1.10.0',
			array(
				Options::META_KIT_SETTINGS => array(
					'schema_version'     => 1,
					ShopSwitches::FOLLOWS => array(),
					'guide'              => false,
					'tricks'             => false,
				),
			)
		);

		$panel  = $this->panel( $kit );
		$fields = self::fields( $panel );
		self::assertArrayHasKey( 'follow_shop', $fields, 'the Layout card has the box' );
		self::assertSame( array( 'Use the shop\'s defaults', '', 'boolean' ), array( $fields['follow_shop']['label'], $fields['follow_shop']['value'], $fields['follow_shop']['type'] ), 'unticked: the kit sets its own' );
		$cards  = array_column( self::described( $panel )['cards'], 'fields', 'id' );
		$layout = $cards['layout_card'];
		self::assertSame( array_search( 'start_button', $layout, true ) - 1, array_search( 'follow_shop', $layout, true ), 'just before the first feature' );
		foreach ( ShopSwitches::SWITCHES as $key ) {
			self::assertSame( array( 'false' ), $fields[ $key ]['visibleWhen']['follow_shop'] ?? null, $key . ': its list gives way to the box while it is ticked' );
		}
		self::assertMatchesRegularExpression( '#<input\s+type="checkbox"\s+class="checkbox"\s+id="cbuild-kit-settings-follow_shop"\s+name="cbuild_kit\[settings\]\[follow_shop\]"\s+value="1"#', $panel, 'with no script, a box' );
		self::assertDoesNotMatchRegularExpression( '#id="cbuild-kit-settings-follow_shop"[^>]*checked#', $panel, 'unticked' );
		self::assertStringContainsString( 'Ticked, every feature in this card and the 3D view card follows the shop&#039;s defaults, whatever its own list says.', $panel );

		// Ticked, with each list as the kit had it: every feature follows the shop, at the shop's values.
		$this->send(
			$kit,
			array(
				'follow_shop' => '1',
				'guide'       => '0',
				'tricks'      => '0',
				'board_view'  => '2d',
			)
		);
		self::assertSame( array(), array_values( \WC_Admin_Meta_Boxes::$meta_box_errors ) );
		$written = self::written( $kit->get_id() );
		self::assertSame( ShopSwitches::SWITCHES, $written[ ShopSwitches::FOLLOWS ] ?? null, 'all twelve follow the shop' );
		self::assertSame( array( true, true ), array( $written['guide'] ?? null, $written['tricks'] ?? null ), 'written with the shop\'s values, the plugin\'s on' );
		self::assertArrayNotHasKey( 'follow_shop', $written, 'the box is a step, not a setting' );
		$panel  = $this->panel( $kit );
		$fields = self::fields( $panel );
		self::assertSame( '1', $fields['follow_shop']['value'], 'the box reads ticked while every feature follows' );
		self::assertSame( 'shop', $fields['guide']['value'] );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-settings-follow_shop"[^>]*checked#', $panel );

		// Unticked, the lists decide again: one of its own, and the box unticked.
		$this->send( $kit, array( 'guide' => '0' ) );
		$written = self::written( $kit->get_id() );
		self::assertSame( array_values( array_diff( ShopSwitches::SWITCHES, array( 'guide' ) ) ), $written[ ShopSwitches::FOLLOWS ] ?? null );
		self::assertFalse( $written['guide'] ?? null );
		self::assertSame( '', self::fields( $this->panel( $kit ) )['follow_shop']['value'] );

		// Anything but a tick is not one.
		$this->send( $kit, array( 'follow_shop' => 'yes' ) );
		self::assertNotContains( 'guide', self::written( $kit->get_id() )[ ShopSwitches::FOLLOWS ] ?? null );
	}

	public function test_the_settings_screen_says_why_a_kit_is_not_on_the_defaults_and_where_to_put_it_on_them(): void {
		KitFactory::kit( 'Kit of its own', array( Options::META_KIT_SETTINGS => array( 'shop_switches' => array() ) ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$page = ( new SettingsPage( $this->service( ShopSettings::class ), $this->service( SettingsEditor::class ) ) )->withSwitches( $this->service( ShopDefaults::class ) );
		ob_start();
		$page->output();
		$html = (string) ob_get_clean();
		self::assertStringContainsString( 'The default for each kit feature that its Build tab sets to Shop default. A new kit starts on these. A kit set up before these defaults existed keeps its own features, and is listed under the cards.', $html, 'the card says which kits it reaches' );
		self::assertStringContainsString( 'To put every feature of a kit on them, tick Use the shop&#039;s defaults in the Layout card of its Build tab, then update the kit. To put one feature on them, choose Shop default for it.', $html, 'and the list says how to put a kit on them' );
	}
}
