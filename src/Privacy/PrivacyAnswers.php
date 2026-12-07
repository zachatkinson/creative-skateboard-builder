<?php
/**
 * What WordPress's privacy tools are answered for a customer.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Service\ErasedBuilds;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The exporter's and the eraser's answers for an account (S9-1, D-1105, D-1769), all on the first page: a customer
 * keeps 100 builds at most. PrivacyHooks finds the account by its email address through WordPress, so this is unit
 * tested apart from it (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, part of `PrivacyHooks::export()` and `::erase()`.
 */
final class PrivacyAnswers {

	/**
	 * The account's saved builds, one export item each.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): SavedBuilds                                                                                                                                        $saved The saved builds, asked for an account alone.
	 * @param int|null                                                                                                                                                      $user  The account's user ID, or null for none.
	 * @param int                                                                                                                                                           $page  The page WordPress asks for, from 1.
	 * @param Closure(SavedBuild): array{group_id: string, group_label: string, group_description: string, item_id: string, data: list<array{name: string, value: string}>} $item  A build as an export item.
	 * @return array{data: list<array{group_id: string, group_label: string, group_description: string, item_id: string, data: list<array{name: string, value: string}>}>, done: bool}
	 */
	public static function exported( Closure $saved, ?int $user, int $page, Closure $item ): array {
		return array(
			'data' => null === $user || $page > 1 ? array() : array_map( $item, $saved()->of( $user ) ),
			'done' => true,
		);
	}

	/**
	 * Delete the account's saved builds and stop Undo bringing back one deleted before; a deleted build's copy still in
	 * the customer's session is reported kept.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): ErasedBuilds $erased The erasure, asked for an account alone.
	 * @param int|null                $user   The account's user ID, or null for none.
	 * @param int                     $page   The page WordPress asks for, from 1.
	 * @return array{items_removed: bool, items_retained: bool, messages: list<string>, done: bool}
	 */
	public static function erased( Closure $erased, ?int $user, int $page ): array {
		$asked   = null !== $user && $page < 2;
		$removed = $asked && $erased()->erase( $user ) > 0;
		// A build the customer deleted stays whole in their session until it is next read or the session ends. It can't
		// be brought back past the erasure, but WordPress asks what is kept, so it is reported (SEC-11, D-1769).
		$kept = $asked && $erased()->copyKept( $user );
		return array(
			'items_removed'  => $removed,
			'items_retained' => $kept,
			'messages'       => $kept ? array( __( 'A saved build this customer deleted recently stays in their shop session until the session ends. It can no longer be restored.', 'creative-skateboard-builder' ) ) : array(),
			'done'           => true,
		);
	}
}
