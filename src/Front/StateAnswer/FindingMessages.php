<?php
/**
 * Findings, as the answer carries them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Words\FindingWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carries findings as the answer lists them: the rule, the code, how bad, and the sentences (S3-8).
 *
 * @since 1.7.0
 */
final class FindingMessages {
	/**
	 * Findings as the answer carries them: the rule, the code, how bad, the sentence and its short form.
	 *
	 * @since 1.7.0
	 *
	 * @param list<Finding> $findings The findings.
	 * @return list<array{rule: string, code: string, severity: string, text: string, short: string}>
	 */
	public static function of( array $findings ): array {
		$messages = array();
		foreach ( $findings as $finding ) {
			$messages[] = array(
				'rule'     => $finding->rule->value,
				'code'     => $finding->code->value,
				'severity' => $finding->severity->value,
				'text'     => FindingWords::finding( $finding ),
				'short'    => FindingWords::short( $finding ),
			);
		}
		return $messages;
	}
}
