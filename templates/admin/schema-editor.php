<?php
/**
 * @var string $action_url
 * @var \LauPerformanceTraining\Domain\Goal[] $active_goals
 * @var string|null $error_message
 * @var string $frontend_url
 * @var array<string,\LauPerformanceTraining\Domain\Goal[]> $goals_by_date
 * @var array<int,int[]> $linked_types
 * @var \LauPerformanceTraining\Domain\TrainingType[] $linked_training_types
 * @var string $nonce
 * @var array<string,string> $previous_descriptions
 * @var \LauPerformanceTraining\Domain\Schema $schema
 * @var bool $show_time_of_day
 * @var \LauPerformanceTraining\Domain\TrainingType[] $training_types
 * @var \LauPerformanceTraining\Domain\Training[] $trainings
 * @var WP_User $user
 * @var \LauPerformanceTraining\Domain\Week $week
 */

use LauPerformanceTraining\Support\GoalFormatter;

$day_names = ['Maandag', 'Dinsdag', 'Woensdag', 'Donderdag', 'Vrijdag', 'Zaterdag', 'Zondag'];
$time_names = ['morning' => 'ochtend', 'afternoon' => 'middag'];
$active_goals = $active_goals ?? [];
$goals_by_date = $goals_by_date ?? [];
$previous_descriptions = $previous_descriptions ?? [];
$rendered_goal_days = [];
?>
<div class="wrap lpt-schema-editor">
	<h1>Schema voor <?php echo esc_html($user->display_name); ?></h1>

	<p>
        <label for="lpt-week-picker">
            <strong>
                Week <?php echo esc_html((string) $week->isoWeekNumber()); ?>,
            </strong>
	    </label>

	<input
		type="date"
		id="lpt-week-picker"
		value="<?php echo esc_attr($week->startDate()); ?>"
		style="font-weight: 600;"
	>

	<strong>
		- <?php echo esc_html(date_i18n('d-m-Y', strtotime($week->endDate()))); ?>
	</strong>
	</p>

	<p class="lpt-week-navigation">
		<a class="button" href="<?php echo esc_url(admin_url('admin.php?page=lpt-schema-editor&user_id=' . $user->ID . '&week_start_date=' . rawurlencode($week->plusWeeks(-1)->startDate()))); ?>">Vorige week</a>
		<a class="button" href="<?php echo esc_url(admin_url('admin.php?page=lpt-schema-editor&user_id=' . $user->ID)); ?>">Huidige week</a>
		<a class="button" href="<?php echo esc_url(admin_url('admin.php?page=lpt-schema-editor&user_id=' . $user->ID . '&week_start_date=' . rawurlencode($week->plusWeeks(1)->startDate()))); ?>">Volgende week</a>
		<a class="button" href="<?php echo esc_url($frontend_url); ?>" target="_blank" rel="noopener">Frontend bekijken</a>
	</p>

	<?php if (isset($_GET['notes_updated'])) : ?>
		<div class="notice notice-success"><p>Notities opgeslagen.</p></div>
	<?php endif; ?>

	<?php if (isset($_GET['updated'])) : ?>
		<div class="notice notice-success"><p>Schema opgeslagen.</p></div>
	<?php endif; ?>

	<?php if (isset($_GET['lpt_error'])) : ?>
		<div class="notice notice-error"><p><?php echo esc_html(sanitize_text_field(wp_unslash($_GET['lpt_error']))); ?></p></div>
	<?php endif; ?>

	<?php if ($error_message !== null) : ?>
		<div class="notice notice-error"><p><?php echo esc_html($error_message); ?></p></div>
	<?php endif; ?>

	<h2>Wedstrijden</h2>
	<?php if ($active_goals === []) : ?>
		<p>Geen actieve Wedstrijden.</p>
	<?php else : ?>
		<ul class="ul-disc">
			<?php foreach ($active_goals as $goal) : ?>
				<li><?php echo esc_html($goal->name . ', ' . GoalFormatter::date($goal->goalDate)); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<a href="<?php echo esc_url(home_url('/training-goals/' . $user->ID . '/')) ?>" >Wedstrijden aanpassen</a>
	<div>
		<?php $notes_return_week = $week->startDate(); ?>
		<?php include __DIR__ . '/coach-notes.php'; ?>
	</div>

	<form method="post" action="<?php echo esc_url($action_url); ?>">
		<input type="hidden" name="action" value="lpt_save_schema">
		<input type="hidden" name="_lpt_nonce" value="<?php echo esc_attr($nonce); ?>">
		<input type="hidden" name="user_id" value="<?php echo esc_attr((string) $user->ID); ?>">
		<input type="hidden" name="week_start_date" value="<?php echo esc_attr($week->startDate()); ?>">

		<table class="widefat striped lpt-schema-table">
			<thead>
				<tr>
					<th>Dag</th>
					<th>Training</th>
					<th>Primaire oefening</th>
					<th>Extra oefeningen</th>
					<th>Coachopmerking</th>
					<th>Ingevuld door atleet</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($trainings as $index => $training) : ?>
					<?php
					$training_date = $week->dayDate($training->dayIndex);
					$show_goals = ! isset($rendered_goal_days[$training->dayIndex]);
					$slot_key = $training->dayIndex . ':' . $training->timeOfDay;
					$previous_description = trim($previous_descriptions[$slot_key] ?? '');
					$rendered_goal_days[$training->dayIndex] = true;
					?>
					<tr class="lpt-schema-slot">
						<td class="lpt-schema-slot__heading">
							<strong><?php echo esc_html($day_names[$training->dayIndex]); ?></strong><br>
							<?php echo esc_html(date_i18n('d-m-Y', strtotime($training_date))); ?>
							<?php if ($show_time_of_day) : ?>
								<br><?php echo esc_html($time_names[$training->timeOfDay] ?? $training->timeOfDay); ?>
							<?php endif; ?>
							<?php if ($show_goals && ($goals_by_date[$training_date] ?? []) !== []) : ?>
								<div class="lpt-goal-badges">
									<?php foreach ($goals_by_date[$training_date] as $goal) : ?>
										<span class="lpt-goal-badge">
											<?php echo esc_html($goal->name . ' - ' . GoalFormatter::targetTime($goal->targetTime)); ?>
										</span>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
							<input type="hidden" name="trainings[<?php echo esc_attr((string) $index); ?>][training_id]" value="<?php echo esc_attr((string) $training->id); ?>">
						</td>
						<td>
							<label class="lpt-schema-field-label" for="lpt-description-<?php echo esc_attr((string) $index); ?>">Training <span class="screen-reader-text"><?php echo esc_html($day_names[$training->dayIndex] . ($show_time_of_day ? ' ' . ($time_names[$training->timeOfDay] ?? $training->timeOfDay) : '')); ?></span></label>
							<textarea id="lpt-description-<?php echo esc_attr((string) $index); ?>" name="trainings[<?php echo esc_attr((string) $index); ?>][description]" rows="4" class="large-text"><?php echo esc_textarea($training->description); ?></textarea>
							<div class="lpt-previous-training" aria-label="Training vorige week">
								<strong class="lpt-previous-training__label">Vorige week</strong>
								<?php if ($previous_description !== '') : ?>
									<p class="lpt-previous-training__content"><?php echo esc_html($previous_description); ?></p>
								<?php else : ?>
									<p class="lpt-previous-training__content lpt-previous-training__empty">Rust</p>
								<?php endif; ?>
							</div>
						</td>
						<td>
							<label class="lpt-schema-field-label" for="lpt-primary-type-<?php echo esc_attr((string) $index); ?>">Primaire oefening <span class="screen-reader-text"><?php echo esc_html($day_names[$training->dayIndex] . ($show_time_of_day ? ' ' . ($time_names[$training->timeOfDay] ?? $training->timeOfDay) : '')); ?></span></label>
							<select id="lpt-primary-type-<?php echo esc_attr((string) $index); ?>" name="trainings[<?php echo esc_attr((string) $index); ?>][primary_training_type_id]">
								<option value="">Geen</option>
								<?php foreach ($training_types as $type) : ?>
									<option value="<?php echo esc_attr((string) $type->id); ?>" <?php selected($training->primaryTrainingTypeId, $type->id); ?>>
										<?php echo esc_html($type->name); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
						<td>
							<fieldset class="lpt-extra-exercises">
								<legend class="lpt-schema-field-label">Extra oefeningen <span class="screen-reader-text"><?php echo esc_html($day_names[$training->dayIndex] . ($show_time_of_day ? ' ' . ($time_names[$training->timeOfDay] ?? $training->timeOfDay) : '')); ?></span></legend>
								<?php foreach ($linked_training_types as $type) : ?>
									<label>
										<input
											type="checkbox"
											name="trainings[<?php echo esc_attr((string) $index); ?>][linked_training_type_ids][]"
											value="<?php echo esc_attr((string) $type->id); ?>"
											<?php checked(in_array($type->id, $linked_types[$training->id] ?? [], true)); ?>
										>
										<?php echo esc_html($type->name); ?>
									</label><br>
								<?php endforeach; ?>
								<?php if ($linked_training_types === []) : ?>
									<span class="description">Maak eerst een actieve oefening aan.</span>
								<?php endif; ?>
							</fieldset>
							<p class="description">Selecteer een of meerdere oefeningen naast de primaire training.</p>
						</td>
						<td>
							<label class="lpt-schema-field-label" for="lpt-coach-comment-<?php echo esc_attr((string) $index); ?>">Coachopmerking <span class="screen-reader-text"><?php echo esc_html($day_names[$training->dayIndex] . ($show_time_of_day ? ' ' . ($time_names[$training->timeOfDay] ?? $training->timeOfDay) : '')); ?></span></label>
							<textarea id="lpt-coach-comment-<?php echo esc_attr((string) $index); ?>" name="trainings[<?php echo esc_attr((string) $index); ?>][coach_comment]" rows="4" class="large-text"><?php echo esc_textarea($training->coachComment); ?></textarea>
						</td>
						<td>
							<span class="lpt-schema-field-label">Ingevuld door atleet</span>
							Lopen: <?php echo esc_html($training->actualRunningDistance === null ? '-' : (string) $training->actualRunningDistance); ?><br>
							Fietsen: <?php echo esc_html($training->actualCyclingDistance === null ? '-' : (string) $training->actualCyclingDistance); ?><br>
							Zwemmen: <?php echo esc_html($training->actualSwimmingDistance === null ? '-' : (string) $training->actualSwimmingDistance); ?><br>
							Uitvoering: <?php echo esc_html($training->executionComment !== '' ? $training->executionComment : '-'); ?><br>
							Blessure: <?php echo esc_html($training->injuryComment !== '' ? $training->injuryComment : '-'); ?><br>
							Fitheid: <?php echo esc_html($training->fitnessRating === null ? '-' : (string) $training->fitnessRating); ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<div class="lpt-schema-save"><?php submit_button('Schema opslaan'); ?></div>
	</form>
</div>
