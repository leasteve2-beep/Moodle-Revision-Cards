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
 * Backup of the revision cards setting with each quiz.
 *
 * Duplicating an activity in Moodle is a backup followed by a restore, so this
 * is what makes the setting survive duplicating a quiz, as well as course
 * backup/restore, course copy and import.
 *
 * @package     local_revisioncards
 * @copyright   2026 itslearning365
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Adds the revision cards flag to the activity's backup.
 *
 * Only a display setting is stored, no user data, so it is included whether or
 * not the backup includes user data.
 */
class backup_local_revisioncards_plugin extends backup_local_plugin {
    /**
     * Describes what is saved for each course module (activity).
     *
     * @return backup_plugin_element
     */
    protected function define_module_plugin_structure() {
        // Virtual plugin element, then the visible container inside it.
        $plugin = $this->get_plugin_element();
        $pluginwrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($pluginwrapper);

        $setting = new backup_nested_element('revisioncards', ['id'], ['enabled', 'timemodified']);
        $pluginwrapper->add_child($setting);

        // VAR_MODID is the course module id of the activity being backed up.
        $setting->set_source_table('local_revisioncards', ['cmid' => backup::VAR_MODID]);

        return $plugin;
    }
}
