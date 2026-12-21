<?php
/**
 * The deck step's "Who's this board for?", and the bar's line that says the answer.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BoardFor;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\LinkAdded;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #380 (D-3803): at the top of the deck step's form while no deck is picked and nothing is answered, or when the bar's
 * Change asks again. Each answer is a button of the step's GET form, as a width is, so it works with no script; the
 * width question stays under it, never gated.
 *
 * @since 1.13.0
 */
final class ForQuestion {

	/**
	 * Whether the step asks: the deck step with no answer while the width is asked and no deck counted, or with Change
	 * pressed. A width or a deck pressed passes it by, with no answer in the address; the builder hides it at the press,
	 * while busy, so it never moves the page when the answer comes (D-3803).
	 *
	 * @since 1.13.0
	 *
	 * @param string    $slot    The step's slot.
	 * @param BuildLink $link    The address.
	 * @param bool      $decked  Whether the build counts a deck.
	 */
	public static function asks( string $slot, BuildLink $link, bool $decked ): bool {
		return SlotKey::DECK === $slot && ( BoardFor::Ask->value === LinkAdded::boardFor( $link ) || ( '' === LinkAdded::boardFor( $link ) && '' === $link->shelf->width && ! $decked ) );
	}

	/**
	 * The question, as the step's view holds it.
	 *
	 * @since 1.13.0
	 *
	 * @param bool $asks Whether the step asks.
	 * @return array{shown: bool, legend: string, name: string, options: list<array{value: string, text: string}>}
	 */
	public static function question( bool $asks ): array {
		return array(
			'shown'   => $asks,
			'legend'  => $asks ? __( 'Who\'s this board for?', 'creative-skateboard-builder' ) : '',
			'name'    => LinkKeys::field( BoardFor::KEY ),
			'options' => $asks ? array(
				self::option( BoardFor::Skate, __( 'Me, I already skate', 'creative-skateboard-builder' ) ),
				self::option( BoardFor::First, __( 'Me, it\'s my first board', 'creative-skateboard-builder' ) ),
				self::option( BoardFor::Gift, __( 'Someone else, as a gift', 'creative-skateboard-builder' ) ),
				self::option( BoardFor::Skip, __( 'Skip', 'creative-skateboard-builder' ) ),
			) : array(),
		);
	}

	/**
	 * The answer the step's form carries: the link's own, or nothing while it is asked, so a width or a deck pressed
	 * leaves no answer in the address.
	 *
	 * @since 1.13.0
	 *
	 * @param BuildLink $link The address.
	 * @return list<array{name: string, value: string}> The field, or none.
	 */
	public static function carried( BuildLink $link ): array {
		$value = BoardFor::Ask->value === LinkAdded::boardFor( $link ) ? '' : LinkAdded::boardFor( $link );
		return '' === $value ? array() : array( FormFields::pair( LinkKeys::field( BoardFor::KEY ), $value ) );
	}

	/**
	 * The bar's line: "For: first board" with Change, which opens the deck step and asks again with every pick kept.
	 * Skip, and no answer, say nothing.
	 *
	 * @since 1.13.0
	 *
	 * @param BuildLink                   $link The address.
	 * @param callable(BuildLink): string $url  Makes an address.
	 * @return array{shown: bool, text: string, change: string, label: string, url: string}
	 */
	public static function said( BuildLink $link, callable $url ): array {
		$text = match ( BoardFor::tryFrom( LinkAdded::boardFor( $link ) ) ) {
			BoardFor::Skate => __( 'For: me', 'creative-skateboard-builder' ),
			BoardFor::First => __( 'For: first board', 'creative-skateboard-builder' ),
			BoardFor::Gift  => __( 'For: a gift', 'creative-skateboard-builder' ),
			default         => '',
		};
		return array(
			'shown'  => '' !== $text,
			'text'   => $text,
			'change' => __( 'Change', 'creative-skateboard-builder' ),
			// Change's name in a list of links, where "Change" alone says nothing (the 1.13.0 whole read's F7-13).
			'label'  => __( 'Change who the board is for', 'creative-skateboard-builder' ),
			'url'    => '' === $text ? '' : $url( self::again( $link ) ),
		);
	}

	/**
	 * The link Change goes to: the deck step, every pick, the assembly, the preset, the build replaced and the width
	 * kept, and the question asked again. Made here, as `BuildLink` shipped before it and gains no method (D-1351).
	 *
	 * @param BuildLink $link The address.
	 */
	private static function again( BuildLink $link ): BuildLink {
		return new BuildLink( $link->picks, step: SlotKey::DECK, assembly: $link->assembly, preset: $link->preset, replace: $link->replace, none: $link->none, shelf: new ShelfQuery( $link->shelf->width ), boardFor: BoardFor::Ask->value, alone: LinkAdded::alone( $link ) );
	}

	/**
	 * An answer's button.
	 *
	 * @param BoardFor $answer The answer.
	 * @param string   $text   Its words.
	 * @return array{value: string, text: string}
	 */
	private static function option( BoardFor $answer, string $text ): array {
		return array(
			'value' => $answer->value,
			'text'  => $text,
		);
	}
}
