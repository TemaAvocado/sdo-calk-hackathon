<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Применяет только оформление сайта, не трогая курс и пользователей.
 *
 *   php local/mireademo/cli/apply_style.php
 *
 * @package    local_mireademo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once(__DIR__ . '/../lib.php');

\core\session\manager::set_user(get_admin());
local_mireademo_apply_style();
purge_all_caches();
echo "Оформление применено. Обновите страницу в браузере (Ctrl+F5).\n";
