const {chromium,webkit}=require('playwright');
const fs=require('node:fs');
const path=require('node:path');
const assert=require('node:assert/strict');
const root=path.resolve(__dirname,'../..');
const fixtures=path.join(root,'storage/framework/testing/mobile-fixtures');
const video=Buffer.from(fs.readFileSync(path.join(root,'tests/Fixtures/category-video.mp4.b64'),'utf8'),'base64');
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
                    if(p.endsWith('.mp4')) return route.fulfill({body:video,contentType:'video/mp4'});
                    return route.abort();
                });
                for(const name of ['category-video-public','category-video-admin']){
                    await page.goto('http://localhost/fixture/'+name+'.html');
                    await page.waitForLoadState('load');
                    const sel=name.endsWith('public')?'.category-main-video':'.category-video-editor';
                    const result=await page.evaluate(sel=>{
                        const videos=[...document.querySelectorAll(sel+' video')];
                        const controls=[...document.querySelectorAll(sel+' button, '+sel+' input[type=file]')];
                        const rect=e=>{const r=e.getBoundingClientRect();return {left:r.left,right:r.right,width:r.width,height:r.height}};
                        return {viewport:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth,
                            videos:videos.map(e=>({...rect(e),controls:e.controls,autoplay:e.autoplay,inline:e.hasAttribute('playsinline'),preload:e.preload})),
                            controls:controls.map(rect),overflow:[...document.querySelectorAll('body *')].filter(e=>{const r=e.getBoundingClientRect();return r.width>0&&r.right>document.documentElement.clientWidth+2;}).slice(0,12).map(e=>({tag:e.tagName,cls:typeof e.className==='string'?e.className:'',...rect(e)}))};
                    },sel);
                    assert.ok(result.scroll<=result.viewport+2,label+' '+name+' '+width+' overflow '+JSON.stringify(result));
                    assert.equal(result.videos.length,1,label+' '+name+' video slot');
                    assert.ok(result.videos.every(v=>v.width>0&&v.height>0&&v.left>=-1&&v.right<=width+1&&v.controls&&!v.autoplay&&v.inline&&v.preload==='none'),JSON.stringify(result));
                    assert.ok(result.controls.every(r=>r.width>0&&r.left>=-1&&r.right<=width+1),label+' '+name+' '+width+' clipped controls '+JSON.stringify(result));
                    if(name.endsWith('admin')){
                        const first=page.locator('.category-video-editor').filter({hasText:'1/1 video'});
                        await first.locator('input[type=file]').setInputFiles({name:'room-video.mp4',mimeType:'video/mp4',buffer:video});
                        await first.locator('button').filter({hasText:'Ganti video'}).click({trial:true});
                        await first.locator('button').filter({hasText:'Hapus video'}).click({trial:true});
                    }
                }
                console.log(label+' category video '+width+'x'+height+' — responsive player and editor OK');
                await page.close();
            }
        }finally{await browser.close();}
    }
})().catch(e=>{console.error(e);process.exitCode=1});
