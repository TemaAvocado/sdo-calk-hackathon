<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Наполнение демо-стенда: курс, пользователи, задания с критериями.
 *
 * @package    local_mireademo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'local_mireademo';
$plugin->version   = 2026120702;
$plugin->requires  = 2023042400;
$plugin->maturity  = MATURITY_ALPHA;
$plugin->release   = '0.3.0';
$plugin->dependencies = [
    'gradingform_sliders' => 2026120702,
    'theme_mireademo' => 2026120700,
];
