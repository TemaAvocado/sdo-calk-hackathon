<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Функции темы.
 *
 * @package    theme_mireademo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Собирает SCSS: наши переменные, затем пресет Boost, затем наши правила.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_mireademo_get_main_scss_content($theme) {
    global $CFG;
    $pre = file_get_contents($CFG->dirroot . '/theme/mireademo/scss/pre.scss');
    $preset = file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
    $post = file_get_contents($CFG->dirroot . '/theme/mireademo/scss/post.scss');
    return $pre . "\n" . $preset . "\n" . $post;
}
