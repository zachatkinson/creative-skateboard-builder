<?php
/**
 * The settings tab's card of the kits that differ from the shop's defaults.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Cards as KitCards;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Kits that set their own features", under the tab's form, with a script and without: each kit that differs from the
 * shop's defaults, linked to its Build tab at the first difference, and how it differs, in words. From 1.14.0 a
 * `<details>` shut like the other cards, its summary how many kits differ (#391, D-4065, D-4075). The card moved out
 * of `SettingsPage`, which answers WooCommerce's settings API and holds nothing else (the 1.14.0 audit's ADM-102,
 * D-4156).
 *
 * @since 1.14.0
 */
final class KitsDiffer {

	/**
	 * Each kit that differs, and only how, from 1.14.0 (D-4075).
	 *
	 * @since 1.14.0
	 *
	 * @param array<int, array{name: string, edit: string, differs: array<string, bool|string>}> $kits The kits, as `ShopStanding::differing()` gives them.
	 * @return list<array{name: string, edit: string, differs: string}>
	 */
	public static function standing( array $kits ): array {
		$described = SwitchTermFields::described();
		$rows      = array();
		foreach ( $kits as $kit ) {
			$said = array();
			foreach ( $kit['differs'] as $key => $value ) {
				$field  = $described[ ShopSwitches::FIELD . $key ];
				$said[] = sprintf(
					/* translators: 1: a kit feature, such as Ratings on cards. 2: the kit's value for it, such as Off. */
					_x( '%1$s: %2$s', 'a kit feature and its value', 'creative-skateboard-builder' ),
					$field['label'],
					( $field['options'] ?? array() )[ is_bool( $value ) ? ( $value ? '1' : '0' ) : $value ] ?? ''
				);
			}
			$rows[] = self::row( $kit['name'], $kit['edit'], (string) array_key_first( $kit['differs'] ), $said );
		}
		return $rows;
	}

	/**
	 * Each kit that sets a feature of its own, as 1.13.0 listed them where the page has no standing (D-2492).
	 *
	 * @since 1.14.0
	 *
	 * @param array<int, array{name: string, edit: string, own: list<string>}> $kits The kits, as `ShopDefaults::overriding()` gives them.
	 * @return list<array{name: string, edit: string, differs: string}>
	 */
	public static function overriding( array $kits ): array {
		$names = Terms::described();
		$rows  = array();
		foreach ( $kits as $kit ) {
			$rows[] = self::row( $kit['name'], $kit['edit'], $kit['own'][0] ?? '', array_map( static fn( string $key ): string => $names[ ShopSwitches::FIELD . $key ]['label'], $kit['own'] ) );
		}
		return $rows;
	}

	/**
	 * The card's summary: how many kits differ.
	 *
	 * @since 1.14.0
	 *
	 * @param int $count How many.
	 */
	public static function summary( int $count ): string {
		return sprintf(
			/* translators: %s: how many kits differ from the shop's defaults, such as 2. */
			_n( '%s kit differs from the shop\'s defaults', '%s kits differ from the shop\'s defaults', $count, 'creative-skateboard-builder' ),
			PlainNumber::of( $count )
		);
	}

	/**
	 * Draw the card. No kit differs, no card.
	 *
	 * @since 1.14.0
	 *
	 * @param list<array{name: string, edit: string, differs: string}> $rows Each kit: its name, its Build tab's address and how it differs, in words.
	 */
	public static function draw( array $rows ): void {
		if ( array() === $rows ) {
			return;
		}
		$summary = self::summary( count( $rows ) );
		require CBUILD_PATH . 'templates/admin/settings-kits-differ.php';
	}

	/**
	 * A kit's row: its Build tab's address at its first difference.
	 *
	 * @param string       $name  The kit's name.
	 * @param string       $edit  Its edit screen's address.
	 * @param string       $first The first feature it differs in.
	 * @param list<string> $said  How it differs, each in words.
	 * @return array{name: string, edit: string, differs: string}
	 */
	private static function row( string $name, string $edit, string $first, array $said ): array {
		return array(
			'name'    => $name,
			'edit'    => $edit . '#' . KitCards::at( 'settings.' . $first ),
			'differs' => ListWords::joined( $said ),
		);
	}
}
