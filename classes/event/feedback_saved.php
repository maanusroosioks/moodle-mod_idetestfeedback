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

namespace mod_idetestfeedback\event;

/**
 * A teacher saved feedback on the test case results of a run.
 *
 * @package    mod_idetestfeedback
 * @copyright  2026 Maanus Roosioks
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class feedback_saved extends \core\event\base {
    /**
     * Initialises the event data.
     */
    #[\Override]
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['objecttable'] = 'idetestfeedback_run';
    }

    /**
     * Returns the event name.
     *
     * @return string the event's display name
     */
    #[\Override]
    public static function get_name() {
        return get_string('event_feedback_saved', 'mod_idetestfeedback');
    }

    /**
     * Returns the event description.
     *
     * @return string a description of what happened
     */
    #[\Override]
    public function get_description() {
        return "The user with id '{$this->userid}' wrote feedback on {$this->other['written']} and cleared it on " .
            "{$this->other['cleared']} test case result(s) of test run with id '{$this->objectid}' by the user " .
            "with id '{$this->relateduserid}' in the idetestfeedback activity with course module id " .
            "'{$this->contextinstanceid}'.";
    }

    /**
     * Returns the URL of the run.
     *
     * @return \core\url the run this event describes
     */
    #[\Override]
    public function get_url() {
        return new \core\url('/mod/idetestfeedback/view.php', [
            'id'    => $this->contextinstanceid,
            'runid' => $this->objectid,
        ]);
    }

    /**
     * Checks the data every instance of this event must carry.
     */
    #[\Override]
    protected function validate_data() {
        parent::validate_data();

        if (!isset($this->relateduserid)) {
            throw new \core\exception\coding_exception('The \'relateduserid\' must be set.');
        }
        foreach (['written', 'cleared'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \core\exception\coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }

    /**
     * Maps the objectid for backup and restore.
     *
     * @return array the backup mapping for this event's objectid
     */
    #[\Override]
    public static function get_objectid_mapping() {
        return ['db' => 'idetestfeedback_run', 'restore' => 'idetestfeedback_run'];
    }

    /**
     * Maps the 'other' data for backup and restore.
     *
     * @return bool false, because nothing in 'other' needs mapping on restore
     */
    #[\Override]
    public static function get_other_mapping() {
        return false;
    }
}
