<?php
/**
 * What a step's shelf knows of a part beside its fit.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Look;

/**
 * A part as the shelf groups, filters, finds and orders it (D-240, D-243, D-247, D-248). Its fit is the engine's.
 */
final readonly class Shelved {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param int                                  $product  The product it belongs to.
	 * @param int                                  $photo    Its photo, 0 for none.
	 * @param int                                  $layer    Its layer image, 0 for none.
	 * @param array<string, string>                $choices  Its own values of the attributes other than the slot's size, by attribute.
	 * @param array<string, list<string>>          $facets   Its attributes' values for the chips, by attribute, brand and size aside.
	 * @param list<string>                         $words    Its brand, name and size, folded: in lower case without accents.
	 * @param list<string>                         $own      Its look's own words (its values' names), folded, which tell it from its
	 *                                                       product's other looks.
	 * @param bool                                 $featured Whether the shop stars its product.
	 * @param int                                  $sales    Its product's sales count.
	 * @param int                                  $created  When its product was made, a timestamp.
	 * @param string                               $name     Its product's name, folded as search folds it, for the order: so
	 *                                                       "Élan" comes before "Zero" (S1-15, D-1122).
	 * @param int                                  $menuOrder Its product's menu order, the Products screen's Sorting, for the
	 *                                                        shop's own order (1.5.0, D-661).
	 * @param array<string, array<string, string>> $folded Its chips' values' names, folded, by facet and value, for the
	 *                                               chips' order (S1-15, D-1122).
	 */
	public function __construct(
		public int $product,
		public int $photo,
		public int $layer,
		public array $choices,
		public array $facets,
		public array $words,
		public array $own,
		public bool $featured,
		public int $sales,
		public int $created,
		public string $name,
		public int $menuOrder,
		public array $folded = array()
	) {}
}
