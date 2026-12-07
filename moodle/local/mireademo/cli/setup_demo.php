<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Наполняет демо-стенд: оформление сайта, курс, преподаватель, 4 студента,
 * задания ПЗ №2 и ПЗ №4 с критериями-ползунками, ПЗ №5 без критериев,
 * отправленные студентами отчёты.
 *
 * Запуск из корня Moodle:
 *   php local/mireademo/cli/setup_demo.php
 *   php local/mireademo/cli/setup_demo.php --reset          (пересоздать курс)
 *   php local/mireademo/cli/setup_demo.php --password=Xyz-123!
 *
 * @package    local_mireademo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');
require_once($CFG->dirroot . '/grade/grading/lib.php');
require_once($CFG->dirroot . '/grade/grading/form/sliders/lib.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once(__DIR__ . '/../lib.php');

[$options, $unrecognized] = cli_get_params(
    ['help' => false, 'reset' => false, 'password' => 'Demo-2026!'],
    ['h' => 'help']
);

if ($options['help']) {
    echo "Наполнение демо-стенда.\n\n"
        . "  --reset          удалить демо-курс и создать заново\n"
        . "  --password=...   пароль для демо-пользователей (по умолчанию Demo-2026!)\n";
    exit(0);
}

\core\session\manager::set_user(get_admin());
$gen = new testing_data_generator();
$password = $options['password'];

const DEMO_COURSE = 'AKIOS-DEMO';
const DEMO_GROUP = 'ЭФБО-99-26';

// 1. Оформление сайта.
cli_heading('Оформление сайта');
local_mireademo_apply_style();
echo "Тема, меню, шрифт, доска объявлений: готово\n";

// 2. Категория и курс.
cli_heading('Курс');
$existing = $DB->get_record('course', ['shortname' => DEMO_COURSE]);
if ($existing) {
    if (!$options['reset']) {
        cli_error("Курс " . DEMO_COURSE . " уже есть. Запустите с --reset, чтобы пересоздать.");
    }
    delete_course($existing, false);
    echo "Старый демо-курс удалён\n";
}

$category = $DB->get_record('course_categories', ['idnumber' => 'mireademo']);
if (!$category) {
    $category = $gen->create_category([
        'name' => 'Институт информационных технологий (демо)',
        'idnumber' => 'mireademo',
    ]);
}

$course = $gen->create_course([
    'fullname' => 'Архитектура компьютера и операционные системы (демо)',
    'shortname' => DEMO_COURSE,
    'category' => $category->id,
    'format' => 'topics',
    'numsections' => 2,
    'summary' => 'Демонстрационный курс для показа критериев оценивания с ползунками.',
    'enablecompletion' => 1,
]);
$DB->set_field('course_sections', 'name', 'Практические занятия', ['course' => $course->id, 'section' => 1]);
$DB->set_field('course_sections', 'name', 'Зачёт', ['course' => $course->id, 'section' => 2]);
rebuild_course_cache($course->id, true);
echo "Курс: {$course->fullname}\n";

// 3. Пользователи.
cli_heading('Пользователи');
$people = [
    ['teacher', 'Алексей', 'Петров', 'Викторович', '', 'editingteacher'],
    ['student1', 'Пётр', 'Иванов', 'Сергеевич', '26Д0001', 'student'],
    ['student2', 'Анна', 'Смирнова', 'Олеговна', '26Д0002', 'student'],
    ['student3', 'Даниил', 'Кузнецов', 'Игоревич', '26Д0003', 'student'],
    ['student4', 'Мария', 'Попова', 'Андреевна', '26Д0004', 'student'],
];
$users = [];
foreach ($people as [$username, $first, $last, $middle, $idnumber, $role]) {
    $user = $DB->get_record('user', ['username' => $username, 'deleted' => 0]);
    if (!$user) {
        $user = $gen->create_user([
            'username' => $username,
            'firstname' => $first,
            'lastname' => $last,
            'middlename' => $middle,
            'idnumber' => $idnumber,
            'department' => $role === 'student' ? DEMO_GROUP : 'Кафедра (демо)',
            'email' => $username . '@example.com',
            'auth' => 'manual',
        ]);
    }
    update_internal_user_password($user, $password);
    $gen->enrol_user($user->id, $course->id, $role);
    $users[$username] = $user;
    echo str_pad($username, 10) . " {$last} {$first} {$middle} ({$role})\n";
}

// 4. Задания.
cli_heading('Задания');
$assigngen = $gen->get_plugin_generator('mod_assign');

/**
 * Создаёт задание.
 */
function mireademo_create_assign($assigngen, $course, $name, $intro, $duedays) {
    $rec = $assigngen->create_instance([
        'course' => $course->id,
        'section' => 1,
        'name' => $name,
        'intro' => $intro,
        'introformat' => FORMAT_HTML,
        'grade' => 10,
        'duedate' => time() + $duedays * DAYSECS,
        'submissiondrafts' => 0,
        'sendnotifications' => 0,
        'sendlatenotifications' => 0,
        'sendstudentnotifications' => 0,
        'assignsubmission_file_enabled' => 1,
        'assignsubmission_file_maxfiles' => 1,
        'assignsubmission_file_maxsizebytes' => 10485760,
        'assignsubmission_onlinetext_enabled' => 0,
        'assignfeedback_comments_enabled' => 1,
    ]);
    return get_coursemodule_from_instance('assign', $rec->id, $course->id, false, MUST_EXIST);
}

/**
 * Включает метод "Ползунки" и сохраняет критерии.
 */
function mireademo_set_criteria($cm, $formname, array $criteria) {
    global $DB;
    $context = context_module::instance($cm->id);
    $manager = get_grading_manager($context, 'mod_assign', 'submissions');
    $manager->set_active_method('sliders');
    $areaid = $DB->get_field('grading_areas', 'id',
        ['contextid' => $context->id, 'component' => 'mod_assign', 'areaname' => 'submissions'], MUST_EXIST);
    $controller = get_grading_manager($areaid)->get_controller('sliders');

    $crits = [];
    $i = 0;
    foreach ($criteria as [$text, $max, $step]) {
        $i++;
        $crits['NEWID' . $i] = ['shortname' => $text, 'maxscore' => $max, 'step' => $step, 'sortorder' => $i];
    }
    $controller->update_definition((object)[
        'name' => $formname,
        'description' => '',
        'descriptionformat' => FORMAT_PLAIN,
        'status' => gradingform_controller::DEFINITION_STATUS_READY,
        'sliders' => ['criteria' => $crits],
    ]);
}

/**
 * Отправляет от имени студента файл-отчёт.
 */
function mireademo_submit($cm, $course, $user, $filename, $fixture) {
    global $DB;
    $context = context_module::instance($cm->id);
    $assign = new assign($context, $cm, $course);
    $submission = $assign->get_user_submission($user->id, true);

    get_file_storage()->create_file_from_pathname([
        'contextid' => $context->id,
        'component' => 'assignsubmission_file',
        'filearea' => 'submission_files',
        'itemid' => $submission->id,
        'filepath' => '/',
        'filename' => $filename,
        'userid' => $user->id,
    ], $fixture);

    $DB->insert_record('assignsubmission_file', (object)[
        'assignment' => $assign->get_instance()->id,
        'submission' => $submission->id,
        'numfiles' => 1,
    ]);

    $submission->status = ASSIGN_SUBMISSION_STATUS_SUBMITTED;
    $submission->timemodified = time() - rand(1, 5) * DAYSECS;
    $DB->update_record('assign_submission', $submission);
}

$pz2 = mireademo_create_assign($assigngen, $course,
    'Практическое задание № 2 (2 практическое занятие)',
    '<p>Сравнение ответов ИИ, генерация и отладка программы в симуляторе. Отчёт загрузите одним файлом .docx.</p>', 9);
mireademo_set_criteria($pz2, 'Критерии ПЗ №2', [
    ['Оформление отчета по порядку', 0.5, 0.1],
    ['Правильный формат ответа и фиксация с оценкой времени в таблице', 1, 0.1],
    ['Сравнение всех ответов на вопросы', 1, 0.1],
    ['Выбор симулятора и Генерация работающей программы', 1, 0.1],
    ['Верификация программы ИИ и ее ручной анализ', 1, 0.1],
    ['Отладка с пометками и ответ на вопросы со скринами', 1, 0.1],
    ['Все скрины «именные», т.е. личное выполнение', 0.5, 0.1],
]);
echo "ПЗ №2: 7 критериев, максимум 6,0, оценка из 10\n";

$pz4 = mireademo_create_assign($assigngen, $course,
    'Практическое задание № 4 (5 практическое занятие)',
    '<p>Работа с процессами и потоками ОС. Отчёт загрузите одним файлом .docx.</p>', 14);
mireademo_set_criteria($pz4, 'Критерии ПЗ №4', [
    ['Оформление отчёта', 1, 0.5],
    ['Выполнение заданий по варианту', 4, 0.5],
    ['Ответы на контрольные вопросы', 3, 0.5],
    ['Именные скрины', 2, 0.5],
]);
echo "ПЗ №4: 4 критерия, максимум 10, оценка из 10\n";

mireademo_create_assign($assigngen, $course,
    'Практическое задание № 5 (критерии настраивает преподаватель)',
    '<p>Задание без критериев: на нём преподаватель показывает, как настроить свой набор.</p>', 21);
echo "ПЗ №5: без критериев (для показа настройки)\n";

// 5. Отправленные работы: 3 студента сдали, 1 нет.
cli_heading('Отправленные работы');
$fixture = __DIR__ . '/../fixtures/report.docx';
foreach (['student1', 'student2', 'student3'] as $username) {
    $u = $users[$username];
    $short = $u->lastname . ' ' . mb_substr($u->firstname, 0, 1) . mb_substr($u->middlename, 0, 1);
    mireademo_submit($pz2, $course, $u, "{$short} " . DEMO_GROUP . " АКиОС ПЗ2.docx", $fixture);
    mireademo_submit($pz4, $course, $u, "{$short} " . DEMO_GROUP . " АКиОС ПЗ4.docx", $fixture);
    echo "{$short}: ПЗ №2, ПЗ №4\n";
}
echo "{$users['student4']->lastname}: не сдала (для сравнения)\n";

purge_all_caches();

cli_heading('Готово');
echo "Курс: {$CFG->wwwroot}/course/view.php?id={$course->id}\n";
echo "Оценивание ПЗ №2: {$CFG->wwwroot}/mod/assign/view.php?id={$pz2->id}&action=grader\n";
echo "Логины: teacher, student1..student4, пароль: {$password}\n";
