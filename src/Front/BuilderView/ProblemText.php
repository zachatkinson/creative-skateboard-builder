<?php
/**
 * A problem's words, as the state's answer carries them (C-13, D-1287).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Front\Words\RefusalWords;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A problem's words, as the state's answer carries them: a part's reasons, each its message, and a problem named by
 * its code where the builder knows it, else by its message.
 *
 * @since 1.7.0
 */
final class ProblemText {

	/**
	 * A part's reasons, each message's text.
	 *
	 * @param mixed $messages The part's messages, as the answer has them.
	 * @return list<array{text: string}>
	 */
	public static function reasons( mixed $messages ): array {
		$reasons = array();
		foreach ( Cast::items( $messages ) as $message ) {
			$reasons[] = array( 'text' => Cast::str( Cast::map( $message )['text'] ?? null ) );
		}
		return $reasons;
	}

	/**
	 * A problem in words: named by its code with the slot and the part, or its own message where the code is none the
	 * builder knows.
	 *
	 * @param array<string, mixed> $problem The problem, as the answer has it.
	 * @param string               $label   The slot's label.
	 * @param string               $name    The part's name, or empty.
	 */
	public static function of( array $problem, string $label, string $name ): string {
		$code = Problem::tryFrom( Cast::str( $problem['code'] ?? null ) );
		return null === $code ? Cast::str( $problem['message'] ?? null ) : RefusalWords::named( $code, $label, $name );
	}
}
