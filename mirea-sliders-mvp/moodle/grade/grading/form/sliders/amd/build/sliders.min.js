// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Живой пересчёт баллов в форме с ползунками.
 *
 * Обработчики вешаются один раз на document, поэтому форма работает
 * и при подгрузке через AJAX (страница оценивания задания).
 *
 * @module     gradingform_sliders/sliders
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define('gradingform_sliders/sliders', [], function() {
    var bound = false;

    var parse = function(v) {
        var n = parseFloat(String(v).replace(',', '.'));
        return isNaN(n) ? 0 : n;
    };

    var fmt = function(v, d) {
        return v.toFixed(d).replace('.', ',');
    };

    // Привязка значения к шагу и границам.
    var snap = function(v, max, step) {
        if (v < 0) {
            v = 0;
        }
        if (v > max) {
            v = max;
        }
        if (step > 0) {
            v = Math.round(v / step) * step;
            if (v > max) {
                v = max;
            }
        }
        return Math.round(v * 100000) / 100000;
    };

    var recalc = function(root) {
        var d = parseInt(root.dataset.decimals, 10) || 1;
        var maxtotal = parse(root.dataset.maxtotal);
        var total = 0;
        root.querySelectorAll('.gfs-row').forEach(function(row) {
            var input = row.querySelector('input.gfs-score');
            if (!input) {
                return;
            }
            var v = parse(input.value);
            total += v;
            row.classList.toggle('gfs-filled', v > 0);
        });
        total = Math.round(total * 100000) / 100000;

        var el = root.querySelector('.gfs-total-value');
        if (el) {
            el.textContent = fmt(total, d);
        }
        var pct = root.querySelector('.gfs-percent');
        if (pct) {
            pct.textContent = maxtotal > 0 ? Math.round(total / maxtotal * 100) : 0;
        }
        var gradeEl = root.querySelector('.gfs-grade-value');
        if (gradeEl && root.dataset.maxgrade !== '' && maxtotal > 0) {
            var min = parse(root.dataset.mingrade);
            var max = parse(root.dataset.maxgrade);
            var gd = parseInt(root.dataset.gradedecimals, 10) || 0;
            var grade = min + total / maxtotal * (max - min);
            var text = fmt(grade, gd);
            if (gd > 0) {
                text = text.replace(/,?0+$/, '');
            }
            gradeEl.textContent = text;
        }
        root.classList.toggle('gfs-complete', maxtotal > 0 && total >= maxtotal);
    };

    var setRow = function(row, value) {
        var number = row.querySelector('input.gfs-score');
        var range = row.querySelector('input.gfs-range');
        if (!number || !range) {
            return;
        }
        var v = snap(value, parse(range.max), parse(range.step));
        number.value = v;
        range.value = v;
        // Сообщаем форме оценивания, что есть несохранённые изменения.
        number.dispatchEvent(new Event('change', {bubbles: true}));
    };

    var onInput = function(e) {
        var t = e.target;
        if (!t.closest) {
            return;
        }
        var root = t.closest('.gradingform_sliders.gfs-editable');
        var row = t.closest('.gfs-row');
        if (!root || !row) {
            return;
        }
        var number = row.querySelector('input.gfs-score');
        var range = row.querySelector('input.gfs-range');
        if (t === range) {
            number.value = range.value;
        } else if (t === number) {
            if (e.type === 'change') {
                // При выходе из поля приводим значение к шагу и границам.
                var v = snap(parse(number.value), parse(range.max), parse(range.step));
                if (String(v) !== number.value) {
                    number.value = v;
                }
            }
            range.value = parse(number.value);
        }
        recalc(root);
    };

    var copyText = function(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try {
            document.execCommand('copy');
        } catch (err) {
            // Ничего, пользователь скопирует вручную.
        }
        document.body.removeChild(ta);
        return Promise.resolve();
    };

    var onClick = function(e) {
        var btn = e.target.closest ? e.target.closest('.gfs-btn-max, .gfs-btn-clear, .gfs-btn-copy') : null;
        if (!btn) {
            return;
        }
        var root = btn.closest('.gradingform_sliders');
        if (!root) {
            return;
        }
        e.preventDefault();
        var rows = root.querySelectorAll('.gfs-row');
        if (btn.classList.contains('gfs-btn-max')) {
            rows.forEach(function(row) {
                setRow(row, parse(row.querySelector('input.gfs-range').max));
            });
        } else if (btn.classList.contains('gfs-btn-clear')) {
            rows.forEach(function(row) {
                setRow(row, 0);
            });
        } else {
            var lines = [];
            rows.forEach(function(row) {
                var name = row.querySelector('.gfs-name').textContent.trim();
                var v = row.querySelector('input.gfs-score').value;
                var max = row.querySelector('.gfs-max').textContent.trim();
                lines.push(name + ': ' + String(v).replace('.', ',') + ' / ' + max);
            });
            var total = root.querySelector('.gfs-summary');
            lines.push(total ? total.textContent.replace(/\s+/g, ' ').trim() : '');
            var old = btn.textContent;
            copyText(lines.join('\n')).then(function() {
                btn.textContent = '✓ ' + old;
                setTimeout(function() {
                    btn.textContent = old;
                }, 1500);
                return null;
            }).catch(function() {
                return null;
            });
        }
        recalc(root);
    };

    return {
        init: function() {
            if (!bound) {
                document.addEventListener('input', onInput);
                document.addEventListener('change', onInput);
                document.addEventListener('click', onClick);
                bound = true;
            }
            document.querySelectorAll('.gradingform_sliders.gfs-editable').forEach(recalc);
        }
    };
});
