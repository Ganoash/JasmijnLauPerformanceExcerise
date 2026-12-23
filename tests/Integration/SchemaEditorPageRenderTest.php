<?php
declare(strict_types=1);

namespace LauPerformanceTraining\Tests\Integration;

use LauPerformanceTraining\Admin\SchemaEditorPage;
use LauPerformanceTraining\Activation\DatabaseInstaller;
use LauPerformanceTraining\Permissions\SchemaAccess;
use LauPerformanceTraining\Repositories\GoalRepository;
use LauPerformanceTraining\Repositories\SchemaRepository;
use LauPerformanceTraining\Repositories\TrainingRepository;
use LauPerformanceTraining\Repositories\TrainingTypeRepository;
use LauPerformanceTraining\Services\SchemaCreationService;
use LauPerformanceTraining\Services\SchemaEditorService;
use LauPerformanceTraining\Services\UserTrainingPreferenceService;
use LauPerformanceTraining\Support\DateFactory;
use LauPerformanceTraining\Support\Nonce;
use LauPerformanceTraining\Validation\DateValidator;
use LauPerformanceTraining\Validation\SchemaRequestValidator;

if (class_exists('WP_UnitTestCase')) {
	final class SchemaEditorPageRenderTest extends \WP_UnitTestCase
	{
		public function set_up(): void
		{
			parent::set_up();
			(new DatabaseInstaller())->install();
		}

		public function test_coach_notes_are_available_below_races_for_selected_week(): void
		{
			$user_id = self::factory()->user->create(['display_name' => 'Schema Athlete']);
			update_user_meta($user_id, 'lpt_coach_notes', "Privé notitie\ntweede regel");
			wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
			$_GET['user_id'] = (string) $user_id;
			$_GET['week_start_date'] = '2026-08-17';
			ob_start();
			$this->schemaEditorPage(new TrainingTypeRepository())->render();
			$html = (string) ob_get_clean();
			self::assertGreaterThan(strpos($html, 'Wedstrijden aanpassen'), strpos($html, 'lpt-notes-open'));
			self::assertStringContainsString('Privé notitie', $html);
			self::assertStringContainsString('name="action" value="lpt_save_user_notes"', $html);
			self::assertStringContainsString('name="return_week" value="2026-08-17"', $html);
		}

		public function test_schema_fields_have_labels_for_each_training_slot(): void
		{
			$user_id = self::factory()->user->create();
			wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
			$_GET['user_id'] = (string) $user_id;
			$_GET['week_start_date'] = '2026-08-17';
			ob_start();
			$this->schemaEditorPage(new TrainingTypeRepository())->render();
			$html = (string) ob_get_clean();
			self::assertStringContainsString('class="widefat striped lpt-schema-table"', $html);
			self::assertStringContainsString('for="lpt-description-0"', $html);
			self::assertStringContainsString('id="lpt-description-0"', $html);
			self::assertStringContainsString('for="lpt-primary-type-0"', $html);
			self::assertStringContainsString('for="lpt-coach-comment-0"', $html);
			self::assertStringContainsString('class="lpt-schema-save"', $html);
		}

		public function test_extra_exercises_render_as_checkboxes_for_all_training_types(): void
		{
			$user_id = self::factory()->user->create(['display_name' => 'Schema Athlete']);
			wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));

			$training_types = new TrainingTypeRepository();
			$running_id     = $this->createTrainingType($training_types, 'Duurloop', 'running');
			$strength_id    = $this->createTrainingType($training_types, 'Core stability', 'strength');
			$mobility_id    = $this->createTrainingType($training_types, 'Mobiliteit', 'strength');

			$_GET['user_id'] = (string) $user_id;
			$_GET['week_start_date'] = '2026-08-17';

			ob_start();
			$this->schemaEditorPage($training_types)->render();
			$html = (string) ob_get_clean();

			self::assertStringNotContainsString('<select multiple', $html);
			self::assertMatchesRegularExpression($this->extraExerciseCheckboxPattern($running_id), $html);
			self::assertMatchesRegularExpression($this->extraExerciseCheckboxPattern($strength_id), $html);
			self::assertMatchesRegularExpression($this->extraExerciseCheckboxPattern($mobility_id), $html);
			self::assertStringContainsString('Selecteer een of meerdere oefeningen', $html);
		}

		public function test_invalid_week_date_renders_admin_notice(): void
		{
			$user_id = self::factory()->user->create(['display_name' => 'Schema Athlete']);
			wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));

			$_GET['user_id'] = (string) $user_id;
			$_GET['week_start_date'] = '2026-02-30';

			ob_start();
			$this->schemaEditorPage(new TrainingTypeRepository())->render();
			$html = (string) ob_get_clean();

			self::assertStringContainsString('Ongeldige datum.', $html);
			self::assertStringContainsString('Schema Athlete', $html);
		}

		public function test_one_training_per_day_hides_time_of_day_labels(): void
		{
			$user_id = self::factory()->user->create(['display_name' => 'Schema Athlete']);
			wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));

			$preferences = new UserTrainingPreferenceService();
			$preferences->setTrainingsPerDay($user_id, 1);

			$_GET['user_id'] = (string) $user_id;
			$_GET['week_start_date'] = '2026-08-17';

			ob_start();
			$this->schemaEditorPage(new TrainingTypeRepository(), $preferences)->render();
			$html = (string) ob_get_clean();

			self::assertSame(7, substr_count($html, '][training_id]"'));
			self::assertStringNotContainsString('ochtend', $html);
			self::assertStringNotContainsString('middag', $html);
		}

		public function test_active_goal_overview_renders_name_and_formatted_date(): void
		{
			$user_id = self::factory()->user->create(['display_name' => 'Schema Athlete']);
			wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));

			$goals = new GoalRepository();
			$goals->create($user_id, $this->goalFields('Damloop', '2026-09-09', true));
			$goals->create($user_id, $this->goalFields('Oude wedstrijd', '2026-08-01', false));

			$_GET['user_id'] = (string) $user_id;
			$_GET['week_start_date'] = '2026-09-07';

			ob_start();
			$this->schemaEditorPage(new TrainingTypeRepository(), null, $goals)->render();
			$html = (string) ob_get_clean();

			self::assertStringContainsString('Wedstrijd', $html);
			self::assertStringContainsString('Damloop, 09 sep 2026', $html);
			self::assertStringNotContainsString('Oude wedstrijd', $html);
		}

		public function test_previous_week_description_renders_under_training_textarea(): void
		{
			$user_id = self::factory()->user->create(['display_name' => 'Schema Athlete']);
			wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));

			$schemas = new SchemaRepository();
			$trainings = new TrainingRepository();
			$schema_creation = new SchemaCreationService($schemas, $trainings, new DateFactory());
			$previous_schema_id = $schema_creation->createForUserWeek($user_id, '2026-08-10');
			$previous_training = $trainings->findBySlot($previous_schema_id, 0, TrainingRepository::TIME_MORNING);
			self::assertNotNull($previous_training);

			$trainings->updateCoachFields(
				$previous_training->id,
				[
					'description'              => "Rustige duurloop\nmet strides",
					'primary_training_type_id' => null,
					'coach_comment'            => '',
				]
			);

			$_GET['user_id'] = (string) $user_id;
			$_GET['week_start_date'] = '2026-08-17';

			ob_start();
			$this->schemaEditorPage(new TrainingTypeRepository())->render();
			$html = (string) ob_get_clean();

			self::assertStringContainsString('Vorige week', $html);
			self::assertStringContainsString("Rustige duurloop\nmet strides", $html);
		}

		public function test_coach_can_see_athlete_fitness_rating(): void
		{
			$user_id = self::factory()->user->create();
			wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));

			$schemas = new SchemaRepository();
			$trainings = new TrainingRepository();
			$schema_id = (new SchemaCreationService($schemas, $trainings, new DateFactory()))->createForUserWeek($user_id, '2026-08-17');
			$training = $trainings->findBySchema($schema_id)[0];
			$trainings->updateFeedbackFields(
				$training->id,
				[
					'actual_running_distance'  => null,
					'actual_cycling_distance'  => null,
					'actual_swimming_distance' => null,
					'execution_comment'        => '',
					'injury_comment'           => '',
					'fitness_rating'           => 8,
				]
			);

			$_GET['user_id'] = (string) $user_id;
			$_GET['week_start_date'] = '2026-08-17';

			ob_start();
			$this->schemaEditorPage(new TrainingTypeRepository())->render();
			$html = (string) ob_get_clean();

			self::assertStringContainsString('Fitheid: 8', $html);
		}

		private function schemaEditorPage(
			TrainingTypeRepository $training_types,
			?UserTrainingPreferenceService $preferences = null,
			?GoalRepository $goals = null
		): SchemaEditorPage
		{
			$schemas = new SchemaRepository();
			$trainings = new TrainingRepository();
			$date_factory = new DateFactory();
			$schema_creation = new SchemaCreationService($schemas, $trainings, $date_factory);

			return new SchemaEditorPage(
				$schemas,
				$trainings,
				$training_types,
				$schema_creation,
				new SchemaEditorService($trainings, $training_types, new SchemaAccess()),
				new SchemaRequestValidator(),
				new DateValidator(),
				$date_factory,
				new Nonce(),
				$preferences,
				$goals
			);
		}

		private function createTrainingType(
			TrainingTypeRepository $training_types,
			string $name,
			string $category
		): int {
			return $training_types->create(
				[
					'name'       => $name,
					'category'   => $category,
					'unit'       => 'kilometers',
                    'color'      => '#ffffff',
					'linked_url' => '',
					'active'     => true,
				]
			);
		}

		private function extraExerciseCheckboxPattern(int $training_type_id): string
		{
			return sprintf(
				'/<input[^>]+type="checkbox"[^>]+name="trainings\\[0\\]\\[linked_training_type_ids\\]\\[\\]"[^>]+value="%d"/s',
				$training_type_id
			);
		}

		/**
		 * @return array{name:string,description:string,goal_date:string,target_time:string,actual_time:string,active:bool}
		 */
		private function goalFields(string $name, string $date, bool $active): array
		{
			return [
				'name'        => $name,
				'description' => '',
				'goal_date'   => $date,
				'target_time' => 'Onder 45 minuten',
				'actual_time' => '',
				'active'      => $active,
			];
		}
	}
}
