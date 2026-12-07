<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Страница-заглушка для пунктов меню "Телефоны уч. отд." и "Пересдачи".
 *
 * @package    local_mireademo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$p = optional_param('p', 'phones', PARAM_ALPHA);
$p = in_array($p, ['phones', 'retakes', 'help']) ? $p : 'phones';

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/mireademo/stub.php', ['p' => $p]));
$PAGE->set_pagelayout('standard');
$title = get_string('stub_' . $p, 'local_mireademo');
$PAGE->set_title($title);
$PAGE->set_heading($title);

echo $OUTPUT->header();
echo $OUTPUT->notification(get_string('stubnote', 'local_mireademo'), 'info');
echo $OUTPUT->footer();
