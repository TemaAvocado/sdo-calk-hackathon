<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Отрисовка формы с ползунками.
 *
 * @package    gradingform_sliders
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Renderer метода оценивания "Ползунки".
 */
class gradingform_sliders_renderer extends plugin_renderer_base {

    /**
     * Блок критериев с ползунками.
     *
     * @param array $criteria критерии из определения
     * @param int $mode режим gradingform_sliders_controller::DISPLAY_*
     * @param string $elementname имя элемента формы (advancedgrading)
     * @param array|null $values ['criteria' => [id => ['score' => ]]]
     * @param array $errors [criterionid => true]
     * @param array|null $bounds шкала задания ['min', 'max', 'decimals']
     * @return string
     */
    public function display_sliders($criteria, $mode, $elementname, $values, $errors, $bounds) {
        $editable = ($mode == gradingform_sliders_controller::DISPLAY_EVAL);
        $preview = ($mode == gradingform_sliders_controller::DISPLAY_PREVIEW);

        $decimals = 1;
        $maxtotal = 0;
        $total = 0;
        foreach ($criteria as $id => $crit) {
            $decimals = max($decimals, gradingform_sliders_controller::decimals_for_step($crit['step']));
            $maxtotal += $crit['maxscore'];
            if (isset($values['criteria'][$id]['score'])) {
                $total += unformat_float($values['criteria'][$id]['score']);
            }
        }

        $attrs = [
            'class' => 'gradingform_sliders' . ($editable ? ' gfs-editable' : ' gfs-readonly'),
            'data-maxtotal' => $maxtotal,
            'data-decimals' => $decimals,
            'data-mingrade' => $bounds ? $bounds['min'] : '',
            'data-maxgrade' => $bounds ? $bounds['max'] : '',
            'data-gradedecimals' => ($bounds && $bounds['decimals']) ? 2 : 0,
        ];
        $out = html_writer::start_div('', $attrs);
        $out .= html_writer::div(get_string('formtitle', 'gradingform_sliders'), 'gfs-title');

        $n = 0;
        foreach ($criteria as $id => $crit) {
            $n++;
            $score = isset($values['criteria'][$id]['score']) ? unformat_float($values['criteria'][$id]['score']) : 0;
            $out .= $this->criterion_row($n, $id, $crit, $score, $mode, $elementname, !empty($errors[$id]), $decimals);
        }

        // Итог.
        $percent = $maxtotal > 0 ? round($total / $maxtotal * 100) : 0;
        $totalhtml = html_writer::span(get_string('total', 'gradingform_sliders') . ': ', 'gfs-total-label')
            . html_writer::span(gradingform_sliders_controller::format_score($total, $decimals), 'gfs-total-value')
            . html_writer::span(' / ', 'gfs-sep')
            . html_writer::span(gradingform_sliders_controller::format_score($maxtotal, $decimals), 'gfs-total-max')
            . html_writer::span(' (' . html_writer::span($percent, 'gfs-percent') . '%)', 'gfs-percent-wrap');

        $gradehtml = '';
        $samescale = $bounds && abs($bounds['max'] - $maxtotal) < 0.000001 && $bounds['min'] == 0;
        $showgrade = $editable || !$samescale;
        if ($bounds && $maxtotal > 0 && $showgrade) {
            $grade = $bounds['min'] + $total / $maxtotal * ($bounds['max'] - $bounds['min']);
            $gd = $bounds['decimals'] ? 2 : 0;
            $gradehtml = html_writer::div(
                html_writer::span(get_string('gradeoutof', 'gradingform_sliders', format_float($bounds['max'], 0)),
                    'gfs-grade-label')
                . html_writer::span(format_float($grade, $gd, true, true), 'gfs-grade-value'),
                'gfs-grade');
        }

        $actions = '';
        if ($editable) {
            $actions = html_writer::div(
                html_writer::tag('button', get_string('setmax', 'gradingform_sliders'),
                    ['type' => 'button', 'class' => 'btn btn-outline-secondary btn-sm gfs-btn-max'])
                . html_writer::tag('button', get_string('copy', 'gradingform_sliders'),
                    ['type' => 'button', 'class' => 'btn btn-outline-primary btn-sm gfs-btn-copy'])
                . html_writer::tag('button', get_string('clearall', 'gradingform_sliders'),
                    ['type' => 'button', 'class' => 'btn btn-outline-secondary btn-sm gfs-btn-clear']),
                'gfs-actions');
        }

        $out .= html_writer::div(
            html_writer::div($totalhtml, 'gfs-summary') . $gradehtml . $actions,
            'gfs-footer');

        if ($preview) {
            $out .= html_writer::div(get_string('previewnote', 'gradingform_sliders'), 'gfs-note');
        }
        $out .= html_writer::end_div();
        return $out;
    }

    /**
     * Одна строка критерия.
     */
    protected function criterion_row($n, $id, $crit, $score, $mode, $elementname, $haserror, $decimals) {
        $editable = ($mode == gradingform_sliders_controller::DISPLAY_EVAL);
        $max = (float)$crit['maxscore'];
        $step = (float)$crit['step'];
        $classes = 'gfs-row' . ($score > 0 ? ' gfs-filled' : '') . ($haserror ? ' gfs-haserror' : '');
        $label = $n . '. ' . format_string($crit['shortname']);
        // Для атрибутов: html_writer сам экранирует значение.
        $arialabel = $n . '. ' . format_string($crit['shortname'], true, ['escape' => false]);
        $inputid = 'gfs-' . clean_param($elementname, PARAM_ALPHANUMEXT) . '-' . $id;

        $controls = '';
        if ($editable) {
            $name = $elementname . '[criteria][' . $id . '][score]';
            $controls .= html_writer::empty_tag('input', [
                'type' => 'number', 'class' => 'gfs-score form-control', 'id' => $inputid,
                'name' => $name, 'value' => self::plain($score), 'min' => 0, 'max' => self::plain($max),
                'step' => 'any', 'data-step' => self::plain($step), 'inputmode' => 'decimal',
                'aria-label' => $arialabel,
            ]);
        } else {
            $controls .= html_writer::span(gradingform_sliders_controller::format_score($score, $decimals),
                'gfs-score gfs-score-static');
            if ($mode == gradingform_sliders_controller::DISPLAY_EVAL_FROZEN) {
                $controls .= html_writer::empty_tag('input', ['type' => 'hidden',
                    'name' => $elementname . '[criteria][' . $id . '][score]', 'value' => self::plain($score)]);
            }
        }
        $controls .= html_writer::span(get_string('upto', 'gradingform_sliders'), 'gfs-to');
        $controls .= html_writer::span(gradingform_sliders_controller::format_score($max, $decimals), 'gfs-max');
        if (!$editable && $mode != gradingform_sliders_controller::DISPLAY_PREVIEW) {
            // У студента и в просмотре: полоска заполнения вместо неактивного ползунка.
            $pct = $max > 0 ? max(0, min(100, round($score / $max * 100))) : 0;
            $controls .= html_writer::div(html_writer::div('', 'gfs-bar-fill', ['style' => 'width: ' . $pct . '%']),
                'gfs-bar', ['role' => 'img', 'aria-label' => $pct . '%']);
            return html_writer::div(
                html_writer::span($label, 'gfs-name') . html_writer::div($controls, 'gfs-controls'),
                $classes, ['data-criterionid' => $id]);
        }
        $rangeattrs = [
            'type' => 'range', 'class' => 'gfs-range', 'min' => 0, 'max' => self::plain($max),
            'step' => self::plain($step), 'value' => self::plain($score), 'tabindex' => $editable ? 0 : -1,
            'aria-label' => $arialabel,
        ];
        if (!$editable) {
            $rangeattrs['disabled'] = 'disabled';
        }
        $controls .= html_writer::empty_tag('input', $rangeattrs);

        return html_writer::div(
            html_writer::tag('label', $label, ['class' => 'gfs-name', 'for' => $editable ? $inputid : null])
            . html_writer::div($controls, 'gfs-controls'),
            $classes, ['data-criterionid' => $id]);
    }

    /**
     * Число в "машинном" виде для атрибутов (0.5).
     *
     * @param float $v
     * @return string
     */
    protected static function plain($v) {
        $s = rtrim(rtrim(sprintf('%.5F', (float)$v), '0'), '.');
        return $s === '' || $s === '-0' ? '0' : $s;
    }

    /**
     * Все активные экземпляры (обычно один).
     */
    public function display_instances($instances, $defaultcontent, $cangrade) {
        $out = '';
        if (count($instances)) {
            $out .= html_writer::start_div('advancedgrade');
            $idx = 0;
            foreach ($instances as $instance) {
                $out .= $this->display_instance($instance, $idx++, $cangrade);
            }
            $out .= html_writer::end_div();
        }
        return $out . $defaultcontent;
    }

    /**
     * Один экземпляр в режиме просмотра.
     */
    public function display_instance(gradingform_sliders_instance $instance, $idx, $cangrade) {
        $controller = $instance->get_controller();
        $mode = $cangrade ? gradingform_sliders_controller::DISPLAY_REVIEW : gradingform_sliders_controller::DISPLAY_VIEW;
        return $this->display_sliders($controller->get_definition()->sliders_criteria, $mode,
            'slidersview' . $idx, $instance->get_sliders_filling(), [], $controller->get_grade_bounds());
    }
}
