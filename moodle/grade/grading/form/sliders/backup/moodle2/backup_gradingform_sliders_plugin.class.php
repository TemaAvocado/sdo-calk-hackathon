<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Резервное копирование критериев (нужно для дублирования заданий и копирования курсов).
 *
 * @package    gradingform_sliders
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Backup of the sliders grading form.
 */
class backup_gradingform_sliders_plugin extends backup_gradingform_plugin {

    /**
     * Структура определения: критерии.
     *
     * @return backup_plugin_element
     */
    protected function define_definition_plugin_structure() {
        $plugin = $this->get_plugin_element(null, '../../method', 'sliders');
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($wrapper);

        $criteria = new backup_nested_element('sliderscriteria');
        $criterion = new backup_nested_element('sliderscriterion', ['id'],
            ['sortorder', 'shortname', 'maxscore', 'step']);
        $wrapper->add_child($criteria);
        $criteria->add_child($criterion);

        $criterion->set_source_table('gradingform_sliders_crit', ['definitionid' => backup::VAR_PARENTID]);
        return $plugin;
    }

    /**
     * Структура экземпляра: выставленные баллы.
     *
     * @return backup_plugin_element
     */
    protected function define_instance_plugin_structure() {
        $plugin = $this->get_plugin_element(null, '../../../../method', 'sliders');
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($wrapper);

        $fillings = new backup_nested_element('fillings');
        $filling = new backup_nested_element('filling', ['id'], ['criterionid', 'score']);
        $wrapper->add_child($fillings);
        $fillings->add_child($filling);

        $filling->set_source_table('gradingform_sliders_fill', ['instanceid' => backup::VAR_PARENTID]);
        $filling->annotate_ids('gradingform_sliders_criterion', 'criterionid');
        return $plugin;
    }
}
