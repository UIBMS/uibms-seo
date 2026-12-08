const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const axe = require('axe-core');

(async () => {
    const base = 'http://127.0.0.1:8080/';
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage({ viewport: { width: 1440, height: 1100 } });
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    const structured = page.locator('.uibms-seo-structured-data');
    const identity = page.locator('#uibms_identity_type');
    const field = name => page.locator('#uibms_business_' + name);
    const week = page.locator('.uibms-business-week');
    const screenshotDir = process.env.UI_SCREENSHOTS || 'ui-screenshots';
    fs.mkdirSync(screenshotDir, { recursive: true });

    const openStructured = async () => {
        await structured.waitFor();
        if (!(await structured.evaluate(el => el.open))) await structured.locator(':scope > summary').click();
    };
    const save = async () => {
        await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), page.locator('#submit').click()]);
        await openStructured();
    };
    const visible = async (selector, value) => {
        await page.locator(selector).waitFor({ state: value ? 'visible' : 'hidden' });
    };
    const check = (v, name) => { assert.ok(v, name); console.log('PASS: ' + name); };
    const audit = async label => {
        await page.addScriptTag({ content: axe.source });
        const violations = await page.evaluate(async () => {
            const result = await axe.run({ include: [['.uibms-seo-settings']] }, {
                runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] }
            });
            return result.violations.map(v => ({ id: v.id, nodes: v.nodes.map(n => n.target) }));
        });
        assert.deepEqual(violations, [], label + ' scoped axe accessibility');
        console.log('PASS: ' + label + ' scoped axe WCAG AA checks');
    };
    const bounds = async () => page.evaluate(() => {
        const rect = id => {
            const e = document.getElementById('uibms_business_' + id);
            const r = e.getBoundingClientRect();
            const l = e.labels[0].getBoundingClientRect();
            return { x:r.x,y:r.y,w:r.width,h:r.height,right:r.right,labelX:l.x,labelBottom:l.bottom };
        };
        const scope = document.querySelector('.uibms-seo-structured-data');
        const table = scope.querySelector('.form-table').getBoundingClientRect();
        const fields = [...scope.querySelectorAll('[data-uibms-business-row]:not([hidden]) input:not([type="hidden"]):not([type="checkbox"]), [data-uibms-business-row]:not([hidden]) select, [data-uibms-business-row]:not([hidden]) textarea')].filter(e => e.getClientRects().length);
        const overflow = fields.filter(e => {
            const r = e.getBoundingClientRect(), td = e.closest('td').getBoundingClientRect();
            return r.x < td.x - 1 || r.right > Math.min(td.right, document.documentElement.clientWidth) + 1;
        }).map(e => e.id);
        return { table:table.width, overflow, street:rect('address_streetAddress'),
            city:rect('address_addressLocality'), region:rect('address_addressRegion'),
            postal:rect('address_postalCode'), country:rect('address_addressCountry'),
            phone:rect('telephone'), email:rect('email'), areas:rect('areas'), profiles:rect('same_as'),
            lat:rect('latitude'), lon:rect('longitude') };
    });
    try {
        await page.goto(base + 'wp-login.php');
        await page.locator('#user_login').fill('seo_admin');
        await page.locator('#user_pass').fill('fixture-only-password-123');
        await page.locator('#wp-submit').click();
        await page.waitForURL(/wp-admin/);
        await page.goto(base + 'wp-admin/options-general.php?page=uibms-seo');
        await openStructured();
        check(await page.locator('link#uibms-seo-settings-css').count() === 1, 'Scoped stylesheet loaded on SEO settings');
        check(await page.locator('.uibms-seo-settings .uibms-seo-section').count() === 8, 'All eight existing settings sections share the native layout');
        await page.locator('.uibms-seo-settings .uibms-seo-section, .uibms-seo-settings .uibms-seo-subsection').evaluateAll(nodes => nodes.forEach(node => { node.open = true; }));
        await identity.selectOption('LocalBusiness');
        await visible('#uibms_business_address_streetAddress', true);
        await visible('[data-uibms-business-row="service"]', false);
        await visible('.uibms-business-week', true);
        await week.locator(':scope > summary').focus();
        await page.keyboard.press('Enter');
        check(await week.evaluate(el => el.open), 'Native weekly details opens by keyboard');
        await page.locator('#uibms_hours_Monday').selectOption('open');
        await visible('#uibms_hours_Monday_opens', true);
        await visible('#uibms_hours_Tuesday_opens', false);
        for (const width of [1440, 1024, 782, 390, 320]) {
            await page.setViewportSize({ width, height: 1100 });
            await page.evaluate(() => window.scrollTo(0,0));
            await page.waitForFunction(() => document.getElementById('uibms_business_address_streetAddress').getBoundingClientRect().width > 0);
            const all = await page.evaluate(() => {
                const root = document.querySelector('.uibms-seo-settings');
                const r = root.getBoundingClientRect();
                const viewport = document.documentElement.clientWidth;
                const visible = el => el.getClientRects().length && el.getBoundingClientRect().width > 0;
                const controls = [...root.querySelectorAll('input:not([type=hidden]), select, textarea, button, summary')].filter(visible);
                const overflow = controls.filter(el => {
                    const b = el.getBoundingClientRect();
                    return b.left < r.left-1 || b.right > Math.min(r.right, viewport)+1;
                }).map(el => el.id || el.textContent.trim().slice(0,48));
                const fieldWidths = [...root.querySelectorAll('.form-table td > input.regular-text, .form-table td > select, .form-table td > textarea')].filter(visible).map(el => el.getBoundingClientRect().width);
                const tables = [...root.querySelectorAll('.form-table')].filter(visible);
                const starts = tables.map(el => el.querySelector('tbody > tr > td')?.getBoundingClientRect().left).filter(Number.isFinite);
                return {width:r.width, overflow, fieldWidths, starts};
            });
            check(all.width<=1024.5, 'Entire SEO settings page bounded at '+width+'px');
            check(!all.overflow.length, 'All settings controls fit at '+width+'px: '+all.overflow.join(','));
            check(all.fieldWidths.every(w=>w<=704.5), 'All direct fields use bounded width at '+width+'px');
            if (width > 782 && all.starts.length) check(Math.max(...all.starts)-Math.min(...all.starts)<=1, 'Shared desktop label and field alignment across sections at '+width+'px');
            const b = await bounds();
            console.log('GEOMETRY ' + width + ' ' + JSON.stringify(b));
            check(b.overflow.length === 0, 'No business control overflow at ' + width + 'px: ' + b.overflow.join(','));
            check(b.areas.w <= 704.5 && b.profiles.w <= 704.5, 'Textareas bounded at ' + width + 'px');
            for (const name of ['street','city','region','postal','country','phone','email','lat','lon']) {
                check(Math.abs(b[name].x-b[name].labelX) <= 1 && b[name].labelBottom <= b[name].y+1, 'Aligned top label '+name+' at '+width+'px');
            }
            if (width === 1440) {
                for (const [a,c] of [['city','region'],['postal','country'],['phone','email'],['lat','lon']]) {
                    check(Math.abs(b[a].y-b[c].y)<=1 && Math.abs(b[a].w-b[c].w)<=1 && b[c].x>b[a].x, a+' and '+c+' aligned in equal desktop columns');
                }
                check(Math.abs(b.street.w-b.areas.w)<=1 && Math.abs(b.street.w-b.profiles.w)<=1, 'Street and multiline fields share common desktop width');
                check(b.table<=1024.5, 'Structured data table bounded on wide desktop');
            }
            if (width <= 782) {
                check(b.region.y>b.city.y && Math.abs(b.region.x-b.city.x)<=1, 'Mobile address fields stack at '+width+'px');
                check(b.email.y>b.phone.y && Math.abs(b.email.x-b.phone.x)<=1, 'Mobile contact fields stack at '+width+'px');
            }
            if (width === 1440 || width === 390) {
                await structured.screenshot({path:screenshotDir+'/local-business-'+width+'.png', animations:'disabled'});
                await page.locator('.uibms-seo-settings').screenshot({path:screenshotDir+'/all-settings-'+width+'.png', animations:'disabled'});
                await audit('Local business '+width+'px');
            }
        }
        await page.setViewportSize({ width: 1440, height: 1100 });
        // Test a representative set of settings outside the business form,
        // keeping optional network notifications and discovery disabled.
        await page.locator('#title_template').fill('{title} | {site}');
        await page.locator('#description_template').fill('{excerpt}');
        await page.locator('#uibms_verify_google').fill('fixture-token_123');
        await page.locator('#uibms_crawler_training').selectOption('block');
        await page.locator('#uibms_identity_name').fill('Fixture Local Business');
        await field('confirmed').check();
        await field('type').selectOption('Restaurant');
        const expected = {
            address_streetAddress: '1 Public Fixture Street', address_addressLocality: 'Paphos',
            address_addressRegion: 'Paphos District', address_postalCode: '8000', address_addressCountry: 'CY',
            telephone: '+357 99123456', email: 'public@example.invalid', areas: 'Paphos, Cyprus\nLimassol, Cyprus',
            same_as: 'https://example.com/fixture-official', service_type: 'Catering',
            latitude: '34.77555', longitude: '32.42111'
        };
        for (const [name,value] of Object.entries(expected)) await field(name).fill(value);
        await page.locator('#uibms_hours_Monday_opens').fill('09:00');
        await page.locator('#uibms_hours_Monday_closes').fill('13:00');
        await page.locator('#uibms_hours_Monday_opens2').fill('17:00');
        await page.locator('#uibms_hours_Monday_closes2').fill('22:00');
        await save();
        check(await identity.inputValue()==='LocalBusiness' && await field('confirmed').isChecked(), 'Native local business mode and confirmation saved');
        assert.equal(await page.locator('#title_template').inputValue(), '{title} | {site}');
        assert.equal(await page.locator('#description_template').inputValue(), '{excerpt}');
        assert.equal(await page.locator('#uibms_verify_google').inputValue(), 'fixture-token_123');
        assert.equal(await page.locator('#uibms_crawler_training').inputValue(), 'block');
        console.log('PASS: Metadata, verification and crawler selections survive same native form save');
        for (const [name,value] of Object.entries(expected)) assert.equal(await field(name).inputValue(),value,'Saved '+name);
        await week.locator(':scope > summary').click();
        assert.equal(await page.locator('#uibms_hours_Monday').inputValue(),'open');
        assert.equal(await page.locator('#uibms_hours_Monday_opens2').inputValue(),'17:00');
        console.log('PASS: All business fields and split opening hours survived native form save');
        await identity.selectOption('ServiceAreaBusiness');
        await visible('#uibms_business_address_streetAddress', false);
        await visible('[data-uibms-business-row="service"]', true);
        check(await field('address_streetAddress').isDisabled(), 'Hidden address is not submitted in service-area mode');
        await field('service_type').fill('Mobile service');
        await save();
        check(await identity.inputValue()==='ServiceAreaBusiness' && await field('address_streetAddress').inputValue()==='', 'Saved service-area mode still clears premises data');
        assert.equal(await field('areas').inputValue(),expected.areas);
        await structured.screenshot({path:screenshotDir+'/service-area-1440.png', animations:'disabled'});
        await audit('Service-area business');
        await identity.selectOption('Organization');
        await save();
        await page.waitForFunction(() => {
            const rows = [...document.querySelectorAll('[data-uibms-business-row="both"]')];
            return rows.length > 0 && rows.every(row => row.hidden
                && row.getClientRects().length === 0
                && [...row.querySelectorAll('input, select, textarea, button')].every(control => control.disabled));
        });
        check(await identity.inputValue()==='Organization', 'Nonbusiness identity remains native and hides and disables all business settings');
        // The importer remains outside the settings form; keyboard and
        // real read-only scan continue working with the shared layout.
        const migration = page.locator('[data-uibms-migration]');
        await migration.locator(':scope > summary').focus();
        await page.keyboard.press('Enter');
        check(await migration.evaluate(el=>el.open), 'Migration opens by keyboard');
        await page.keyboard.press('Tab');
        check(await migration.locator('[data-uibms-scan]').evaluate(el=>el===document.activeElement), 'Keyboard reaches migration scan');
        await migration.locator('[data-uibms-scan]').click();
        await migration.locator('[data-uibms-migration-report]').waitFor({state:'visible'});
        check(await migration.locator('[data-uibms-import]').isDisabled(), 'Read-only scan keeps import behind explicit confirmation');
        await page.goto(base+'wp-admin/options-general.php');
        check(await page.locator('link#uibms-seo-settings-css').count()===0, 'No settings stylesheet on unrelated WordPress admin page');
        await page.goto(base);
        check(await page.locator('link[href*="/uibms-seo/assets/"]').count()===0 && await page.locator('script[src*="/uibms-seo/assets/"]').count()===0, 'No plugin frontend assets');
        assert.deepEqual(errors, [], 'No browser JavaScript errors');
        console.log('PASS: Business layout, responsive controls, data retention and frontend isolation');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
