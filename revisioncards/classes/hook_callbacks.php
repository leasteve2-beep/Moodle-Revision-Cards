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
 * Hook callbacks for local_revisioncards.
 *
 * @package     local_revisioncards
 * @copyright   2026 itslearning365
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_revisioncards;

use core\hook\output\before_standard_head_html_generation;

/**
 * Flags revision card quiz pages and injects the display CSS/JS directly.
 *
 * Follows the approach proven in local_kahootquiz on this platform: detect the
 * quiz from the page type and the request's cmid/id/attempt parameter (not
 * $PAGE->cm, which is empty at hook-dispatch time on the attempt page), and
 * inject CSS and an inline script into the head through this hook's add_html().
 * The injection is already conditional on the setting, so no body-class scoping
 * is needed in the CSS. The script adds a "revisioncards-mode" class to the body
 * once the page has loaded, for themes and other plugins to use.
 */
class hook_callbacks {
    /** @var string[] Quiz page types the CSS is applied to. */
    private const PAGETYPES = ['mod-quiz-attempt', 'mod-quiz-review', 'mod-quiz-summary', 'mod-quiz-view',
        'mod-quiz-reviewquestion'];

    /**
     * Listener for \core\hook\output\before_standard_head_html_generation.
     *
     * @param before_standard_head_html_generation $hook
     */
    public static function before_standard_head_html_generation(before_standard_head_html_generation $hook): void {
        global $PAGE, $DB;

        $pagetype = (string) $PAGE->pagetype;
        if (!in_array($pagetype, self::PAGETYPES, true)) {
            return;
        }

        $cmid = optional_param('cmid', 0, PARAM_INT);
        if (!$cmid) {
            // view.php conventionally uses 'id' rather than 'cmid'.
            $cmid = optional_param('id', 0, PARAM_INT);
        }
        if (!$cmid) {
            // review.php and reviewquestion.php can be opened with only
            // ?attempt=, so work the course module out from the attempt.
            $attemptid = optional_param('attempt', 0, PARAM_INT);
            if ($attemptid) {
                $cmid = (int) $DB->get_field_sql(
                    "SELECT cm.id
                       FROM {quiz_attempts} qa
                       JOIN {course_modules} cm ON cm.instance = qa.quiz
                       JOIN {modules} m ON m.id = cm.module AND m.name = 'quiz'
                      WHERE qa.id = :attemptid",
                    ['attemptid' => $attemptid],
                    IGNORE_MISSING
                );
            }
        }
        if (!$cmid) {
            return;
        }

        $settings = $DB->get_record('local_revisioncards', ['cmid' => $cmid]);
        if (empty($settings) || empty($settings->enabled)) {
            return;
        }

        $css = self::read_file('styles/revisioncards.css');
        $isattempt = ($pagetype === 'mod-quiz-attempt');

        // Auto-advance is standard, so the Previous/Next buttons are not needed
        // on the attempt page. ONLY there: summary.php uses the same
        // .submitbtns class for "Return to attempt" and "Submit all and finish".
        if ($isattempt) {
            $css .= "\n.submitbtns { display: none !important; }\n";
        }

        $delay = (int) get_config('local_revisioncards', 'nextdelay');
        if ($delay < 500 || $delay > 15000) {
            $delay = 3000;
        }

        // The script runs on every quiz page but only acts on the attempt page
        // (progress bar, auto-check, auto-advance).
        $config = [
            'isattempt' => $isattempt,
            'required' => (object) ($isattempt ? self::get_required_counts(optional_param('attempt', 0, PARAM_INT)) : []),
            'progresslabel' => get_string('cardprogress', 'local_revisioncards',
                (object) ['current' => '{current}', 'total' => '{total}']),
            'hintone' => get_string('choosenanswer', 'local_revisioncards'),
            'hintmany' => get_string('choosenanswers', 'local_revisioncards', '{n}'),
            'singledelay' => 250,
            'multidelay' => 700,
            'nextdelay' => $delay,
        ];
        $json = json_encode(
            $config,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
        );
        $js = str_replace('__REVISIONCARDS_CONFIG__', $json, self::read_file('js/revisioncards.js'));

        // Translated result labels for the strip along the bottom of the card,
        // handed to the CSS as custom properties.
        $labels = ':root{'
            . '--rc-label-correct:' . self::css_string(get_string('resultcorrect', 'local_revisioncards')) . ';'
            . '--rc-label-incorrect:' . self::css_string(get_string('resultincorrect', 'local_revisioncards')) . ';'
            . '--rc-label-partial:' . self::css_string(get_string('resultpartial', 'local_revisioncards')) . ';'
            . '}';

        $hook->add_html('<style>' . $labels . $css . '</style><script>' . $js . '</script>');
    }

    /**
     * Makes a safe quoted CSS string from text.
     *
     * @param string $text
     * @return string e.g. "Correct" (with the quotes)
     */
    private static function css_string(string $text): string {
        $text = preg_replace('/[\\\\"<>\r\n]/u', '', $text);
        return '"' . $text . '"';
    }

    /**
     * Reads a file shipped with the plugin.
     *
     * @param string $relativepath path relative to the plugin root
     * @return string file contents, or an empty string if unreadable
     */
    private static function read_file(string $relativepath): string {
        $path = __DIR__ . '/../' . $relativepath;
        return is_readable($path) ? (string) file_get_contents($path) : '';
    }

    /**
     * Works out how many answers are correct for each multiple choice question
     * in an attempt.
     *
     * Returns a map of question container id (as in the page DOM, e.g.
     * "question-299-1" = question-{usageid}-{slot}) to the number of answer
     * options with a positive grade fraction, so multi-answer (checkbox)
     * questions can be checked once that many options are chosen. Only ever
     * reveals a COUNT, never which options are correct, and only for the
     * attempt's own user. Any failure returns an empty array, which just means
     * "unknown" (those questions keep their Check button).
     *
     * @param int $attemptid quiz_attempts.id from the request
     * @return array<string,int>
     */
    private static function get_required_counts(int $attemptid): array {
        global $DB, $USER;

        if (!$attemptid) {
            return [];
        }

        try {
            $attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid], 'id, uniqueid, userid');
            if (!$attempt || (int) $attempt->userid !== (int) $USER->id) {
                return [];
            }

            $questions = $DB->get_records_sql(
                "SELECT qa.id, qa.slot, qa.questionid
                   FROM {question_attempts} qa
                   JOIN {qtype_multichoice_options} mo ON mo.questionid = qa.questionid
                  WHERE qa.questionusageid = :uniqueid",
                ['uniqueid' => $attempt->uniqueid]
            );
            if (!$questions) {
                return [];
            }

            $questionids = array_values(array_unique(array_column($questions, 'questionid')));
            [$insql, $params] = $DB->get_in_or_equal($questionids, SQL_PARAMS_NAMED, 'qid');
            // In question_answers the column is `question` (not `questionid`).
            // Plain row fetch, counted in PHP: an aggregate query threw a
            // database read error on this platform.
            $answers = $DB->get_recordset_select(
                'question_answers',
                "question $insql AND fraction > 0",
                $params,
                '',
                'id, question'
            );
            $counts = [];
            foreach ($answers as $ans) {
                $counts[$ans->question] = ($counts[$ans->question] ?? 0) + 1;
            }
            $answers->close();

            $result = [];
            foreach ($questions as $q) {
                if (isset($counts[$q->questionid])) {
                    $result['question-' . $attempt->uniqueid . '-' . $q->slot] = (int) $counts[$q->questionid];
                }
            }
            return $result;
        } catch (\Throwable $e) {
            debugging('local_revisioncards: could not read required answer counts: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return [];
        }
    }
}
