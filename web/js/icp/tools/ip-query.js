(function () {
    'use strict';

    var root = document.querySelector('[data-icp-ip-query]');
    if (!root) {
        return;
    }

    if (root.__icpIpQueryBound) {
        return;
    }

    var rangesInput = root.querySelector('[data-role="ranges"]');
    var targetsInput = root.querySelector('[data-role="targets"]');
    var resultInput = root.querySelector('[data-role="result"]');
    var modeButtons = root.querySelectorAll('[data-mode]');
    var alertBox = root.querySelector('[data-role="alert"]');

    if (!rangesInput || !targetsInput || !resultInput || modeButtons.length === 0) {
        return;
    }

    if (!alertBox) {
        alertBox = document.createElement('div');
        alertBox.className = 'alert alert-warning d-none';
        alertBox.setAttribute('role', 'alert');
        alertBox.setAttribute('data-role', 'alert');
        root.insertBefore(alertBox, root.firstChild);
    }

    root.__icpIpQueryBound = true;

    function showAlert(message) {
        alertBox.textContent = message;
        alertBox.classList.remove('d-none');
    }

    function hideAlert() {
        alertBox.textContent = '';
        alertBox.classList.add('d-none');
    }

    function ipToNumber(ip) {
        var parts = String(ip).trim().split('.');
        if (parts.length !== 4) {
            return null;
        }

        var total = 0;
        for (var index = 0; index < parts.length; index += 1) {
            if (!/^\d{1,3}$/.test(parts[index])) {
                return null;
            }

            var part = Number(parts[index]);
            if (part < 0 || part > 255) {
                return null;
            }

            total = (total * 256) + part;
        }

        return total;
    }

    function parseRange(line) {
        var value = String(line).trim();
        var rangeParts;
        var ip;
        var start;
        var end;

        if (value === '' || value.indexOf(':') !== -1) {
            return null;
        }

        if (value.indexOf('/') !== -1) {
            return null;
        }

        rangeParts = value.split('-');
        if (rangeParts.length === 2) {
            start = ipToNumber(rangeParts[0]);
            end = ipToNumber(rangeParts[1]);
            if (start === null || end === null) {
                return null;
            }

            return {
                start: Math.min(start, end),
                end: Math.max(start, end)
            };
        }

        if (rangeParts.length > 2) {
            return null;
        }

        ip = ipToNumber(value);
        if (ip === null) {
            return null;
        }

        return {
            start: ip,
            end: ip
        };
    }

    function collectRanges(value) {
        var ranges = [];
        value.split(/\r?\n/).forEach(function (line) {
            var range = parseRange(line);
            if (range !== null) {
                ranges.push(range);
            }
        });

        return ranges;
    }

    function collectTargets(value) {
        var targets = [];
        value.split(/\r?\n/).forEach(function (line) {
            var original = line.trim();
            var ip;

            if (original === '' || original.indexOf(':') !== -1) {
                return;
            }

            ip = ipToNumber(original);
            if (ip === null) {
                return;
            }

            targets.push({
                original: original,
                value: ip
            });
        });

        return targets;
    }

    function containsIp(ranges, ip) {
        return ranges.some(function (range) {
            return ip >= range.start && ip <= range.end;
        });
    }

    function run(mode) {
        var rangesRaw = rangesInput.value;
        var targetsRaw = targetsInput.value;
        var ranges;
        var targets;
        var selected;

        resultInput.value = '';

        if (rangesRaw.trim() === '') {
            showAlert('请填写 IP 段。');
            return;
        }

        if (targetsRaw.trim() === '') {
            showAlert('请输入需要对比的 IP 列表。');
            return;
        }

        ranges = collectRanges(rangesRaw);
        if (ranges.length === 0) {
            showAlert('没有可用的有效 IP 段。');
            return;
        }

        targets = collectTargets(targetsRaw);
        if (targets.length === 0) {
            showAlert('没有可用于对比的有效 IPv4。');
            return;
        }

        hideAlert();
        selected = targets.filter(function (target) {
            var matched;

            matched = containsIp(ranges, target.value);
            return mode === 'in' ? matched : !matched;
        }).map(function (target) {
            return target.original;
        });

        resultInput.value = selected.join('\n');
    }

    Array.prototype.forEach.call(modeButtons, function (button) {
        button.addEventListener('click', function () {
            run(button.getAttribute('data-mode'));
        });
    });
}());
