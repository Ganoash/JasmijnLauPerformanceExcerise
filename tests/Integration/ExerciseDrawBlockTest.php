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
	}
}
