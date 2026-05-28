(function () {
    'use strict';

    var root = document.querySelector('[data-icp-ip-query]');
    if (!root) {
        return;
    }

    var rangesInput = root.querySelector('[data-role="ranges"]');
    var targetsInput = root.querySelector('[data-role="targets"]');
    var resultInput = root.querySelector('[data-role="result"]');
    var modeButtons = root.querySelectorAll('[data-mode]');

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
        var cidrParts;
        var rangeParts;
        var ip;
        var prefix;
        var size;
        var start;
        var end;

        if (value === '') {
            return null;
        }

        cidrParts = value.split('/');
        if (cidrParts.length === 2) {
            ip = ipToNumber(cidrParts[0]);
            prefix = Number(cidrParts[1]);
            if (ip === null || !Number.isInteger(prefix) || prefix < 0 || prefix > 32) {
                return null;
            }

            size = Math.pow(2, 32 - prefix);
            start = Math.floor(ip / size) * size;
            return {
                start: start,
                end: start + size - 1
            };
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

        ip = ipToNumber(value);
        if (ip === null) {
            return null;
        }

        return {
            start: ip,
            end: ip
        };
    }

    function collectRanges() {
        return rangesInput.value.split(/\r?\n/)
            .map(parseRange)
            .filter(function (range) {
                return range !== null;
            });
    }

    function containsIp(ranges, ip) {
        return ranges.some(function (range) {
            return ip >= range.start && ip <= range.end;
        });
    }

    function run(mode) {
        var ranges = collectRanges();
        var selected = targetsInput.value.split(/\r?\n/).filter(function (line) {
            var value = line.trim();
            var ip = ipToNumber(value);
            var matched;

            if (value === '' || ip === null) {
                return false;
            }

            matched = containsIp(ranges, ip);
            return mode === 'in' ? matched : !matched;
        });

        resultInput.value = selected.join('\n');
    }

    modeButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            run(button.getAttribute('data-mode'));
        });
    });
}());
