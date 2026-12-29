<?php
/**
 * The build's summary (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildAssembly;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\PriceChange;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\LineWords;
use CreativeBranding\SkateboardBuilder\Words\NameWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;
use CreativeBranding\SkateboardBuilder\Words\PriceWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The build's summary.
 *
 * A line a part with its price, assembly, the total with its estimate, and the total's one line.
 *
 * @since 1.7.0
 */
final class SummaryView {

	/**
	 * The summary (spec: The total): the parts so far, assembly from the first step, any build discount, the
	 * total, the delivery line and what other plugins add.
	 *
	 * @param State                               $state  The build's state.
	 * @param array<string, mixed>                $answer The state's answer.
	 * @param BuildLink                           $link   The address of what is shown.
	 * @param callable(BuildLink): string         $url    Makes an address.
	 * @param array<string, array<string, mixed>> $lines  The total's lines, by slot.
	 * @param callable(string): string            $label  A slot's label.
	 * @return array<string, mixed>
	 */
	public static function summary( State $state, array $answer, BuildLink $link, callable $url, array $lines, callable $label ): array {
		$total    = Cast::map( $answer['total'] ?? null );
		$fee      = Cast::map( $total['fee'] ?? null );
		$saved    = Cast::map( $total['saved'] ?? null );
		$delivery = Cast::map( $answer['delivery'] ?? null );
		$on       = Cast::bool( $total['assembly'] ?? null );
		$rows     = self::rows( $lines, $label );
		$notes    = array();
		foreach ( Cast::strings( $answer['notes'] ?? null ) as $note ) {
			$notes[] = array( 'text' => $note );
		}
		[ $said, $assembly ] = self::assembly( $state, $on, $fee );
		$arrival             = Cast::str( $delivery['arrival'] ?? null );
		$ships               = Cast::str( $delivery['line'] ?? null );
		$estimate            = Cast::str( Cast::map( $total['estimate'] ?? null )['text'] ?? null );
		return array(
			'heading'        => __( 'Your build', 'creative-skateboard-builder' ),
			'rows'           => $rows,
			'empty'          => array() === $rows,
			'emptyText'      => NameWords::built( array() ),
			'hasAssembly'    => 'unsaid' !== $said,
			'assembly'       => $assembly,
			// A button in a GET form, not a link (spec: SEO and sharing): a crawler never enters a state. From 1.5.0 shown
			// only while the shopper decides assembly; a kit that says always or never offers none (B6, D-651).
			'toggle'         => array(
				'shown'  => BuildAssembly::rule( $state->kit, $state->counted() )->shopperChooses(),
				'fields' => FormFields::flat( $link->assembled( ! $on )->query( $state->kit->slots ) ),
				'text'   => $on ? __( 'Remove assembly', 'creative-skateboard-builder' ) : __( 'Add assembly', 'creative-skateboard-builder' ),
			),
			'hasSaved'       => Cast::int( $saved['amount'] ?? null ) > 0,
			/* translators: %s: an amount of money, such as $12.00. */
			'saved'          => sprintf( __( 'Build discount: %s', 'creative-skateboard-builder' ), PriceWords::delta( PriceChange::Less->value, Cast::str( $saved['text'] ?? null ) ) ),
			'totalLabel'     => __( 'Total', 'creative-skateboard-builder' ),
			'total'          => Cast::str( Cast::map( $total['total'] ?? null )['text'] ?? null ),
			// The full price is no surprise at the review (P9): the board with each recommendation, said as an
			// estimate under the total, which counts what was picked (D-213).
			'hasEstimate'    => null !== ( $total['estimate'] ?? null ),
			/* translators: %s: an amount of money, such as $184.00. */
			'estimate'       => sprintf( __( 'A complete board from about %s', 'creative-skateboard-builder' ), $estimate ),
			'estimateAmount' => $estimate,
			'hasArrival'     => '' !== $arrival,
			'arrival'        => $arrival,
			'hasShips'       => '' !== $ships,
			'ships'          => $ships,
			'notes'          => $notes,
			'kit'            => $state->id,
		);
	}

	/**
	 * A line a part with its price, and how many the build takes where it takes more than one.
	 *
	 * @param array<string, array<string, mixed>> $lines The total's lines, by slot.
	 * @param callable(string): string            $label A slot's label.
	 * @return list<array{key: string, label: string, name: string, count: string, amount: string}>
	 */
	private static function rows( array $lines, callable $label ): array {
		$rows = array();
		foreach ( $lines as $slot => $line ) {
			$quantity = Cast::int( $line['quantity'] ?? null );
			$rows[]   = array(
				'key'    => $slot,
				'label'  => $label( $slot ),
				'name'   => Cast::str( $line['name'] ?? null ),
				/* translators: %s: how many of a part a build takes. */
				'count'  => $quantity > 1 ? sprintf( __( '× %s', 'creative-skateboard-builder' ), PlainNumber::of( $quantity ) ) : '',
				'amount' => Cast::str( $line['amount'] ?? null ),
			);
		}
		return $rows;
	}

	/**
	 * Assembly's line, as the kit's rule says it. A kit that never assembles says nothing of it, here as in the cart
	 * and on the order (B6, D-651; #204).
	 *
	 * @param State                $state The build's state.
	 * @param bool                 $on    Whether the build has assembly.
	 * @param array<string, mixed> $fee   The total's fee.
	 * @return array{0: string, 1: string} How the rule says it, and the line.
	 */
	private static function assembly( State $state, bool $on, array $fee ): array {
		$free = 0 === Cast::int( $fee['amount'] ?? null );
		// Nothing of it for a build with nothing to put on the deck (walkthrough D-4, D-2825).
		$said = BuildAssembly::rule( $state->kit, $state->counted() )->said( $on, $free );
		return array( $said, LineWords::assemblyText( $said, Cast::str( $fee['text'] ?? null ) ) );
	}

	/**
	 * The summary's total in a line, as the review and the phone's bar say it.
	 *
	 * @param array<string, mixed> $summary The build's summary.
	 */
	public static function total( array $summary ): string {
		/* translators: %s: the build's total, such as $184.00. */
		return sprintf( __( 'Total: %s', 'creative-skateboard-builder' ), Cast::str( $summary['total'] ?? null ) );
	}
}
