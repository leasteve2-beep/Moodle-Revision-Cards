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
 * Restore of the revision cards setting with each quiz.
 *
 * @package     local_revisioncards
 * @copyright   2026 itslearning365
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Restores the revision cards flag onto the new (restored or duplicated) quiz.
 */
class restore_local_revisioncards_plugin extends restore_local_plugin {
    /**
     * Declares where the setting sits in the backup file, for each activity.
     *
     * @return restore_path_element[]
     */
    protected function define_module_plugin_structure() {
        return [new restore_path_element('revisioncards', $this->get_pathfor('/revisioncards'))];
    }

    /**
     * Saves the setting against the NEW course module id.
     *
     * @param array $data the backed-up row (old id, enabled, timemodified)
     */
    public function process_revisioncards($data) {
        global $DB;

        $data = (object) $data;

        // The id of the course module that this restore has just created.
        $newcmid = $this->task->get_moduleid();
        if (empty($newcmid)) {
            return;
        }

        $record = new stdClass();
        $record->cmid = $newcmid;
        $record->enabled = empty($data->enabled) ? 0 : 1;
        $record->timemodified = time();

        $existing = $DB->get_record('local_revisioncards', ['cmid' => $newcmid]);
        if ($existing) {
            $record->id = $existing->id;
            $DB->update_record('local_revisioncards', $record);
        } else {
            $DB->insert_record('local_revisioncards', $record);
        }
    }
}
