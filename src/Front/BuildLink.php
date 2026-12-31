<?php
/**
 * A build as the query parameters of a page.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Domain\Look\Shelf;
use CreativeBranding\SkateboardBuilder\Domain\Look\ShelfSort;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ArtworkState;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;
use CreativeBranding\SkateboardBuilder\Service\State;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A build as the query parameters of a page: `cbuild[<slot key>]=<part ID>`, with `cbuild[step]`,
 * `cbuild[assembly]` and `cbuild[preset]` (spec: Upgrades and the public API). It is how a build is shared, how the
 * builder's forms carry it without JavaScript, and what the browser's history holds with it.
 *
 * What the builder's own forms need beside those four travels under keys that start with an underscore, which no
 * slot's key can (D-142): `_was`, the picks before a change, slot key to part ID; `_brand` and `_size`, the step's
 * filters; `_shown`, how many options the step lists; `_on`, the step whose form was sent, so that a filter or Show
 * pressed in it stays on it and no other step takes them (D-150); `_replace`, the build in the cart an add takes the
 * place of. From 1.0.0 the step's shelf too (D-264): `_width`, the deck width asked, which every step keeps for the
 * visit (D-242); `_chips`, group to the values chosen; `_q`, the search; and `_sort`. From 1.3.0 `_undo`, the picks
 * before a smart swap, slot key to part ID, which the swap's Undo puts back (D-397); `_guide`, Help me choose's answers
 * (D-402). From 1.9.0 `_saved`, the saved build opened (`LinkKeys`). From 1.13.0 `_cart`, set by the cart's Edit build
 * alone, so that the graphic of the build replaced goes back on the deck as it opens (#384, D-3842, `FromCart`);
 * `_choose`, the deck whose cards the graphic step shows again (`BuilderView\ArtworkState`); `_alone`, deck-alone mode
 * (#374, `AloneMode`); and `_fit`, the width help's answer, for the request that sent it alone (#381, `WidthHelp`). Who
 * the board is for, `_for`, is read no more from 1.14.0 (#420, D-4124).
 *
 * Nothing sent is trusted. A link is read into IDs, keys and flags, and what is not one of those is left out. Which
 * parts a slot may hold, and whether an ID is a part at all, is the state's to say.
 *
 * @since 0.6.0
 */
final readonly class BuildLink {

	/**
	 * The query parameter.
	 *
	 * @since 0.6.0
	 */
	public const string PARAM = 'cbuild';

	/**
	 * The step that is no slot's: the review.
	 *
	 * @since 0.6.0
	 */
	public const string REVIEW = State::REVIEW;

	/**
	 * How many options a step lists to begin with, and how many more each Show more adds: the shelf's page, so a link
	 * keeps `_shown` only past it (D-244; the options audit's M1, D-604).
	 *
	 * @since 0.6.0
	 */
	public const int PAGE = Shelf::SHOWN;

	/**
	 * The most options a step lists, as the shelf lists looks, page by page.
	 *
	 * @since 0.6.0
	 */
	public const int MOST = Shelf::MOST;

	/**
	 * Constructor.
	 *
	 * @since 0.6.0
	 *
	 * @param array<string, int>      $picks    Slot key to part ID, in the order sent.
	 * @param array<string, int>|null $was      The picks before the last change, or null where none was sent.
	 * @param string|null             $step     The step: a slot's key or the review.
	 * @param bool|null               $assembly Assembly on or off, or null where the link does not say.
	 * @param int|null                $preset   Which of the kit's presets the build began as, counted from 0.
	 * @param string                  $brand    The step's brand filter: a term's slug, or empty.
	 * @param string                  $size     The step's size filter, or empty.
	 * @param int                     $shown    How many options the step lists, or 0 for the first page.
	 * @param string                  $replace  The identifier of the build in the cart this one replaces, or empty.
	 * @param list<string>            $none     The slots the shopper chose to leave empty, by key: "No risers".
	 * @param ShelfQuery              $shelf    The step's width, chips, search and sort (from 1.0.0).
	 * @param bool                    $asked    Whether a link asked for the step by name, as Add risers does, not a
	 *                                          step's form, whose Next may name a step the form's own pick undid
	 *                                          (from 1.0.0). Only a request read says so; a link made here does not.
	 * @param string                  $saved    The UUID of the saved build My builds opened, so it is checked against
	 *                                          the shop once, or empty (from 1.0.0, D-254). No link made from this one carries it.
	 * @param GuideAnswers            $guide    The guided start's answers (from 1.3.0, #134). Only the guided start's
	 *                                          own address keeps them; a link made from this one does not.
	 * @param array<string, int>      $undo     The picks before a smart swap, which its Undo puts back, or none (from
	 *                                          1.3.0, D-397). Only a swap's own link carries it: no link made from this one does.
	 * @param string                  $boardFor From 1.13.0 to 1.14.0, who the board is for (#380, D-3803). Read by
	 *                                          nothing and written into no link from 1.14.0 (#420, D-4124); taken still,
	 *                                          as 1.13.0's code passed it by name in the request that replaced the files
	 *                                          (D-208), and 1.15.0's code passes the link's later parameters by name. It
	 *                                          goes in 1.17.0 if 1.16.0's code no longer passes it.
	 * @param int                     $choose   The picked deck that takes a graphic the deck step shows its cards in
	 *                                          place of, or 0: Choose a different deck (from 1.13.0, #375, D-3804). No link made
	 *                                          from this one carries it; the cards' form does.
	 * @param bool                    $cart     Whether the cart's Edit build sent the link, so that the graphic of the
	 *                                          build it replaces goes back on the deck (from 1.13.0, #384, D-3842). Only that link carries it.
	 * @param bool                    $alone    Deck-alone mode, `_alone`, from a deck's page (from 1.13.0, #374,
	 *                                          D-3812). Every link made from this one carries it but the shared link.
	 * @param string                  $fit      What "Help me pick a width" was asked, a `WidthHelp` value, `_fit`, or
	 *                                          empty (from 1.13.0, #381, D-3885). No link made from this one carries it.
	 * @param int                     $board    The variable deck deck-alone mode was opened for with no width chosen,
	 *                                          `_board`, or 0 (from 1.15.0, D-4247). Every link made from this one
	 *                                          carries it but the shared link; read through `AloneBoard::of()`.
	 */
	public function __construct(
		public array $picks = array(),
		public ?array $was = null,
		public ?string $step = null,
		public ?bool $assembly = null,
		public ?int $preset = null,
		public string $brand = '',
		public string $size = '',
		public int $shown = 0,
		public string $replace = '',
		public array $none = array(),
		public ShelfQuery $shelf = new ShelfQuery(),
		public bool $asked = false,
		public string $saved = '',
		public GuideAnswers $guide = new GuideAnswers(),
		public array $undo = array(),
		public string $boardFor = '',
		public int $choose = 0,
		public bool $cart = false,
		public bool $alone = false,
		public string $fit = '',
		public int $board = 0
	) {}

	/**
	 * Read what a request sent under `cbuild`, as `BuildLinkReader` reads it.
	 *
	 * @since 0.6.0
	 *
	 * @param mixed $sent The parameter's value, unslashed.
	 */
	public static function read( mixed $sent ): self {
		return BuildLinkReader::read( $sent );
	}

	/**
	 * Whether the link says nothing: the page with no build in its address.
	 *
	 * @since 0.6.0
	 * @api Nothing of this release calls it, but 1.15.0's container lists it (`tests/Fixtures/previous-release/services.json`),
	 *      as 1.9.0's did, and a request that began on 1.15.0 still runs its classes (D-208, D-1445). It goes in 1.17.0 if
	 *      1.16.0's list no longer names it (C-85, D-2110, D-3686).
	 * @deprecated 1.16.0 Nothing replaces it: nothing of the plugin asks whether a link is empty.
	 */
	public function isClean(): bool {
		return array() === $this->picks && null === $this->was && null === $this->step && null === $this->assembly && null === $this->preset
			&& '' === $this->brand && '' === $this->size && 0 === $this->shown && '' === $this->replace && array() === $this->none
			&& '' === $this->shelf->width && array() === $this->shelf->chips && '' === $this->shelf->query && ShelfSort::Recommended->value === $this->shelf->sort
			&& $this->guide->isEmpty()
			&& array() === $this->undo;
	}

	/**
	 * The link as query parameters under `cbuild`, in one order whatever order it was sent in: the kit's slots in step
	 * order, then the step, assembly and the preset, then the builder's own; a slot or step the kit lacks left out.
	 *
	 * @since 0.6.0
	 *
	 * @param Slots $slots The kit's slots.
	 * @return array<string, string|array<string, string>|array<string, list<string>>>
	 */
	public function query( Slots $slots ): array {
		$keys  = $slots->keys();
		$query = $this->picked( $keys ) + $this->asked( $slots );
		$was   = self::named( $this->was ?? array(), $keys );
		if ( array() !== $was ) {
			$query[ LinkKeys::WAS ] = $was;
		}
		$query += $this->own();
		$undo   = self::named( $this->undo, $keys );
		if ( array() !== $undo ) {
			$query[ LinkKeys::UNDO ] = $undo;
		}
		return $query;
	}

	/**
	 * The picks as parameters, in the kit's step order: a part's ID, or '0' for a slot the shopper left empty.
	 *
	 * @param list<string> $keys The kit's slots' keys, in step order.
	 * @return array<string, string>
	 */
	private function picked( array $keys ): array {
		$picked = array();
		foreach ( $keys as $key ) {
			if ( isset( $this->picks[ $key ] ) ) {
				$picked[ $key ] = (string) $this->picks[ $key ];
			} elseif ( in_array( $key, $this->none, true ) ) {
				$picked[ $key ] = '0';
			}
		}
		return $picked;
	}

	/**
	 * The step, assembly and the preset as parameters, each left out where the link does not say, and a step neither
	 * a slot nor the review. Written as `$query[...]`, as tools/api-surface.php reads the link's parameters.
	 *
	 * @param Slots $slots The kit's slots.
	 * @return array<string, string>
	 */
	private function asked( Slots $slots ): array {
		$query = array();
		if ( null !== $this->step && ( self::REVIEW === $this->step || null !== $slots->get( $this->step ) ) ) {
			$query['step'] = $this->step;
		}
		if ( null !== $this->assembly ) {
			$query['assembly'] = $this->assembly ? '1' : '0';
		}
		if ( null !== $this->preset ) {
			$query['preset'] = (string) $this->preset;
		}
		return $query;
	}

	/**
	 * Picks as parameters for the kit's slots alone, in its step order.
	 *
	 * @param array<string, int> $ids  Slot key to part ID.
	 * @param list<string>       $keys The kit's slots' keys, in step order.
	 * @return array<string, string>
	 */
	private static function named( array $ids, array $keys ): array {
		$named = array();
		foreach ( $keys as $key ) {
			if ( isset( $ids[ $key ] ) ) {
				$named[ $key ] = (string) $ids[ $key ];
			}
		}
		return $named;
	}

	/**
	 * The builder's own parameters past the picks and `_was`, in the link's order: the step's filters, Show more, the
	 * build replaced or saved, the shelf, the guided start's answers, the cart's mark and deck-alone mode. Each is left
	 * out when it says nothing.
	 *
	 * @return array<string, string|array<string, string>|array<string, list<string>>>
	 */
	private function own(): array {
		$own = array(
			LinkKeys::BRAND   => $this->brand,
			LinkKeys::SIZE    => $this->size,
			LinkKeys::SHOWN   => $this->shown > 0 ? (string) $this->shown : '',
			LinkKeys::REPLACE => $this->replace,
			LinkKeys::SAVED   => $this->saved,
			LinkKeys::WIDTH   => $this->shelf->width,
			LinkKeys::QUERY   => $this->shelf->query,
			LinkKeys::SORT    => ShelfSort::Recommended->value === $this->shelf->sort ? '' : $this->shelf->sort,
			LinkKeys::CHIPS   => $this->shelf->chips,
			LinkKeys::GUIDE   => $this->guide->isEmpty() ? array() : $this->guide->query(),
			ArtworkState::KEY => 0 === $this->choose ? '' : (string) $this->choose,
			FromCart::KEY     => $this->cart ? '1' : '',
			AloneMode::KEY    => $this->alone ? '1' : '',
			WidthHelp::KEY    => $this->fit,
			AloneBoard::KEY   => 0 === $this->board ? '' : (string) $this->board,
		);
		return array_filter( $own, static fn ( string|array $value ): bool => '' !== $value && array() !== $value );
	}

	/**
	 * The link with a slot's pick set, or taken out. Either way the slot is no longer one the shopper left empty.
	 *
	 * @since 0.6.0
	 *
	 * @param string   $slot The slot's key.
	 * @param int|null $part The part's ID, or null for none.
	 */
	public function pick( string $slot, ?int $part ): self {
		$picks = $this->picks;
		unset( $picks[ $slot ] );
		if ( null !== $part ) {
			$picks[ $slot ] = $part;
		}
		return $this->with(
			array(
				'picks' => $picks,
				'none'  => array_values( array_diff( $this->none, array( $slot ) ) ),
			)
		);
	}

	/**
	 * The link at another step. A step starts with no filter, its first options and no change to explain.
	 *
	 * @since 0.6.0
	 *
	 * @param string $step The step: a slot's key or the review.
	 */
	public function at( string $step ): self {
		return $this->with(
			array(
				'was'   => null,
				'step'  => $step,
				'brand' => '',
				'size'  => '',
				'shown' => 0,
				'shelf' => new ShelfQuery( $this->shelf->width ),
			)
		);
	}

	/**
	 * The link with the step's filters set. What is listed starts again from the first options.
	 *
	 * @since 0.6.0
	 *
	 * @param string $brand The brand's slug, or empty.
	 * @param string $size  The size, or empty.
	 */
	public function filtered( string $brand, string $size ): self {
		return $this->with(
			array(
				'brand' => $brand,
				'size'  => $size,
				'shown' => 0,
			)
		);
	}

	/**
	 * The link with more of the step's options listed.
	 *
	 * @since 0.6.0
	 *
	 * @param int $shown How many.
	 */
	public function showing( int $shown ): self {
		return $this->with( array( 'shown' => $shown ) );
	}

	/**
	 * The link with assembly on or off.
	 *
	 * @since 0.6.0
	 *
	 * @param bool $assembly Whether the shop assembles the build.
	 */
	public function assembled( bool $assembly ): self {
		return $this->with( array( 'assembly' => $assembly ) );
	}

	/**
	 * The link with the picks it follows, for the change they make to be explained.
	 *
	 * @since 0.6.0
	 *
	 * @param array<string, int> $was The picks before the change.
	 */
	public function after( array $was ): self {
		return $this->with( array( 'was' => $was ) );
	}

	/**
	 * The link with the step's shelf set. What is listed starts again from the first page.
	 *
	 * @since 1.0.0
	 *
	 * @param ShelfQuery $shelf The width, chips, search and sort.
	 */
	public function shelved( ShelfQuery $shelf ): self {
		return $this->with(
			array(
				'shown' => 0,
				'shelf' => $shelf,
			)
		);
	}

	/**
	 * The link with the guided start's answers, which the guided start's own address keeps (#134).
	 *
	 * @since 1.3.0
	 *
	 * @param GuideAnswers $guide The answers.
	 */
	public function guided( GuideAnswers $guide ): self {
		return $this->with( array( 'guide' => $guide ) );
	}

	/**
	 * The link of a smart swap: the same, with the picks its Undo puts back (D-397).
	 *
	 * @since 1.3.0
	 *
	 * @param array<string, int> $undo The picks before the swap.
	 */
	public function undoing( array $undo ): self {
		return $this->with( array( 'undo' => $undo ) );
	}

	/**
	 * A copy of the link with the fields named changed: the one place a link made from this one is built (ALL-D-1,
	 * D-3400). What belongs to the request that sent it, the step asked by name, the saved build, the guided start's
	 * answers and a swap's Undo, is left behind unless named.
	 *
	 * @param array{picks?: array<string, int>, was?: array<string, int>|null, step?: string, assembly?: bool, brand?: string, size?: string, shown?: int, none?: list<string>, shelf?: ShelfQuery, guide?: GuideAnswers, undo?: array<string, int>} $changes The fields changed.
	 */
	private function with( array $changes ): self {
		return new self(
			$changes['picks'] ?? $this->picks,
			array_key_exists( 'was', $changes ) ? $changes['was'] : $this->was,
			$changes['step'] ?? $this->step,
			$changes['assembly'] ?? $this->assembly,
			$this->preset,
			$changes['brand'] ?? $this->brand,
			$changes['size'] ?? $this->size,
			$changes['shown'] ?? $this->shown,
			$this->replace,
			$changes['none'] ?? $this->none,
			$changes['shelf'] ?? $this->shelf,
			guide: $changes['guide'] ?? new GuideAnswers(),
			undo: $changes['undo'] ?? array(),
			alone: $this->alone,
			board: $this->board
		);
	}

	/**
	 * The link's address on a page: the page's own with the link's query, or the page's alone for an empty link.
	 *
	 * @since 0.7.0
	 *
	 * @param string $base  The address of the page the builder is on, with no build in it.
	 * @param Slots  $slots The kit's slots, for the order of the picks.
	 */
	public function address( string $base, Slots $slots ): string {
		$query = $this->query( $slots );
		return array() === $query ? $base : $base . ( str_contains( $base, '?' ) ? '&' : '?' ) . http_build_query( array( self::PARAM => $query ) );
	}

	/**
	 * Shared: part IDs, the step, assembly (spec: Privacy) and the slots left empty; no more. Who the board is for is
	 * the shopper's, kept by the visit's own links and never by a shared one (the M23 audit's F1, D-4010).
	 *
	 * @since 0.6.0
	 */
	public function shared(): self {
		// Nothing of the shelf: its width comes with the deck.
		return new self( $this->picks, null, $this->step, $this->assembly, none: $this->none );
	}
}
