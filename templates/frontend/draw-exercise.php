<?php
declare(strict_types=1);

defined('ABSPATH') || exit;
?>
<section<?php if ('' !== $exercise['anchor']) : ?> id="<?php echo esc_attr($exercise['anchor']); ?>"<?php endif; ?> data-lpt-equipment="<?php echo esc_attr($exercise['equipment']); ?>"<?php if ($excluded) : ?> data-lpt-excluded<?php endif; ?>>
	<?php if ('' !== $exercise['title']) : ?>
		<h2 class="wp-block-heading" data-lpt-exercise-title><?php echo esc_html($exercise['title']); ?></h2>
	<?php endif; ?>
	<?php echo $instructions; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered inner blocks. ?>
</section>
