<?php
/**
 * WooCommerce > Builder, Import and export.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var list<array{label: string, url: string, current: bool}>                             $tabs     The page's tabs.
 * @var string                                                                             $notice   What happened, '' when nothing did.
 * @var bool                                                                               $failed   Whether the notice is of something refused.
 * @var list<string>                                                                       $problems Why the file sent was not read.
 * @var string                                                                             $status   The import in hand: waiting, running, done, failed, or '' for none.
 * @var array{rows: int, done: int, changed: int, same: int, refused: int}                 $counts   Its rows, and what they do or did.
 * @var list<array{row: int, part: string, column: string, problem: string}>               $wrong    The rows that cannot be read, each with its part.
 * @var list<array{row: int, part: string, column: string, from: string, to: string}>      $changes  What a waiting import would change.
 * @var array{wrong: int, changes: int}                                                    $more     How many of each are not listed.
 * @var string                                                                             $token    The waiting import's token.
 * @var bool                                                                               $mine     Whether the waiting import is this user's to confirm.
 * @var string                                                                             $nonce    The forms' nonce action.
 * @var string                                                                             $file     The file field's name.
 * @var string                                                                             $back     The tab's own address.
 * @var string                                                                             $step     The step the import is at: choose, check or import.
 * @var array<string, string>                                                              $steps    Each step's name, by step.
 * @var \CreativeBranding\SkateboardBuilder\Admin\Form\Form                                   $choose   The file's form, as the admin kit draws it.
 * @var string                                                                             $part     The id of the file field's own part of the form.
 * @var string                                                                             $matched  What parts are matched by: id or sku, as last sent.
 * @var array{changes: \CreativeBranding\SkateboardBuilder\Admin\Form\Table, wrong: \CreativeBranding\SkateboardBuilder\Admin\Form\Table} $tables The kit's tables of the changes and of the rows that cannot be read.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<?php
	$cbuild_header = array(
		'title'    => __( 'Builder', 'creative-skateboard-builder' ),
		'sentence' => __( 'Set the specs of many parts at once from a CSV file, or download every part\'s specs to fill in.', 'creative-skateboard-builder' ),
		'crumbs'   => array(),
		'tabs'     => $tabs,
		'action'   => null,
	);
	require __DIR__ . '/builder-header.php';
	?>
	<?php require __DIR__ . '/outcome.php'; ?>
	<ol class="cbuild-steps" aria-label="<?php esc_attr_e( 'Steps of an import', 'creative-skateboard-builder' ); ?>">
		<?php foreach ( $steps as $cbuild_step => $cbuild_name ) : ?>
			<li<?php echo $cbuild_step === $step ? ' aria-current="step"' : ''; ?>><?php echo esc_html( $cbuild_name ); ?></li>
		<?php endforeach; ?>
	</ol>
	<div class="cbuild-import">
	<div class="cbuild-import__steps">

	<?php if ( 'waiting' === $status ) : ?>
		<h2><?php esc_html_e( 'Check the import', 'creative-skateboard-builder' ); ?></h2>
		<p><?php esc_html_e( 'Nothing has been changed yet. This is what the file would do.', 'creative-skateboard-builder' ); ?></p>
		<ul>
			<li>
				<?php
				echo esc_html( \CreativeBranding\SkateboardBuilder\Admin\Import\DryRunWords::changed( $counts['changed'] ) );
				?>
			</li>
			<li>
				<?php
				/* translators: %s: a number of rows. */
				echo esc_html( sprintf( _n( '%s row is the same as the shop has now.', '%s rows are the same as the shop has now.', $counts['same'], 'creative-skateboard-builder' ), number_format_i18n( $counts['same'] ) ) );
				?>
			</li>
			<li>
				<?php
				/* translators: %s: a number of rows. */
				echo esc_html( sprintf( _n( '%s row cannot be read, and would be left out.', '%s rows cannot be read, and would be left out.', $counts['refused'], 'creative-skateboard-builder' ), number_format_i18n( $counts['refused'] ) ) );
				?>
			</li>
		</ul>
		<?php if ( ! $mine ) : ?>
			<p><?php esc_html_e( 'Another person sent this file, and only they can confirm it. You can discard it and choose a file of your own.', 'creative-skateboard-builder' ); ?></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( $back ); ?>">
			<?php wp_nonce_field( $nonce ); ?>
			<input type="hidden" name="cbuild_token" value="<?php echo esc_attr( $token ); ?>" />
			<p class="submit">
				<?php if ( $counts['changed'] > 0 && $mine ) : ?>
					<button type="submit" class="button button-primary" name="cbuild_action" value="confirm"><?php esc_html_e( 'Import these changes', 'creative-skateboard-builder' ); ?></button>
					<?php // An import has no undo: the shop's specs as they are now, before it runs (D-631). ?>
					<button type="submit" class="button" name="cbuild_action" value="export"><?php esc_html_e( 'Download the specs as they are now', 'creative-skateboard-builder' ); ?></button>
				<?php endif; ?>
				<button type="submit" class="button" name="cbuild_action" value="discard"><?php esc_html_e( 'Discard the file', 'creative-skateboard-builder' ); ?></button>
			</p>
		</form>
	<?php elseif ( 'running' === $status ) : ?>
		<h2><?php esc_html_e( 'The import is running', 'creative-skateboard-builder' ); ?></h2>
		<progress id="cbuild-progress" max="<?php echo esc_attr( (string) max( 1, $counts['rows'] ) ); ?>" value="<?php echo esc_attr( (string) $counts['done'] ); ?>" aria-labelledby="cbuild-progress-said"></progress>
		<p id="cbuild-progress-said">
			<?php
			/* translators: 1: rows done. 2: rows in the file. */
			echo esc_html( sprintf( _n( '%1$s of %2$s row done. It runs in the background, so this page can be left.', '%1$s of %2$s rows done. It runs in the background, so this page can be left.', $counts['rows'], 'creative-skateboard-builder' ), number_format_i18n( $counts['done'] ), number_format_i18n( $counts['rows'] ) ) );
			?>
		</p>
		<p><a class="button" href="<?php echo esc_url( $back ); ?>"><?php esc_html_e( 'Check again', 'creative-skateboard-builder' ); ?></a></p>
	<?php elseif ( 'done' === $status || 'failed' === $status ) : ?>
		<h2><?php esc_html_e( 'The last import', 'creative-skateboard-builder' ); ?></h2>
		<ul>
			<li>
				<?php
				/* translators: %s: a number of parts. */
				echo esc_html( sprintf( _n( '%s part was changed.', '%s parts were changed.', $counts['changed'], 'creative-skateboard-builder' ), number_format_i18n( $counts['changed'] ) ) );
				?>
			</li>
			<li>
				<?php
				/* translators: %s: a number of rows. */
				echo esc_html( sprintf( _n( '%s row was the same as the shop had.', '%s rows were the same as the shop had.', $counts['same'], 'creative-skateboard-builder' ), number_format_i18n( $counts['same'] ) ) );
				?>
			</li>
			<li>
				<?php
				/* translators: %s: a number of rows. */
				echo esc_html( sprintf( _n( '%s row could not be read, and was left out.', '%s rows could not be read, and were left out.', $counts['refused'], 'creative-skateboard-builder' ), number_format_i18n( $counts['refused'] ) ) );
				?>
			</li>
		</ul>
	<?php endif; ?>

	<?php if ( array() !== $wrong ) : ?>
		<?php
		$cbuild_list = array(
			'id'      => 'cbuild-wrong',
			'heading' => __( 'Rows that cannot be read', 'creative-skateboard-builder' ),
			'table'   => $tables['wrong'],
			'columns' => array(
				__( 'Row', 'creative-skateboard-builder' ),
				__( 'Part', 'creative-skateboard-builder' ),
				__( 'Column', 'creative-skateboard-builder' ),
				__( 'What is wrong', 'creative-skateboard-builder' ),
			),
			'rows'    => array_map(
				static fn ( array $cbuild_problem ): array => array( number_format_i18n( $cbuild_problem['row'] ), $cbuild_problem['part'], $cbuild_problem['column'], $cbuild_problem['problem'] ),
				$wrong
			),
			'more'    => $more['wrong'],
		);
		require __DIR__ . '/import-list.php';
		?>
	<?php endif; ?>

	<?php if ( array() !== $changes ) : ?>
		<?php
		$cbuild_list = array(
			'id'      => 'cbuild-changes',
			'heading' => __( 'What would change', 'creative-skateboard-builder' ),
			'table'   => $tables['changes'],
			'columns' => array(
				__( 'Row', 'creative-skateboard-builder' ),
				__( 'Part', 'creative-skateboard-builder' ),
				__( 'Spec', 'creative-skateboard-builder' ),
				__( 'Now', 'creative-skateboard-builder' ),
				__( 'After', 'creative-skateboard-builder' ),
			),
			'rows'    => array_map(
				static fn ( array $cbuild_change ): array => array( number_format_i18n( $cbuild_change['row'] ), $cbuild_change['part'], $cbuild_change['column'], $cbuild_change['from'], $cbuild_change['to'] ),
				$changes
			),
			'more'    => $more['changes'],
		);
		require __DIR__ . '/import-list.php';
		?>
	<?php endif; ?>

	<?php if ( 'running' === $status && array() !== $problems ) : ?>
		<?php // A file sent while an import runs: there is no file field to say it beside. ?>
		<div class="notice notice-error inline">
			<?php foreach ( $problems as $cbuild_problem ) : ?>
				<p><?php echo esc_html( $cbuild_problem ); ?></p>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php // While a file waits, the page is its check alone: the file's form comes back once it is discarded or imported (D-795). ?>
	<?php if ( 'running' !== $status && 'waiting' !== $status ) : ?>
		<h2><?php esc_html_e( 'Import', 'creative-skateboard-builder' ); ?></h2>
		<p><?php esc_html_e( 'Choose a CSV file with a row for each product or variation, and a column for each spec to set. A column the file leaves out is left as it is, and an empty cell removes the value. The file is checked first and shown here; nothing changes until you confirm.', 'creative-skateboard-builder' ); ?></p>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( $back ); ?>">
			<?php wp_nonce_field( $nonce ); ?>
			<input type="hidden" name="cbuild_action" value="read" />
			<?php echo \CreativeBranding\SkateboardBuilder\Admin\Form\Mount::open( $choose ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The kit's mount: its attributes escaped and its JSON written with JSON_HEX_TAG. ?>
			<div id="<?php echo esc_attr( $part ); ?>">
				<p>
					<?php
					$cbuild_limits = sprintf(
						/* translators: 1: the largest file the import takes, such as 2 MB. 2: the most rows it takes, such as 5,000. */
						__( 'CSV file, %1$s and %2$s rows at most', 'creative-skateboard-builder' ),
						size_format( \CreativeBranding\SkateboardBuilder\Service\SpecImport::MAX_BYTES ),
						number_format_i18n( \CreativeBranding\SkateboardBuilder\Service\SpecImport::MAX_ROWS )
					);
					?>
					<label for="cbuild-file"><?php echo esc_html( $cbuild_limits ); ?></label><br />
					<input
						type="file"
						class="cbuild-import__file"
						id="cbuild-file"
						name="<?php echo esc_attr( $file ); ?>"
						accept=".csv,text/csv"
						<?php
						$cbuild_invalid   = array() !== $problems;
						$cbuild_describes = $cbuild_invalid ? 'cbuild-file-problem' : '';
						require __DIR__ . '/field.php';
						?>
					/>
				</p>
				<?php if ( array() !== $problems ) : ?>
					<div class="notice notice-error inline" id="cbuild-file-problem">
						<?php foreach ( $problems as $cbuild_problem ) : ?>
							<p><?php echo esc_html( $cbuild_problem ); ?></p>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
			<p>
				<label for="cbuild-key"><?php esc_html_e( 'Match parts by', 'creative-skateboard-builder' ); ?></label><br />
				<select id="cbuild-key" name="cbuild_key">
					<option value="id"><?php esc_html_e( 'Product ID, the id column', 'creative-skateboard-builder' ); ?></option>
					<option value="sku" <?php selected( $matched, 'sku' ); ?>><?php esc_html_e( 'SKU, the sku column', 'creative-skateboard-builder' ); ?></option>
				</select>
			</p>
			<?php echo \CreativeBranding\SkateboardBuilder\Admin\Form\Mount::close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The kit's own closing tags. ?>
			<?php submit_button( __( 'Check the file', 'creative-skateboard-builder' ), 'primary', 'submit', true ); ?>
		</form>
	<?php endif; ?>
	</div>

	<div class="cbuild-import__export card">
		<h2><?php esc_html_e( 'Export', 'creative-skateboard-builder' ); ?></h2>
		<p><?php esc_html_e( 'A CSV file with a row for every product and variation and what each holds itself. Fill it in with a spreadsheet and import it here.', 'creative-skateboard-builder' ); ?></p>
		<form method="post" action="<?php echo esc_url( $back ); ?>">
			<?php // The nonce and the button without the IDs the file's form above prints, each ID once on the page (the 1.10.0 audit's ALL-I-6). ?>
			<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( $nonce ) ); ?>" />
			<?php wp_referer_field(); ?>
			<input type="hidden" name="cbuild_action" value="export" />
			<?php submit_button( __( 'Download the CSV file', 'creative-skateboard-builder' ), 'secondary', 'submit', true, array( 'id' => 'cbuild-export-submit' ) ); ?>
		</form>
	</div>
	</div>
</div>
