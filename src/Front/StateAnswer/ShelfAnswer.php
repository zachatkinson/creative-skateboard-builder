<?php
/**
 * The step's shelf, as the answer carries it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Fit\SizePicker;
use CreativeBranding\SkateboardBuilder\Domain\Fit\SlotSize;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Look\ChipGroup;
use CreativeBranding\SkateboardBuilder\Domain\Look\Shelf;
use CreativeBranding\SkateboardBuilder\Domain\Look\ShelfLook;
use CreativeBranding\SkateboardBuilder\Domain\Look\Variant;
use CreativeBranding\SkateboardBuilder\Domain\Look\Width;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Front\BrandLabel;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;
use CreativeBranding\SkateboardBuilder\Service\ShelfView;
use CreativeBranding\SkateboardBuilder\Service\StateStep;
use CreativeBranding\SkateboardBuilder\Words\BrandWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carries the step's shelf as the answer lists it: its looks, each with its sizes, its chips, its widths and what the
 * address asked of it (S3-8).
 *
 * @since 1.7.0
 */
final class ShelfAnswer {
	/**
	 * What a link asks of the step's shelf: its width, chips, search and sort, and as many looks as it lists, a
	 * page at least.
	 *
	 * @since 1.7.0
	 *
	 * @param BuildLink $link The link.
	 */
	public static function page( BuildLink $link ): ShelfQuery {
		return new ShelfQuery( $link->shelf->width, $link->shelf->chips, $link->shelf->query, $link->shelf->sort, shown: max( Shelf::SHOWN, $link->shown ) );
	}

	/**
	 * The shelf as the answer carries it.
	 *
	 * @since 1.7.0
	 *
	 * @param ShelfView                      $view   The shelf and its names.
	 * @param string                         $slot   The step's slot.
	 * @param callable(Option): array<mixed> $option  An option as the answer carries it.
	 * @param StateStep                      $current The step, for the sizes of the look its pick is of.
	 * @return array<string, mixed>
	 */
	public static function of( ShelfView $view, string $slot, callable $option, StateStep $current ): array {
		$size = static fn( Measure $measure ): array => SizeWords::measured( $slot, $measure );
		$look = static fn( ShelfLook $shelved ): array => self::look( $shelved, $view, $option, $size ) + self::sizesOf( $shelved, $slot, $current, $size );
		return array(
			'looks'           => array_map( $look, $view->listing->looks ),
			'sold_out'        => array_map( $look, $view->listing->soldOut ),
			'chips'           => self::groups( $view, $slot, $size ),
			'widths'          => array_map(
				static fn( Width $width ): array => $size( $width->width ) + array(
					'in_stock' => $width->inStock,
					'selected' => SizeName::of( $width->width ) === $view->width,
				),
				$view->listing->widths
			),
			'offered'         => $view->listing->offered,
			'matching'        => $view->listing->matching,
			'more'            => $view->listing->more,
			'query'           => $view->query,
			'sort'            => $view->sort,
			'elsewhere'       => array_map( static fn( Width $width ): array => $size( $width->width ), $view->listing->elsewhere ),
			'hidden_matching' => $view->hidden,
		);
	}

	/**
	 * A look on the shelf: its product, brand, name, part, sizes and choices.
	 *
	 * @param ShelfLook                                             $shelved The card.
	 * @param ShelfView                                             $view    The shelf and its names.
	 * @param callable(Option): array<mixed>                        $option  An option as the answer carries it.
	 * @param callable(Measure): array{value: string, text: string} $size    A size as the answer names it.
	 * @return array<string, mixed>
	 */
	private static function look( ShelfLook $shelved, ShelfView $view, callable $option, callable $size ): array {
		$choices = array();
		foreach ( $shelved->look->choices() as $name => $values ) {
			$choices[ $name ] = array_map(
				static fn( string $value ): array => array(
					'value' => $value,
					'label' => $view->labels[ $name ][ $value ] ?? $value,
				),
				$values
			);
		}
		$brand = $shelved->option->part->brand;
		$name  = array();
		foreach ( $shelved->name as $attribute => $value ) {
			$name[] = $view->labels[ $attribute ][ $value ] ?? $value;
		}
		return array(
			'key'     => $shelved->look->key,
			'product' => $shelved->look->product,
			'name'    => $view->names[ $shelved->look->product ] ?? '',
			'brand'   => '' === $brand ? '' : ( $view->labels[ Shelf::BRAND ][ $brand ] ?? '' ),
			'look'    => $name,
			'part'    => $option( $shelved->option ),
			'sizes'   => array_map( $size, $shelved->sizes ),
			'choices' => (object) $choices,
		);
	}

	/**
	 * The shelf's chips, by group, each group named and each chip with its count.
	 *
	 * @param ShelfView                                             $view The shelf and its names.
	 * @param string                                                $slot The step's slot.
	 * @param callable(Measure): array{value: string, text: string} $size A size as the answer names it.
	 * @return list<array{name: string, label: string, chips: list<array{value: string, label: string, count: int, selected: bool}>}>
	 */
	private static function groups( ShelfView $view, string $slot, callable $size ): array {
		$sized  = SlotSize::spec( $slot )?->value;
		$groups = array();
		foreach ( $view->listing->groups as $group ) {
			$chips = self::chips( $view, $group, $sized, $size );
			if ( array() === $chips ) {
				continue;
			}
			$groups[] = array(
				'name'  => $group->name,
				'label' => match ( $group->name ) {
					Shelf::BRAND => BrandWords::legend(),
					$sized       => SizeWords::sizeName( $slot ),
					default      => $view->groups[ $group->name ] ?? $group->name,
				},
				'chips' => $chips,
			);
		}
		return $groups;
	}

	/**
	 * A group's chips, each named and with its count. A brand the shop has no name for is left out, not shown by its
	 * slug (ROT-F-204), as the step's filters do.
	 *
	 * @param ShelfView                                             $view  The shelf and its names.
	 * @param ChipGroup                                             $group The group.
	 * @param string|null                                           $sized The slot's size spec, or null.
	 * @param callable(Measure): array{value: string, text: string} $size  A size as the answer names it.
	 * @return list<array{value: string, label: string, count: int, selected: bool}>
	 */
	private static function chips( ShelfView $view, ChipGroup $group, ?string $sized, callable $size ): array {
		$chips = array();
		foreach ( $group->chips as $chip ) {
			$measure = $group->name === $sized ? ( $view->sizes[ $chip->value ] ?? null ) : null;
			$label   = null === $measure ? self::named( $view, $group->name, $chip->value ) : $size( $measure )['text'];
			if ( '' !== $label ) {
				$chips[] = array(
					'value'    => $chip->value,
					'label'    => $label,
					'count'    => $chip->count,
					'selected' => $chip->chosen,
				);
			}
		}
		return $chips;
	}

	/**
	 * A chip's name, as the shop names its value: a brand's name, or empty where the shop has none; any other
	 * attribute's term, or the value itself. A brand's is `BrandLabel`'s rule.
	 *
	 * @param ShelfView $view  The shelf and its names.
	 * @param string    $group The chip's group.
	 * @param string    $value The chip's value.
	 */
	private static function named( ShelfView $view, string $group, string $value ): string {
		return Shelf::BRAND === $group ? ( BrandLabel::of( $view->labels[ $group ] ?? array(), $value ) ?? '' ) : ( $view->labels[ $group ][ $value ] ?? $value );
	}

	/**
	 * The sizes of the look the step's pick is of, where nothing in the build decides its size: each the part of
	 * that size with the same choices as the pick, smallest first, for the radio group after the picked card (spec:
	 * One card per look; D-279). Nothing for any other look, or a look in one size.
	 *
	 * @since 1.7.0
	 *
	 * @param ShelfLook                                             $shelved The card.
	 * @param string                                                $slot    The step's slot.
	 * @param StateStep                                             $current The step.
	 * @param callable(Measure): array{value: string, text: string} $size    A size as the answer names it.
	 * @return array{sized?: list<array{part: int, value: string, text: string, in_stock: bool, picked: bool}>}
	 */
	private static function sizesOf( ShelfLook $shelved, string $slot, StateStep $current, callable $size ): array {
		$spec   = SizeWords::ownSize( $slot );
		$picked = $current->picked?->part;
		if ( null === $spec || null === $picked || SizePicker::decides( $slot ) ) {
			return array();
		}
		$held = self::held( $shelved, $picked );
		if ( null === $held ) {
			return array();
		}
		$sized = self::sized( $shelved, $held, $spec, $current, $size );
		if ( count( $sized ) < 2 ) {
			return array();
		}
		usort( $sized, static fn( array $one, array $other ): int => $one['measure']->compare( $other['measure'] ) );
		return array(
			'sized' => array_map(
				static fn( array $one ): array => array(
					'part'     => $one['part'],
					'value'    => $one['value'],
					'text'     => $one['text'],
					'in_stock' => $one['in_stock'],
					'picked'   => $one['picked'],
				),
				$sized
			),
		);
	}

	/**
	 * The look's part the build holds, or null where the pick is of another look.
	 *
	 * @param ShelfLook $shelved The card.
	 * @param Part      $picked  The part the step's pick is.
	 */
	private static function held( ShelfLook $shelved, Part $picked ): ?Variant {
		$held = null;
		foreach ( $shelved->look->variants as $variant ) {
			$held = $variant->part->id === $picked->id ? $variant : $held;
		}
		return $held;
	}

	/**
	 * Each size of the look with the held part's own choices, among the parts the step offers: one radio a size, the
	 * part the build holds, else the first in stock. By size name, unsorted.
	 *
	 * @param ShelfLook                                             $shelved The card.
	 * @param Variant                                               $held    The look's part the build holds.
	 * @param SpecKey                                               $spec    The slot's size spec.
	 * @param StateStep                                             $current The step.
	 * @param callable(Measure): array{value: string, text: string} $size    A size as the answer names it.
	 * @return array<string, array{part: int, value: string, text: string, in_stock: bool, picked: bool, measure: Measure}>
	 */
	private static function sized( ShelfLook $shelved, Variant $held, SpecKey $spec, StateStep $current, callable $size ): array {
		$sized = array();
		foreach ( $shelved->look->variants as $variant ) {
			$measure = $variant->part->specs->measure( $spec );
			$offered = $current->options->offer( $variant->part->id );
			// A size of the part with the pick's own choices, among those the step offers.
			if ( $variant->choices === $held->choices && null !== $measure && null !== $offered ) {
				$named = SizeName::of( $measure );
				$taken = $sized[ $named ] ?? null;
				if ( null === $taken || $variant === $held || ! ( $taken['picked'] || $taken['in_stock'] ) ) {
					$sized[ $named ] = array( 'part' => $variant->part->id ) + $size( $measure ) + array(
						'in_stock' => $offered->available(),
						'picked'   => $variant === $held,
						'measure'  => $measure,
					);
				}
			}
		}
		return $sized;
	}
}
