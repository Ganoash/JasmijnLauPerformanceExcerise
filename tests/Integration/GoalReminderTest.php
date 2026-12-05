<?php
declare(strict_types=1);

namespace LauPerformanceTraining\Tests\Integration;

use LauPerformanceTraining\Repositories\GoalRepository;

if (class_exists('WP_UnitTestCase')) {
	final class GoalReminderTest extends \WP_UnitTestCase
	{
		public function test_homepage_reminder_lists_only_own_overdue_active_races_without_results(): void
		{
			$user_id = self::factory()->user->create();
			$other_user_id = self::factory()->user->create();
			wp_set_current_user($user_id);
			$_COOKIE[LOGGED_IN_COOKIE] = wp_generate_auth_cookie($user_id, time() + HOUR_IN_SECONDS, 'logged_in');

			$goals = new GoalRepository();
			$today = current_datetime();
			$create = static function (int $owner, string $name, int $days, bool $active = true, string $time = '') use ($goals, $today): int {
				return $goals->create($owner, [
					'name'        => $name,
					'goal_date'   => $today->modify("$days days")->format('Y-m-d'),
					'target_time' => '',
					'actual_time' => $time,
					'active'      => $active,
				]);
			};

			$create($user_id, 'Latere wedstrijd', -1);
			$first_id = $create($user_id, 'Vroege & snelle wedstrijd', -5);
			$create($user_id, 'Middelste wedstrijd', -3);
			$create($user_id, 'Wedstrijd op wedstrijddag', 0);
			$create($user_id, 'Toekomstige wedstrijd', 1);
			$create($user_id, 'Inactieve wedstrijd', -4, false);
			$create($user_id, 'Wedstrijd met resultaat', -6, true, '00:40:00');
			$create($other_user_id, 'Wedstrijd van iemand anders', -7);

			try {
				$this->go_to(home_url('/'));
				do_action('wp_enqueue_scripts');
				ob_start();
				do_action('wp_footer');
				$html = (string) ob_get_clean();
			} finally {
				unset($_COOKIE[LOGGED_IN_COOKIE]);
			}

			self::assertStringContainsString('Hoe gingen je wedstrijden?', $html);
			self::assertSame(
				(string) filemtime(LPT_PLUGIN_DIR . 'assets/frontend/goals.css'),
				wp_styles()->registered['lpt-goals']->ver
			);
			self::assertStringContainsString('Vroege &amp; snelle wedstrijd, Middelste wedstrijd en Latere wedstrijd', $html);
			self::assertStringContainsString("/training-goals/?edit_goal_id=$first_id#lpt-goal-form", $html);
			self::assertStringNotContainsString('Wedstrijd op wedstrijddag', $html);
			self::assertStringNotContainsString('Toekomstige wedstrijd', $html);
			self::assertStringNotContainsString('Inactieve wedstrijd', $html);
			self::assertStringNotContainsString('Wedstrijd met resultaat', $html);
			self::assertStringNotContainsString('Wedstrijd van iemand anders', $html);
		}
	}
}
