<?php

declare(strict_types=1);

namespace ModularityGuides\Helper\Wizard;

use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class ViewModelTest extends TestCase
{
    private function create(array $fields): array
    {
        $viewModel = new ViewModel(new FakeWpService([
            'escHtml' => static fn(string $text): string => $text,
            'wpStripAllTags' => strip_tags(...),
            'translateNoopedPlural' => static fn(array $noop): string => $noop['plural'],
        ]));

        $lang = [
            'wizard_question_x_of_y' => 'Question %1$s of %2$s',
            'wizard_show_summary' => 'Show summary',
            'wizard_continue' => 'Continue',
            'wizard_stopped_at' => '%s',
            'wizard_answered' => ['singular' => '%s', 'plural' => '%s'],
            'wizard_remaining' => ['singular' => '%s', 'plural' => '%s'],
        ];
        foreach (['pass', 'stop', 'review'] as $type) {
            $lang['wizard_' . $type . '_title'] = 'Default ' . $type . ' title';
            $lang['wizard_' . $type . '_text'] = 'Default ' . $type . ' text';
            $lang['wizard_' . $type . '_all_title'] = 'All ' . $type . ' title';
            $lang['wizard_' . $type . '_all_text'] = 'All ' . $type . ' text';
        }
        foreach (['summary', 'choose_one', 'choose_many', 'saved_answer', 'note_pass', 'note_stop', 'note_review',
            'your_answers', 'edit', 'not_answered', 'outcome_stop', 'outcome_review', 'created', 'download_done', 'note_chosen',
            'note_stop_continue', 'note_review_continue', 'outcome_stop_all', 'tag_pass', 'tag_stop', 'tag_review'] as $key) {
            $lang['wizard_' . $key] = $key;
        }

        return $viewModel->create($fields, $lang, 12, '<em>Guide</em>');
    }

    private function question(string $title, string $description = ''): array
    {
        return [
            'title' => $title,
            'description' => $description,
            'content' => [['acf_fc_layout' => 'checkboxes', 'checkboxes' => [['label' => 'A'], ['label' => 'B', 'outcome' => 'stop']]]],
        ];
    }

    public function testOutcomesAreShownOnAnswersByDefault(): void
    {
        $result = $this->create(['steps' => [$this->question('First')]]);

        static::assertTrue($result['questions'][0]['showTags']);
        static::assertFalse($result['script']['hideOutcomes']);
    }

    public function testOutcomesCanBeHiddenOnAnswers(): void
    {
        $result = $this->create(['show_outcome_tags' => false, 'steps' => [$this->question('First')]]);

        static::assertFalse($result['questions'][0]['showTags']);
        static::assertTrue($result['script']['hideOutcomes']);
        static::assertSame('stop', $result['questions'][0]['content'][0]['wizard_options'][1]['outcome'], 'Outcomes still apply');
    }

    public function testSplitsQuestionsAndSummaryContent(): void
    {
        $result = $this->create(['steps' => [
            $this->question('First', 'Hint'),
            ['title' => 'Todo', 'content' => [['acf_fc_layout' => 'todo']]],
            $this->question('Second'),
        ]]);

        static::assertSame('mod-guide-wizard-12', $result['id']);
        static::assertSame('Guide', $result['plainTitle']);
        static::assertSame(['First', 'Second'], array_column($result['questions'], 'title'));
        static::assertSame(['Todo'], array_column($result['summarySteps'], 'title'));
        static::assertTrue($result['hasQuestions']);
    }

    public function testAddsPositionDependentPresentation(): void
    {
        [$first, $second] = $this->create(['steps' => [$this->question('First', 'Hint'), $this->question('Second')]])['questions'];

        static::assertSame('Question 1 of 2 · First', $first['eyebrow']);
        static::assertSame('Continue', $first['nextLabel']);
        static::assertSame('Show summary', $second['nextLabel']);
        static::assertSame('mod-guide-wizard-12-q0-hint', $first['hintId']);
        static::assertSame('', $second['hintId']);
        static::assertArrayNotHasKey('hidden', $first['attributes']);
        static::assertSame('hidden', $second['attributes']['hidden']);
    }

    public function testResultsUseSummaryPageTextsWithDefaultFallback(): void
    {
        $result = $this->create(['steps' => [], 'summary_page' => ['stop_title' => 'Custom stop', 'notice' => ' Notice ']]);
        $results = array_column($result['results'], null, 'type');

        static::assertSame('Custom stop', $results['stop']['title']);
        static::assertSame('danger', $results['stop']['noticeType']);
        static::assertSame('Default pass title', $results['pass']['title']);
        static::assertStringContainsString('Default review text', $results['review']['messageHtml']);
        static::assertSame('Notice', $result['notice']);
    }

    public function testStopsAtTheFirstStopOrCheckByDefault(): void
    {
        $result = $this->create(['steps' => [$this->question('First')]]);

        static::assertFalse($result['script']['continueAfterStop']);
        static::assertSame('outcome_stop', $result['script']['outcomeStop']);
        static::assertSame('Default stop title', $result['results'][1]['title']);
    }

    public function testCanGoThroughAllQuestions(): void
    {
        $result = $this->create([
            'continue_after_stop' => true,
            'summary_page' => ['review_title' => 'Own review title'],
            'steps' => [$this->question('First')],
        ]);

        static::assertTrue($result['script']['continueAfterStop']);
        static::assertSame('note_stop_continue', $result['script']['noteStopContinue']);
        static::assertSame('outcome_stop_all', $result['script']['outcomeStop']);
        static::assertSame('Default pass title', $result['results'][0]['title']);
        static::assertSame('All stop title', $result['results'][1]['title']);
        static::assertStringContainsString('All stop text', $result['results'][1]['messageHtml']);
        static::assertSame('Own review title', $result['results'][2]['title'], 'Texts on the summary page tab still win');
        static::assertSame('tag_stop', $result['tagLabels']['stop']['text']);
    }

    public function testHandlesMissingSteps(): void
    {
        $result = $this->create([]);

        static::assertSame([], $result['questions']);
        static::assertSame([], $result['summarySteps']);
        static::assertFalse($result['hasQuestions']);
        static::assertSame(['0'], $result['script']['answered']);
    }
}
