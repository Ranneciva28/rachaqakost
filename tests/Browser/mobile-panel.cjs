const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../..');
const fixtures = path.join(root, 'storage/framework/testing/mobile-fixtures');
const base = 'http://localhost';
const mime = { '.css': 'text/css', '.js': 'text/javascript', '.png': 'image/png', '.svg': 'image/svg+xml', '.jpg': 'image/jpeg', '.woff2': 'font/woff2' };
(async () => {
    const browser = await chromium.launch({headless:true, args:['--no-sandbox']});
    try {
        for (const width of [320, 390, 430, 768, 1280]) {
            const page = await browser.newPage({viewport:{width,height:844}, isMobile:width<=820, hasTouch:width<=820, deviceScaleFactor:1});
            await page.route('**/*', async route => {
                const url = new URL(route.request().url());
                if (url.pathname.startsWith('/fixture/')) {
                    const name = path.basename(url.pathname);
                    return route.fulfill({path:path.join(fixtures,name),contentType:'text/html'});
                }
                if (url.pathname.startsWith('/assets/')) {
                    const file = path.join(root, 'public', url.pathname);
                    if (fs.existsSync(file) && fs.statSync(file).isFile()) {
                        return route.fulfill({path:file,contentType:mime[path.extname(file)]||'application/octet-stream'});
                    }
                }
                if (url.pathname.includes('/kalender')) return route.fulfill({json:{days:{}}});
                if (url.pathname.includes('/edit/kamar')) return route.fulfill({json:{rooms:[{id:1,number:'1.01',floor:1,category:'VIP'}]}});
                return route.abort();
            });
            for (const name of ['dashboard','tenants','payments','reservations','edit','finance','home','public-booking']) {
                await page.goto(base+'/fixture/'+name+'.html');
                await page.waitForLoadState('domcontentloaded');
                const isPublic = ['home','public-booking'].includes(name);
                const layout = await page.evaluate(() => ({body:document.documentElement.scrollWidth,viewport:document.documentElement.clientWidth,oversized:[...document.querySelectorAll('body *')].filter(el=>{const r=el.getBoundingClientRect();return r.width>innerWidth+2 && r.height>0 && getComputedStyle(el).position!=='fixed';}).slice(0,8).map(el=>el.className)}));
                assert.ok(layout.body <= layout.viewport+2, name+' @ '+width+' has page overflow: '+JSON.stringify(layout));
                if (isPublic) {
                    assert.equal(await page.locator('.mobile-bottom-nav').count(),0);
                    continue;
                }
                const bar = page.locator('.mobile-bottom-nav');
                assert.equal(await bar.isVisible(),width<=820);
                if (width<=820) {
                    const button=bar.locator('button');
                    await button.click();
                    assert.equal(await page.locator('#mobileAdminNavigation').evaluate(el=>el.open),true);
                    await page.locator('.mobile-menu-tile').last().scrollIntoViewIfNeeded();
                    await page.keyboard.press('Escape');
                    await page.waitForFunction(()=>!document.querySelector('#mobileAdminNavigation').open);
                    assert.equal(await button.evaluate(el=>el===document.activeElement),true);
                    if (name==='tenants'||name==='payments') {
                        assert.ok(await page.locator('.mobile-record-table [data-mobile-label="Aksi"]').count()>0);
                        assert.ok(await page.getByText('Tamu Mobile',{exact:true}).first().isVisible());
                        assert.ok(await page.locator('.mobile-record-table a').filter({hasText:'Edit'}).first().isVisible());
                    }
                    if (name==='tenants') {
                        assert.ok(await page.getByRole('button',{name:'Template WA Reminder'}).isVisible());
                    }
                } else if (['dashboard','tenants','payments','finance'].includes(name)) {
                    assert.ok(await page.locator('.sidebar').isVisible());
                }
                console.log(name+' @ '+width+'px OK');
            }
            await page.close();
        }
    } finally { await browser.close(); }
})().catch(error=>{console.error(error);process.exitCode=1;});
