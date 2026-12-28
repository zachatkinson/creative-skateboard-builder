<?php
/**
 * Which of WordPress's calls the hook classes act on.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Hooks\CliCommands;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\HookGuards;
use CreativeBranding\SkateboardBuilder\Support\Options;
use PHPUnit\Framework\TestCase;
use WP_Post;

/**
 * The whole read's SRV-87 and the rotation read's ROT-S-19: the tests SpecTableHooks, GraphicHooks, KitHooks and
 * CliCommands made of WordPress's arguments, where Infection reaches them (D-2324).
 */
final class HookGuardsTest extends TestCase {

	public function test_a_post_is_of_a_type_only_where_it_is_a_post_of_that_type(): void {
		self::assertTrue( HookGuards::of( new WP_Post( 7, GraphicKeys::POST_TYPE ), GraphicKeys::POST_TYPE ) );
		self::assertFalse( HookGuards::of( new WP_Post( 7, 'post' ), GraphicKeys::POST_TYPE ), 'another type' );
		self::assertFalse( HookGuards::of( null, GraphicKeys::POST_TYPE ), 'no post' );
		self::assertFalse( HookGuards::of( (object) array( 'post_type' => GraphicKeys::POST_TYPE ), GraphicKeys::POST_TYPE ), 'not a post' );
	}

	public function test_a_spec_table_saved_is_one_of_its_type_and_no_auto_draft(): void {
		self::assertTrue( HookGuards::table( Options::POST_TYPE_SPEC_TABLE ) );
		self::assertFalse( HookGuards::table( 'post' ) );
		self::assertTrue( HookGuards::tableSaved( Options::POST_TYPE_SPEC_TABLE, 'publish' ) );
		self::assertTrue( HookGuards::tableSaved( Options::POST_TYPE_SPEC_TABLE, 'draft' ) );
		self::assertFalse( HookGuards::tableSaved( Options::POST_TYPE_SPEC_TABLE, 'auto-draft' ), 'the editor opening' );
		self::assertFalse( HookGuards::tableSaved( 'post', 'publish' ) );
	}

	public function test_woocommerce_builds_a_kit_only_for_the_kits_type(): void {
		self::assertTrue( HookGuards::kit( Options::PRODUCT_TYPE_KIT ) );
		self::assertFalse( HookGuards::kit( 'simple' ) );
		self::assertFalse( HookGuards::kit( null ) );
	}

	public function test_a_wp_cli_call_reaches_the_commands_only_by_the_words_that_may(): void {
		foreach ( array( 'cbuild', 'help', 'cli', '' ) as $first ) {
			self::assertTrue( HookGuards::asks( $first, CliCommands::ASKING ), $first );
		}
		self::assertFalse( HookGuards::asks( 'cron', CliCommands::ASKING ) );
		self::assertFalse( HookGuards::asks( 'Cbuild', CliCommands::ASKING ) );
	}
}
