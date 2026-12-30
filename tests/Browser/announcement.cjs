const {chromium, webkit} = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../..');
const fixtures = path.join(root, 'storage/framework/testing/mobile-fixtures');
const base = 'http://localhost';
const mime = {'.css':'text/css','.js':'text/javascript','.png':'image/png','.svg':'image/svg+xml','.jpg':'image/jpeg'};
const poster = '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="1000"><rect width="100%" height="100%" fill="#174d43"/><text x="50%" y="50%" fill="white" text-anchor="middle">Rachaqa Kost</text></svg>';

async function layout(page, label) {
    const result = await page.locator('#rk-announcement').evaluate(el => {
        const box = node => {const r=node.getBoundingClientRect();return {left:r.left, right:r.right, top:r.top, bottom:r.bottom, width:r.width, height:r.height};};
        const content = el.querySelector('.rk-announcement-content');
        return {
            viewport: {width:innerWidth, height:innerHeight},
            modal:box(el), content:box(content), close:box(el.querySelector('button')), cta:box(el.querySelector('.rk-announcement-cta')),
            scrollHeight:content.scrollHeight, clientHeight:content.clientHeight,
            pageWidth:document.documentElement.scrollWidth,
        };
    });
    const info = label+' '+JSON.stringify(result);
    assert.ok(result.modal.left>=-1 && result.modal.right<=result.viewport.width+1, 'Modal horizontal overflow: '+info);
    assert.ok(result.modal.top>=-1 && result.modal.bottom<=result.viewport.height+1, 'Modal vertical overflow: '+info);
    assert.ok(result.close.width>=44 && result.close.height>=44, 'Close button tap target: '+info);
    assert.ok(result.close.top>=0 && result.cta.bottom<=result.viewport.height+1, 'Controls remain visible: '+info);
    assert.ok(result.content.height>40 && result.content.bottom<=result.cta.top+1, 'Content collapsed/overlaps CTA: '+info);
    assert.ok(result.pageWidth<=result.viewport.width+2, 'Page scrolls horizontally: '+info);
}

(async () => {
    for (const [engine,label] of [[chromium,'Chromium'],[webkit,'WebKit']]) {
        const browser = await engine.launch({headless:true,...(engine===chromium?{args:['--no-sandbox']}:{})});
        try {
            for (const [width,height] of [[320,568],[390,664],[844,390],[1280,800]]) {
                const page=await browser.newPage({viewport:{width,height},isMobile:width<900,hasTouch:width<900,deviceScaleFactor:1});
                await page.route('**/*', async route => {
                    const url=new URL(route.request().url());
                    if (url.pathname.startsWith('/fixture/')) return route.fulfill({path:path.join(fixtures,path.basename(url.pathname)),contentType:'text/html'});
                    if (url.pathname.startsWith('/assets/')) {
                        const file=path.join(root,'public',url.pathname);
                        if (fs.existsSync(file)&&fs.statSync(file).isFile()) return route.fulfill({path:file,contentType:mime[path.extname(file)]||'application/octet-stream'});
                    }
                    if (url.pathname.startsWith('/media/')) return route.fulfill({contentType:'image/svg+xml',body:poster});
                    if (url.pathname==='/announcement-target') return route.fulfill({contentType:'text/html',body:'<h1>Tujuan CTA</h1>'});
                    return route.abort();
                });

                await page.goto(base+'/fixture/popup-text.html');
                await page.waitForFunction(()=>document.querySelector('#rk-announcement')?.open);
                const context=label+' '+width+'x'+height;
                await layout(page,context+' text');
                const content=page.locator('.rk-announcement-content');
                await content.evaluate(el=>el.scrollTop=el.scrollHeight);
                await page.locator('[data-announcement-close]').click();
                await page.waitForFunction(()=>!document.documentElement.classList.contains('rk-announcement-open'));
                await page.reload();
                assert.equal(await page.locator('#rk-announcement').evaluate(el=>el.open),false,'Dismissed popup reopened on reload: '+context);

                // A new announcement revision appears even in a previously dismissed session.
                await page.goto(base+'/fixture/popup-image.html');
                await page.waitForFunction(()=>document.querySelector('#rk-announcement')?.open);
                await page.locator('.rk-announcement-image').evaluate(img=>img.decode());
                await layout(page,context+' image');
                await page.locator('[data-announcement-cta]').click();
                await page.waitForURL('**/announcement-target');
                assert.ok(await page.getByText('Tujuan CTA').isVisible());
                await page.goto(base+'/fixture/popup-image.html');
                assert.equal(await page.locator('#rk-announcement').evaluate(el=>el.open),false);

                await page.goto(base+'/fixture/popup-admin.html');
                await page.locator('#announcement-editor').scrollIntoViewIfNeeded();
                const admin=page.locator('#announcement-editor');
                assert.ok(await admin.isVisible());
                const form=admin.locator('[data-announcement-form]');
                await form.locator('#announcement-type').selectOption('text');
                assert.equal(await form.locator('#announcement-image').isVisible(),false);
                assert.equal(await form.locator('#announcement-message').evaluate(el=>el.required),true);
                await form.locator('#announcement-type').selectOption('image');
                assert.ok(await form.locator('#announcement-image').isVisible());
                await form.locator('#announcement-duration').selectOption('until');
                assert.ok(await form.locator('#announcement-end').isVisible());
                assert.equal(await form.locator('#announcement-end').evaluate(el=>el.required),true);
                await form.locator('#announcement-duration').selectOption('unlimited');
                assert.equal(await form.locator('#announcement-end').isVisible(),false);
                assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+2),'Editor overflows: '+context);
                console.log(context+' announcement text, image, CTA, dismissal and admin editor OK');
                await page.close();
            }
        } finally {await browser.close();}
    }
})().catch(error=>{console.error(error);process.exitCode=1;});
