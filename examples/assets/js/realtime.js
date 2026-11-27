/**
 * Real-time clock controller.
 *
 * Polls the ?action=tick endpoint every second, updates the long and
 * compact clock displays plus the info panel, and supports pause and
 * display-mode toggles.
 */
(function () {
    'use strict';

    const longEl    = document.getElementById('clock-long');
    const compactEl = document.getElementById('clock-compact');
    const weekdayEl = document.getElementById('info-weekday');
    const seasonEl  = document.getElementById('info-season');
    const animalEl  = document.getElementById('info-animal');
    const tsEl      = document.getElementById('info-ts');
    const btnPause  = document.getElementById('btn-pause');
    const btnMode   = document.getElementById('btn-mode');

    let running = true;
    let compactMode = false;
    let timer = null;

    async function tick() {
        try {
            const resp = await fetch('/realtime-clock/?action=tick', { cache: 'no-store' });
            if (!resp.ok) return;
            const data = await resp.json();
            longEl.textContent    = compactMode ? data.compact : data.long;
            compactEl.textContent = compactMode ? data.long : data.compact;
            weekdayEl.textContent = data.weekday;
            seasonEl.textContent  = data.season;
            animalEl.textContent  = data.animal;
            tsEl.textContent      = data.timestamp;
        } catch (e) {
            longEl.textContent = 'خطا در دریافت زمان';
        }
    }

    function start() {
        if (timer) return;
        timer = setInterval(tick, 1000);
        tick();
    }

    function stop() {
        if (timer) {
            clearInterval(timer);
            timer = null;
        }
    }

    btnPause.addEventListener('click', () => {
        running = !running;
        if (running) {
            start();
            btnPause.textContent = 'توقف';
        } else {
            stop();
            btnPause.textContent = 'ادامه';
        }
    });

    btnMode.addEventListener('click', () => {
        compactMode = !compactMode;
        tick();
    });

    start();
})();
