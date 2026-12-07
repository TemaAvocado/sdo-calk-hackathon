<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Демо-тема в стиле СДО РТУ МИРЭА (дочерняя тема Boost).
 *
 * @package    theme_mireademo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'theme_mireademo';
$plugin->version   = 2026120701;
$plugin->requires  = 2023042400;
$plugin->maturity  = MATURITY_ALPHA;
$plugin->release   = '0.3.0';
$plugin->dependencies = ['theme_boost' => ANY_VERSION];
