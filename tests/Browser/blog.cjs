const {chromium,webkit}=require('playwright');
const fs=require('node:fs');
const path=require('node:path');
const assert=require('node:assert/strict');
const root=path.resolve(__dirname,'../..');
const fixtures=path.join(root,'storage/framework/testing/mobile-fixtures');
const mime={'.css':'text/css','.js':'text/javascript'};
(async()=>{
    for(const [engine,label] of [[chromium,'Chromium'],[webkit,'WebKit']]){
        const browser=await engine.launch({headless:true,...(engine===chromium?{args:['--no-sandbox']}:{})});
        try{
            for(const [width,height] of [[320,568],[390,844],[768,844],[1280,800]]){
                const page=await browser.newPage({viewport:{width,height},isMobile:width<=760,hasTouch:width<=760,deviceScaleFactor:1});
                await page.route('**/*',async route=>{
                    const p=new URL(route.request().url()).pathname;
                    if(p.startsWith('/fixture/')) return route.fulfill({path:path.join(fixtures,path.basename(p)),contentType:'text/html'});
                    if(p.startsWith('/assets/')){
                        const file=path.join(root,'public',p);
                        if(fs.existsSync(file)&&fs.statSync(file).isFile())return route.fulfill({path:file,contentType:mime[path.extname(file)]||'application/octet-stream'});
                    }
                    if(p.startsWith('/media/'))return route.fulfill({contentType:'image/svg+xml',body:'<svg xmlns="http://www.w3.org/2000/svg" width="1000" height="750"><rect width="100%" height="100%" fill="#b8d1c2"/></svg>'});
                    return route.abort();
                });
                for(const name of ['blog-index','blog-article','blog-admin','blog-edit']){
                    await page.goto('http://localhost/fixture/'+name+'.html');
                    await page.waitForLoadState('load');
                    const result=await page.evaluate(()=>{
                        const sel=document.body.classList.contains('rk-blog')?'.rk-header a,.rk-blog-card,.rk-article-cta a':'.rk-editor-form input:not([type=hidden]),.rk-editor-form textarea,.rk-editor-form select,.rk-editor-panel .btn';
                        return {viewport:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth,controls:[...document.querySelectorAll(sel)].filter(e=>e.getClientRects().length).map(e=>{const r=e.getBoundingClientRect();return {tag:e.tagName,left:r.left,right:r.right,width:r.width,height:r.height};})};
                    });
                    assert.ok(result.scroll<=result.viewport+2,label+' '+name+' '+width+' overflow '+JSON.stringify(result));
                    assert.ok(result.controls.every(r=>r.width>0&&r.left>=-1&&r.right<=width+1),label+' '+name+' '+width+' clipped controls '+JSON.stringify(result));
                    if(name==='blog-index'){
                        await page.locator('.rk-blog-card h2 a').click({trial:true});
                        if(width<=820){
                            const menu=page.locator('#rk-mobile-menu');
                            await menu.locator('summary').click();
                            assert.equal(await menu.evaluate(e=>e.open),true);
                            assert.equal(await menu.locator('nav a').count(),4);
                            const bounds=await menu.locator('nav a').evaluateAll(els=>els.map(el=>{const r=el.getBoundingClientRect();return {left:r.left,right:r.right,height:r.height};}));
                            assert.ok(bounds.every(r=>r.left>=-1&&r.right<=width+1&&r.height>=44),'Open blog dropdown clipped: '+JSON.stringify(bounds));
                            assert.equal(await menu.locator('nav a[aria-current=page]').innerText(),'Blog');
                            await page.keyboard.press('Escape');
                            assert.equal(await menu.evaluate(e=>e.open),false);
                        }
                    }
                    if(name==='blog-article'){
                        await page.locator('.rk-article-cta .rk-button-primary').click({trial:true});
                        await page.locator('.rk-article-cta .rk-button-outline').click({trial:true});
                    }
                    if(name==='blog-edit'){
                        await page.locator('#blog-title').fill('Artikel uji mobile');
                        await page.locator('#blog-body').fill('## Isi artikel baru');
                        await page.locator('button[type=submit]').filter({hasText:'Simpan artikel'}).click({trial:true});
                    }
                }
                console.log(label+' blog '+width+'x'+height+' — listing, article, admin and editor OK');
                await page.close();
            }
        }finally{await browser.close();}
    }
})().catch(e=>{console.error(e);process.exitCode=1});
