<?php
declare(strict_types=1);

namespace LauPerformanceTraining\Blocks;

use LauPerformanceTraining\Support\View;
use WP_Block;

final class ExerciseDrawBlock
{
	private const EXERCISE = 'lau-performance-training/draw-exercise';

	public function register(): void
	{
		add_action('init', [$this, 'registerBlocks']);
	}

	public function registerBlocks(): void
	{
		wp_register_script(
			'lpt-exercise-draw-editor',
			LPT_PLUGIN_URL . 'assets/blocks/exercise-draw/editor.js',
			['wp-block-editor', 'wp-blocks', 'wp-components', 'wp-data', 'wp-element'],
			LPT_VERSION,
			true
		);

		wp_register_script(
			'lpt-exercise-draw-view',
			LPT_PLUGIN_URL . 'assets/blocks/exercise-draw/view.js',
			[],
			LPT_VERSION,
			true
		);

		register_block_type(
			LPT_PLUGIN_DIR . 'assets/blocks/exercise-draw',
			['render_callback' => [$this, 'renderList']]
		);

		register_block_type(
			LPT_PLUGIN_DIR . 'assets/blocks/draw-exercise',
			['render_callback' => [$this, 'renderExercise']]
		);
	}

	/** @param array<string,mixed> $attributes */
	public function renderList(array $attributes, string $content, WP_Block $block): string
	{
		$rows = [];
		foreach ($block->inner_blocks as $child) {
			if (self::EXERCISE !== $child->name) {
				continue;
			}

			$row = $this->exerciseFields($child->attributes);
			if ('' !== $row['title']) {
				$rows[] = $row;
			}
		}

		ob_start();
		$count = $attributes['count'] ?? 3;
		View::render('frontend/exercise-draw.php', [
			'rows' => $rows,
			'instructions' => $content,
			'count' => is_int($count) && $count > 0 ? $count : 3,
			'gym_filter' => true === ($attributes['gymFilter'] ?? false),
		]);
		return (string) ob_get_clean();
	}

	/** @param array<string,mixed> $attributes */
	public function renderExercise(array $attributes, string $content): string
	{
		$exercise = $this->exerciseFields($attributes);

		ob_start();
		View::render('frontend/draw-exercise.php', ['exercise' => $exercise, 'instructions' => $content]);
		return (string) ob_get_clean();
	}

	/**
	 * @param array<string,mixed> $attributes
	 * @return array{title: string, repetitions: string, weight: string, equipment: string, anchor: string}
	 */
	private function exerciseFields(array $attributes): array
	{
		$fields = [];
		foreach (['title', 'repetitions', 'weight', 'equipment', 'anchor'] as $name) {
			$value = $attributes[$name] ?? '';
			$fields[$name] = is_string($value) ? trim($value) : '';
		}

		if (! in_array($fields['equipment'], ['outside-gym', 'gym'], true)) {
			$fields['equipment'] = '';
		}
		if (1 !== preg_match('/^oefening-[a-z0-9-]+$/D', $fields['anchor'])) {
			$fields['anchor'] = '';
		}

		return $fields;
	}
}
