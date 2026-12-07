<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Контроллер и экземпляр метода оценивания "Ползунки (критерии)".
 *
 * Преподаватель задаёт для каждого задания свой набор критериев
 * (название, максимум, шаг ползунка). При оценивании баллы выставляются
 * ползунками, сумма пересчитывается в шкалу задания (например, из 10).
 *
 * @package    gradingform_sliders
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/grade/grading/form/lib.php');
require_once($CFG->dirroot . '/grade/grading/lib.php');

use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Контроллер формы: хранение и редактирование набора критериев.
 */
class gradingform_sliders_controller extends gradingform_controller {

    /** Оценивание: ползунки активны. */
    const DISPLAY_EVAL = 1;
    /** Оценивание, форма заморожена (значения уходят скрытыми полями). */
    const DISPLAY_EVAL_FROZEN = 2;
    /** Просмотр выставленных баллов преподавателем. */
    const DISPLAY_REVIEW = 3;
    /** Просмотр выставленных баллов студентом. */
    const DISPLAY_VIEW = 4;
    /** Предпросмотр формы на странице управления. */
    const DISPLAY_PREVIEW = 5;

    /** Наибольший максимальный балл одного критерия (ограничение поля number(10,5)). */
    const MAX_SCORE = 1000;
    /** Наибольшее число критериев в одном наборе. */
    const MAX_CRITERIA = 50;
    /** Длина поля shortname в базе. */
    const NAME_LENGTH = 1333;

    /**
     * Renderer плагина.
     *
     * @param moodle_page $page
     * @return gradingform_sliders_renderer
     */
    public function get_renderer(moodle_page $page) {
        return $page->get_renderer('gradingform_sliders');
    }

    /**
     * Загружает определение формы вместе с критериями.
     */
    protected function load_definition() {
        global $DB;
        parent::load_definition();
        if ($this->definition === false) {
            return;
        }
        $this->definition->sliders_criteria = [];
        $records = $DB->get_records('gradingform_sliders_crit',
            ['definitionid' => $this->definition->id], 'sortorder ASC, id ASC');
        foreach ($records as $r) {
            $this->definition->sliders_criteria[$r->id] = [
                'id' => (int)$r->id,
                'sortorder' => (int)$r->sortorder,
                'shortname' => $r->shortname,
                'maxscore' => (float)$r->maxscore,
                'step' => (float)$r->step,
            ];
        }
    }

    /**
     * Сохраняет определение формы.
     *
     * Ожидает $newdefinition->sliders['criteria'] = [ключ => [shortname, maxscore, step, sortorder]],
     * где ключ это id существующего критерия или строка 'NEWIDx' для нового.
     *
     * @param stdClass $newdefinition
     * @param int|null $usermodified
     */
    public function update_definition(stdClass $newdefinition, $usermodified = null) {
        global $DB;

        if ($this->definition === false) {
            // Создаём пустую запись, чтобы получить id определения.
            parent::update_definition(new stdClass(), $usermodified);
            parent::load_definition();
        }

        // Общие поля: name, description, status и т.д.
        parent::update_definition($newdefinition, $usermodified);

        $changed = false;
        if (isset($newdefinition->sliders['criteria']) && is_array($newdefinition->sliders['criteria'])) {
            $existing = $DB->get_records('gradingform_sliders_crit', ['definitionid' => $this->definition->id]);
            $keep = [];
            $sortorder = 0;
            foreach ($newdefinition->sliders['criteria'] as $key => $crit) {
                $crit = (array)$crit;
                $sortorder++;
                $record = (object)[
                    'shortname' => core_text::substr(clean_param(trim((string)$crit['shortname']), PARAM_TEXT),
                        0, self::NAME_LENGTH),
                    'maxscore' => min(self::MAX_SCORE, max(0, (float)$crit['maxscore'])),
                    'step' => max(0.001, (float)($crit['step'] ?? 0.5)),
                    'sortorder' => isset($crit['sortorder']) ? (int)$crit['sortorder'] : $sortorder,
                ];
                if (is_numeric($key) && isset($existing[$key])) {
                    $record->id = (int)$key;
                    if (abs((float)$existing[$key]->maxscore - $record->maxscore) > 0.000001) {
                        $changed = true;
                    }
                    $DB->update_record('gradingform_sliders_crit', $record);
                    $keep[$record->id] = true;
                } else {
                    $record->definitionid = $this->definition->id;
                    $DB->insert_record('gradingform_sliders_crit', $record);
                    $changed = true;
                }
            }
            foreach ($existing as $id => $unused) {
                if (!isset($keep[$id])) {
                    $DB->delete_records('gradingform_sliders_fill', ['criterionid' => $id]);
                    $DB->delete_records('gradingform_sliders_crit', ['id' => $id]);
                    $changed = true;
                }
            }
        }

        $this->load_definition();

        if ($changed) {
            $this->mark_for_regrade();
        }
        $this->sync_assign_max_grade();
    }

    /**
     * Максимальная оценка задания = сумма максимумов критериев.
     */
    public function sync_assign_max_grade() {
        global $CFG, $DB;
        if ($this->get_component() !== 'mod_assign' || $this->get_area() !== 'submissions') {
            return;
        }
        $context = $this->get_context();
        if ($context->contextlevel != CONTEXT_MODULE) {
            return;
        }
        $max = (int)round($this->get_min_max_score()['maxscore']);
        if ($max <= 0) {
            return;
        }
        $cm = get_coursemodule_from_id('assign', $context->instanceid, 0, false, IGNORE_MISSING);
        if (!$cm || !($assign = $DB->get_record('assign', ['id' => $cm->instance]))) {
            return;
        }
        if ((int)$assign->grade !== $max) {
            $DB->set_field('assign', 'grade', $max, ['id' => $assign->id]);
            $assign->grade = $max;
        }
        require_once($CFG->dirroot . '/mod/assign/lib.php');
        $assign->cmidnumber = $cm->idnumber;
        assign_grade_item_update($assign);
    }

    /**
     * Если критерии поменялись, уже выставленные оценки помечаются "требуют пересмотра".
     */
    public function mark_for_regrade() {
        global $DB;
        if ($this->definition && $this->has_active_instances()) {
            $DB->set_field('grading_instances', 'status', gradingform_instance::INSTANCE_STATUS_NEEDUPDATE, [
                'definitionid' => $this->definition->id,
                'status' => gradingform_instance::INSTANCE_STATUS_ACTIVE,
            ]);
        }
    }

    /**
     * Копия определения (для шаблонов и "создать из шаблона").
     *
     * @param gradingform_controller $target
     * @return stdClass
     */
    public function get_definition_copy(gradingform_controller $target) {
        $new = parent::get_definition_copy($target);
        $new->sliders = ['criteria' => []];
        $i = 1;
        foreach ($this->definition->sliders_criteria as $crit) {
            unset($crit['id']);
            $new->sliders['criteria']['NEWID' . $i] = $crit;
            $i++;
        }
        return $new;
    }

    /**
     * Удаляет данные плагина при удалении формы.
     */
    protected function delete_plugin_definition() {
        global $DB;
        $instances = array_keys($DB->get_records('grading_instances',
            ['definitionid' => $this->definition->id], '', 'id'));
        if ($instances) {
            $DB->delete_records_list('gradingform_sliders_fill', 'instanceid', $instances);
            $DB->delete_records_list('grading_instances', 'id', $instances);
        }
        $DB->delete_records('gradingform_sliders_crit', ['definitionid' => $this->definition->id]);
    }

    /**
     * Предпросмотр формы на странице "Расширенное оценивание".
     *
     * @param moodle_page $page
     * @return string
     */
    public function render_preview(moodle_page $page) {
        if (!$this->is_form_defined()) {
            throw new coding_exception('It is the caller\'s responsibility to make sure that the form is actually defined');
        }
        return $this->get_renderer($page)->display_sliders($this->definition->sliders_criteria,
            self::DISPLAY_PREVIEW, 'sliderspreview', null, [], null);
    }

    /**
     * Показ выставленных баллов (отзыв студенту, таблица ответов).
     */
    public function render_grade($page, $itemid, $gradinginfo, $defaultcontent, $cangrade) {
        return $this->get_renderer($page)->display_instances($this->get_active_instances($itemid),
            $defaultcontent, $cangrade);
    }

    /**
     * Сумма максимумов критериев.
     *
     * @return array ['minscore' => 0, 'maxscore' => float]
     */
    public function get_min_max_score() {
        $max = 0;
        if ($this->is_form_defined()) {
            foreach ($this->definition->sliders_criteria as $crit) {
                $max += $crit['maxscore'];
            }
        }
        return ['minscore' => 0, 'maxscore' => $max];
    }

    /**
     * Границы шкалы задания (например 0..10), если они уже заданы модулем.
     *
     * @return array|null ['min' => float, 'max' => float, 'decimals' => bool]
     */
    public function get_grade_bounds() {
        $range = $this->get_grade_range();
        if (empty($range)) {
            return null;
        }
        $keys = array_keys($range);
        sort($keys);
        return [
            'min' => (float)$keys[0],
            'max' => (float)$keys[count($keys) - 1],
            'decimals' => (bool)$this->get_allow_grade_decimals(),
        ];
    }

    /**
     * Сколько знаков после запятой показывать для данного шага.
     *
     * @param float $step
     * @return int
     */
    public static function decimals_for_step($step) {
        $step = (float)$step;
        for ($d = 1; $d <= 3; $d++) {
            if (abs(round($step, $d) - $step) < 0.0000001) {
                return $d;
            }
        }
        return 3;
    }

    /**
     * Форматирует балл с локальным разделителем (0,5).
     *
     * @param float $value
     * @param int $decimals
     * @return string
     */
    public static function format_score($value, $decimals = 1) {
        return format_float((float)$value, $decimals, true);
    }

    /**
     * Описание структуры определения для веб-сервисов core_grading.
     *
     * @return array
     */
    public static function get_external_definition_details() {
        $criteria = new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, 'criterion id', VALUE_OPTIONAL),
                'sortorder' => new external_value(PARAM_INT, 'sortorder', VALUE_OPTIONAL),
                'shortname' => new external_value(PARAM_TEXT, 'criterion text'),
                'maxscore' => new external_value(PARAM_FLOAT, 'maximum score'),
                'step' => new external_value(PARAM_FLOAT, 'slider step'),
            ]), 'definition details', VALUE_OPTIONAL
        );
        return ['sliders_criteria' => $criteria];
    }

    /**
     * Описание структуры заполнения для веб-сервисов core_grading.
     *
     * @return array
     */
    public static function get_external_instance_filling_details() {
        $criteria = new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, 'filling id', VALUE_OPTIONAL),
                'criterionid' => new external_value(PARAM_INT, 'criterion id'),
                'score' => new external_value(PARAM_FLOAT, 'score'),
            ]), 'filling', VALUE_OPTIONAL
        );
        return ['criteria' => $criteria];
    }
}

/**
 * Экземпляр оценивания: баллы одного преподавателя по одной работе.
 */
class gradingform_sliders_instance extends gradingform_instance {

    /** @var array|null кэш выставленных баллов */
    protected $filling = null;

    /** @var array ошибки валидации по критериям */
    protected $validationerrors = [];

    /**
     * Выставленные баллы.
     *
     * @param bool $force
     * @return array ['criteria' => [criterionid => ['id' => , 'score' => ]]]
     */
    public function get_sliders_filling($force = false) {
        global $DB;
        if ($this->filling === null || $force) {
            $this->filling = ['criteria' => []];
            $records = $DB->get_records('gradingform_sliders_fill', ['instanceid' => $this->get_id()]);
            foreach ($records as $r) {
                $this->filling['criteria'][$r->criterionid] = [
                    'id' => (int)$r->id,
                    'criterionid' => (int)$r->criterionid,
                    'score' => (float)$r->score,
                ];
            }
        }
        return $this->filling;
    }

    /**
     * Копирует экземпляр вместе с баллами.
     *
     * @param int $raterid
     * @param int $itemid
     * @return int
     */
    public function copy($raterid, $itemid) {
        global $DB;
        $instanceid = parent::copy($raterid, $itemid);
        foreach ($this->get_sliders_filling()['criteria'] as $criterionid => $record) {
            $DB->insert_record('gradingform_sliders_fill', (object)[
                'instanceid' => $instanceid,
                'criterionid' => $criterionid,
                'score' => $record['score'],
            ]);
        }
        return $instanceid;
    }

    /**
     * Сохраняет баллы из формы.
     *
     * @param array $data
     */
    public function update($data) {
        global $DB;
        $current = $this->get_sliders_filling();
        $definition = $this->get_controller()->get_definition()->sliders_criteria;
        $submitted = isset($data['criteria']) && is_array($data['criteria']) ? $data['criteria'] : [];

        // Сохраняем только критерии этого набора, балл приводим к границам 0..максимум.
        $criteria = [];
        foreach ($definition as $criterionid => $crit) {
            $raw = $submitted[$criterionid]['score'] ?? 0;
            $score = (float)unformat_float((string)$raw);
            $criteria[$criterionid] = min($crit['maxscore'], max(0, $score));
        }

        foreach ($criteria as $criterionid => $score) {
            if (isset($current['criteria'][$criterionid])) {
                $DB->update_record('gradingform_sliders_fill', (object)[
                    'id' => $current['criteria'][$criterionid]['id'],
                    'score' => $score,
                ]);
            } else {
                $DB->insert_record('gradingform_sliders_fill', (object)[
                    'instanceid' => $this->get_id(),
                    'criterionid' => $criterionid,
                    'score' => $score,
                ]);
            }
        }
        foreach ($current['criteria'] as $criterionid => $unused) {
            if (!array_key_exists($criterionid, $criteria)) {
                $DB->delete_records('gradingform_sliders_fill',
                    ['instanceid' => $this->get_id(), 'criterionid' => $criterionid]);
            }
        }
        $this->get_sliders_filling(true);
        parent::update($data);
    }

    /**
     * Удаляет баллы при очистке попытки.
     *
     * @param array $data
     */
    public function clear_attempt($data) {
        global $DB;
        $DB->delete_records('gradingform_sliders_fill', ['instanceid' => $this->get_id()]);
        $this->filling = null;
    }

    /**
     * Итоговая оценка в шкале задания.
     *
     * @return float|int -1 если посчитать нельзя
     */
    public function get_grade() {
        $controller = $this->get_controller();
        $scores = $controller->get_min_max_score();
        $bounds = $controller->get_grade_bounds();
        if (!$bounds || $scores['maxscore'] <= $scores['minscore']) {
            return -1;
        }
        $total = 0;
        foreach ($this->get_sliders_filling()['criteria'] as $record) {
            $total += $record['score'];
        }
        $grade = $bounds['min'] + ($total - $scores['minscore']) / ($scores['maxscore'] - $scores['minscore'])
            * ($bounds['max'] - $bounds['min']);
        return $bounds['decimals'] ? round($grade, 5) : round($grade);
    }

    /**
     * Проверка присланных значений.
     *
     * @param array $elementvalue
     * @return bool
     */
    public function validate_grading_element($elementvalue) {
        $this->validationerrors = [];
        $criteria = $this->get_controller()->get_definition()->sliders_criteria;
        if (!isset($elementvalue['criteria']) || !is_array($elementvalue['criteria'])) {
            return false;
        }
        foreach ($criteria as $id => $crit) {
            if (!isset($elementvalue['criteria'][$id]['score'])) {
                $this->validationerrors[$id] = true;
                continue;
            }
            $score = unformat_float($elementvalue['criteria'][$id]['score'], true);
            if ($score === false || $score === null || $score < 0 || $score > $crit['maxscore'] + 0.000001) {
                $this->validationerrors[$id] = true;
            }
        }
        return empty($this->validationerrors);
    }

    /**
     * Сообщение об ошибке по умолчанию.
     *
     * @return string
     */
    public function default_validation_error_message() {
        return get_string('error_invalidscores', 'gradingform_sliders');
    }

    /**
     * Рисует ползунки внутри формы оценивания задания.
     *
     * @param moodle_page $page
     * @param MoodleQuickForm_grading $gradingformelement
     * @return string
     */
    public function render_grading_element($page, $gradingformelement) {
        $controller = $this->get_controller();
        if (!$gradingformelement->_flagFrozen) {
            $page->requires->js_call_amd('gradingform_sliders/sliders', 'init');
            $mode = gradingform_sliders_controller::DISPLAY_EVAL;
        } else if ($gradingformelement->_persistantFreeze) {
            $mode = gradingform_sliders_controller::DISPLAY_EVAL_FROZEN;
        } else {
            $mode = gradingform_sliders_controller::DISPLAY_REVIEW;
        }

        $criteria = $controller->get_definition()->sliders_criteria;
        $value = $gradingformelement->getValue();
        $html = '';
        if ($value === null) {
            $value = $this->get_sliders_filling();
        } else if (!$this->validate_grading_element($value)) {
            $html .= html_writer::div(get_string('error_invalidscores', 'gradingform_sliders'),
                'alert alert-danger gfs-error');
        }

        $current = $this->get_current_instance();
        if ($current && $current->get_data('status') == gradingform_instance::INSTANCE_STATUS_NEEDUPDATE) {
            $html .= html_writer::div(get_string('needregrade', 'gradingform_sliders'),
                'alert alert-warning', ['role' => 'alert']);
        }

        $html .= $controller->get_renderer($page)->display_sliders($criteria, $mode,
            $gradingformelement->getName(), $value, $this->validationerrors, $controller->get_grade_bounds());
        return $html;
    }
}

// -----------------------------------------------------------------------------
// Колбэки формы модуля: блок «Критерии оценивания» прямо в настройках задания.
// Moodle сам вызывает функции с такими именами у всех плагинов.
// -----------------------------------------------------------------------------

/**
 * Критерии задания для редактора (id, shortname, maxscore, step).
 *
 * @param int $cmid
 * @return array
 */
function gradingform_sliders_get_assign_criteria($cmid) {
    global $DB;
    $context = context_module::instance($cmid, IGNORE_MISSING);
    if (!$context) {
        return [];
    }
    $area = $DB->get_record('grading_areas',
        ['contextid' => $context->id, 'component' => 'mod_assign', 'areaname' => 'submissions']);
    if (!$area || $area->activemethod !== 'sliders') {
        return [];
    }
    $controller = get_grading_manager($area->id)->get_controller('sliders');
    $definition = $controller->get_definition();
    if (!$definition) {
        return [];
    }
    $rows = [];
    foreach ($definition->sliders_criteria as $crit) {
        $rows[] = ['id' => $crit['id'], 'shortname' => $crit['shortname'],
            'maxscore' => $crit['maxscore'], 'step' => $crit['step']];
    }
    return $rows;
}

/**
 * Разбирает JSON из скрытого поля редактора.
 *
 * @param string $json
 * @return array [rows, errors]
 */
function gradingform_sliders_parse_criteria($json) {
    $rows = [];
    $errors = [];
    $data = json_decode((string)$json, true);
    if (!is_array($data)) {
        return [[], []];
    }
    $sum = 0;
    foreach ($data as $row) {
        if (!is_array($row)) {
            continue;
        }
        $name = core_text::substr(clean_param(trim((string)($row['shortname'] ?? '')), PARAM_TEXT),
            0, gradingform_sliders_controller::NAME_LENGTH);
        if ($name === '') {
            continue;
        }
        if (count($rows) >= gradingform_sliders_controller::MAX_CRITERIA) {
            $errors[] = get_string('error_rowlimit', 'gradingform_sliders', gradingform_sliders_controller::MAX_CRITERIA);
            break;
        }
        $max = (float)str_replace(',', '.', (string)($row['maxscore'] ?? 0));
        $step = (float)str_replace(',', '.', (string)($row['step'] ?? 0));
        $n = count($rows) + 1;
        if ($max <= 0 || $max > gradingform_sliders_controller::MAX_SCORE) {
            $errors[] = get_string('error_rowmax', 'gradingform_sliders', $n);
        }
        if ($step <= 0 || $step > $max) {
            $errors[] = get_string('error_rowstep', 'gradingform_sliders', $n);
        }
        $sum += $max;
        $rows[] = ['id' => (int)($row['id'] ?? 0), 'shortname' => $name, 'maxscore' => $max, 'step' => $step];
    }
    if ($rows && abs($sum - round($sum)) > 0.000001) {
        $errors[] = get_string('error_sumint', 'gradingform_sliders',
            gradingform_sliders_controller::format_score($sum, 2));
    }
    return [$rows, $errors];
}

/**
 * Добавляет блок критериев в форму создания/редактирования задания.
 *
 * @param moodleform_mod $formwrapper
 * @param MoodleQuickForm $mform
 */
function gradingform_sliders_coursemodule_standard_elements($formwrapper, $mform) {
    global $PAGE;
    $current = $formwrapper->get_current();
    if (empty($current->modulename) || $current->modulename !== 'assign') {
        return;
    }
    if (!has_capability('moodle/grade:managegradingforms', $formwrapper->get_context())) {
        return;
    }

    $rows = !empty($current->coursemodule) ? gradingform_sliders_get_assign_criteria($current->coursemodule) : [];

    // Каждый элемент в своей переменной: insertElementBefore() принимает элемент по ссылке,
    // и при общей переменной цикла все вставленные элементы превратились бы в последний.
    $hdr = $mform->createElement('header', 'gfs_hdr', get_string('criteriaheader', 'gradingform_sliders'));
    $editor = $mform->createElement('static', 'gfs_editor', '',
        html_writer::div(get_string('jsrequired', 'gradingform_sliders'), 'gfs-editor',
            ['data-region' => 'gfs-editor']));
    $hidden = $mform->createElement('hidden', 'gfs_criteria', json_encode($rows));
    if ($mform->elementExists('modstandardelshdr')) {
        $mform->insertElementBefore($hdr, 'modstandardelshdr');
        $mform->insertElementBefore($editor, 'modstandardelshdr');
        $mform->insertElementBefore($hidden, 'modstandardelshdr');
    } else {
        $mform->addElement($hdr);
        $mform->addElement($editor);
        $mform->addElement($hidden);
    }
    $mform->setType('gfs_criteria', PARAM_RAW);
    $mform->setExpanded('gfs_hdr', true);

    $strings = [];
    foreach (['editorhint', 'colname', 'colmax', 'colstep', 'addcriterion', 'deletecriterion',
            'sumlabel', 'sumhint', 'sumnotint', 'nocriteria'] as $key) {
        $strings[$key] = get_string('ed_' . $key, 'gradingform_sliders');
    }
    $PAGE->requires->js_call_amd('gradingform_sliders/criteria_editor', 'init', [$strings]);
}

/**
 * Проверка критериев при сохранении формы задания.
 *
 * @param moodleform_mod $formwrapper
 * @param array $data
 * @return array
 */
function gradingform_sliders_coursemodule_validation($formwrapper, $data) {
    if (($data['modulename'] ?? '') !== 'assign' || !isset($data['gfs_criteria'])) {
        return [];
    }
    if (!has_capability('moodle/grade:managegradingforms', $formwrapper->get_context())) {
        return [];
    }
    [$rows, $errors] = gradingform_sliders_parse_criteria($data['gfs_criteria']);
    return $errors ? ['gfs_editor' => implode('<br>', $errors)] : [];
}

/**
 * После сохранения задания: включает метод и сохраняет критерии.
 *
 * @param stdClass $data
 * @param stdClass $course
 * @return stdClass
 */
function gradingform_sliders_coursemodule_edit_post_actions($data, $course) {
    global $DB;
    if (($data->modulename ?? '') !== 'assign' || !isset($data->gfs_criteria) || empty($data->coursemodule)) {
        return $data;
    }
    $context = context_module::instance($data->coursemodule);
    if (!has_capability('moodle/grade:managegradingforms', $context)) {
        return $data;
    }
    [$rows, $errors] = gradingform_sliders_parse_criteria($data->gfs_criteria);
    if ($errors) {
        return $data;
    }

    $manager = get_grading_manager($context, 'mod_assign', 'submissions');

    if (!$rows) {
        // Критерии убрали: задание снова оценивается обычным способом.
        if ($manager->get_active_method() === 'sliders') {
            $manager->set_active_method('');
        }
        return $data;
    }

    $manager->set_active_method('sliders');
    $areaid = $DB->get_field('grading_areas', 'id',
        ['contextid' => $context->id, 'component' => 'mod_assign', 'areaname' => 'submissions'], MUST_EXIST);
    $controller = get_grading_manager($areaid)->get_controller('sliders');

    $existing = $controller->get_definition() ? $controller->get_definition()->sliders_criteria : [];
    $criteria = [];
    $new = 0;
    foreach ($rows as $i => $row) {
        $key = ($row['id'] && isset($existing[$row['id']])) ? $row['id'] : 'NEWID' . (++$new);
        $criteria[$key] = ['shortname' => $row['shortname'], 'maxscore' => $row['maxscore'],
            'step' => $row['step'], 'sortorder' => $i + 1];
    }
    $controller->update_definition((object)[
        'name' => get_string('defaultformname', 'gradingform_sliders'),
        'description' => '',
        'descriptionformat' => FORMAT_PLAIN,
        'status' => gradingform_controller::DEFINITION_STATUS_READY,
        'sliders' => ['criteria' => $criteria],
    ]);
    return $data;
}
