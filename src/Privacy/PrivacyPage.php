<?php
/**
 * The page rule and the eraser's answer the privacy tools share.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An account's own items are all on the first page WordPress asks for, and an eraser answers in WordPress's four keys:
 * one home for each, which the saved builds' and the graphics' answers ask (the whole service read's W1-11, D-3926).
 *
 * @since 1.13.0
 */
final class PrivacyPage {

	/**
	 * The account to answer for on this page: on the first, the account; on a later one, or with no account, none.
	 *
	 * @since 1.13.0
	 *
	 * @param int|null $user The account's user ID, or null for none.
	 * @param int      $page The page WordPress asks for, from 1.
	 */
	public static function first( ?int $user, int $page ): ?int {
		return $page < 2 ? $user : null;
	}

	/**
	 * An eraser's answer, done in one page.
	 *
	 * @since 1.13.0
	 *
	 * @param bool         $removed  Whether anything was removed.
	 * @param bool         $retained Whether anything was kept.
	 * @param list<string> $messages Why, for what was kept.
	 * @return array{items_removed: bool, items_retained: bool, messages: list<string>, done: bool}
	 */
	public static function erased( bool $removed, bool $retained, array $messages = array() ): array {
		return array(
			'items_removed'  => $removed,
			'items_retained' => $retained,
			'messages'       => $messages,
			'done'           => true,
		);
	}
}
