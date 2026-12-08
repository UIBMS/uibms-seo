/* Optional admin-only importer; all writes require explicit confirmation. */
(function () {
    'use strict';
    const root = document.querySelector('[data-uibms-migration]');
    if (!root) return;
    const scan = root.querySelector('[data-uibms-scan]');
    const start = root.querySelector('[data-uibms-import]');
    const confirmation = root.querySelector('[data-uibms-migration-confirm]');
    const consent = root.querySelector('[data-uibms-confirm]');
    const report = root.querySelector('[data-uibms-migration-report]');
    const status = root.querySelector('[data-uibms-migration-status]');
    const { __, sprintf } = window.wp.i18n;
    const t = (value) => __(value, 'uibms-seo');
    let token = '', busy = false;

    async function request(command) {
        const body = new URLSearchParams({ action: 'uibms_seo_migration', nonce: root.dataset.nonce,
            command, token, confirmed: consent.checked ? '1' : '0' });
        const response = await fetch(root.dataset.url, { method: 'POST', credentials: 'same-origin', body });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.data && result.data.message || t('Migration request failed.'));
        token = result.data.token;
        return result.data;
    }

    function render(state) {
        report.replaceChildren();
        const c = state.counts;
        const summary = document.createElement('p');
        summary.textContent = sprintf(t('%1$d objects scanned; %2$d write failures.'), c.objects, c.failed);
        report.append(summary);
        const groups = [
            [t('Eligible missing values'), c.mapped],
            [t('Existing UIBMS values preserved'), c.preserved],
            [t('Imported'), c.imported],
            [t('Unsupported or requiring review'), c.unsupported]
        ];
        for (const [label, items] of groups) {
            const heading = document.createElement('h4');
            heading.textContent = label;
            report.append(heading);
            const list = document.createElement('ul');
            const entries = Object.entries(items || {});
            if (!entries.length) {
                const empty = document.createElement('li'); empty.textContent = t('None'); list.append(empty);
            }
            for (const [key, count] of entries) {
                const li = document.createElement('li');
                li.textContent = key.replace(/^_uibms_seo_/, '').replace(/_/g, ' ') + ': ' + count;
                list.append(li);
            }
            report.append(list);
        }
        for (const warning of Object.values(state.warnings || {})) {
            const p = document.createElement('p');
            p.textContent = warning;
            report.append(p);
        }
        report.hidden = false;
    }

    async function run(write) {
        if (busy) return;
        busy = true;
        scan.disabled = true;
        start.disabled = true;
        try {
            let state = await request(write ? 'import_start' : 'scan_start');
            while (state.phase === (write ? 'importing' : 'scanning')) {
                status.textContent = sprintf(write ? t('Importing: %d objects processed…') : t('Scanning: %d objects processed…'), state.counts.objects);
                state = await request(write ? 'import_next' : 'scan_next');
            }
            render(state);
            status.textContent = write ? t('Import finished. Review results before enabling output.') : t('Read-only scan complete.');
            confirmation.hidden = write;
            consent.checked = false;
        } catch (error) {
            status.textContent = error.message + ' ' + t('You can scan again; existing UIBMS values are never overwritten.');
            confirmation.hidden = true;
        } finally {
            busy = false;
            scan.disabled = false;
            start.disabled = !consent.checked || confirmation.hidden;
        }
    }
    scan.addEventListener('click', () => { consent.checked = false; confirmation.hidden = true; run(false); });
    consent.addEventListener('change', () => { start.disabled = busy || !consent.checked; });
    start.addEventListener('click', () => { if (consent.checked) run(true); });
})();
