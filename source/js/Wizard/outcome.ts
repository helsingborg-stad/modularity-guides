import type { WizardStrings } from './strings';

export type Outcome = 'pass' | 'stop' | 'review';

export interface Result {
	type: Outcome;
	reason: string;
	/** The question that ended the guide, or null when every question was passed. */
	questionIndex: number | null;
}

export const OUTCOMES: Outcome[] = ['pass', 'stop', 'review'];

const WEIGHT: Record<Outcome, number> = { pass: 0, review: 1, stop: 2 };

export const NOTE_KEY: Record<Outcome, keyof WizardStrings> = {
	pass: 'notePass',
	stop: 'noteStop',
	review: 'noteReview',
};

/** Notes when the guide continues after Stop and Check ("Go through all questions"). */
export const CONTINUE_NOTE_KEY: Record<Outcome, keyof WizardStrings> = {
	pass: 'notePass',
	stop: 'noteStopContinue',
	review: 'noteReviewContinue',
};

export const LABEL_KEY: Record<Exclude<Outcome, 'pass'>, keyof WizardStrings> = {
	stop: 'outcomeStop',
	review: 'outcomeReview',
};

export const toOutcome = (value: string | null | undefined): Outcome =>
	value === 'stop' || value === 'review' ? value : 'pass';

export const isWorse = (outcome: Outcome, than: Outcome): boolean => WEIGHT[outcome] > WEIGHT[than];

/**
 * The most severe outcome among the given inputs wins (stop > review > pass).
 */
export function worstOutcome(inputs: HTMLInputElement[]): { outcome: Outcome; reason: string } {
	return inputs.reduce(
		(worst, input) => {
			const outcome = toOutcome(input.dataset.jsGuideWizardOutcome);
			return WEIGHT[outcome] > WEIGHT[worst.outcome]
				? { outcome, reason: input.dataset.jsGuideWizardReason ?? '' }
				: worst;
		},
		{ outcome: 'pass' as Outcome, reason: '' },
	);
}
