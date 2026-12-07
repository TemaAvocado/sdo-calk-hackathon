<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Строки метода оценивания "Ползунки" (русский).
 *
 * @package    gradingform_sliders
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Оценивание по критериям';
$string['addcriteria'] = 'Добавить ещё 2 критерия';
$string['clearall'] = 'Очистить всё';
$string['copy'] = 'Копировать';
$string['criteria'] = 'Критерии';
$string['criteriaheader'] = 'Критерии оценивания';
$string['criteriahelp'] = 'Для каждого критерия задайте максимум баллов и шаг ползунка. Пустые строки игнорируются.';
$string['criterionno'] = 'Критерий {no}';
$string['defaultformname'] = 'Критерии оценивания';
$string['defineform'] = 'Критерии оценивания';
$string['deletecriterion'] = 'Удалить этот критерий';
$string['ed_addcriterion'] = 'Добавить критерий';
$string['ed_colmax'] = 'Макс. балл';
$string['ed_colname'] = 'Критерий';
$string['ed_colstep'] = 'Шаг';
$string['ed_deletecriterion'] = 'Удалить критерий';
$string['ed_editorhint'] = 'Добавьте критерии и максимальный балл за каждый. Сумма баллов станет максимальной оценкой за задание. Оставьте список пустым, чтобы оценивать задание обычным способом.';
$string['ed_nocriteria'] = 'Критериев нет: задание оценивается обычным способом.';
$string['ed_sumhint'] = 'Будет установлена автоматически при сохранении.';
$string['ed_sumlabel'] = 'Максимальная оценка за задание';
$string['ed_sumnotint'] = 'Сумма должна быть целым числом: поправьте баллы.';
$string['error_invalidscores'] = 'Проверьте баллы: каждое значение должно быть от 0 до максимума критерия.';
$string['error_maxscore'] = 'Максимум должен быть больше 0 и не больше 1000';
$string['error_nocriteria'] = 'Добавьте хотя бы один критерий';
$string['error_rowmax'] = 'Критерий {$a}: максимальный балл должен быть больше 0 и не больше 1000.';
$string['error_rowlimit'] = 'Слишком много критериев (не больше {$a}).';
$string['error_rowstep'] = 'Критерий {$a}: шаг должен быть больше 0 и не больше максимального балла.';
$string['error_step'] = 'Шаг должен быть больше 0 и не больше максимума';
$string['error_sumint'] = 'Сумма баллов ({$a}) должна быть целым числом, потому что она станет максимальной оценкой за задание.';
$string['formdescription'] = 'Описание';
$string['formname'] = 'Название набора критериев';
$string['formtitle'] = 'Сумма баллов по критериям';
$string['gradeoutof'] = 'Оценка из {$a}';
$string['jsrequired'] = 'Для редактирования критериев нужен JavaScript.';
$string['maxscore'] = 'Максимум баллов';
$string['needregrade'] = 'Критерии были изменены после выставления оценки. Проверьте баллы и сохраните оценку заново.';
$string['previewnote'] = 'Предпросмотр: так форма будет выглядеть при оценивании работы.';
$string['privacy:metadata:criterionid'] = 'Критерий, по которому выставлен балл.';
$string['privacy:metadata:fillingssummary'] = 'Баллы, выставленные по каждому критерию.';
$string['privacy:metadata:instanceid'] = 'Экземпляр оценивания.';
$string['privacy:metadata:score'] = 'Выставленный балл.';
$string['regradewarning'] = 'По этой форме уже выставлены оценки. Если изменить максимумы или состав критериев, эти оценки будут помечены как требующие пересмотра.';
$string['saved'] = 'Критерии сохранены';
$string['savedraft'] = 'Сохранить как черновик';
$string['saveready'] = 'Сохранить и использовать';
$string['setmax'] = 'Все на максимум';
$string['step'] = 'Шаг ползунка';
$string['total'] = 'Итого';
$string['upto'] = 'до';
