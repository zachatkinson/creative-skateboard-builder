<?php
/**
 * The cart's graphic hooks ask the answer, and hold no rule of their own.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's D-14 (D-3546): `GraphicCartHooks::validate()` and `sent()` read the build's picks, decided
 * whose ticks count (`SameOrigin`, the confirmations taken off a form from another site) and asked the checkout for its
 * verdict, inside the class that registers the hooks. CLAUDE.md: hooks call services and hold no logic. That work is
 * `GraphicCartAnswer`'s, and the hooks say its answer in each route's own way.
 */
final class GraphicCartHooksAskTest extends TestCase {

	/**
	 * What only the answer may hold.
	 *
	 * @return array<string, array{string}>
	 */
	public static function rules(): array {
		return array(
			'whose ticks count'           => array( 'SameOrigin::' ),
			'the form\'s build'           => array( 'PostedBuild::' ),
			'the Store API line\'s build' => array( 'LineRoles::' ),
			'the checkout\'s verdict'     => array( '->refusal(' ),
			'the confirmations read'      => array( 'GraphicLineKeys::PROOF' ),
		);
	}

	#[DataProvider( 'rules' )]
	public function test_the_hooks_ask_the_answer_for_it( string $rule ): void {
		self::assertStringNotContainsString( $rule, SourceCode::code( 'src/Cart/GraphicCartHooks.php' ) );
		// From 1.13.0 the confirmations and the verdict on them are `SentConfirmations`', which the answer asks, as a deck
		// added alone is judged by the same rule (the 1.13.0 release audit's SRV-1, D-3872).
		self::assertStringContainsString( $rule, SourceCode::code( 'src/Cart/GraphicCartAnswer.php' ) . SourceCode::code( 'src/Cart/SentConfirmations.php' ) );
	}
}
