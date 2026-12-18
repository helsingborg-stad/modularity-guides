import { hook } from './hooks';
import { isWorse, type Outcome, type Result, worstOutcome } from './outcome';

/**
 * Reads the visitor's answers straight from the inputs, so the DOM is the only state.
 */
export class Answers {
	constructor(private readonly questions: HTMLElement[]) {}

	get count(): number {
		return this.questions.length;
	}

	question(index: number): HTMLElement | undefined {
		return this.questions[index];
	}

	inputs(index: number): HTMLInputElement[] {
		return [...(this.questions[index]?.querySelectorAll<HTMLInputElement>(hook('outcome')) ?? [])];
	}

	checked(index: number): HTMLInputElement[] {
		return this.inputs(index).filter((input) => input.checked);
	}

	isAnswered(index: number): boolean {
		return this.checked(index).length > 0;
	}

	answeredCount(): number {
		return this.questions.filter((_, index) => this.isAnswered(index)).length;
	}

	outcomeOf(index: number): { outcome: Outcome; reason: string } {
		return worstOutcome(this.checked(index));
	}

	/**
	 * The result of all answered questions, used when the guide continues after Stop and Check.
	 * The most severe outcome wins. The reason is only given when one question has it, as the
	 * summary lists the reason of every flagged answer.
	 */
	overallResult(): Result {
		let type: Outcome = 'pass';
		const flagged: string[] = [];

		for (let index = 0; index < this.count; index++) {
			const { outcome, reason } = this.outcomeOf(index);
			if (outcome === 'pass') {
				continue;
			}
			flagged.push(reason);
			if (isWorse(outcome, type)) {
				type = outcome;
			}
		}

		return { type, reason: flagged.length === 1 ? flagged[0] : '', questionIndex: null };
	}

	labels(index: number): string[] {
		return this.checked(index).map((input) => input.dataset.jsGuideWizardLabel ?? '');
	}

	shortTitle(index: number): string {
		return this.questions[index]?.dataset.jsGuideWizardShortTitle ?? '';
	}

	isSingleChoice(index: number): boolean {
		return this.questions[index]?.dataset.jsGuideWizardType === 'radio';
	}

	/** Unchecks every answer. Change events keep toggle-key content in sync. */
	clear(): void {
		this.questions.forEach((_, index) => {
			for (const input of this.checked(index)) {
				input.checked = false;
				input.dispatchEvent(new Event('change', { bubbles: true }));
			}
		});
	}
}
