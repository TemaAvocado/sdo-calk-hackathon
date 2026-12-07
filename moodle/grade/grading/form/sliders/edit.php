<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Страница настройки критериев для задания.
 *
 * @package    gradingform_sliders
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/grade/grading/lib.php');
require_once(__DIR__ . '/lib.php');
require_once(__DIR__ . '/edit_form.php');

$areaid = required_param('areaid', PARAM_INT);

$manager = get_grading_manager($areaid);
[$context, $course, $cm] = get_context_info_array($manager->get_context()->id);

require_login($course, true, $cm);
require_capability('moodle/grade:managegradingforms', $context);

$controller = $manager->get_controller('sliders');
$returnurl = optional_param('returnurl', $manager->get_management_url()->out(false), PARAM_LOCALURL);

$PAGE->set_url(new moodle_url('/grade/grading/form/sliders/edit.php', ['areaid' => $areaid]));
$PAGE->set_title(get_string('defineform', 'gradingform_sliders'));
$PAGE->set_heading(get_string('defineform', 'gradingform_sliders'));

$definition = $controller->get_definition();
$criteria = $definition ? $definition->sliders_criteria : [];
$hasactive = $controller->has_active_instances();

$mform = new gradingform_sliders_edit_form(null, [
    'count' => count($criteria) + 1,
    'hasactive' => $hasactive,
]);

// Начальные данные.
$data = new stdClass();
$data->areaid = $areaid;
$data->returnurl = $returnurl;
$data->name = $definition ? $definition->name : get_string('defaultformname', 'gradingform_sliders');
$data->description = $definition ? $definition->description : '';
$i = 0;
foreach ($criteria as $id => $crit) {
    $data->critid[$i] = $id;
    $data->critname[$i] = $crit['shortname'];
    $data->critmax[$i] = $crit['maxscore'];
    $data->critstep[$i] = $crit['step'];
    $i++;
}
$mform->set_data($data);

if ($mform->is_cancelled()) {
    redirect($returnurl);
} else if ($newdefinition = $mform->get_definition_data()) {
    $controller->update_definition($newdefinition);
    redirect($returnurl, get_string('saved', 'gradingform_sliders'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('defineform', 'gradingform_sliders'));
$mform->display();
echo $OUTPUT->footer();
