const {chromium, webkit} = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../..');
const fixtures = path.join(root, 'storage/framework/testing/mobile-fixtures');
const base = 'http://localhost';
const mime = {'.css':'text/css','.js':'text/javascript','.png':'image/png','.svg':'image/svg+xml','.jpg':'image/jpeg'};
const image = (width, height) => '<svg xmlns="http://www.w3.org/2000/svg" width="'+width+'" height="'+height+'"><rect width="100%" height="100%" fill="#b8d1c2"/></svg>';

async function checkPage(page, name, width, height) {
    const result = await page.evaluate(() => {
        const bounds = el => {const r=el.getBoundingClientRect();return {left:r.left,right:r.right,top:r.top,bottom:r.bottom,width:r.width,height:r.height};};
        const header = document.querySelector('.rk-header');
        const hero = document.querySelector('.rk-hero-section');
        const promo = document.querySelector('.rk-promo');
        const rooms = document.querySelector('.rk-rooms-section');
        const cards = [...document.querySelectorAll('.rk-room')];
        const banner=promo?.querySelector('img');
        return {
            viewport:document.documentElement.clientWidth, documentWidth:document.documentElement.scrollWidth,
            header:bounds(header), hero:bounds(hero), rooms:bounds(rooms),
            nav:[...header.querySelectorAll('a,summary')].filter(el=>el.getClientRects().length && !el.closest('.rk-mobile-links')).map(bounds),
            menu:bounds(header.querySelector('.rk-menu-trigger')), contact:bounds(header.querySelector('.rk-header-contact')),
            desktopVisible:header.querySelector('.rk-desktop-nav').getClientRects().length>0,
            rate:document.querySelector('.rk-hero-rate')!==null,
            cards:cards.map(bounds),
            actions:[...document.querySelectorAll('.rk-room-actions a')].map(bounds),
            promo:promo&&bounds(promo),
            banner:banner&&{...bounds(banner),naturalWidth:banner.naturalWidth,naturalHeight:banner.naturalHeight,frame:bounds(banner.parentElement)},
        };
    });
    const context=name+' @ '+width+'x'+height;
    assert.ok(result.documentWidth<=result.viewport+2,'Horizontal overflow: '+context+' '+JSON.stringify(result));
    assert.ok(result.hero.top>=result.header.bottom-1,'Header overlays hero: '+context);
    assert.ok(result.nav.every(r=>r.width>0 && r.height>=34 && r.left>=-1 && r.right<=width+1),'Navigation links are clipped: '+context);
    assert.equal(result.rate,false,'Hero starting price still visible: '+context);
    if(width<=820){
        assert.equal(result.desktopVisible,false,'Desktop nav shown on mobile: '+context);
        assert.ok(result.header.height<=72 && result.menu.height>=44 && result.menu.right<=result.contact.left+1,'Compact header wrong: '+context+' '+JSON.stringify(result));
    }else assert.equal(result.desktopVisible,true,'Desktop nav unavailable: '+context);
    if (result.promo) {
        assert.ok(result.hero.bottom<=result.promo.top+1 && result.promo.bottom<=result.rooms.top+1,'Banner is incorrectly positioned: '+context);
        const b=result.banner;
        assert.ok(b.naturalWidth>0 && b.width>0 && b.height>0,'Banner image failed: '+context);
        assert.ok(Math.abs(b.width/b.height-b.naturalWidth/b.naturalHeight)<.03,'Banner distorted: '+context);
        assert.ok(Math.abs(b.width-b.frame.width)<2 && Math.abs(b.height-b.frame.height)<2,'Banner frame creates whitespace: '+context);
        assert.ok(b.left>=-1 && b.right<=width+1 && b.height<=361,'Banner exceeds configured bounds: '+context);
    }
    if (result.cards.length) {
        assert.equal(result.cards.length,3,'Expected three room cards: '+context);
        assert.ok(result.actions.every(r=>r.height>=44 && r.left>=-1 && r.right<=width+1),'Room actions too small or clipped: '+context);
        const firstRow=result.cards.filter(r=>Math.abs(r.top-result.cards[0].top)<2).length;
        assert.equal(firstRow,width>1000?3:width>560?2:1,'Incorrect responsive column count: '+context);
    }
}
(async()=>{
    for (const [engine,label] of [[chromium,'Chromium'],[webkit,'WebKit']]) {
        const browser=await engine.launch({headless:true,...(engine===chromium?{args:['--no-sandbox']}:{})});
        try {
            for (const [width,height] of [[320,568],[375,667],[390,844],[768,844],[1280,800],[1440,900]]) {
                const page=await browser.newPage({viewport:{width,height},isMobile:width<=760,hasTouch:width<=760,deviceScaleFactor:1});
                await page.route('**/*',async route=>{
                    const url=new URL(route.request().url());
                    if(url.pathname.startsWith('/fixture/')) return route.fulfill({path:path.join(fixtures,path.basename(url.pathname)),contentType:'text/html'});
                    if(url.pathname.startsWith('/assets/')){
                        const file=path.join(root,'public',url.pathname);
                        if(fs.existsSync(file)&&fs.statSync(file).isFile()) return route.fulfill({path:file,contentType:mime[path.extname(file)]||'application/octet-stream'});
                    }
                    // The feature fixture creates media in this order: logo, property, two room thumbnails, banner.
                    if (url.pathname.startsWith('/media/')) {
                        const id=Number(url.pathname.split('/').pop());
                        const [w,h]=id===5?[1074,358]:id===1?[96,96]:[1000,750];
                        return route.fulfill({contentType:'image/svg+xml',body:image(w,h)});
                    }
                    return route.abort();
                });
                for (const name of ['home-redesign','home-redesign-unlinked','home-redesign-empty']) {
                    await page.goto(base+'/fixture/'+name+'.html');
                    await page.waitForLoadState('load');
                    await checkPage(page,name,width,height);
                    if(width<=820){
                        const menu=page.locator('#rk-mobile-menu');
                        const trigger=menu.locator('summary');
                        const links=menu.locator('nav a');
                        assert.equal(await menu.evaluate(e=>e.open),false);
                        await trigger.click();
                        assert.equal(await menu.evaluate(e=>e.open),true);
                        assert.deepEqual(await links.allTextContents(),['Pilihan kamar','Tentang','Lokasi','Blog']);
                        const rects=await links.evaluateAll(els=>els.map(el=>{const r=el.getBoundingClientRect();return {left:r.left,right:r.right,height:r.height,top:r.top,bottom:r.bottom}}));
                        assert.ok(rects.every(r=>r.height>=44&&r.left>=-1&&r.right<=width+1&&r.top>=0&&r.bottom<=height+1),'Dropdown link clipped: '+JSON.stringify(rects));
                        await page.keyboard.press('Escape');
                        assert.equal(await menu.evaluate(e=>e.open),false);
                        await trigger.click();
                        await page.locator('.rk-hero-section h1').click({position:{x:5,y:5}});
                        assert.equal(await menu.evaluate(e=>e.open),false);
                        await trigger.click();
                        await links.first().click();
                        assert.equal(await menu.evaluate(e=>e.open),false);
                    }else await page.locator('.rk-desktop-nav a[href="#pilihan-kamar"]').click();
                    await page.waitForFunction(()=>location.hash==='#pilihan-kamar');
                    const anchor=await page.locator('#pilihan-kamar').evaluate(el=>({top:el.getBoundingClientRect().top,header:document.querySelector('.rk-header').getBoundingClientRect().bottom}));
                    assert.ok(anchor.top>=anchor.header-2,'Sticky header hides target: '+label+' '+name+' '+width+' '+JSON.stringify(anchor));
                    if(name==='home-redesign') {
                        assert.equal(await page.locator('.rk-promo-image').getAttribute('href'),'https://example.test/promo');
                        assert.ok(await page.locator('.rk-room-actions a').first().isVisible());
                        await page.locator('.rk-room-actions a').first().click({trial:true});
                    }
                    if(name==='home-redesign-unlinked') assert.equal(await page.locator('a.rk-promo-image').count(),0);
                }
                console.log(label+' homepage '+width+'x'+height+' — photos, promo, compact dropdown, no hero rate, room cards and empty state OK');
                await page.close();
            }
        }finally{await browser.close();}
    }
})().catch(error=>{console.error(error);process.exitCode=1;});
