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
 * Library callbacks for local_revisioncards.
 *
 * Same mechanism as local_kahootquiz (proven on this platform): the quiz
 * settings form is extended with the coursemodule_standard_elements callback
 * and the value is saved with coursemodule_edit_post_actions.
 *
 * @package     local_revisioncards
 * @copyright   2026 itslearning365
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Adds the "Revision cards" checkbox to the quiz settings form.
 *
 * Invoked for EVERY activity type's edit form, so bail out unless it is a quiz.
 *
 * @param moodleform_mod $formwrapper
 * @param MoodleQuickForm $mform
 */
function local_revisioncards_coursemodule_standard_elements($formwrapper, $mform) {
    global $DB;

    $cm = $formwrapper->get_current();
    if (empty($cm->modulename) || $cm->modulename !== 'quiz') {
        return;
    }

    $mform->addElement('header', 'local_revisioncards_header', get_string('pluginname', 'local_revisioncards'));
    $mform->addElement(
        'advcheckbox',
        'local_revisioncards_enabled',
        get_string('enablerevisioncards', 'local_revisioncards'),
        get_string('enablerevisioncards_desc', 'local_revisioncards')
    );
    $mform->setType('local_revisioncards_enabled', PARAM_INT);
    $mform->setDefault('local_revisioncards_enabled', 0);
    $mform->addHelpButton('local_revisioncards_enabled', 'enablerevisioncards', 'local_revisioncards');

    $mform->addElement('static', 'local_revisioncards_info', '', get_string('behaviourinfo', 'local_revisioncards'));
    $mform->hideIf('local_revisioncards_info', 'local_revisioncards_enabled', 'notchecked');

    // Mutually exclusive with the Kahoot-style display. Only possible to wire up
    // in the form when that plugin's element already exists (plugins are called
    // in alphabetical order, so local_kahootquiz normally runs first). The
    // server-side check in the post-actions callback is the real guarantee.
    if ($mform->elementExists('local_kahootquiz_enabled')) {
        $mform->disabledIf('local_revisioncards_enabled', 'local_kahootquiz_enabled', 'checked');
        $mform->disabledIf('local_kahootquiz_enabled', 'local_revisioncards_enabled', 'checked');
    }

    // Pre-populate with stored values when editing an existing quiz. On this
    // form-data object the course module id is ->coursemodule, NOT ->id.
    if (!empty($cm->coursemodule)) {
        $existing = $DB->get_record('local_revisioncards', ['cmid' => $cm->coursemodule]);
        if ($existing) {
            $mform->setDefault('local_revisioncards_enabled', $existing->enabled);
        }
    }
}

/**
 * Saves the setting once the course module has been saved and, when revision
 * cards are enabled, applies the quiz settings that the card experience needs.
 *
 * Applied on every save while enabled (so a manual change to these settings is
 * reset on the next save). Changes are written directly to the quiz table, so
 * attempts already in progress are not affected (question behaviour is fixed
 * per attempt when it starts).
 *
 * @param stdClass $data data submitted from the module settings form
 * @param stdClass $course course object
 * @return stdClass unmodified $data (required by the callback contract)
 */
function local_revisioncards_coursemodule_edit_post_actions($data, $course) {
    global $DB;

    if (empty($data->modulename) || $data->modulename !== 'quiz') {
        return $data;
    }

    $enabled = !empty($data->local_revisioncards_enabled) ? 1 : 0;
    $existing = $DB->get_record('local_revisioncards', ['cmid' => $data->coursemodule]);

    $record = new stdClass();
    $record->cmid = $data->coursemodule;
    $record->enabled = $enabled;
    $record->timemodified = time();

    if ($existing) {
        $record->id = $existing->id;
        $DB->update_record('local_revisioncards', $record);
    } else {
        $DB->insert_record('local_revisioncards', $record);
    }

    if (!$enabled) {
        return $data;
    }

    // Mutual exclusion with the Kahoot-style display (revision cards win).
    if ($DB->get_manager()->table_exists('local_kahootquiz')) {
        $kahoot = $DB->get_record('local_kahootquiz', ['cmid' => $data->coursemodule]);
        if ($kahoot && !empty($kahoot->enabled)) {
            $kahoot->enabled = 0;
            $kahoot->timemodified = time();
            $DB->update_record('local_kahootquiz', $kahoot);
            \core\notification::warning(get_string('kahootturnedoff', 'local_revisioncards'));
        }
    }

    if (!empty($data->instance)) {
        $quiz = $DB->get_record('quiz', ['id' => $data->instance]);
        if ($quiz) {
            // Bit value of the "During the attempt" column
            // (mod_quiz_display_options::DURING).
            $during = 0x10000;

            $quiz->preferredbehaviour = 'immediatefeedback';
            // The back of the card: whether correct, the specific feedback, the
            // right answer and the general feedback (the explanation).
            $quiz->reviewcorrectness = $quiz->reviewcorrectness | $during;
            $quiz->reviewspecificfeedback = $quiz->reviewspecificfeedback | $during;
            $quiz->reviewrightanswer = $quiz->reviewrightanswer | $during;
            $quiz->reviewgeneralfeedback = $quiz->reviewgeneralfeedback | $during;
            // Not shown while answering.
            $quiz->reviewattempt = $quiz->reviewattempt & ~$during;
            $quiz->reviewmarks = $quiz->reviewmarks & ~$during;
            $quiz->reviewoverallfeedback = $quiz->reviewoverallfeedback & ~$during;

            $DB->update_record('quiz', $quiz);

            // Not forced automatically: repaginating an existing quiz changes its
            // structure, so warn and let the teacher do it deliberately.
            if ((int) $quiz->questionsperpage !== 1) {
                \core\notification::warning(get_string('warnquestionsperpage', 'local_revisioncards'));
            }
        }
    }

    return $data;
}
