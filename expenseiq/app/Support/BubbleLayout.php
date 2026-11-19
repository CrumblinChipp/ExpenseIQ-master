<?php

namespace App\Support;

/**
 * Places circles ("bubbles") so they cluster together without overlapping,
 * like the expense breakdown in the dashboard design.
 *
 * Bubble AREA is proportional to the value (radius = sqrt), but very small values are
 * given a minimum size so they stay visible. The exact percentage is printed on the bubble.
 *
 * Input:  [['name' => 'Food', 'value' => 1200.0, 'percent' => 40.0], ...]  (any extra keys are kept)
 * Output: ['bubbles' => [... + 'cx', 'cy', 'r'], 'viewBox' => '0 0 W H']
 *
 * It is plain PHP on purpose: Livewire re-renders the SVG whenever the numbers change,
 * so no chart library or JavaScript is needed.
 */
class BubbleLayout
{
    public static function pack(
        array $items,
        float $maxRadius = 50,
        float $gap = 1.5,
        float $pad = 2,
    ): array {
        $items = array_values(array_filter($items, fn ($item) => ($item['value'] ?? 0) > 0));

        if ($items === []) {
            return ['bubbles' => [], 'viewBox' => '0 0 100 100'];
        }

        // Biggest first: it sits in the middle and the smaller ones gather around it.
        usort($items, fn ($a, $b) => $b['value'] <=> $a['value']);

        $largest = $items[0]['value'];
        $placed  = [];

        foreach ($items as $item) {
            $radius = max($maxRadius * 0.32, sqrt($item['value'] / $largest) * $maxRadius);

            [$x, $y] = self::findSpot($placed, $radius, $gap);

            $placed[] = $item + ['r' => $radius, 'cx' => $x, 'cy' => $y];
        }

        // Shift everything so the group starts at (pad, pad), then size the viewBox to fit it.
        $minX = min(array_map(fn ($b) => $b['cx'] - $b['r'], $placed));
        $minY = min(array_map(fn ($b) => $b['cy'] - $b['r'], $placed));
        $maxX = max(array_map(fn ($b) => $b['cx'] + $b['r'], $placed));
        $maxY = max(array_map(fn ($b) => $b['cy'] + $b['r'], $placed));

        $bubbles = array_map(function ($b) use ($minX, $minY, $pad) {
            $b['cx'] = round($b['cx'] - $minX + $pad, 2);
            $b['cy'] = round($b['cy'] - $minY + $pad, 2);
            $b['r']  = round($b['r'], 2);

            return $b;
        }, $placed);

        $width  = round($maxX - $minX + 2 * $pad, 2);
        $height = round($maxY - $minY + 2 * $pad, 2);

        return [
            'bubbles' => $bubbles,
            'viewBox' => "0 0 {$width} {$height}",
        ];
    }

    /**
     * The free position closest to the first bubble's centre.
     * Walks outwards in rings and tries a point every 10 degrees on each ring.
     *
     * @return array{0: float, 1: float}
     */
    private static function findSpot(array $placed, float $radius, float $gap): array
    {
        if ($placed === []) {
            return [0.0, 0.0];
        }

        for ($distance = 0; $distance <= 400; $distance++) {
            for ($angle = -30; $angle < 330; $angle += 10) {
                $x = $distance * cos(deg2rad($angle));
                $y = $distance * sin(deg2rad($angle));

                if (! self::collides($placed, $x, $y, $radius, $gap)) {
                    return [$x, $y];
                }
            }
        }

        return [0.0, 0.0]; // cannot happen with a handful of bubbles
    }

    private static function collides(array $placed, float $x, float $y, float $radius, float $gap): bool
    {
        foreach ($placed as $other) {
            if (hypot($x - $other['cx'], $y - $other['cy']) < $radius + $other['r'] + $gap - 0.001) {
                return true;
            }
        }

        return false;
    }
}