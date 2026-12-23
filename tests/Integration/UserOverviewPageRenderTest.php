<?php
declare(strict_types=1);

namespace LauPerformanceTraining\Tests\Integration;

use LauPerformanceTraining\Activation\DatabaseInstaller;
use LauPerformanceTraining\Admin\UserOverviewPage;
use LauPerformanceTraining\Domain\Week;
use LauPerformanceTraining\Repositories\SchemaRepository;
use LauPerformanceTraining\Repositories\TrainingRepository;
use LauPerformanceTraining\Services\SchemaCreationService;
use LauPerformanceTraining\Services\UserPaymentService;
use LauPerformanceTraining\Support\DateFactory;
use LauPerformanceTraining\Support\Nonce;
use DateTimeImmutable;
use DateTimeZone;

if (class_exists('WP_UnitTestCase')) {
	final class UserOverviewPageRenderTest extends \WP_UnitTestCase
	{
		public function set_up(): void
		{
			parent::set_up();
			(new DatabaseInstaller())->install();
			(new \LauPerformanceTraining\Activation\CapabilityInstaller())->install();
		}

		public function test_only_athletes_are_shown_without_email_and_with_private_notes(): void
		{
			$athlete = self::factory()->user->create(['role' => 'athlete', 'display_name' => 'Zichtbare Atleet', 'user_email' => 'private@example.test']);
			self::factory()->user->create(['role' => 'subscriber', 'display_name' => 'Verborgen Gebruiker']);
			update_user_meta($athlete, 'lpt_coach_notes', "Regel één\nRegel twee");
			wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
			ob_start();
			(new UserOverviewPage(new DateFactory()))->render();
			$html = (string) ob_get_clean();
			self::assertStringContainsString('Zichtbare Atleet', $html);
			self::assertStringNotContainsString('Verborgen Gebruiker', $html);
			self::assertStringNotContainsString('private@example.test', $html);
			self::assertStringContainsString('Regel één', $html);
			self::assertStringContainsString('lpt_save_user_notes', $html);
			get_user_by('id', $athlete)->remove_role('athlete');
			self::assertSame("Regel één\nRegel twee", get_user_meta($athlete, 'lpt_coach_notes', true));
		}

		public function test_current_and_next_week_statuses_are_independent(): void
		{
			$athlete = self::factory()->user->create(['role' => 'athlete']);
			wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
			$dates = new DateFactory();
			$current = Week::fromDate($dates->now());
			$next = $current->plusWeeks(1);
			$schemas = new SchemaRepository();
			$trainings = new TrainingRepository();
			$creation = new SchemaCreationService($schemas, $trainings, $dates);
			$current_id = $creation->createForUserWeek($athlete, $current);
			$creation->createForUserWeek($athlete, $next);
			$slot = $trainings->findBySchema($current_id)[0];
			$trainings->updateCoachFields($slot->id, ['description' => 'Duurloop', 'primary_training_type_id' => null, 'coach_comment' => '']);
			ob_start();
			(new UserOverviewPage($dates, null, null, $schemas, $trainings))->render();
			$html = (string) ob_get_clean();
			self::assertMatchesRegularExpression('/Deze week: <span class="lpt-schedule-status is-filled" aria-hidden="true">✓<\/span> <a href="[^"]*user_id=' . $athlete . '&#038;week_start_date=' . $current->startDate() . '">Ingevuld<\/a> <span class="lpt-schedule-count">\(1\/14\)<\/span>/s', $html);
			self::assertMatchesRegularExpression('/Volgende week: <span class="lpt-schedule-status is-empty" aria-hidden="true">✕<\/span> <a href="[^"]*user_id=' . $athlete . '&#038;week_start_date=' . $next->startDate() . '">Nog niet ingevuld<\/a> <span class="lpt-schedule-count">\(0\/14\)<\/span>/s', $html);
		}

		public function test_count_uses_visible_slots_for_one_training_per_day(): void
		{
			$athlete = self::factory()->user->create(['role' => 'athlete']);
			wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
			$preferences = new \LauPerformanceTraining\Services\UserTrainingPreferenceService();
			$preferences->setTrainingsPerDay($athlete, 1);
			$dates = new DateFactory();
			$week = Week::fromDate($dates->now());
			$schemas = new SchemaRepository();
			$trainings = new TrainingRepository();
			$id = (new SchemaCreationService($schemas, $trainings, $dates))->createForUserWeek($athlete, $week);
			$fields = ['description' => 'Training', 'primary_training_type_id' => null, 'coach_comment' => ''];
			$trainings->updateCoachFields($trainings->findBySlot($id, 0, 'morning')->id, $fields);
			$trainings->updateCoachFields($trainings->findBySlot($id, 1, 'afternoon')->id, $fields);
			ob_start();
			(new UserOverviewPage($dates, $preferences, null, $schemas, $trainings))->render();
			$html = (string) ob_get_clean();
			self::assertMatchesRegularExpression('/Deze week: <span class="lpt-schedule-status is-filled"[^>]*>✓<\/span> <a href="[^"]*user_id=' . $athlete . '&#038;week_start_date=' . $week->startDate() . '">Ingevuld<\/a> <span class="lpt-schedule-count">\(1\/7\)<\/span>/s', $html);
		}

		public function test_next_week_status_tracks_training_entries(): void
		{
			$athlete = self::factory()->user->create(['role' => 'athlete', 'display_name' => 'Planning Atleet']);
			wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
			$dates = new DateFactory();
			$week = Week::fromDate($dates->now())->plusWeeks(1);
			$schemas = new SchemaRepository();
			$trainings = new TrainingRepository();
			$id = (new SchemaCreationService($schemas, $trainings, $dates))->createForUserWeek($athlete, $week);
			$slot = $trainings->findBySchema($id)[0];
			$page = new UserOverviewPage($dates, null, null, $schemas, $trainings);
			ob_start();
			$page->render();
			self::assertStringContainsString('Nog niet ingevuld', (string) ob_get_clean());
			$fields = ['description' => 'Duurloop', 'primary_training_type_id' => null, 'coach_comment' => ''];
			$trainings->updateCoachFields($slot->id, $fields);
			ob_start();
			$page->render();
			$html = (string) ob_get_clean();
			self::assertStringContainsString('>Ingevuld</a>', $html);
			self::assertStringContainsString('week_start_date=' . $week->startDate(), $html);
			$fields['description'] = '';
			$trainings->updateCoachFields($slot->id, $fields);
			ob_start();
			$page->render();
			self::assertStringContainsString('Nog niet ingevuld', (string) ob_get_clean());
		}

		public function test_renders_current_and_last_week_injury_comments_for_coach_overview(): void
		{
			$athlete_id = self::factory()->user->create(['display_name' => 'Blessure Atleet', 'role' => 'athlete']);
			wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));

			$schemas           = new SchemaRepository();
			$trainings         = new TrainingRepository();
			$date_factory      = new DateFactory();
			$current_week      = Week::fromDate($date_factory->now());
			$last_week         = $current_week->plusWeeks(-1);
			$schema_creation   = new SchemaCreationService($schemas, $trainings, $date_factory);
			$current_schema_id = $schema_creation->createForUserWeek($athlete_id, $current_week);
			$last_schema_id    = $schema_creation->createForUserWeek($athlete_id, $last_week);
			$current_training  = $trainings->findBySchema($current_schema_id)[0];
			$last_training     = $trainings->findBySchema($last_schema_id)[0];

			$trainings->updateFeedbackFields(
				$current_training->id,
				[
					'actual_running_distance'  => null,
					'actual_cycling_distance'  => null,
					'actual_swimming_distance' => null,
					'execution_comment'        => '',
					'injury_comment'           => 'Knie zeurt',
					'fitness_rating'           => null,
				]
			);
			$trainings->updateFeedbackFields(
				$last_training->id,
				[
					'actual_running_distance'  => null,
					'actual_cycling_distance'  => null,
					'actual_swimming_distance' => null,
					'execution_comment'        => '',
					'injury_comment'           => 'Enkel stijf',
					'fitness_rating'           => null,
				]
			);

			ob_start();
			(new UserOverviewPage($date_factory, null, new Nonce(), $schemas, $trainings))->render();
			$html = (string) ob_get_clean();

			self::assertStringContainsString('Klachten deze week', $html);
			self::assertStringContainsString('Klachten vorige week', $html);
			self::assertStringContainsString('Blessure Atleet', $html);
			self::assertStringContainsString('Knie zeurt', $html);
			self::assertStringContainsString('Enkel stijf', $html);
			self::assertStringContainsString('Hartslagzones', $html);
			self::assertStringContainsString('page=lpt-heart-rate-zones&#038;user_id=' . $athlete_id, $html);
		}

		public function test_renders_payment_date_controls_and_marks_overdue_dates(): void
		{
			$athlete_id = self::factory()->user->create(['display_name' => 'Betaal Atleet', 'role' => 'athlete']);
			wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));

			$overdue_date = (new DateTimeImmutable('yesterday', new DateTimeZone('Europe/Amsterdam')))->format('Y-m-d');
			$payments = new UserPaymentService();
			$payments->setNextPaymentDate($athlete_id, $overdue_date);

			ob_start();
			(new UserOverviewPage(new DateFactory(), null, new Nonce(), new SchemaRepository(), new TrainingRepository(), $payments))->render();
			$html = (string) ob_get_clean();

			self::assertStringContainsString('Volgende betaling', $html);
			self::assertStringContainsString('name="action" value="lpt_save_user_payment"', $html);
			self::assertStringContainsString('name="next_payment_date"', $html);
			self::assertStringContainsString('value="' . $overdue_date . '"', $html);
			self::assertStringContainsString('is-overdue', $html);
			self::assertStringContainsString('Schuif betaaldatum vier weken op', $html);
			self::assertStringContainsString('dashicons-update', $html);
		}
	}
}
