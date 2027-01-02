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
                // Observe the real native play() call without replacing its behavior.
                await page.addInitScript(()=>{
                    const nativePlay=HTMLMediaElement.prototype.play;
                    window.rkPlayCalls=[];
                    HTMLMediaElement.prototype.play=function(){window.rkPlayCalls.push(this.getAttribute('src'));return nativePlay.call(this)};
                });
                let mediaRequests=[];
                await page.route('**/*',async route=>{
                    const p=new URL(route.request().url()).pathname;
                    if(p.startsWith('/fixture/')) return route.fulfill({path:path.join(fixtures,path.basename(p)),contentType:'text/html'});
                    if(p.startsWith('/assets/')){
                        const file=path.join(root,'public',p);
                        if(fs.existsSync(file)&&fs.statSync(file).isFile())return route.fulfill({path:file,contentType:mime[path.extname(file)]||'application/octet-stream'});
                    }
                    if(p.startsWith('/media/')) return route.fulfill({contentType:'image/svg+xml',body:'<svg xmlns="http://www.w3.org/2000/svg" width="1000" height="750"><rect width="100%" height="100%" fill="#b8d1c2"/></svg>'});
                    if(p.endsWith('.mp4')){
                        mediaRequests.push(route.request().url());
                        const req=route.request().headers()['range'];
                        const match=req?.match(/^bytes=(\d+)-(\d*)$/);
                        if(match){
                            const start=Number(match[1]),end=Math.min(match[2]?Number(match[2]):video.length-1,video.length-1);
                            if(start> end)return route.fulfill({status:416,headers:{'Content-Range':'bytes */'+video.length}});
                            return route.fulfill({status:206,contentType:'video/mp4',headers:{'Accept-Ranges':'bytes','Content-Range':'bytes '+start+'-'+end+'/'+video.length,'Content-Length':String(end-start+1)},body:video.subarray(start,end+1)});
                        }
                        return route.fulfill({body:video,contentType:'video/mp4',headers:{'Accept-Ranges':'bytes'}});
                    }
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
                mediaRequests=[];
                await page.goto('http://localhost/fixture/home-category-video.html');
                await page.waitForLoadState('load');
                const thumbs=page.locator('.rk-room-video-trigger');
                const dialog=page.locator('#rk-room-video-dialog');
                const player=dialog.locator('video');
                assert.equal(await thumbs.count(),2);
                assert.equal(await page.locator('.rk-room-media:not(.rk-room-video-trigger)').count(),1);
                assert.equal(await dialog.evaluate(e=>e.open),false);
                assert.equal(await player.getAttribute('src'),null);
                const first=thumbs.nth(0),second=thumbs.nth(1);
                const firstSrc=await first.getAttribute('data-room-video-url'),secondSrc=await second.getAttribute('data-room-video-url');
                assert.notEqual(firstSrc,secondSrc);
                assert.equal(mediaRequests.filter(url=>url===firstSrc||url===secondSrc).length,0,'Homepage requested video before interaction');
                assert.ok(await first.locator('img').isVisible(),'Thumbnail image missing');
                for(const [trigger,src,index] of [[first,firstSrc,0],[second,secondSrc,1]]){
                    await trigger.click();
                    await page.waitForFunction(()=>document.getElementById('rk-room-video-dialog').open);
                    assert.equal(await player.getAttribute('src'),src);
                    assert.equal(await dialog.locator('h2').innerText(),await trigger.getAttribute('data-room-video-title'));
                    assert.equal(await dialog.locator('[data-room-video-detail]').getAttribute('href'),await trigger.getAttribute('href'));
                    assert.ok(await page.evaluate(src=>window.rkPlayCalls.includes(src),src),'Native play was not called on click');
                    const fit=await dialog.evaluate(el=>{
                        const r=el.getBoundingClientRect(), p=el.querySelector('video').getBoundingClientRect(), c=el.querySelector('button').getBoundingClientRect();
                        return {left:r.left,right:r.right,top:r.top,bottom:r.bottom,player:p.width,close:c.height,locked:document.documentElement.classList.contains('rk-room-video-open')};
                    });
                    assert.ok(fit.left>=-1&&fit.right<=width+1&&fit.top>=-1&&fit.bottom<=height+1&&fit.player>100&&fit.close>=44&&fit.locked,'Popup clipped: '+JSON.stringify(fit));
                    if(index===0) await dialog.locator('[data-room-video-close]').click();
                    else await page.keyboard.press('Escape');
                    await page.waitForFunction(()=>!document.getElementById('rk-room-video-dialog').open&&!document.getElementById('rk-room-video-player').hasAttribute('src'));
                    assert.ok(await player.evaluate(e=>e.paused),'Video is still playing after close');
                    assert.equal(await page.evaluate(()=>document.documentElement.classList.contains('rk-room-video-open')),false);
                    assert.ok(await trigger.evaluate(e=>document.activeElement===e),'Focus was not returned to thumbnail');
                }
                console.log(label+' category video '+width+'x'+height+' — responsive editor, thumbnail popup, play and unload OK');
                await page.close();
            }
        }finally{await browser.close();}
    }
})().catch(e=>{console.error(e);process.exitCode=1});
