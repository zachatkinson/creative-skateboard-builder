<?php
/**
 * PolicyWords.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRetention;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use CreativeBranding\SkateboardBuilder\Words\PolicyWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 release audit's SRV-8: `PrivacyHooks::policy()` wrote twelve paragraphs of the policy's copy inside the
 * hook. The words are the Words layer's, from the shop's retention given to them, and the hook hands them to WordPress.
 * `PolicyTextTest` holds the text through the hook.
 */
#[CoversClass( PolicyWords::class )]
final class PolicyWordsTest extends TestCase {

	public function test_the_text_says_the_retention_it_is_given(): void {
		$text = html_entity_decode( PolicyWords::text( GraphicRetention::read( array( 'graphic_unordered_days' => 1, 'graphic_ordered_days' => 400 ) ) ), ENT_QUOTES );
		self::assertStringContainsString( '<p>An image no order holds is deleted 1 day after you upload it. Remove graphic', $text );
		self::assertStringContainsString( 'deleted 400 days after the order is completed. Where the order is cancelled, fails or is refunded, or the shop refuses the image, it is deleted 1 day after that.</p>', $text );
		self::assertStringStartsWith( '<p>When you are signed in, you can save a skateboard build', $text );
		self::assertStringEndsWith( 'this site doesn\'t receive, keep or send it.</p>', $text );
		self::assertSame( 13, substr_count( $text, '<p>' ) );
	}

	/**
	 * Who a board is for is kept on the order and is in the export (D-3958), so the suggested policy says so.
	 */
	public function test_the_text_says_who_a_board_is_for_is_kept_on_the_order(): void {
		$text = html_entity_decode( PolicyWords::text( GraphicRetention::read( array( 'graphic_unordered_days' => 1, 'graphic_ordered_days' => 400 ) ) ), ENT_QUOTES );
		self::assertStringContainsString( 'who a board is for (a skater, a first board or a gift), we keep that answer with the board on your order', $text );
		self::assertStringContainsString( 'It is included when you ask us for a copy of your personal data, and goes when the order is deleted.', $text );
	}

	public function test_the_hook_words_nothing_itself(): void {
		$hooks = SourceCode::code( 'src/Privacy/PrivacyHooks.php' );
		self::assertStringContainsString( 'PolicyWords::text(', $hooks );
		self::assertStringNotContainsString( '_n(', $hooks );
		self::assertStringNotContainsString( "'<p>'", $hooks );
	}
}
