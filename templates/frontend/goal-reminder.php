<?php
/**
 * @var string $goal_names
 * @var bool $multiple
 * @var string $edit_url
 * @var string $session_key
 */

$title = $multiple ? 'Hoe gingen je wedstrijden?' : 'Hoe ging je wedstrijd?';
$message = $multiple
	? 'Welke eindtijden heb je gehaald bij %s? Vul je eindtijden in op de pagina Wedstrijden.'
	: 'Welke eindtijd heb je gehaald bij %s? Vul je eindtijd in op de pagina Wedstrijden.';
?>
<dialog class="lpt-goal-reminder" data-lpt-goal-reminder="<?php echo esc_attr($session_key); ?>"
	aria-labelledby="lpt-goal-reminder-title" aria-describedby="lpt-goal-reminder-message">
	<h2 id="lpt-goal-reminder-title"><?php echo esc_html($title); ?></h2>
	<p id="lpt-goal-reminder-message"><?php echo esc_html(sprintf($message, $goal_names)); ?></p>
	<form class="lpt-goal-actions" method="dialog">
		<a href="<?php echo esc_url($edit_url); ?>">Naar mijn wedstrijden</a>
		<button type="submit" class="lpt-goal-secondary">Later</button>
	</form>
</dialog>
