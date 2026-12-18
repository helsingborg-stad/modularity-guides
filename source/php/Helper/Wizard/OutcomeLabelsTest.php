<?php

declare(strict_types=1);

namespace ModularityGuides\Helper\Wizard;

use PHPUnit\Framework\TestCase;

class OutcomeLabelsTest extends TestCase
{
    private const LANG = [
        'wizard_tag_pass' => 'Continue',
        'wizard_tag_stop' => 'Stop',
        'wizard_tag_review' => 'Check',
        'wizard_outcome_stop' => 'Stops the guide',
        'wizard_outcome_stop_all' => 'Does not meet the condition',
        'wizard_outcome_review' => 'Needs to be checked',
    ];

    public function testUsesDefaultsWithoutOwnLabels(): void
    {
        $tags = OutcomeLabels::tags(['outcome_labels' => ['pass' => '', 'stop' => ' ']], self::LANG);

        static::assertSame(['text' => 'Stop', 'long' => false], $tags['stop']);
        static::assertSame('Continue', $tags['pass']['text']);
        static::assertSame(
            ['outcomeStop' => 'Stops the guide', 'outcomeReview' => 'Needs to be checked'],
            OutcomeLabels::summary([], self::LANG, false),
        );
        static::assertSame('Does not meet the condition', OutcomeLabels::summary([], self::LANG, true)['outcomeStop']);
    }

    public function testOwnLabelsWinOnAnswersAndInTheSummary(): void
    {
        $fields = ['outcome_labels' => ['stop' => 'Det här kräver oftast bygglov', 'review' => 'Ta reda på']];

        static::assertSame(['text' => 'Det här kräver oftast bygglov', 'long' => true], OutcomeLabels::tags($fields, self::LANG)['stop']);
        static::assertTrue(OutcomeLabels::tags($fields, self::LANG)['pass']['long'], 'All labels share the style');
        static::assertSame(
            ['outcomeStop' => 'Det här kräver oftast bygglov', 'outcomeReview' => 'Ta reda på'],
            OutcomeLabels::summary($fields, self::LANG, true),
        );
    }
}
