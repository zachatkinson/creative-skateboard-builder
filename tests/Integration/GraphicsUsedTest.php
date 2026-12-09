<?php
/**
 * Whether the shop offers a shopper's own graphic, and what follows from it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\WooGraphicsUsed;
use CreativeBranding\SkateboardBuilder\Admin\SettingsPage;
use CreativeBranding\SkateboardBuilder\Health\GraphicMemoryHealth;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use CreativeBranding\SkateboardBuilder\Health\SiteHealth;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\TakesGraphic;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Words\NoGraphicDeckWords;
use WC_Product_Simple;

/**
 * D-2770: while no deck takes a shopper's graphic and none is stored, Site Health leaves out the graphics' checks and
 * the settings' graphics cards say so; all of it comes back once a deck is ticked or a graphic is stored. Asked only
 * on the settings screen and in Site Health.
 */
final class GraphicsUsedTest extends IntegrationTestCase {

	private const array GRAPHICS = array( 'cbuild_graphic_space', 'cbuild_graphic_editor', 'cbuild_graphic_count', 'cbuild_graphic_memory' );

	/**
	 * A deck, its box ticked or not.
	 *
	 * @param bool   $ticked Whether it takes a graphic.
	 * @param string $status Its status.
	 */
	private static function deck( bool $ticked, string $status = 'publish' ): int {
		$deck = new WC_Product_Simple();
		$deck->set_name( 'Blank deck' );
		$deck->set_status( $status );
		if ( $ticked ) {
			$deck->update_meta_data( GraphicKeys::DECK, TakesGraphic::YES );
		}
		return $deck->save();
	}

	/**
	 * Our graphics' tests Site Health gathers, GD's memory held so its test would be added.
	 *
	 * @return list<string>
	 */
	private function ours(): array {
		$gd    = static fn(): array => array( 'WP_Image_Editor_GD' );
		$given  = static fn(): string => '64M';
		$before = (string) ini_get( 'memory_limit' );
		add_filter( 'wp_image_editors', $gd );
		add_filter( 'image_memory_limit', $given );
		ini_set( 'memory_limit', (string) ( memory_get_usage( true ) + 64 * 1048576 ) ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- The request's memory, held for the test, as SiteHealthTest holds it.
		try {
			$tests = (array) apply_filters( 'site_status_tests', array( 'direct' => array() ) );
		} finally {
			ini_set( 'memory_limit', $before ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- Restored.
			remove_filter( 'wp_image_editors', $gd );
			remove_filter( 'image_memory_limit', $given );
		}
		return array_values( array_intersect( self::GRAPHICS, array_keys( (array) $tests['direct'] ) ) );
	}

	/**
	 * The description the no-script page gives a card.
	 *
	 * @param string       $card The card's id.
	 * @param SettingsPage $page The page, which reads the answer once a request.
	 */
	private function said( string $card, SettingsPage $page ): string {
		foreach ( $page->get_settings_for_section( '' ) as $field ) {
			if ( 'cbuild_' . $card . '_settings' === ( $field['id'] ?? null ) && 'title' === ( $field['type'] ?? null ) ) {
				return (string) $field['desc'];
			}
		}
		return '';
	}

	public function test_it_is_used_once_a_deck_is_ticked_or_a_graphic_is_stored(): void {
		$used = $this->service( WooGraphicsUsed::class );
		self::deck( false );
		self::deck( true, 'trash' );
		self::assertFalse( $used->inUse(), 'an unticked deck, and a ticked one in the trash' );
		$draft = self::deck( true, 'draft' );
		self::assertTrue( $used->inUse(), 'a ticked deck, a draft too' );
		wp_delete_post( $draft, true );
		self::assertFalse( $used->inUse() );
		self::factory()->post->create( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'private' ) );
		self::assertTrue( $used->inUse(), 'a graphic stored, with no deck ticked' );
	}

	public function test_site_health_and_the_settings_leave_out_the_graphics_until_the_shop_offers_one(): void {
		$this->service( SiteHealth::class )->register();
		$this->service( GraphicMemoryHealth::class )->register();
		self::assertSame( array(), $this->ours(), 'no deck takes one' );
		$page = $this->service( SettingsPage::class );
		self::assertSame( NoGraphicDeckWords::line(), $this->said( 'graphics', $page ), 'the page the container builds' );
		self::assertSame( NoGraphicDeckWords::line(), $this->said( 'printing', $page ) );
		self::deck( true );
		self::assertSame( self::GRAPHICS, $this->ours(), 'back once a deck is ticked' );
		$page = ( new SettingsPage( $this->service( ShopSettings::class ), $this->service( SettingsEditor::class ) ) )->withUsed( $this->service( WooGraphicsUsed::class ) );
		self::assertStringStartsWith( 'How big a graphic a shopper may upload', $this->said( 'graphics', $page ), 'the next request' );
		self::assertStringStartsWith( 'What a shopper\'s proof shows', $this->said( 'printing', $page ) );
	}
}
