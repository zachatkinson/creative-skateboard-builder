<?php
/**
 * The Settings tab's cards.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Service\SettingsFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The tab's seven cards (the graphics' since 1.9.0, D-2396, the kits' features and printing since 1.10.0), each
 * described once: its title, what the page says under it, and the terms it holds in their order. The page's sections
 * and the admin kit's cards are both drawn from it (the 1.6.0 cohesion review's §1.3, D-1181).
 *
 * @since 1.7.0
 */
final class Cards {

	/**
	 * Where specs come from: the attribute mapping and which source wins.
	 *
	 * @since 1.7.0
	 */
	public const string SPECS = 'specs';

	/**
	 * Builds: what every build is sold on.
	 *
	 * @since 1.7.0
	 */
	public const string PRICING = 'pricing';

	/**
	 * New kits: what a new kit's assembly starts from.
	 *
	 * @since 1.7.0
	 */
	public const string KITS = 'kits';

	/**
	 * Advanced: visitor requests.
	 *
	 * @since 1.7.0
	 */
	public const string REQUESTS = 'requests';


	/**
	 * Each card, by its key, in the order the tab draws them.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, array{title: string, desc: string, terms: list<string>}>
	 */
	public static function all(): array {
		return array(
			self::SPECS             => array(
				'title' => __( 'Where specs come from', 'creative-skateboard-builder' ),
				'desc'  => __( 'Where the builder reads each part\'s specs. Saving a change here reads every part again, in the background.', 'creative-skateboard-builder' ),
				'terms' => array(),
			),
			self::PRICING           => array(
				'title' => __( 'Builds', 'creative-skateboard-builder' ),
				'desc'  => __( 'What every build is sold on, and the order each step lists its parts in.', 'creative-skateboard-builder' ),
				'terms' => array( SettingsFields::DISCOUNT, SettingsFields::COUPONS, SettingsFields::RECOMMENDED ),
			),
			self::KITS              => array(
				'title' => __( 'New kits', 'creative-skateboard-builder' ),
				'desc'  => __( 'What the assembly settings of a new kit start from. A kit that is already set up keeps its own.', 'creative-skateboard-builder' ),
				'terms' => array( 'default_on', 'fee', 'lead_time', 'returns_notice' ),
			),
			SwitchTermFields::CARD  => array(
				'title' => __( 'Kit features', 'creative-skateboard-builder' ),
				'desc'  => __( 'The default for each kit feature that its Build tab sets to Shop default. A new kit starts on these. A kit set up before these defaults existed keeps its own features, and is listed under the cards.', 'creative-skateboard-builder' ),
				'terms' => SwitchTermFields::names(),
			),
			GraphicTermFields::CARD => array(
				'title' => __( 'Shoppers\' own graphics', 'creative-skateboard-builder' ),
				'desc'  => __( 'How big a graphic a shopper may upload, how many one shopper keeps, and how long each is kept. Only a kit whose Your own graphic switch is on offers an upload, on a deck that takes one. A build that holds a shopper\'s graphic goes to the cart once the shopper confirms its proof, and is printed once staff approve it.', 'creative-skateboard-builder' ),
				'terms' => array_keys( GraphicSettings::RANGES ),
			),
			PrintTermFields::CARD   => array(
				'title' => __( 'Proofs, approval and printing', 'creative-skateboard-builder' ),
				'desc'  => __( 'What a shopper\'s proof shows, why staff may refuse a graphic, the file made for the print supplier once one is approved, and how much longer a one-off deck takes. Set them from the print supplier\'s own file spec.', 'creative-skateboard-builder' ),
				'terms' => PrintSettings::keys(),
			),
			self::REQUESTS          => array(
				'title' => __( 'Advanced: visitor requests', 'creative-skateboard-builder' ),
				'desc'  => __( 'The builder asks the shop for prices and stock as a visitor picks parts. The limit keeps one address from asking too often. The address is never stored: a scrambled form of it is kept for the minute it is counted in.', 'creative-skateboard-builder' ),
				'terms' => array( SettingsFields::RATE, SettingsFields::HEADER ),
			),
		);
	}

	/**
	 * The terms a card holds, in its order; none for a card that is not one.
	 *
	 * @since 1.7.0
	 *
	 * @param string $card The card's key.
	 * @return list<string>
	 */
	public static function terms( string $card ): array {
		return self::all()[ $card ]['terms'] ?? array();
	}
}
