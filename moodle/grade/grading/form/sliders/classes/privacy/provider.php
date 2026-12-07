<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace gradingform_sliders\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;

/**
 * Privacy provider for gradingform_sliders.
 *
 * @package    gradingform_sliders
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_grading\privacy\gradingform_provider_v2 {

    /**
     * Описание хранимых данных.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('gradingform_sliders_fill', [
            'instanceid' => 'privacy:metadata:instanceid',
            'criterionid' => 'privacy:metadata:criterionid',
            'score' => 'privacy:metadata:score',
        ], 'privacy:metadata:fillingssummary');
        return $collection;
    }

    /**
     * Экспорт баллов по экземпляру.
     *
     * @param \context $context
     * @param int $instanceid
     * @param array $subcontext
     */
    public static function export_gradingform_instance_data(\context $context, int $instanceid, array $subcontext) {
        global $DB;
        $sql = "SELECT f.id, c.shortname, c.maxscore, f.score
                  FROM {gradingform_sliders_fill} f
                  JOIN {gradingform_sliders_crit} c ON c.id = f.criterionid
                 WHERE f.instanceid = :instanceid
              ORDER BY c.sortorder";
        $records = $DB->get_records_sql($sql, ['instanceid' => $instanceid]);
        $data = [];
        foreach ($records as $r) {
            $data[] = (object)['criterion' => $r->shortname, 'score' => (float)$r->score,
                'maxscore' => (float)$r->maxscore];
        }
        writer::with_context($context)->export_data($subcontext, (object)['criteria' => $data]);
    }

    /**
     * Удаление баллов по экземплярам.
     *
     * @param array $instanceids
     */
    public static function delete_gradingform_for_instances(array $instanceids) {
        global $DB;
        if ($instanceids) {
            $DB->delete_records_list('gradingform_sliders_fill', 'instanceid', $instanceids);
        }
    }
}
