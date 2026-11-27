/**
 * Event log controller for the events example page.
 */
(function () {
    'use strict';

    const btnRerun  = document.getElementById('btn-rerun');
    const btnClear  = document.getElementById('btn-clear');
    const logEl     = document.getElementById('log');
    const countEl   = document.getElementById('entry-count');

    function renderEntries(entries) {
        logEl.innerHTML = '';
        entries.forEach(function (e) {
            const div = document.createElement('div');
            div.className = 'entry';
            div.innerHTML =
                '<span class="ts">' + e.ts + '</span>' +
                '<span class="name">' + e.name + '</span>' +
                '<span class="payload persian">' + e.payload + '</span>';
            logEl.appendChild(div);
        });
        countEl.textContent = entries.length;
    }

    btnRerun.addEventListener('click', async function () {
        btnRerun.disabled = true;
        try {
            const r = await fetch('/events/?action=trigger', { cache: 'no-store' });
            const data = await r.json();
            renderEntries(data.entries || []);
        } finally {
            btnRerun.disabled = false;
        }
    });

    btnClear.addEventListener('click', function () {
        logEl.innerHTML = '';
        countEl.textContent = '0';
    });
})();
