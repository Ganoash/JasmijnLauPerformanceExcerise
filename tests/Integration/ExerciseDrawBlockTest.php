<?php
declare(strict_types=1);

namespace LauPerformanceTraining\Tests\Integration;

if (class_exists('WP_UnitTestCase')) {
	final class ExerciseDrawBlockTest extends \WP_UnitTestCase
	{
		public function test_table_and_choice_metadata_come_from_the_exercise_blocks(): void
		{
			$html = do_blocks(<<<'HTML'
<!-- wp:lau-performance-training/exercise-draw -->
<!-- wp:lau-performance-training/draw-exercise {"title":"Calf raise & hold","repetitions":"3 × 10","weight":"6 kg","equipment":"outside-gym","anchor":"oefening-hold"} -->
<!-- wp:paragraph -->
<p>Kom rustig omhoog.</p>
<!-- /wp:paragraph -->
<!-- /wp:lau-performance-training/draw-exercise -->
<!-- wp:lau-performance-training/draw-exercise {"title":"Leg press","equipment":"gym","anchor":"oefening-press"} /-->
<!-- wp:lau-performance-training/draw-exercise {"title":"Nieuwe oefening","anchor":"oefening-nieuw"} /-->
<!-- /wp:lau-performance-training/exercise-draw -->
HTML);

			self::assertStringContainsString('Kies 3 oefeningen', $html);
			self::assertStringContainsString('Stel je training samen', $html);
			self::assertLessThan(strpos($html, '<table'), strpos($html, 'data-lpt-picker'));
			self::assertLessThan(strpos($html, 'data-lpt-instructions'), strpos($html, '</table>'));
			self::assertStringNotContainsString('data-lpt-gym', $html);
			self::assertStringContainsString('<td role="columnheader"><strong>Oefening</strong></td>', $html);
			self::assertStringContainsString('<td role="rowheader">1. Calf raise &amp; hold</td>', $html);
			self::assertStringContainsString('<td role="rowheader">2. Leg press</td>', $html);
			self::assertStringContainsString('<td>3 × 10</td>', $html);
			self::assertStringContainsString('<td>6 kg</td>', $html);
			self::assertStringContainsString('id="oefening-hold" data-lpt-equipment="outside-gym"', $html);
			self::assertStringContainsString('id="oefening-press" data-lpt-equipment="gym"', $html);
			self::assertStringContainsString('id="oefening-nieuw" data-lpt-equipment=""', $html);
			self::assertStringContainsString('>Kom rustig omhoog.</p>', $html);
		}

		public function test_draw_can_have_a_gym_filter_and_a_custom_count(): void
		{
			$html = do_blocks('<!-- wp:lau-performance-training/exercise-draw {"count":1,"gymFilter":true} /-->');

			self::assertStringContainsString('data-lpt-exercise-draw="1"', $html);
			self::assertStringContainsString('data-lpt-gym', $html);
			self::assertStringContainsString('Ik ben in de gym', $html);
			self::assertStringContainsString('Kies 1 oefening</button>', $html);
		}

		public function test_warmup_uses_custom_text_and_keeps_excluded_exercises_in_the_table(): void
		{
			$html = do_blocks(<<<'HTML'
<!-- wp:lau-performance-training/exercise-draw {"pickerTitle":"Warming-up voor krachttraining","pickerDescription":"Alleen voor de warming-up bij krachttraining.","gymFilter":true,"filterLabel":"Ik heb een Swiss ball"} -->
<!-- wp:lau-performance-training/draw-exercise {"title":"Plank circles","repetitions":"3 × 30 sec","equipment":"gym","anchor":"oefening-circles"} /-->
<!-- wp:lau-performance-training/draw-exercise {"title":"Jumping split squats","repetitions":"Overslaan in wedstrijdweken","includeInDraw":false,"anchor":"oefening-squats"} -->
<!-- wp:paragraph -->
<p>De oorspronkelijke uitleg blijft zichtbaar.</p>
<!-- /wp:paragraph -->
<!-- /wp:lau-performance-training/draw-exercise -->
<!-- /wp:lau-performance-training/exercise-draw -->
HTML);

			self::assertStringContainsString('Warming-up voor krachttraining</h2>', $html);
			self::assertStringContainsString('Alleen voor de warming-up bij krachttraining.</p>', $html);
			self::assertStringContainsString('Ik heb een Swiss ball</span>', $html);
			self::assertStringContainsString('data-lpt-equipment="gym">', $html);
			self::assertStringContainsString('id="oefening-squats" data-lpt-equipment="" data-lpt-excluded', $html);
			self::assertStringContainsString('2. Jumping split squats</td>', $html);
			self::assertStringContainsString('De oorspronkelijke uitleg blijft zichtbaar.</p>', $html);
			self::assertStringNotContainsString('<strong>Gewicht</strong>', $html);
		}

		public function test_blank_custom_text_uses_the_existing_defaults(): void
		{
			$html = do_blocks('<!-- wp:lau-performance-training/exercise-draw {"pickerTitle":" ","pickerDescription":" ","gymFilter":true,"filterLabel":" "} /-->');

			self::assertStringContainsString('Stel je training samen</h2>', $html);
			self::assertStringContainsString('Ik ben in de gym</span>', $html);
			self::assertStringNotContainsString('lpt-exercise-picker__description', $html);
		}
	}
}
