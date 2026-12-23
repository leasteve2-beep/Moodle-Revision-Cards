# Project log

Newest entries first.

## 2026-12-23: 0.2.0 one card in a deck (from the flashcards video)

Restyled from "question card plus four answer cards" to **one card per question**, after the supplied flashcards video: A6 landscape card, stacked card edges behind it (deck), question at top, feedback on the card, Correct / Incorrect strip along the bottom and card border colour showing the result, progress bar above ("Card 3 of 10", from the quiz navigation block).

Choices to confirm: the A6 shape now applies to the whole card, not to each answer tile; answers stay a two-column grid of equal-size Kahoot-palette tiles (equal size now done in CSS with `grid-auto-rows`, so the measuring script from 0.1.2 was removed); card background is white with the project's blue border (variable `--rc-card-bg`); Moodle's question number/status panel is hidden visually (kept for screen readers) and replaced by the progress bar. The page-to-page animation in the video is not possible because Moodle reloads the page for each question. Not in the video but not built: "I don't know" button and the "Let's learn it" answer panel (possible next step). Checked on mock markup at desktop and phone width; not tested in Moodle.

## 2026-12-23: 0.1.4 setting survives duplication

Duplicated quizzes lost the Revision Cards setting: Moodle duplicates an activity by backing it up and restoring it, and the plugin had no backup code. Added `backup_local_revisioncards_plugin` and `restore_local_revisioncards_plugin` (module level). Backup saves the row for the quiz's course module id; restore writes it against the new course module id. No user data is stored, so it is included whether or not user data is backed up. Syntax-checked only. Could not read Moodle's own source in this session, so the classes follow the documented local plugin pattern from the Moodle forums; needs a sandbox test (duplicate, course backup/restore, ordinary backup). The same gap probably affects `local_kahootquiz`. Quizzes duplicated before this version stay without the setting.

## 2026-12-23: 0.1.3 Kahoot colour palette on answer cards

Answer cards now use the Kahoot palette: bold colour as the 5px border (same style as the question card), soft colour as the fill. Order red `#ff3355`/`#fdecf0`, blue `#45a3e5`/`#f2f8fd`, orange `#eb670f`/`#fff4e8`, green `#66bf39`/`#f1faf0`, repeating after four. True/false: True blue, False red (as in the Kahoot style plugin). The blue was given as `#45q3e5` and confirmed as `#45a3e5`.

Because green and red are now card colours, right and wrong can no longer be shown by fill or border colour. Selected = dark ring; correct = green ring plus a tick badge; incorrect = dark red ring plus a cross badge. Unchosen cards dim after checking. Checked on mock markup for the before, wrong and right states.

## 2026-12-23: 0.1.2 equal-size answer cards

All answer cards in a question are now the same size. The cards already share a width (two equal columns) and the A6 ratio, so they only differ when one has more text. A script measures each card's natural height, takes the tallest, and applies it to all four through `--rc-card-h` (used as `min-height`). It re-measures when the width changes, when images or fonts finish loading, and shortly after load. It now runs on attempt, review and summary pages (auto-check and auto-advance remain attempt-page only).

Tested in a browser on mock markup with one very long answer: without the script heights were 143/464/143/143 px, with it 464 on all four, and it re-measured correctly when the window was resized. Zip rebuilt as 0.1.2.

## 2026-12-23: 0.1.1 card shape and two-column layout

Plugin installed correctly on the sandbox. Styling changes: every card (question and each answer) is now A6 landscape, 148 x 105 mm (aspect ratio 1.41 : 1, `--rc-ratio: 148 / 105`); answer cards are a fixed two-column grid (A B / C D), kept at two columns on phones with tighter padding. Card widths are CSS variables (`--rc-question-width` 400px, `--rc-answers-width` 520px). Checked on mock markup at 1000px and 375px wide: all cards measure 1.410. Long text makes a card taller rather than clipping. Zip rebuilt as 0.1.1.

## 2026-12-23: Install zip fixed

Moodle could not detect the plugin type from the GitHub repo zip. Cause: GitHub's zip has a top-level `Moodle-Revision-Cards-main` folder with the plugin one level down, but Moodle needs `version.php` inside the single top-level folder. Fix: `build.sh` makes `releases/local_revisioncards_0.1.0.zip` with `revisioncards/` as the top-level folder. README install steps updated.

## 2026-12-23: Alpha 0.1.0 built

Built `revisioncards/` (`local_revisioncards`) using the pattern from `local_kahootquiz` (form callbacks, hook-injected CSS and JS, per-quiz table).

**Included:** quiz setting, forced quiz settings, mutual exclusion with Kahoot style (revision cards win, enforced on save), card CSS from the outline with focus, reduced-motion and tick/cross states, auto-check and auto-advance, admin delay setting, cleanup when a quiz is deleted, null privacy provider.

**Checked:** `php -l`, `node --check`, XML parse, and a screenshot of the CSS on mock markup. Not installed in Moodle.

**Decisions made in the build (to confirm):** during-attempt review shows correctness, specific feedback, right answer and general feedback; advance delay default 3000 ms; question and answers as separate cards.

**Next:** install on the sandbox and test; check quiz duplication and backup of the setting; highlight the correct card after a wrong answer; check Kwizoodle and the gap report recognise these quizzes.

## 2026-12-21: Separate plugin, outline CSS added

**Decision:** build as a separate plugin (working name `local_revisioncards`) rather than an iteration of `local_kahootquiz`. Reasons: independent versioning, no "skin switcher" settings UI, freedom to experiment without touching the stable plugin.

**Consequences:**
- Revision Cards and Kahoot style are mutually exclusive on a quiz.
- Initial duplication of the auto-check and advance JS is accepted. A shared helper plugin is a later option.
- Gap analysis report and Kwizoodle must be checked so they recognise revision card quizzes.
- Plugin name to be confirmed before release.

**Added:** outline `.revision-card` CSS to the README, with notes on focus style, reduced motion, answer states and `user-select`.

**Next:** plugin skeleton with the quiz-settings checkbox.

## 2026-12-21: Approach decided

**Options reviewed** (thinking hats):

1. Quiz skin on multiple choice questions: mostly built already via the Kahoot skin; keeps `quiz_gaps` analytics and question bank.
2. Custom revision card activity linked to the glossary: powerful, but new code, new tables, and analytics to rebuild.
3. Lesson activity with questions: has branching, but Lesson questions are not question bank questions, so the card styling, random selection and per-question analytics do not carry over. Ruled out.
4. Others noted: H5P dialog cards (weak per-card tracking), tag-based random slots, glossary as authoring source only.

**Decision:** Option 1. A new **Revision Cards** quiz setting, separate from the Kahoot options, in the existing plugin. Auto-check, immediate feedback and auto-advance are standard, not options. One hidden-but-available quiz per topic, entered through a text and media area, with quiz feedback offering retry or another card set.

**Why:** attempts are normal quiz attempts, so revision card activity feeds the topic gap analysis report and the Kwizoodle leaderboard with no new analytics.

**Risks logged:** glossary export distractor quality; many quizzes to maintain per course; random draws ignore mastery (spaced prioritisation deferred).

**Next:** pilot with three topics; check distractor quality; settle open questions in the README.

## 2026-12-21: Repository created

Repository created with MIT licence. README with requirements added.
