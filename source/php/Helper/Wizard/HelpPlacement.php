<?php

declare(strict_types=1);

namespace ModularityGuides\Helper\Wizard;

/**
 * Where "Help with the question" is shown: a closed panel under the buttons (default), an open
 * panel, or under the question before the answers.
 */
final class HelpPlacement
{
    public const PLACEMENTS = ['collapsed', 'open', 'question'];

    public static function forStep(array $step): string
    {
        $placement = $step['help_placement'] ?? null;

        return in_array($placement, self::PLACEMENTS, true) ? (string) $placement : 'collapsed';
    }
}
