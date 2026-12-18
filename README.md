# Modularity Guides

Addon for Modularity for creating guides

## How a guide works

Guides are shown **step by step**: one question at a time, with a progress sidebar and a summary page.

- **Questions:** every step that contains a *Checkboxes* layout becomes a question.
  Text, modal text and related guides in the same step are shown under the answers (they still
  react to toggle keys).
- **Summary content:** *Content* on the *Summary page* tab (for example a todo list or what to do
  next) is shown under the answers, filtered by the visitor's answers. Steps without answer options
  are also shown there (that is where older guides kept it; the migration moves them).
- **Guides without questions:** if no step has answer options, the content is shown as it is,
  without the step by step frame.
- **Per step:** *Short title* (sidebar and summary), *Icon* (Material Symbols name), *Description*,
  *Help text* and *Answers*: one answer (radio buttons) or several answers (checkboxes, default).
  *Help text placement*: a closed panel under the buttons (default), an open panel, or under the
  question before the answers.
- **Per answer:** *Description* and *Outcome*:
  - *Continue to next question* (default): the visitor continues.
  - *Stop the guide*: the guide ends and the summary shows the *Reason*.
  - *Needs to be checked*: as stop, but presented as something to look into, e.g. "I don't know".

  *Show when* on an answer: it is only shown when the visitor has chosen one of the selected
  answers in an earlier question, e.g. "Higher than 4 metres" only inside a detailed plan. A hidden
  answer cannot be chosen, and it is cleared if the visitor changes the earlier answer.

  With several answers, the most severe outcome wins (stop before check before continue).
  With the setting *Go through all questions* (off by default), Stop and Check do not end the
  guide: the visitor answers every question, and the summary shows the most severe outcome and the
  reason of every answer that stops or needs to be checked. Changing an answer from the summary
  leads straight back to it.
  Outcome tags are only shown on questions where an answer can end the guide.
  *Outcome labels* (Settings) replace the default labels Continue, Stop and Check next to the
  answers and in the summary, e.g. "This usually requires a building permit". When a label is long,
  no label is shown in capitals.
  The setting *Show outcomes on answers* (on by default) hides the tags; the note under the answers
  is then neutral, and the outcome is only shown on the summary page.
- **Summary page:** titles and texts for each outcome and a notice. Empty fields use default texts.
  Visitors can edit answers, print/save as PDF, save their answers as a text file or start over.
  Nothing is sent or stored.

## Statistics (Matomo Tag Manager)

The guide changes steps without page loads, so it pushes events to Matomo Tag Manager's data
layer (`window._mtm`). They do nothing until a trigger is set up in Tag Manager, and nothing is
pushed on pages without Tag Manager. No answers typed by the visitor are sent, only:

| Event | When | Data layer variables |
| --- | --- | --- |
| `guide_start` | first answered question (again after *Start over*) | `guideTitle` |
| `guide_question_answered` | *Continue* on a question | `guideTitle`, `guideQuestionNumber`, `guideQuestionTitle`, `guideOutcome` |
| `guide_result` | the summary is reached | `guideTitle`, `guideOutcome`, and the question that stopped the guide |
| `guide_print`, `guide_download` | *Print* / *Save answers as text* | `guideTitle`, `guideOutcome` |
| `guide_restart` | *Start over* | `guideTitle` |

`guideOutcome` is `pass`, `stop` or `review`. In Tag Manager, use a *Custom Event* trigger per
event and *Data-Layer* variables for the values, e.g. a Matomo event tag with category
`{{guideTitle}}`, action `guide_result` and name `{{guideOutcome}}`.

## Editing a guide

The edit screen has three tabs: **Questions**, **Summary page** and **Settings**.

- Questions start collapsed (showing their title). Short title, icon, description and help text are
  under *More settings*.
- *Summary page → Content* holds sections shown under the answers: a title, a description and
  text, modal texts, a todo list or related guides.
- Answers are added with *Answers and content → Answer options*.
- *Show when* on tips, modal texts, todo items and related guides lists the guide's answers: the
  content is shown when the visitor chooses any of them. It is stored as toggle keys, so the toggle
  engine and the e-mail export work as before. The list is filled from the saved guide, so save
  once after adding new answers.
- Answers get a toggle key automatically when it is empty. A question's toggle keys, relations and
  the old toggle key fields are only shown when its *Show advanced fields* switch is on (for AND/NOT
  expressions such as `a+b` or `a-b`). They are hidden visually, so their values are always saved.

## Migrating from the accordion mode

Earlier versions showed guides as an accordion. Existing guides work in the step by step mode
without changes, but run the migration once per site after deploying:

```bash
wp modularity-guides migrate-to-wizard --dry-run --url=https://example.com
wp modularity-guides migrate-to-wizard --url=https://example.com
```

It sets *several answers* explicitly on every question, removes accordion-only data
(`display_mode`, the unused *Required* flag on checkboxes), moves steps without answer options to
*Summary page → Content* (they were already shown on the summary page, so guides look the same)
and lists what editors should review: guides without questions and checkboxes that used to be
required.

## Development

```bash
composer install
npm ci
npm run build
```

### Tests and linting

```bash
vendor/bin/phpunit
npx jest
vendor/bin/mago lint source/php
npx biome lint ./source
```

### Translations

Run `languages/localize.sh` after changing strings (make-pot, update-po, make-mo).
Texts with numbers in the step by step script are prepared server side with `_n_noop()`,
so add plural forms in the `.po` file rather than in TypeScript.

### Styling

`source/sass/_wizard.scss` lives in the theme's `plugin` cascade layer and is built on the design
system tokens (`--space`, `--border-radius`, `--font-size-*`, `--color--*` …). Every token can be
overridden for the guide only with `--mod-guide-wizard--<token>`, e.g.
`--mod-guide-wizard--space: 0.75`. The layout uses container queries on the module, so it adapts
to the width of the page area it is placed in.

### Script

`source/js/Wizard/` holds the step by step script: `GuideWizard` (navigation), `Answers` (reads the
inputs), `Sidebar`, `Summary`, `TextExport`, `Toast` and small helpers.
