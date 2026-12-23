# Moodle Revision Cards

Revision card quiz skin for Moodle, built for the **Revize 365** GCSE revision site.

Quiz questions and answers are presented as revision cards. A student clicks an answer, it is checked immediately, feedback is shown, and the next card appears automatically. It is a **separate plugin** (working name `local_revisioncards`) that adds a **Revision Cards** quiz setting. It reuses the approach proven in the Kahoot-style quiz plugin (`local_kahootquiz`) but does not depend on it.

> Status: **alpha 0.1.0** (December 2026). The plugin code is in [`revisioncards/`](revisioncards/). It has passed PHP, JS and XML syntax checks and a visual check of the CSS on mock markup. It has **not yet been installed or tested in Moodle**.

## Install (sandbox only)

**Do not use GitHub's "Download ZIP".** It wraps the whole repo in a `Moodle-Revision-Cards-main` folder, so Moodle cannot find `version.php` and reports that it cannot detect the plugin type. Use the ready-made zip in [`releases/`](releases/) (or run `./build.sh`), which has `revisioncards/` as its only top-level folder.

1. Site administration > Plugins > Install plugins, upload `releases/local_revisioncards_0.2.0.zip` (it should be detected as a local plugin), or copy the `revisioncards` folder to `local/revisioncards` in the Moodle code directory (the folder name must be exactly `revisioncards`).
2. Visit Site administration > Notifications to install.
3. Edit a quiz. In the **Revision cards** section, tick **Revision cards** and save.
4. Set the quiz layout to one question per page (the form warns if not).

Site administration > Plugins > Local plugins > Revision cards sets the delay before the next card (default 3000 ms).

## What alpha 0.1.0 does

- Adds the **Revision Cards** checkbox to the quiz settings form.
- When on: forces immediate feedback, shows whether correct, specific feedback, right answer and general feedback during the attempt (hides marks), and turns Kahoot style off for that quiz.
- Cards (0.2.0): each question is ONE A6 landscape card (148 x 105 mm) sitting on a deck (two more card edges behind it). The question is at the top; the answers are a fixed two-column grid of equal-size Kahoot-palette tiles filling the card; after checking, feedback appears on the card, the card border and a Correct / Incorrect strip along the bottom show the result, and a "Card 3 of 10" progress bar sits above the deck. Right and wrong never rely on colour alone (ring plus tick or cross badge).
- Auto-check on selection (radio and true/false; checkbox questions once the right number are chosen), then auto-advance after the delay.
- Reduced motion and keyboard focus styles included.
- Multiple choice and true/false only.

## Known limitations and to verify on the sandbox

- Auto-check/advance JS is carried over from `local_kahootquiz` and the form wiring follows its pattern, but this is a new plugin and needs real testing, especially: the quiz form section, saving, the Kahoot mutual exclusion, and the last card moving to the summary page.
- The correct answer card is not highlighted if the student chose wrongly; only the "The correct answer is" text shows. Highlighting it needs matching on that text (next step).
- From 0.1.4 the setting is included in backup and restore (`revisioncards/backup/moodle2/`), which is how Moodle duplicates activities, so it should survive duplicating a quiz, course backup/restore, course copy and import. **Written from Moodle's documented plugin backup pattern and not yet run.** Test on the sandbox: (1) duplicate a revision cards quiz and check the copy has the setting on; (2) back up and restore a course; (3) take a normal course backup to confirm backups still work. If backups fail after installing, delete the two files in `backup/moodle2/` and tell me the error.
- Review options for the during-attempt feedback (including showing the right answer and general feedback) are a product decision to confirm.
- Kwizoodle and the gap report have not been checked for recognising these quizzes.
- Plugin name `local_revisioncards` is provisional.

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
- R1.3 Revision Cards and Kahoot style are mutually exclusive on a quiz. Enabling one must disable the other, so their CSS and JS never clash.
- R1.4 Delivered as its own plugin, versioned independently of `local_kahootquiz`.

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
- R6.4 The gap analysis report and Kwizoodle currently assume Kahoot-style quizzes. They must be checked and, if needed, changed so that revision card quizzes also qualify (detect either plugin, or any quiz).
- R6.3 Teachers can see engagement and which cards and topics students get wrong, using the existing reports.

### R7. Quality
- R7.1 Works on Moodle 5.x (tested on 5.2) and across the multi-tenant platform.
- R7.2 Accessible: sufficient contrast, not reliant on colour alone, respects reduced motion, keyboard operable.
- R7.3 Styling is CSS/JS layered on core question rendering, with no fork of `qtype_multichoice`, to keep upgrades cheap.
- R7.4 No student data leaves the site.

## Technical notes

- Separate plugin, same pattern as `local_kahootquiz`: per-quiz setting stored in the plugin's own table, body class to scope the CSS (for example `body.revisioncards-mode`), JS for auto-check and auto-advance. The proven auto-check and advance JS is copied initially. If duplication hurts later, extract a small shared helper plugin.
- Keep coding conventions and table naming aligned with `local_kahootquiz` so a later merge or shared helper stays possible.
- Plugin name `local_revisioncards` is provisional. Moodle's frankenstyle name must be settled before first release.
- On this Moodle build multichoice answers have no `<label>`. The input is linked through `aria-labelledby` to a sibling `div[data-region="answer-label"]`. True/false uses a plain `<label>`.
- "Hidden but available" in Moodle means visible, but not shown on the course page.
- A card flip animation on answering is a design goal; it must respect `prefers-reduced-motion`.

## Outline CSS: revision card skin

> Superseded in 0.2.0 by the single-card layout in `revisioncards/styles/revisioncards.css`. The outline below is kept as the original starting point; its look (blue border, layered shadow) carries into the card.

Starting point for the card look. It will be scoped under the plugin's body class and applied to the question and each answer option.

```css
.revision-card {
  background-color: #e8effc;
  border: 5px solid #6495ed;
  border-radius: 5px;
  padding: 1.25rem 1.5rem;
  color: #1e293b;
  cursor: pointer;
  user-select: none;

  /* Layered soft shadow for a subtle 3D depth effect */
  box-shadow:
    0 6px 14px -2px rgba(30, 58, 138, 0.14),
    0 2px 4px -1px rgba(30, 58, 138, 0.08),
    inset 0 1px 0 rgba(255, 255, 255, 0.65);

  transition:
    transform 180ms cubic-bezier(0.22, 1, 0.36, 1),
    box-shadow 180ms cubic-bezier(0.22, 1, 0.36, 1),
    border-color 180ms ease;
}

.revision-card:hover,
.revision-card:focus-visible {
  transform: translateY(-4px);
  border-color: #4f81e5;
  box-shadow:
    0 14px 24px -4px rgba(30, 58, 138, 0.2),
    0 4px 8px -2px rgba(30, 58, 138, 0.1),
    inset 0 1px 0 rgba(255, 255, 255, 0.8);
  outline: none;
}

.revision-card:active {
  transform: translateY(-1px) scale(0.995);
  box-shadow:
    0 4px 10px -2px rgba(30, 58, 138, 0.16),
    0 1px 3px rgba(30, 58, 138, 0.1),
    inset 0 1px 0 rgba(255, 255, 255, 0.5);
}
```

Notes for the build (not yet in the CSS above):
- `outline: none` on focus removes the default focus ring, and the border colour change alone is a weak indicator. Add a clear visible focus style (R7.2).
- Add a `prefers-reduced-motion: reduce` rule that disables the transforms and transitions (R7.2).
- Need distinct states for selected, correct and incorrect (not colour alone, so add an icon or text), and a disabled look after the answer is checked.
- Text `#1e293b` on `#e8effc` has strong contrast. Re-check contrast for any new state colours.
- `user-select: none` suits answer cards but should not apply to the question text or feedback, so students can still copy or have it read aloud.

## Roadmap

1. **Phase 1, pilot:** Revision Cards setting, card styling, auto-check and advance. Three topics. Test distractor quality from glossary export with real students.
2. **Phase 2:** Entry point label template, quiz feedback links, topic gap analysis and leaderboard integration verified.
3. **Phase 3:** Harder card types (typed answer), card flip animation, accessibility pass.
4. **Later, if needed:** a custom activity for weak-card prioritisation and a topic picker, built on the question engine.

## Open questions

- Final plugin name (`local_revisioncards` is provisional).
- How should the gap analysis report and Kwizoodle detect revision card quizzes?
- Does the glossary export produce usable distractors, or will MCQs be hand-written?
- How many topics per course? Many topics may justify a picker earlier.
- Is spaced prioritisation a launch requirement or a later upgrade?

## Related projects

- `local_kahootquiz`: Kahoot-style quiz skin (base for this work)
- Topic gap analysis report plugin (`quiz_gaps`)
- Kwizoodle Leaderboard block

## Licence

MIT. See [LICENSE](LICENSE).
