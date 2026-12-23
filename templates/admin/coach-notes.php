<?php
/** @var WP_User $user */
?>
<button type="button" class="button lpt-notes-open" data-dialog="lpt-notes-<?php echo esc_attr((string) $user->ID); ?>">Notities</button>
<dialog id="lpt-notes-<?php echo esc_attr((string) $user->ID); ?>" class="lpt-notes-dialog" aria-labelledby="lpt-notes-title-<?php echo esc_attr((string) $user->ID); ?>">
	<form method="post" action="<?php echo esc_url($action_url); ?>">
		<h2 id="lpt-notes-title-<?php echo esc_attr((string) $user->ID); ?>">Notities voor <?php echo esc_html($user->display_name); ?></h2>
		<input type="hidden" name="action" value="lpt_save_user_notes">
		<input type="hidden" name="_lpt_nonce" value="<?php echo esc_attr($notes_nonce); ?>">
		<input type="hidden" name="user_id" value="<?php echo esc_attr((string) $user->ID); ?>">
		<?php if (isset($notes_return_week)) : ?>
			<input type="hidden" name="return_week" value="<?php echo esc_attr($notes_return_week); ?>">
			<p>Sla wijzigingen in het schema eerst op. Bij het opslaan van notities wordt deze pagina opnieuw geladen.</p>
		<?php endif; ?>
		<label for="lpt-notes-text-<?php echo esc_attr((string) $user->ID); ?>">Notities</label>
		<textarea id="lpt-notes-text-<?php echo esc_attr((string) $user->ID); ?>" name="notes" rows="12"><?php echo esc_textarea((string) get_user_meta($user->ID, 'lpt_coach_notes', true)); ?></textarea>
		<p><button type="submit" class="button button-primary">Opslaan</button> <button type="button" class="button lpt-notes-close">Annuleren</button></p>
	</form>
</dialog>
