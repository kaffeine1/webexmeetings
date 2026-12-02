const { test, expect } = require(process.env.SEN6_PLAYWRIGHT_MODULE || '@playwright/test');
const fs = require('node:fs');

const fixturePath = process.env.WEBEX_WEBINAR_QA_FIXTURE;
if (!fixturePath) {
    throw new Error('Set WEBEX_WEBINAR_QA_FIXTURE to the local Moodle fixture.');
}
const fixture = JSON.parse(fs.readFileSync(fixturePath, 'utf8'));
const base = new URL(fixture.baseURL);
if (base.protocol !== 'http:' || base.hostname !== '127.0.0.1' || base.username || base.password) {
    throw new Error('Use a disposable Moodle on the local loopback only.');
}

test('Webinar selection is creation-only and requires a template', async ({ page }) => {
    await page.route('**/*', route => new URL(route.request().url()).origin === base.origin ? route.continue() : route.abort());
    await page.goto(new URL('/login/index.php', base).href);
    await page.locator('#username').fill(fixture.admin.username);
    await page.locator('#password').fill(fixture.admin.password);
    await page.locator('#loginbtn').click();

    const create = new URL('/course/modedit.php', base);
    create.search = new URLSearchParams({ add: 'webexmeetings', course: String(fixture.courseid), section: '0' }).toString();
    await page.goto(create.href);
    const expandSchedule = async () => {
        const schedule = page.getByRole('button', { name: 'Schedule', exact: true });
        if (await schedule.getAttribute('aria-expanded') !== 'true') {
            await schedule.click();
        }
    };
    await expandSchedule();
    const type = page.locator('#id_scheduled_type');
    const recurring = page.locator('#id_recurring');
    await expect(type).toHaveValue('meeting');
    await expect(recurring).toBeVisible();
    await type.selectOption('webinar');
    await expect(recurring).toBeHidden();
    await expect(recurring).toBeDisabled();
    await page.locator('#id_name').fill('Synthetic webinar without template');
    await page.locator('#id_submitbutton2').click();
    await expect(page.getByText('Ask an administrator to configure the Webex webinar template', { exact: false })).toBeVisible();
    await expect(type).toHaveValue('webinar');

    const edit = new URL('/course/modedit.php', base);
    edit.searchParams.set('update', String(fixture.webinarcmid));
    await page.goto(edit.href);
    await expandSchedule();
    await expect(type).toHaveCount(0);
    await expect(page.locator('#fitem_id_scheduled_type_display')).toContainText('Webinar');
    await expect(recurring).toHaveCount(0);

    const view = new URL('/mod/webexmeetings/view.php', base);
    view.searchParams.set('id', String(fixture.webinarcmid));
    await page.goto(view.href);
    await expect(page.getByRole('button', { name: 'Start as organiser' })).toHaveCount(0);
    const sesskey = await page.evaluate(() => window.M.cfg.sesskey);
    const blocked = await page.request.post(new URL('/mod/webexmeetings/start.php', base).href, {
        form: { id: fixture.webinarcmid, sesskey }, maxRedirects: 0,
    });
    expect(blocked.headers().location).toBeUndefined();
    expect(await blocked.text()).toContain('can be started from its scheduled start time');
});
