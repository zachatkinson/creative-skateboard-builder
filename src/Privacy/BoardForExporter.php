<?php
/**
 * Who each board ordered was for, as Tools > Export Personal Data asks it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use Closure;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The exporter of who each board ordered was for (D-3958). `Cart\BoardForHooks` hooks it in with the answer's other
 * hooks, so it adds nothing to the boot (D-3891). A class of its own, as `PrivacyHooks` and `GraphicPrivacyHooks`
 * shipped before 1.13.0 and take no new member (D-1351). No eraser: the answer is the order's record, kept and erased
 * with the order, as WooCommerce keeps the order's other lines.
 *
 * @since 1.13.0
 */
final class BoardForExporter {

	/**
	 * The exporter's ID.
	 *
	 * @since 1.13.0
	 */
	public const string ID = 'creative-skateboard-builder-board-for';

	/**
	 * Constructor.
	 *
	 * @since 1.13.0
	 *
	 * @param Closure(): BoardForExport $export The export, built when the privacy tools ask.
	 */
	public function __construct( private Closure $export ) {}

	/**
	 * WordPress's exporters, with who each board ordered was for.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $exporters The exporters by ID.
	 * @return mixed
	 */
	public function exporters( mixed $exporters ): mixed {
		if ( is_array( $exporters ) ) {
			$exporters[ self::ID ] = array(
				'exporter_friendly_name' => __( 'Who ordered boards are for', 'creative-skateboard-builder' ),
				'callback'               => array( $this, 'export' ),
			);
		}
		return $exporters;
	}

	/**
	 * A page of the export for this address.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $email The address.
	 * @param mixed $page  The page WordPress asks for, from 1.
	 * @return array{data: list<array{group_id: string, group_label: string, group_description: string, item_id: string, data: list<array{name: string, value: string}>}>, done: bool}
	 */
	public function export( mixed $email, mixed $page = 1 ): array {
		return ( $this->export )()->page( Cast::str( $email ), Cast::int( $page, 1 ) );
	}
}
