// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Редактор критериев в форме задания: строки критериев, сумма,
 * результат пишется JSON-ом в скрытое поле gfs_criteria.
 *
 * @module     gradingform_sliders/criteria_editor
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define('gradingform_sliders/criteria_editor', [], function() {

    var parse = function(v) {
        var n = parseFloat(String(v).replace(',', '.'));
        return isNaN(n) ? 0 : n;
    };

    var fmt = function(v) {
        var s = (Math.round(v * 100) / 100).toFixed(2).replace(/\.?0+$/, '');
        return s.replace('.', ',');
    };

    var esc = function(s) {
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    };

    var init = function(str) {
        var hidden = document.querySelector('input[name="gfs_criteria"]');
        var host = document.querySelector('[data-region="gfs-editor"]');
        if (!hidden || !host) {
            return;
        }
        var rows;
        try {
            rows = JSON.parse(hidden.value || '[]');
        } catch (e) {
            rows = [];
        }
        if (!Array.isArray(rows)) {
            rows = [];
        }

        var save = function() {
            hidden.value = JSON.stringify(rows);
            var sum = 0;
            var count = 0;
            rows.forEach(function(r) {
                if (String(r.shortname || '').trim() !== '') {
                    sum += parse(r.maxscore);
                    count++;
                }
            });
            var sumEl = host.querySelector('.gfs-ed-sum');
            var noteEl = host.querySelector('.gfs-ed-note');
            if (sumEl) {
                sumEl.textContent = fmt(sum);
            }
            if (noteEl) {
                var notint = count > 0 && Math.abs(sum - Math.round(sum)) > 0.000001;
                noteEl.textContent = count === 0 ? str.nocriteria : (notint ? str.sumnotint : str.sumhint);
                noteEl.classList.toggle('text-danger', notint);
            }
        };

        var rowHtml = function(r, i) {
            return '<tr data-index="' + i + '">' +
                '<td class="gfs-ed-num">' + (i + 1) + '</td>' +
                '<td><input type="text" class="form-control gfs-ed-name" maxlength="1333" value="' +
                    esc(r.shortname || '') + '" aria-label="' + esc(str.colname) + '"></td>' +
                '<td><input type="number" class="form-control gfs-ed-max" min="0" step="any" value="' +
                    esc(r.maxscore) + '" aria-label="' + esc(str.colmax) + '"></td>' +
                '<td><input type="number" class="form-control gfs-ed-step" min="0" step="any" value="' +
                    esc(r.step) + '" aria-label="' + esc(str.colstep) + '"></td>' +
                '<td><button type="button" class="btn btn-link text-danger gfs-ed-del" title="' +
                    esc(str.deletecriterion) + '" aria-label="' + esc(str.deletecriterion) + '">&times;</button></td>' +
                '</tr>';
        };

        var render = function() {
            host.innerHTML =
                '<p class="text-muted gfs-ed-hint">' + esc(str.editorhint) + '</p>' +
                '<table class="table gfs-ed-table"><thead><tr>' +
                '<th>№</th><th>' + esc(str.colname) + '</th><th>' + esc(str.colmax) + '</th><th>' +
                esc(str.colstep) + '</th><th></th></tr></thead><tbody>' +
                rows.map(rowHtml).join('') +
                '</tbody></table>' +
                '<div class="gfs-ed-footer">' +
                '<button type="button" class="btn btn-secondary gfs-ed-add">+ ' + esc(str.addcriterion) + '</button>' +
                '<div><span class="gfs-ed-sumlabel">' + esc(str.sumlabel) + ': </span>' +
                '<span class="gfs-ed-sum">0</span>' +
                '<div class="gfs-ed-note small"></div></div>' +
                '</div>';
            save();
        };

        host.addEventListener('input', function(e) {
            var tr = e.target.closest('tr[data-index]');
            if (!tr) {
                return;
            }
            var r = rows[parseInt(tr.dataset.index, 10)];
            if (e.target.classList.contains('gfs-ed-name')) {
                r.shortname = e.target.value;
            } else if (e.target.classList.contains('gfs-ed-max')) {
                r.maxscore = e.target.value;
            } else if (e.target.classList.contains('gfs-ed-step')) {
                r.step = e.target.value;
            }
            save();
        });

        host.addEventListener('click', function(e) {
            if (e.target.closest('.gfs-ed-add')) {
                e.preventDefault();
                rows.push({id: 0, shortname: '', maxscore: 1, step: 0.1});
                render();
                var inputs = host.querySelectorAll('.gfs-ed-name');
                inputs[inputs.length - 1].focus();
            } else if (e.target.closest('.gfs-ed-del')) {
                e.preventDefault();
                rows.splice(parseInt(e.target.closest('tr').dataset.index, 10), 1);
                render();
            }
        });

        render();
    };

    return {init: init};
});
