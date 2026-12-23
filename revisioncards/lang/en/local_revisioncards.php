<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Language strings for local_revisioncards.
 *
 * @package     local_revisioncards
 * @copyright   2026 itslearning365
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Revision cards';
$string['enablerevisioncards'] = 'Revision cards';
$string['enablerevisioncards_desc'] = 'Show each question and its answer options as revision cards';
$string['enablerevisioncards_help'] = 'When enabled, multiple choice and true/false questions in this quiz are displayed as revision cards: each question is one card in a deck, with the answer options as coloured tiles on the card. The answer is checked as soon as the student chooses it, feedback is shown, and the quiz moves on to the next card automatically.

Enabling this also sets the quiz\'s question behaviour to "Immediate feedback" and its "During the attempt" review options to show whether the answer was correct, the specific feedback, the right answer and the general feedback. These are reapplied every time the quiz is saved while this is checked.

Revision cards cannot be used together with the Kahoot-style display. Turning this on turns the Kahoot-style display off for this quiz.';
$string['behaviourinfo'] = 'Automatic checking, immediate feedback and moving to the next card are always on for revision card quizzes.';
$string['kahootturnedoff'] = 'The Kahoot-style display has been turned off for this quiz because revision cards are enabled. The two cannot be used together.';
$string['warnquestionsperpage'] = 'Revision cards work best with "New page: Every question" in Layout. This quiz currently shows more than one question per page. You can fix this via Quiz administration > Edit quiz > Repaginate.';
$string['cardprogress'] = 'Card {$a->current} of {$a->total}';
$string['resultcorrect'] = 'Correct';
$string['resultincorrect'] = 'Incorrect';
$string['resultpartial'] = 'Partially correct';
$string['choosenanswer'] = 'Choose 1 answer';
$string['choosenanswers'] = 'Choose {$a} answers';
$string['nextdelay'] = 'Delay before the next card (milliseconds)';
$string['nextdelay_desc'] = 'How long the feedback is shown after an answer is checked before the quiz moves to the next card. Allowed range 500 to 15000.';
$string['privacy:metadata'] = 'The local revision cards plugin does not store any personal data. It only stores a display preference (enabled or disabled) against a quiz course module.';
