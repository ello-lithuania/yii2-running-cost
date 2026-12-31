(function () {
    'use strict';

    if (window.elloRunningCost) {
        return;
    }
    window.elloRunningCost = true;

    function calculate(v, root, number) {
        var kwh = v.watts * v.hours / 1000,
            year = kwh * v.days / 7 * 365;

        function money(value) {
            return (number(value, 2) + ' ' + root.getAttribute('data-currency')).trim();
        }

        if (!(v.watts >= 0 && v.hours >= 0 && v.hours <= 24 && v.days >= 0 && v.days <= 7 && v.price >= 0)) {
            return null;
        }
        return {
            energy: number(year, 1),
            day: money(kwh * v.price),
            month: money(year / 12 * v.price),
            year: money(year * v.price)
        };
    }

    function update(root) {
        var values = {}, valid = true, results;

        root.querySelectorAll('[data-field]').forEach(function (input) {
            var number = parseFloat(input.value);
            values[input.getAttribute('data-field')] = number;
            valid = valid && isFinite(number);
        });

        results = valid ? calculate(values, root, function (value, decimals) {
            var factor = Math.pow(10, decimals);
            return (Math.round(value * factor + 1e-9) / factor).toLocaleString(root.getAttribute('data-locale'), {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals
            });
        }) : null;

        root.querySelectorAll('[data-result]').forEach(function (output) {
            output.textContent = results ? results[output.getAttribute('data-result')] : '–';
        });
    }

    document.addEventListener('input', function (event) {
        var root = event.target.closest && event.target.closest('[data-running-cost]');
        if (root && event.target.hasAttribute('data-field')) {
            update(root);
        }
    });
}());
