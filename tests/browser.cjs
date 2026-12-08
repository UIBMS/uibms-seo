const { chromium } = require('playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');

(async () => {
    const fixture = JSON.parse(fs.readFileSync(process.env.FIXTURE_FILE, 'utf8'));
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage();
    try {
        await page.goto(fixture.base + 'wp-login.php');
        await page.locator('#user_login').fill('seo_admin');
        await page.locator('#user_pass').fill('fixture-only-password-123');
        await page.locator('#wp-submit').click();
        await page.waitForURL(/wp-admin/);
        await page.goto(fixture.base + 'wp-admin/options-general.php?page=uibms-seo');
        await page.getByRole('heading', { name: 'SEO Settings' }).waitFor();
        assert.equal(await page.locator('#adminmenu > li.toplevel_page_uibms-seo').count(), 0);
        await page.locator('[data-uibms-migration] summary').click();
        await page.getByRole('button', { name: 'Scan Rank Math data' }).click();
        await page.waitForFunction(() => document.querySelector('[data-uibms-migration-status]')?.textContent.includes('Read-only scan complete'), null, { timeout: 60000 });
        assert.equal(await page.locator('[data-uibms-import]').isDisabled(), true);
        console.log('PASS: native Settings SEO, read-only browser scan and confirmation gate');
        await page.goto(fixture.base + 'wp-admin/post.php?post=' + fixture.post_id + '&action=edit&seo_classic=1');
        await page.locator('[data-uibms-classic]').waitFor();
        assert.equal(await page.locator('#_uibms_seo_title').inputValue(), 'Fixture custom title');
        console.log('PASS: classic fallback');
        await page.goto(fixture.base + 'wp-admin/post.php?post=' + fixture.post_id + '&action=edit');
        await page.waitForFunction(() => window.wp?.data?.select('core/editor')?.getCurrentPostId?.(), null, { timeout: 60000 });
        // Use the native editor store to open the existing document sidebar.
        await page.evaluate(() => {
            const edit = wp.data.dispatch('core/edit-post');
            if (edit?.openGeneralSidebar) edit.openGeneralSidebar('edit-post/document');
            const editor = wp.data.dispatch('core/editor');
            if (editor?.setIsInserterOpened) editor.setIsInserterOpened(false);
        });
        const panel = page.getByRole('button', { name: 'SEO', exact: true }).first();
        await panel.waitFor({ timeout: 60000 });
        const field = page.getByLabel('SEO title', { exact: true });
        if (!(await field.isVisible())) await panel.click();
        await field.waitFor({ timeout: 30000 });
        assert.equal(await field.inputValue(), 'Fixture custom title');
        await field.fill('Fixture updated title');
        await page.waitForFunction(() => wp.data.select('core/editor').getEditedPostAttribute('meta')._uibms_seo_title === 'Fixture updated title');
        console.log('PASS: native Gutenberg document SEO panel and metadata editing');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
