<?php

declare(strict_types=1);

namespace ModularityGuides\Helper\Wizard;

/**
 * Labels for the outcomes (Continue, Stop, Check) next to the answers and in the summary.
 * Labels from the setting "Outcome labels" win over the default texts.
 */
class OutcomeLabels
{
    /** When a label is longer than this, no label in the guide is shown in capitals, and they may wrap. */
    private const LONG = 12;

    /**
     * @return array<string, array{text: string, long: bool}> [outcome => label] for the answers
     */
    public static function tags(array $fields, array $lang): array
    {
        $texts = [];
        foreach (OptionFactory::OUTCOMES as $outcome) {
            $texts[$outcome] = self::custom($fields, $outcome) ?? (string) $lang['wizard_tag_' . $outcome];
        }
        // The same style for all labels, so "CONTINUE" is not shown next to "This usually requires …".
        $long = max(array_map(mb_strlen(...), $texts)) > self::LONG;

        return array_map(static fn(string $text): array => ['text' => $text, 'long' => $long], $texts);
    }

    /**
     * @return array{outcomeStop: string, outcomeReview: string} Labels in the summary and text export
     */
    public static function summary(array $fields, array $lang, bool $continueAfterStop): array
    {
        // "Stops the guide" would be wrong when the guide goes through all questions.
        $stop = $continueAfterStop ? $lang['wizard_outcome_stop_all'] : $lang['wizard_outcome_stop'];

        return [
            'outcomeStop' => self::custom($fields, 'stop') ?? (string) $stop,
            'outcomeReview' => self::custom($fields, 'review') ?? (string) $lang['wizard_outcome_review'],
        ];
    }

    private static function custom(array $fields, string $outcome): ?string
    {
        $label = trim((string) ($fields['outcome_labels'][$outcome] ?? ''));

        return $label !== '' ? $label : null;
    }
}
