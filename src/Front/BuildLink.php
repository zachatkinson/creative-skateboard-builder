<?php
/**
 * The build link.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Fields;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\PostId;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Domain\Look\ChipLimits;
use CreativeBranding\SkateboardBuilder\Domain\Look\Shelf;
use CreativeBranding\SkateboardBuilder\Domain\Look\ShelfSort;
use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use CreativeBranding\SkateboardBuilder\Port\UuidPattern;
use CreativeBranding\SkateboardBuilder\Rest\BuildArguments;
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
 * before a smart swap, slot key to part ID, which the swap's Undo puts back (D-397).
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
	 *                                          the shop once, or empty (from 1.0.0, D-254). No link made from this one
	 *                                          carries it.
	 * @param GuideAnswers            $guide    The guided start's answers (from 1.3.0, #134). Only the guided start's
	 *                                          own address keeps them; a link made from this one does not.
	 * @param array<string, int>      $undo     The picks before a smart swap, which its Undo puts back, or none (from
	 *                                          1.3.0, D-397). Only a swap's own link carries it: no link made from
	 *                                          this one does.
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
		public array $undo = array()
	) {}

	/**
	 * Read what a request sent under `cbuild`.
	 *
	 * @since 0.6.0
	 *
	 * @param mixed $sent The parameter's value, unslashed.
	 */
	public static function read( mixed $sent ): self {
		$sent = is_array( $sent ) ? $sent : array();
		$on   = self::key( $sent[ LinkKeys::ON ] ?? null );
		$step = self::key( $sent[ StepField::KEY ] ?? $on );
		// A step's filters and Show more are that step's: Next, sent from the same form, leaves them behind.
		$own = null === $on || $on === $step;
		$was = self::ids( $sent[ LinkKeys::WAS ] ?? null );
		return new self(
			self::ids( $sent ),
			array() === $was ? null : $was,
			$step,
			self::onOff( $sent['assembly'] ?? null ),
			self::presetOf( $sent['preset'] ?? null ),
			$own ? self::matching( $sent[ LinkKeys::BRAND ] ?? null, '/\A[a-z0-9_%-]{1,200}\z/' ) : '',
			// A size's name, as the step names its sizes and the guide a width (COH-B3-3, D-2344).
			$own ? self::matching( $sent[ LinkKeys::SIZE ] ?? null, '/' . SizeName::PATTERN . '/' ) : '',
			$own ? self::shownOf( $sent[ LinkKeys::SHOWN ] ?? null ) : 0,
			self::matching( $sent[ LinkKeys::REPLACE ] ?? null, UuidPattern::PATTERN ),
			self::left( $sent ),
			self::shelfOf( $sent, $own ),
			null !== $step && null === $on,
			self::matching( $sent[ LinkKeys::SAVED ] ?? null, UuidPattern::PATTERN ),
			GuideAnswers::read( $sent[ LinkKeys::GUIDE ] ?? null ),
			self::ids( $sent[ LinkKeys::UNDO ] ?? null )
		);
	}

	/**
	 * A sent value that is a key, as a step's or a slot's is, or null.
	 *
	 * @param mixed $value The value sent.
	 */
	private static function key( mixed $value ): ?string {
		return is_string( $value ) && Fields::isKey( $value ) ? $value : null;
	}

	/**
	 * A sent on or off: '1' or '0', or null where the link does not say.
	 *
	 * @param mixed $value The value sent.
	 */
	private static function onOff( mixed $value ): ?bool {
		return '1' === $value || '0' === $value ? '1' === $value : null;
	}

	/**
	 * A sent preset's number, or null where it names none the kit can have.
	 *
	 * @param mixed $value The value sent.
	 */
	private static function presetOf( mixed $value ): ?int {
		$preset = self::number( $value );
		return null !== $preset && $preset < Kit::MAX_PRESETS ? $preset : null;
	}

	/**
	 * How many options a sent Show more lists, at most the most a step lists, or 0 for the first page.
	 *
	 * @param mixed $value The value sent.
	 */
	private static function shownOf( mixed $value ): int {
		$shown = self::number( $value );
		return null === $shown || $shown <= self::PAGE ? 0 : min( self::MOST, $shown );
	}

	/**
	 * The step's width, chips, search and sort as sent. The width holds across steps; the rest are the step's own, and
	 * left at their defaults when another step's form sent them.
	 *
	 * @param array<mixed> $sent The parameters sent.
	 * @param bool         $own  Whether the step's own filters were sent with it.
	 */
	private static function shelfOf( array $sent, bool $own ): ShelfQuery {
		$width = self::matching( $sent[ LinkKeys::WIDTH ] ?? null, '/' . SizeName::PATTERN . '/' );
		if ( ! $own ) {
			return new ShelfQuery( $width );
		}
		$sort = $sent[ LinkKeys::SORT ] ?? null;
		return new ShelfQuery(
			$width,
			self::chips( $sent[ LinkKeys::CHIPS ] ?? null ),
			self::text( $sent[ LinkKeys::QUERY ] ?? null ),
			( is_string( $sort ) ? ShelfSort::tryFrom( $sort ) : null )->value ?? ShelfSort::Recommended->value
		);
	}

	/**
	 * Whether the link says nothing: the page with no build in its address.
	 *
	 * @since 0.6.0
	 * @api Nothing of this release calls it, but 1.9.0's container lists it (`tests/Fixtures/previous-release/services.json`),
	 *      and a request that began on 1.9.0 still runs its classes (D-208, D-1445). It goes in 1.13.0 if 1.11.0's list
	 *      no longer names it (C-85, D-2110, D-3686).
	 */
	public function isClean(): bool {
		return array() === $this->picks && null === $this->was && null === $this->step && null === $this->assembly && null === $this->preset
			&& '' === $this->brand && '' === $this->size && 0 === $this->shown && '' === $this->replace && array() === $this->none
			&& '' === $this->shelf->width && array() === $this->shelf->chips && '' === $this->shelf->query && ShelfSort::Recommended->value === $this->shelf->sort
			&& $this->guide->isEmpty()
			&& array() === $this->undo;
	}

	/**
	 * The link as query parameters under `cbuild`, in one order whatever order it was sent in: the kit's slots in
	 * step order, then the step, assembly and the preset, then the builder's own. A slot the kit does not have is
	 * left out, as is a step that is neither one of its slots nor the review.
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
	 * The step, assembly and the preset as parameters, each left out where the link does not say. A step that is
	 * neither one of the kit's slots nor the review is left out. Written as `$query[...]`, as tools/api-surface.php
	 * reads the link's parameters.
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
	 * build replaced or saved, the shelf and the guided start's answers. Each is left out when it says nothing.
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
			undo: $changes['undo'] ?? array()
		);
	}

	/**
	 * The link's address on a page: the page's own address with the link's query, or the page's alone for a link
	 * that says nothing.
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
	 * The link as it is shared: part IDs, the step and assembly on or off (spec: Privacy), and nothing of the visit
	 * it was made in.
	 *
	 * @since 0.6.0
	 */
	public function shared(): self {
		// Nothing of the shelf: its width comes with the deck.
		return new self( $this->picks, null, $this->step, $this->assembly, none: $this->none );
	}

	/**
	 * The IDs among what was sent, by key: each a slot's key and a whole number above nothing, written as PHP
	 * writes one, so that `012` and `12` are not two addresses of one build. No more than a kit can have slots.
	 *
	 * @param mixed $sent What was sent.
	 * @return array<string, int>
	 */
	private static function ids( mixed $sent ): array {
		$ids = array();
		foreach ( is_array( $sent ) ? $sent : array() as $key => $value ) {
			$id = PostId::of( $value );
			if ( $id > 0 && is_string( $key ) && Fields::isKey( $key ) && ! isset( Slots::KEPT[ $key ] ) && count( $ids ) < Slots::MAX ) {
				$ids[ $key ] = $id;
			}
		}
		return $ids;
	}

	/**
	 * The slots sent as `0`: left empty by choice. No more than a kit can have slots.
	 *
	 * @param array<mixed> $sent What was sent.
	 * @return list<string>
	 */
	private static function left( array $sent ): array {
		$left = array();
		foreach ( $sent as $key => $value ) {
			if ( 0 === self::number( $value ) && is_string( $key ) && Fields::isKey( $key ) && ! isset( Slots::KEPT[ $key ] ) && count( $left ) < Slots::MAX ) {
				$left[] = $key;
			}
		}
		return $left;
	}

	/**
	 * A whole number as sent, or null: digits alone with no leading zero, and small enough to be a post's ID.
	 *
	 * @param mixed $value What was sent.
	 */
	private static function number( mixed $value ): ?int {
		$text = is_int( $value ) ? (string) $value : $value;
		if ( '0' === $text ) {
			return 0;
		}
		// `PostId`'s rule, its one home (the 1.11.0 audit's ALL-C-2).
		$id = PostId::of( $text );
		return $id > 0 ? $id : null;
	}

	/**
	 * The chips as sent: four groups at most, each `brand`, a spec's key or an attribute's taxonomy, with twenty
	 * values at most, each a slug or a size as the chips name it. A group with none is left out.
	 *
	 * @param mixed $sent What was sent.
	 * @return array<string, list<string>>
	 */
	private static function chips( mixed $sent ): array {
		$chips = array();
		foreach ( is_array( $sent ) ? $sent : array() as $group => $values ) {
			if ( count( $chips ) === ChipLimits::GROUPS || ! is_string( $group ) || ! Fields::isKey( $group ) || ! is_array( $values ) ) {
				continue;
			}
			$kept = array();
			foreach ( $values as $value ) {
				$value = self::matching( $value, '/' . BuildArguments::CHIP . '/' );
				if ( '' !== $value && count( $kept ) < ChipLimits::VALUES ) {
					$kept[] = $value;
				}
			}
			if ( array() !== $kept ) {
				$chips[ $group ] = $kept;
			}
		}
		return $chips;
	}

	/**
	 * A search as sent, as plain text: UTF-8 alone, each control character a space, trimmed, and 100 characters at
	 * most. It is not stored and never logged (SPEC-CONFIGURATOR, Search).
	 *
	 * @param mixed $sent What was sent.
	 */
	private static function text( mixed $sent ): string {
		if ( ! is_string( $sent ) ) {
			return '';
		}
		// A pattern with the u flag matches nothing in text that is not UTF-8: preg_replace() gives null, so none is read.
		$plain = trim( (string) preg_replace( '/\p{Cc}/u', ' ', $sent ) );
		return (string) preg_replace( '/\A(.{0,' . ShelfQuery::QUERY . '}).*\z/us', '$1', $plain );
	}

	/**
	 * A string as sent where it matches, or an empty one.
	 *
	 * @param mixed  $value   What was sent.
	 * @param string $pattern The pattern.
	 */
	private static function matching( mixed $value, string $pattern ): string {
		return is_string( $value ) && 1 === preg_match( $pattern, $value ) ? $value : '';
	}
}
