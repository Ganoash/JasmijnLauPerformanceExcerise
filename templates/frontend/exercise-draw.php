<?php
declare(strict_types=1);

defined('ABSPATH') || exit;
?>
<div data-lpt-exercise-draw="<?php echo esc_attr((string) $count); ?>" <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress escapes block attributes. ?>>
	<?php if ([] !== $rows) : ?>
		<?php ob_start(); ?>
		<figure class="wp-block-table is-style-regular has-medium-font-size">
			<table class="lpt-exercise-table has-text-color has-background has-fixed-layout">
				<tbody>
					<tr><td role="columnheader"><strong>Oefening</strong></td><td role="columnheader"><strong>Herhalingen</strong></td><td role="columnheader"><strong>Gewicht</strong></td></tr>
					<?php foreach ($rows as $index => $row) : ?>
						<tr>
							<td role="rowheader"><?php echo esc_html(sprintf('%d. %s', $index + 1, $row['title'])); ?></td>
							<td><?php echo esc_html($row['repetitions']); ?></td>
							<td><?php echo esc_html($row['weight']); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</figure>
		<?php
		$table = (string) ob_get_clean();
		echo render_block([ // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered table block with escaped cell content.
			'blockName' => 'core/table',
			'attrs' => ['className' => 'is-style-regular', 'fontSize' => 'medium'],
			'innerBlocks' => [],
			'innerHTML' => $table,
			'innerContent' => [$table],
		]);
		?>
	<?php endif; ?>

	<section class="lpt-exercise-picker" data-lpt-picker hidden>
		<h2 class="lpt-exercise-picker__heading">Stel je training samen</h2>
		<div class="lpt-exercise-picker__actions">
			<?php if ($gym_filter) : ?>
				<label class="lpt-exercise-picker__gym">
					<input type="checkbox" data-lpt-gym><span>Ben je in de gym?</span>
				</label>
			<?php endif; ?>
			<div class="wp-block-button">
				<button type="button" class="wp-block-button__link wp-element-button" data-lpt-pick><?php echo esc_html(sprintf(1 === $count ? 'Kies %d oefening' : 'Kies %d oefeningen', $count)); ?></button>
			</div>
		</div>
		<div class="lpt-exercise-picker__results" aria-live="polite" aria-atomic="true">
			<p data-lpt-status hidden></p>
			<ol data-lpt-results hidden></ol>
		</div>
	</section>

	<div data-lpt-instructions>
		<?php echo $instructions; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered inner blocks. ?>
	</div>
</div>
