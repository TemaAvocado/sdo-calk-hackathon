<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Общие функции демо-стенда.
 *
 * @package    local_mireademo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Применяет оформление сайта в стиле СДО: названия, тема, меню, шрифт,
 * вкладка «Помощь по сайту», доска объявлений на главной.
 *
 * Курс и пользователей не трогает, можно запускать повторно.
 */
function local_mireademo_apply_style() {
    global $CFG, $DB;
    require_once($CFG->dirroot . '/mod/forum/lib.php');

    $DB->update_record('course', (object)[
        'id' => SITEID,
        'fullname' => 'Учебный портал РТУ МИРЭА',
        'shortname' => 'Дистанционное обучение РТУ МИРЭА',
        'summary' => '',
    ]);

    set_config('theme', 'mireademo');
    set_config('custommenuitems', implode("\n", [
        'В начало|/',
        'Мои курсы|/my/courses.php',
        'Все дисциплины|/course/index.php',
        'Телефоны уч. отд.|/local/mireademo/stub.php?p=phones',
        'Пересдачи|/local/mireademo/stub.php?p=retakes',
    ]));
    set_config('fullnamedisplay', 'lastname firstname middlename');
    set_config('alternativefullnameformat', 'lastname firstname middlename');
    set_config('showuseridentity', 'idnumber,email,department');

    // Шрифт Montserrat (без интернета будет Segoe UI).
    set_config('additionalhtmlhead',
        '<link rel="preconnect" href="https://fonts.googleapis.com">'
        . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
        . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap">');

    // Вкладка «Помощь по сайту».
    set_config('additionalhtmlfooter',
        '<a class="mirea-help-tab" href="' . $CFG->wwwroot . '/local/mireademo/stub.php?p=help">Помощь по сайту</a>');

    // Главная: доска объявлений для всех.
    set_config('frontpage', '0');
    set_config('frontpageloggedin', '0');
    set_config('newsitems', 3, 'moodlecourse');
    $DB->set_field('course', 'newsitems', 3, ['id' => SITEID]);

    if (get_string_manager()->translation_exists('ru', false)) {
        set_config('lang', 'ru');
    }

    $forum = forum_get_course_forum(SITEID, 'news');
    if ($forum) {
        $DB->set_field('forum', 'name', 'Доска объявлений', ['id' => $forum->id]);
        if (!$DB->record_exists('forum_discussions', ['forum' => $forum->id])) {
            require_once($CFG->libdir . '/testing/generator/lib.php');
            $gen = new testing_data_generator();
            $admin = get_admin();
            $forumgen = $gen->get_plugin_generator('mod_forum');
            $forumgen->create_discussion([
                'course' => SITEID,
                'forum' => $forum->id,
                'userid' => $admin->id,
                'name' => 'Новые критерии оценивания с ползунками',
                'message' => '<p>Уважаемые преподаватели! На стенде доступен новый метод оценивания '
                    . '«Ползунки (критерии)». Критерии настраиваются для каждого задания, '
                    . 'сумма баллов автоматически переводится в оценку.</p>',
            ]);
            $forumgen->create_discussion([
                'course' => SITEID,
                'forum' => $forum->id,
                'userid' => $admin->id,
                'name' => 'Это демонстрационный стенд',
                'message' => '<p>Все курсы, пользователи и объявления на этом сайте вымышленные '
                    . 'и созданы для показа новой функциональности.</p>',
            ]);
        }
    }

    theme_reset_all_caches();
}
