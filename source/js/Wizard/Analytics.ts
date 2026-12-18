/**
 * Guide events for Matomo Tag Manager, pushed to its data layer (window._mtm).
 *
 * The guide changes steps without page loads, so Tag Manager cannot see them by itself. The
 * events do nothing until someone sets up a trigger for them in Tag Manager, and nothing is
 * pushed on pages without Tag Manager. Only the guide title, the question number and short
 * title, and outcomes are sent: never the visitor's own data.
 *
 * Events: guide_start, guide_question_answered, guide_result, guide_print, guide_download,
 * guide_restart. Data layer variables: guideTitle, guideQuestionNumber, guideQuestionTitle,
 * guideOutcome.
 */
export type GuideEvent =
	| 'guide_start'
	| 'guide_question_answered'
	| 'guide_result'
	| 'guide_print'
	| 'guide_download'
	| 'guide_restart';

export interface GuideEventData {
	guideQuestionNumber?: number;
	guideQuestionTitle?: string;
	guideOutcome?: string;
}

type DataLayer = { push: (entry: Record<string, unknown>) => unknown };

export class Analytics {
	private started = false;

	constructor(private readonly guideTitle: string) {}

	/** guide_start once per run, before the first answered question. */
	answered(questionNumber: number, questionTitle: string, outcome: string): void {
		if (!this.started) {
			this.started = true;
			this.track('guide_start');
		}
		this.track('guide_question_answered', {
			guideQuestionNumber: questionNumber,
			guideQuestionTitle: questionTitle,
			guideOutcome: outcome,
		});
	}

	/** A restart begins a new run, so the next answer sends guide_start again. */
	restarted(): void {
		this.started = false;
		this.track('guide_restart');
	}

	track(event: GuideEvent, data: GuideEventData = {}): void {
		const dataLayer = (window as unknown as { _mtm?: DataLayer })._mtm;
		if (typeof dataLayer?.push !== 'function') {
			return;
		}
		dataLayer.push({ event, guideTitle: this.guideTitle, ...data });
	}
}
