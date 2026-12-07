<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Восстановление критериев из резервной копии.
 *
 * @package    gradingform_sliders
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Restore of the sliders grading form.
 */
class restore_gradingform_sliders_plugin extends restore_gradingform_plugin {

    /**
     * Пути определения.
     *
     * @return array
     */
    protected function define_definition_plugin_structure() {
        return [
            new restore_path_element('gradingform_sliders_criterion',
                $this->get_pathfor('/sliderscriteria/sliderscriterion')),
        ];
    }

    /**
     * Пути экземпляра.
     *
     * @return array
     */
    protected function define_instance_plugin_structure() {
        return [
            new restore_path_element('gradingform_sliders_filling', $this->get_pathfor('/fillings/filling')),
        ];
    }

    /**
     * Критерий.
     *
     * @param array $data
     */
    public function process_gradingform_sliders_criterion($data) {
        global $DB;
        $data = (object)$data;
        $oldid = $data->id;
        $data->definitionid = $this->get_new_parentid('grading_definition');
        $newid = $DB->insert_record('gradingform_sliders_crit', $data);
        $this->set_mapping('gradingform_sliders_criterion', $oldid, $newid);
    }

    /**
     * Выставленный балл.
     *
     * @param array $data
     */
    public function process_gradingform_sliders_filling($data) {
        global $DB;
        $data = (object)$data;
        $data->instanceid = $this->get_new_parentid('grading_instance');
        $data->criterionid = $this->get_mappingid('gradingform_sliders_criterion', $data->criterionid);
        if ($data->criterionid) {
            $DB->insert_record('gradingform_sliders_fill', $data);
        }
    }
}
