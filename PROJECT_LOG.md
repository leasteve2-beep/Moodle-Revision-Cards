# Project log

Newest entries first.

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
