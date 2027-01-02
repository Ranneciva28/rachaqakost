const { chromium, webkit } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../..');
const fixtures = path.join(root, 'storage/framework/testing/mobile-fixtures');
const base = 'http://localhost';
const mime = { '.css': 'text/css', '.js': 'text/javascript', '.png': 'image/png', '.svg': 'image/svg+xml', '.jpg': 'image/jpeg', '.woff2': 'font/woff2' };
(async () => {
    const suites = [
        {engine:chromium, label:'Chromium', sizes:[[320,568],[390,844],[430,844],[768,844],[1280,844]], pages:['dashboard','tenants','payments','reservations','reservations-available','edit','finance','home','public-booking']},
        {engine:webkit, label:'WebKit (Safari)', sizes:[[320,568],[390,664],[430,932],[390,430],[768,844]], pages:['dashboard','reservations','reservations-available']},
    ];
    for (const suite of suites) {
    const browser = await suite.engine.launch({headless:true, ...(suite.engine===chromium ? {args:['--no-sandbox']} : {})});
    try {
        for (const [width,height] of suite.sizes) {
            const page = await browser.newPage({viewport:{width,height}, isMobile:width<=820, hasTouch:width<=820, deviceScaleFactor:1});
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
            for (const name of suite.pages) {
                await page.goto(base+'/fixture/'+name+'.html');
                await page.waitForLoadState('domcontentloaded');
                const isPublic = ['home','public-booking'].includes(name);
                const layout = await page.evaluate(() => ({body:document.documentElement.scrollWidth,viewport:document.documentElement.clientWidth,oversized:[...document.querySelectorAll('body *')].filter(el=>{const r=el.getBoundingClientRect();return (r.width>innerWidth+2 || r.right>innerWidth+2 || (el.scrollWidth>el.clientWidth+2 && r.right+el.scrollWidth-el.clientWidth>innerWidth+2)) && r.height>0 && getComputedStyle(el).position!=='fixed';}).slice(0,12).map(el=>({tag:el.tagName,cls:el.className,id:el.id,w:el.clientWidth,scroll:el.scrollWidth,right:Math.round(el.getBoundingClientRect().right)}))}));
                assert.ok(layout.body <= layout.viewport+2, name+' @ '+width+' has page overflow: '+JSON.stringify(layout));
                if (isPublic) {
                    assert.equal(await page.locator('.mobile-bottom-nav').count(),0);
                    continue;
                }
                if (name==='reservations' || name==='reservations-available') {
                    const picker=page.getByRole('form',{name:'Kategori kalender'});
                    assert.ok(await picker.locator('input[name="availability_date"]').isVisible());
                    assert.ok(await picker.getByRole('button',{name:'Cek ketersediaan'}).isVisible());
                    if (name==='reservations') {
                        assert.equal(await picker.locator('select[name="booking_category"]').count(),0);
                        assert.equal(await page.locator('#booking-form').count(),0);
                        assert.ok(await page.getByText('Tidak ada kamar tersedia',{exact:true}).isVisible());
                    } else {
                        const choices=await picker.locator('select[name="booking_category"] option').allTextContents();
                        assert.deepEqual(choices,['Premium · 1 kamar · Rp 175.000/malam']);
                        assert.ok(await page.locator('#booking-form').isVisible());
                    }
                    assert.ok(await page.getByRole('form',{name:'Filter daftar reservasi'}).locator('select[name="category"]').isVisible());
                }
                const bar = page.locator('.mobile-bottom-nav');
                assert.equal(await bar.isVisible(),width<=820);
                if (width<=820) {
                    const button=bar.locator('button');
                    // Reproduce opening the menu after scrolling the dashboard.
                    await page.evaluate(()=>window.scrollTo(0,Math.max(0,document.documentElement.scrollHeight-innerHeight)));
                    await button.click();
                    const drawer=page.locator('#mobileAdminNavigation');
                    assert.equal(await drawer.evaluate(el=>el.open),true);
                    const geometry = await drawer.evaluate(el => {
                        const bounds = x => { const r=x.getBoundingClientRect(); return {top:r.top,bottom:r.bottom,height:r.height}; };
                        const nav=el.querySelector('.mobile-nav-content');
                        return {viewport:window.visualViewport?.height ?? innerHeight, drawer:bounds(el), head:bounds(el.querySelector('.mobile-nav-head')), content:bounds(nav), foot:bounds(el.querySelector('.mobile-nav-foot')), scrollHeight:nav.scrollHeight, clientHeight:nav.clientHeight};
                    });
                    const context=suite.label+' '+name+' @ '+width+'x'+height+' '+JSON.stringify(geometry);
                    assert.ok(Math.abs(geometry.drawer.top)<=3, 'Menu must reach top: '+context);
                    assert.ok(geometry.drawer.height>=geometry.viewport-3 && geometry.drawer.bottom<=geometry.viewport+3, 'Menu must fill visible viewport: '+context);
                    assert.ok(geometry.content.height>=geometry.viewport*0.50, 'Menu list collapsed: '+context);
                    assert.ok(geometry.head.bottom<=geometry.content.top+1 && geometry.content.bottom<=geometry.foot.top+1 && geometry.foot.bottom<=geometry.viewport+3, 'Menu sections overlap: '+context);
                    if (height<=664 && name==='dashboard') assert.ok(geometry.scrollHeight>geometry.clientHeight, 'Short menu must be scrollable: '+context);
                    const tiles=drawer.locator('.mobile-menu-tile');
                    await tiles.first().click({trial:true});
                    await tiles.last().scrollIntoViewIfNeeded();
                    await tiles.last().click({trial:true});
                    assert.equal(await drawer.locator('.mobile-nav-foot').isVisible(),true);
                    // A real close-button click remains accessible after scrolling.
                    await drawer.locator('[data-mobile-nav-close]').click();
                    await page.waitForFunction(()=>!document.querySelector('#mobileAdminNavigation').open);
                    await page.waitForFunction(()=>document.querySelector('.mobile-bottom-nav button').getAttribute('aria-expanded')==='false');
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
                console.log(suite.label+' '+name+' @ '+width+'x'+height+' OK');
            }
            await page.close();
        }
    } finally { await browser.close(); }
    }
})().catch(error=>{console.error(error);process.exitCode=1;});
