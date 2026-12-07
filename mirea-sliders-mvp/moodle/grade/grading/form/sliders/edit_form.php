<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Форма редактирования критериев.
 *
 * @package    gradingform_sliders
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Редактор набора критериев для конкретного задания.
 */
class gradingform_sliders_edit_form extends moodleform {

    /**
     * Поля формы.
     */
    public function definition() {
        $mform = $this->_form;
        $count = max(3, (int)($this->_customdata['count'] ?? 0));

        $mform->addElement('hidden', 'areaid');
        $mform->setType('areaid', PARAM_INT);
        $mform->addElement('hidden', 'returnurl');
        $mform->setType('returnurl', PARAM_LOCALURL);

        $mform->addElement('text', 'name', get_string('formname', 'gradingform_sliders'), ['size' => 60]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');

        $mform->addElement('textarea', 'description', get_string('formdescription', 'gradingform_sliders'),
            ['rows' => 3, 'cols' => 60]);
        $mform->setType('description', PARAM_TEXT);

        $mform->addElement('header', 'criteriahdr', get_string('criteria', 'gradingform_sliders'));
        $mform->setExpanded('criteriahdr');
        $mform->addElement('static', 'criteriahelp', '', get_string('criteriahelp', 'gradingform_sliders'));

        $repeat = [];
        $repeat[] = $mform->createElement('hidden', 'critid', 0);
        $repeat[] = $mform->createElement('text', 'critname',
            get_string('criterionno', 'gradingform_sliders'), ['size' => 70]);
        $repeat[] = $mform->createElement('float', 'critmax', get_string('maxscore', 'gradingform_sliders'),
            ['size' => 6]);
        $repeat[] = $mform->createElement('float', 'critstep', get_string('step', 'gradingform_sliders'),
            ['size' => 6]);
        $repeat[] = $mform->createElement('advcheckbox', 'critdelete', '',
            get_string('deletecriterion', 'gradingform_sliders'));

        $options = [
            'critid' => ['type' => PARAM_INT],
            'critname' => ['type' => PARAM_TEXT],
            'critmax' => ['default' => 1],
            'critstep' => ['default' => 0.5],
        ];
        $this->repeat_elements($repeat, $count, $options, 'critrepeats', 'critadd', 2,
            get_string('addcriteria', 'gradingform_sliders'), true);

        if (!empty($this->_customdata['hasactive'])) {
            $mform->addElement('static', 'regradewarning', '',
                html_writer::div(get_string('regradewarning', 'gradingform_sliders'), 'alert alert-warning'));
        }

        $buttons = [];
        $buttons[] = $mform->createElement('submit', 'saveready', get_string('saveready', 'gradingform_sliders'));
        if (empty($this->_customdata['hasactive'])) {
            $buttons[] = $mform->createElement('submit', 'savedraft', get_string('savedraft', 'gradingform_sliders'));
        }
        $buttons[] = $mform->createElement('cancel');
        $mform->addGroup($buttons, 'buttonar', '', [' '], false);
        $mform->closeHeaderBefore('buttonar');
    }

    /**
     * Проверка критериев.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $valid = 0;
        $sum = 0;
        foreach ($data['critname'] ?? [] as $i => $name) {
            if (trim((string)$name) === '' || !empty($data['critdelete'][$i])) {
                continue;
            }
            $valid++;
            $max = (float)($data['critmax'][$i] ?? 0);
            $sum += $max;
            $step = (float)($data['critstep'][$i] ?? 0);
            if ($max <= 0 || $max > gradingform_sliders_controller::MAX_SCORE) {
                $errors["critmax[$i]"] = get_string('error_maxscore', 'gradingform_sliders');
            }
            if ($step <= 0 || $step > $max) {
                $errors["critstep[$i]"] = get_string('error_step', 'gradingform_sliders');
            }
        }
        if ($valid == 0) {
            $errors['critname[0]'] = get_string('error_nocriteria', 'gradingform_sliders');
        } else if (abs($sum - round($sum)) > 0.000001) {
            $errors['critname[0]'] = get_string('error_sumint', 'gradingform_sliders', format_float($sum, 2));
        }
        return $errors;
    }

    /**
     * Преобразует данные формы в определение для контроллера.
     *
     * @return stdClass|null
     */
    public function get_definition_data() {
        $data = $this->get_data();
        if (!$data) {
            return null;
        }
        $def = new stdClass();
        $def->name = trim($data->name);
        $def->description = $data->description ?? '';
        $def->descriptionformat = FORMAT_PLAIN;
        $def->status = !empty($data->savedraft)
            ? gradingform_controller::DEFINITION_STATUS_DRAFT
            : gradingform_controller::DEFINITION_STATUS_READY;

        $criteria = [];
        $new = 0;
        foreach ($data->critname as $i => $name) {
            $name = trim((string)$name);
            if ($name === '' || !empty($data->critdelete[$i])) {
                continue;
            }
            $id = (int)($data->critid[$i] ?? 0);
            $key = $id > 0 ? $id : 'NEWID' . (++$new);
            $criteria[$key] = [
                'shortname' => $name,
                'maxscore' => (float)$data->critmax[$i],
                'step' => (float)$data->critstep[$i],
                'sortorder' => count($criteria) + 1,
            ];
        }
        $def->sliders = ['criteria' => $criteria];
        return $def;
    }
}
