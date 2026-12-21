# Moodle Revision Cards

Revision card quiz skin for Moodle, built for the **Revize 365** GCSE revision site.

Quiz questions and answers are presented as revision cards. A student clicks an answer, it is checked immediately, feedback is shown, and the next card appears automatically. The skin is built on the existing Kahoot-style quiz plugin (`local_kahootquiz`) and adds a separate **Revision Cards** quiz setting.

> Status: requirements and design agreed (December 2026). No code yet.

## Why this approach

Options considered: a quiz skin, a custom revision card activity linked to the glossary, and Lesson-based cards (Lesson questions sit outside the question engine). A quiz skin was chosen because it:

- reuses question banks, tags, random question selection and the quiz engine
- keeps per-question attempt data, so it can feed the topic gap analysis report and the Kwizoodle leaderboard
- needs no new activity type to maintain across ~100 Moodle sites

A custom activity (for example spaced prioritisation of weak cards) stays a possible later phase, built on the question engine rather than Lesson.

## Requirements

### R1. Quiz setting
- R1.1 Add a **Revision Cards** checkbox to the quiz settings, separate from the Kahoot-style options.
- R1.2 When enabled, the quiz attempt page renders each question as a revision card, with the four answer options also presented as cards.
- R1.3 Revision Cards and Kahoot style should not be enabled together (to be decided: mutually exclusive, or Revision Cards takes precedence).

### R2. Fixed behaviour (not user options)
When Revision Cards is on, the following are always applied and are not exposed as settings:
- R2.1 Automatic checking when the student selects a response.
- R2.2 Immediate feedback.
- R2.3 Automatic advance to the next card.
- R2.4 The quiz question behaviour is forced to immediate feedback, and "during the attempt" review options are limited accordingly (as for the Kahoot-style setting).

### R3. Question types
- R3.1 Multiple choice (including images on options, shuffled answers) is the primary card type.
- R3.2 True/false should work.
- R3.3 Other question types (for example short answer for "what key term is being described") may be used for harder cards. Scope to be confirmed per phase.

### R4. Course structure
- R4.1 One revision card quiz per topic in the course.
- R4.2 Quizzes sit at the top of the course, set to available but not shown on the course page.
- R4.3 A small text and media area (label) is the entry point, linking to each topic's card quiz.
- R4.4 Each quiz uses random questions (for example 10 cards) drawn from the topic's question bank category or tag.
- R4.5 Quiz overall feedback gives students links to retry the same card set or try another.

### R5. Content sources
- R5.1 Cards are ordinary question bank questions, so they inherit existing categories, numbering and tags.
- R5.2 The glossary can be the authoring source for key term and definition cards, using the Glossary export to quiz plugin ([MoodleDocs](https://docs.moodle.org/503/en/Glossary_export_to_quiz)). Exported questions become normal bank questions and are then managed there. Distractor quality must be checked before relying on this.

### R6. Integration
- R6.1 Revision card attempts must be recorded as normal quiz attempts so the **topic gap analysis report** plugin can include revision card activity.
- R6.2 Revision card activity should feed the **Kwizoodle leaderboard** plugin.
- R6.3 Teachers can see engagement and which cards and topics students get wrong, using the existing reports.

### R7. Quality
- R7.1 Works on Moodle 5.x (tested on 5.2) and across the multi-tenant platform.
- R7.2 Accessible: sufficient contrast, not reliant on colour alone, respects reduced motion, keyboard operable.
- R7.3 Styling is CSS/JS layered on core question rendering, with no fork of `qtype_multichoice`, to keep upgrades cheap.
- R7.4 No student data leaves the site.

## Technical notes

- Builds on `local_kahootquiz`: per-quiz setting stored in the plugin's table, body class to scope the CSS (for example `body.revisioncards-mode`), JS for auto-check and auto-advance.
- On this Moodle build multichoice answers have no `<label>`. The input is linked through `aria-labelledby` to a sibling `div[data-region="answer-label"]`. True/false uses a plain `<label>`.
- "Hidden but available" in Moodle means visible, but not shown on the course page.
- A card flip animation on answering is a design goal; it must respect `prefers-reduced-motion`.

## Roadmap

1. **Phase 1, pilot:** Revision Cards setting, card styling, auto-check and advance. Three topics. Test distractor quality from glossary export with real students.
2. **Phase 2:** Entry point label template, quiz feedback links, topic gap analysis and leaderboard integration verified.
3. **Phase 3:** Harder card types (typed answer), card flip animation, accessibility pass.
4. **Later, if needed:** a custom activity for weak-card prioritisation and a topic picker, built on the question engine.

## Open questions

- Should Revision Cards and Kahoot style be mutually exclusive?
- Does the glossary export produce usable distractors, or will MCQs be hand-written?
- How many topics per course? Many topics may justify a picker earlier.
- Is spaced prioritisation a launch requirement or a later upgrade?
- Single plugin (extend `local_kahootquiz`) or a separate plugin that shares its code?

## Related projects

- `local_kahootquiz`: Kahoot-style quiz skin (base for this work)
- Topic gap analysis report plugin (`quiz_gaps`)
- Kwizoodle Leaderboard block

## Licence

MIT. See [LICENSE](LICENSE).
