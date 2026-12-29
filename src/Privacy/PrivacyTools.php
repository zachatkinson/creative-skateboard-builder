<?php
/**
 * The plugin's tools on WordPress's personal data exporters' and erasers' lists.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each exporter and eraser was added to WordPress's list by a body of its own, the same but for its ID, its name and
 * its callback (the 1.14.0 audit's ADM-508), and the saved builds' tools named themselves twice and their export once
 * more, as the board-for exporter named itself and its export's group (ADM-507).
 *
 * @since 1.14.0
 */
final class PrivacyTools {

	/**
	 * The saved builds' tools' name, and their export's group's.
	 *
	 * @since 1.14.0
	 */
	public static function savedBuilds(): string {
		return __( 'Saved builds', 'creative-skateboard-builder' );
	}

	/**
	 * The board-for exporter's name, and its export's group's.
	 *
	 * @since 1.14.0
	 */
	public static function boardFor(): string {
		return __( 'Who ordered boards are for', 'creative-skateboard-builder' );
	}

	/**
	 * WordPress's list of exporters or erasers, with one more where it is a list: as WordPress's filters pass it, which
	 * another plugin may have made something else, left as it is then.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed    $tools    The exporters or erasers, by ID.
	 * @param string   $kind     `exporter` or `eraser`, which names the tool's name's key.
	 * @param string   $id       The tool's ID.
	 * @param string   $name     Its name, translated.
	 * @param callable $callback What WordPress calls.
	 * @return mixed
	 */
	public static function added( mixed $tools, string $kind, string $id, string $name, callable $callback ): mixed {
		if ( is_array( $tools ) ) {
			$tools[ $id ] = array(
				$kind . '_friendly_name' => $name,
				'callback'               => $callback,
			);
		}
		return $tools;
	}
}
