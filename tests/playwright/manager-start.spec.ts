const {test, expect} = require(process.env.SEN6_PLAYWRIGHT_MODULE || '@playwright/test');
const fs = require('node:fs');

// Local Moodle with synthetic accounts and a Webex API stub. Never use a customer instance.
const fixturePath = process.env.WEBEX_MANAGER_QA_FIXTURE;
if (!fixturePath) {
    throw new Error('Set WEBEX_MANAGER_QA_FIXTURE to the local laboratory fixture.');
}
const fixture = JSON.parse(fs.readFileSync(fixturePath, 'utf8'));
const base = new URL(fixture.baseURL);
if (!['127.0.0.1', 'localhost'].includes(base.hostname)) {
    throw new Error('This test requires a local Moodle laboratory.');
}

async function prepare(page, role) {
    await page.route('**/*', async route => {
        const url = new URL(route.request().url());
        if (url.origin === base.origin) {
            return route.continue();
        }
        if (url.href === 'https://example.webex.com/qa-host') {
            return route.fulfill({contentType: 'text/html', body: '<h1>QA organiser</h1>'});
        }
        return route.abort();
    });
    const user = fixture.users[role];
    await page.goto(`${base.origin}/login/index.php`);
    await page.locator('#username').fill(user.username);
    await page.locator('#password').fill(user.password);
    await page.locator('#loginbtn').click();
    await expect(page).not.toHaveURL(/\/login\//);
    await page.goto(`${base.origin}/mod/webexmeetings/view.php?id=${fixture.cms.open}`);
}

async function state(page) {
    const response = await page.request.get(`${base.origin}/qa-state.php`);
    expect(response.ok()).toBeTruthy();
    return response.json();
}

for (const role of ['manager', 'administrator', 'delegate', 'teacher', 'tutor', 'presenter',
        'trainer', 'scientific', 'moderator', 'expert', 'staff']) {
    test(`${role}: organiser access without changing the Webex connection`, async ({page}, testInfo) => {
        await prepare(page, role);
        const before = await state(page);
        const button = page.getByRole('button', {name: 'Start as organiser', exact: true});
        await expect(button).toBeVisible();
        if (role === 'manager') {
            await page.screenshot({path: testInfo.outputPath('manager-desktop.png'), fullPage: true});
            await page.setViewportSize({width: 390, height: 844});
            const closeIndex = page.getByRole('button', {name: 'Close course index', exact: true});
            if (await closeIndex.isVisible()) {
                await closeIndex.click();
                await expect(page.locator('#theme_boost-drawers-courseindex')).not.toHaveClass(/\bshow\b/);
            }
            await expect(button).toBeVisible();
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBeTruthy();
            await page.screenshot({path: testInfo.outputPath('manager-mobile.png'), fullPage: true});
        }
        await button.click();
        await expect(page.getByRole('heading', {name: 'QA organiser'})).toBeVisible();
        const after = await state(page);
        expect(after.calls).toBe(before.calls + 1);
        expect(after.configurationUnchanged).toBeTruthy();
    });
}

for (const role of ['student', 'blocked', 'viewer', 'outsider']) {
    test(`${role}: button hidden and direct start denied`, async ({page}) => {
        await prepare(page, role);
        await expect(page.getByRole('button', {name: 'Start as organiser', exact: true})).toHaveCount(0);
        const before = await state(page);
        const sesskey = await page.evaluate(() => window.M.cfg.sesskey);
        const response = await page.request.post(`${base.origin}/mod/webexmeetings/start.php`, {
            form: {id: fixture.cms.open, sesskey}, maxRedirects: 0
        });
        expect(response.headers().location || '').not.toContain('example.webex.com');
        expect(await response.text()).toMatch(['student', 'viewer', 'outsider'].includes(role) ?
            /permissions to do that/ : /requires permission to start meetings/);
        expect((await state(page)).calls).toBe(before.calls);
    });
}

test('manager: GET, invalid sesskey and expired activity cannot start a meeting', async ({page}) => {
    await prepare(page, 'manager');
    const before = await state(page);
    const sesskey = await page.evaluate(() => window.M.cfg.sesskey);
    const get = await page.request.get(`${base.origin}/mod/webexmeetings/start.php?id=${fixture.cms.open}`);
    expect(await get.text()).toContain('This action must be submitted using the button');
    const csrf = await page.request.post(`${base.origin}/mod/webexmeetings/start.php`, {
        form: {id: fixture.cms.open, sesskey: 'invalid'}, maxRedirects: 0
    });
    expect(await csrf.text()).toContain('Your session has most likely timed out');
    await page.goto(`${base.origin}/mod/webexmeetings/view.php?id=${fixture.cms.expired}`);
    await expect(page.getByRole('button', {name: 'Start as organiser', exact: true})).toHaveCount(0);
    const expired = await page.request.post(`${base.origin}/mod/webexmeetings/start.php`, {
        form: {id: fixture.cms.expired, sesskey}, maxRedirects: 0
    });
    expect(await expired.text()).toContain('The scheduled end time of this activity has passed.');
    expect((await state(page)).calls).toBe(before.calls);
    expect((await state(page)).configurationUnchanged).toBeTruthy();
});

test('manager: recording notice still requires confirmation', async ({browser}) => {
    const context = await browser.newContext({javaScriptEnabled: false});
    try {
        const page = await context.newPage();
        await prepare(page, 'manager');
        const before = await state(page);
        await page.goto(`${base.origin}/mod/webexmeetings/view.php?id=${fixture.cms.disclaimer}`);
        await page.getByRole('button', {name: 'Start as organiser', exact: true}).click();
        const form = page.locator('#webex-recording-confirmation');
        await expect(form).toBeVisible();
        expect((await state(page)).calls).toBe(before.calls);
        await form.getByRole('button').click();
        await expect(page.getByRole('heading', {name: 'QA organiser'})).toBeVisible();
        expect((await state(page)).calls).toBe(before.calls + 1);
    } finally {
        await context.close();
    }
});
