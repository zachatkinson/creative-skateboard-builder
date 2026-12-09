<?php
/**
 * The suggested privacy policy text says what the plugin keeps, and for how long.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Privacy;

use CreativeBranding\SkateboardBuilder\Privacy\PrivacyHooks;
use CreativeBranding\SkateboardBuilder\Support\Options;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * The 1.7.0 audit's SEC-12 and DOCS-4 (D-1796): the text said saved builds are kept until deleted, and said nothing
 * of the copy a Delete leaves in the session for Undo, nor of the erasure's time kept with the account
 * (docs/PRIVACY.md: Personal data).
 */
final class PolicyTextTest extends TestCase {

	public function test_the_policy_says_the_undo_copy_and_the_erasure_time_and_how_long_each_is_kept(): void {
		unset( $GLOBALS['cbuild_test_policy'] );
		( new PrivacyHooks( static fn(): never => throw new LogicException( 'the policy reads no builds' ), static fn(): never => throw new LogicException( 'the policy erases nothing' ) ) )->policy();
		$text = $GLOBALS['cbuild_test_policy']['Creative Skateboard Builder'] ?? '';
		self::assertStringContainsString( 'Saved builds are kept until you delete them or your account is deleted.', $text );
		self::assertStringContainsString( '<p>When you delete a saved build, a copy of it stays in your session on this site, so you can undo the delete for 15 minutes. After that the copy cannot be brought back, and it goes when your session ends, at most a week after your last visit.</p>', $text );
		self::assertStringContainsString( '<p>When we erase your saved builds at your request, we keep the time of that erasure with your account, so a build deleted before it cannot be brought back.</p>', $text );
	}

	public function test_the_policy_says_what_a_shoppers_graphic_keeps_who_sees_it_and_for_how_long(): void {
		unset( $GLOBALS['cbuild_test_policy'] );
		( new PrivacyHooks( static fn(): never => throw new LogicException( 'the policy reads no builds' ), static fn(): never => throw new LogicException( 'the policy erases nothing' ) ) )->policy();
		$text = $GLOBALS['cbuild_test_policy']['Creative Skateboard Builder'] ?? '';
		self::assertStringContainsString( 'saved again without its metadata', $text );
		// Audit #17 (D-2234): no claim of no public address, which nginx, reading no .htaccess, would make untrue.
		self::assertStringContainsString( 'the shop shows it only to you and its staff. Its file is named by a long random code that is never published.', $text );
		self::assertStringNotContainsString( 'public address', $text );
		self::assertStringContainsString( 'An image no order holds is deleted 7 days after you upload it.', $text );
		self::assertStringContainsString( 'those no order holds are deleted when you ask us to erase it or when your account is deleted.', $text );
	}

	// The release audit's NEW-1 (D-2278): the periods are the shop's retention settings, not the defaults written in.
	public function test_the_policy_says_the_shops_own_retention_periods(): void {
		unset( $GLOBALS['cbuild_test_policy'] );
		$GLOBALS['cbuild_test_options'][ Options::SETTINGS ] = array(
			'graphic_unordered_days' => 1,
			'graphic_ordered_days'   => 400,
		);
		try {
			( new PrivacyHooks( static fn(): never => throw new LogicException( 'the policy reads no builds' ), static fn(): never => throw new LogicException( 'the policy erases nothing' ) ) )->policy();
		} finally {
			unset( $GLOBALS['cbuild_test_options'][ Options::SETTINGS ] );
		}
		$text = $GLOBALS['cbuild_test_policy']['Creative Skateboard Builder'] ?? '';
		self::assertStringContainsString( '<p>An image no order holds is deleted 1 day after you upload it. An image that is part of an order is kept with the order, and deleted 400 days after the order is completed. Your images are included', $text );
		self::assertStringNotContainsString( 'The shop may set other periods.', $text, 'it says the shop\'s own' );
	}

	public function test_the_policy_is_eight_paragraphs_each_with_its_own_words_and_nothing_between_them(): void {
		unset( $GLOBALS['cbuild_test_policy'] );
		( new PrivacyHooks( static fn(): never => throw new LogicException( 'the policy reads no builds' ), static fn(): never => throw new LogicException( 'the policy erases nothing' ) ) )->policy();
		$text = $GLOBALS['cbuild_test_policy']['Creative Skateboard Builder'] ?? '';
		self::assertSame( 8, preg_match_all( '#<p>([^<]+)</p>#', $text, $paragraphs ) );
		self::assertSame( $text, '<p>' . implode( '</p><p>', $paragraphs[1] ) . '</p>', 'no words outside a paragraph and no paragraph empty' );
		self::assertSame(
			array( 'When you are signed', 'Saved builds are kept', 'When you delete a', 'When we erase your', 'A link to a', 'Where the shop lets', 'An image no order', 'When you use See' ),
			array_map( static fn( string $said ): string => implode( ' ', array_slice( explode( ' ', $said ), 0, 4 ) ), $paragraphs[1] ),
			'in the order a reader needs them'
		);
	}
}
