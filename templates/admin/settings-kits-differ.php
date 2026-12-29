<?php
/**
 * "Kits that set their own features", from 1.14.0 a card shut like the others under WooCommerce > Settings > Builder
 * (#391, D-4065, D-4075): each kit that differs from the shop's defaults, linked to its Build tab, and only how it
 * differs. A `<details>`, so it opens with no script.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var string                                                    $summary How many kits differ, in words.
 * @var list<array{name: string, edit: string, differs: string}> $rows    Each kit: its name, its Build tab's address and how it differs, in words.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php
// The card's heading stands before it, for a screen reader's list of headings: a summary's content is a button's name,
// and VoiceOver leaves a heading inside it out of that list (the 1.14.0 diff audit's A-13). The summary shows the same
// words, as DataForm's cards above it show theirs.
?>
<h2 class="screen-reader-text" id="cbuild-kits-own-title"><?php esc_html_e( 'Kits that set their own features', 'creative-skateboard-builder' ); ?></h2>
<details class="cbuild-kits-own card">
	<summary>
		<span class="cbuild-kits-own__title"><?php esc_html_e( 'Kits that set their own features', 'creative-skateboard-builder' ); ?></span>
		<span class="cbuild-kits-own__summary"><?php echo esc_html( $summary ); ?></span>
		<svg class="cbuild-kits-own__chevron" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M7 11L12 15L17 11" /></svg>
	</summary>
	<div class="cbuild-kits-own__body">
		<?php require __DIR__ . '/settings-kits-own-note.php'; ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Kit', 'creative-skateboard-builder' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Differs from the shop\'s defaults', 'creative-skateboard-builder' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $rows as $cbuild_kit ) : ?>
					<tr>
						<th scope="row"><a href="<?php echo esc_url( $cbuild_kit['edit'] ); ?>"><?php echo esc_html( $cbuild_kit['name'] ); ?></a></th>
						<td><?php echo esc_html( $cbuild_kit['differs'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</details>
