<?php
/**
 * What the Catalogue check finds in what the sources say of parts.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Catalogue check's source findings: each value two sources disagree on, with the one kept and the other, and each
 * value no source could read, with why. A class of its own, as `AnyValueFindings` was moved (D-2377), so
 * `CatalogueCheck` gathers the findings and works none of these out itself (the whole service read's W1-13, D-3928).
 *
 * @since 1.13.0
 */
final class SourceFindings {

	/**
	 * The findings of these parts, from their specs resolved together.
	 *
	 * @since 1.13.0
	 *
	 * @param SpecIndexer $indexer The specs, resolved from their sources.
	 * @param int         ...$ids  Part IDs.
	 * @return list<CheckFinding>
	 */
	public static function of( SpecIndexer $indexer, int ...$ids ): array {
		$found = array();
		foreach ( $indexer->resolve( ...$ids ) as $id => $sourced ) {
			foreach ( $sourced->resolution->disagreements as $disagreement ) {
				foreach ( $disagreement->others as $other ) {
					$found[] = new CheckFinding(
						CatalogueCheck::DISAGREE,
						$id,
						0,
						'',
						$disagreement->kept->key->value,
						array(
							'kept'       => $disagreement->kept->text,
							'kept_from'  => $disagreement->kept->origin->value,
							'kept_ref'   => $disagreement->kept->ref,
							'other'      => $other->text,
							'other_from' => $other->origin->value,
							'other_ref'  => $other->ref,
						)
					);
				}
			}
			foreach ( $sourced->unread as $unread ) {
				$found[] = new CheckFinding(
					CatalogueCheck::UNREAD,
					$id,
					0,
					'',
					$unread->key,
					array(
						'text'   => $unread->text,
						'from'   => $unread->origin->value,
						'ref'    => $unread->ref,
						'reason' => $unread->reason,
					)
				);
			}
		}
		return $found;
	}
}
