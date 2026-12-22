const {chromium}=require('playwright'),assert=require('node:assert/strict'),fs=require('fs')
const host='http://127.0.0.1:4379', langs=['pt','it','hr','en'], fail=[]
async function test(){
const browser=await chromium.launch({channel:'chrome'})
try{
 const ctx=await browser.newContext({reducedMotion:'reduce'})
 const page=await ctx.newPage()
 page.setDefaultTimeout(4500)
 page.on('pageerror',err=>fail.push(err.message))
 page.on('response',r=>{if(r.status()>=400)fail.push([r.status(),r.url()])})
 page.on('request',req=>{if(!req.url().startsWith(host+'/'))fail.push(req.url())})
 await page.addInitScript(()=>{window.measured=[];document.addEventListener('branct:measure',e=>measured.push(e.detail))})
 for(const [country,lang] of Object.entries({IT:'it',HR:'hr',PT:'pt',BR:'pt',DE:'en',US:'en',FR:'en',XX:'en'})){
 for(const path of ['/','/websites','/crm/','/automacao','/blog']){
 let r=await fetch(host+path+'?country='+country+'&utm_source=aa&utm_content=c%20d',{redirect:'manual'})
 await r.arrayBuffer()
 let dest=new URL(r.headers.get('location'),host)
 assert.equal(dest.pathname,'/'+lang+'/'+path.slice(1).replace(/\/?$/,'/').replace(/^\/$/,''));assert.equal(dest.searchParams.get('utm_content'),'c d')
 }}
 console.log('40 country + attribution routes OK')
 const sm=await (await fetch(host+'/sitemap.xml')).text()
 const links=[...sm.matchAll(/<loc>https:\/\/branct\.com(.*?)<\/loc>/g)].map(m=>m[1])
 const fixed=['','websites/','crm/','automacao/','blog/','privacy/','portfolio/','portfolio/arboristra/','portfolio/kb-assessoria-contabil/',
  'blog/primeira-automacao/','blog/primeiro-contacto-crm/','blog/website-ou-landing-page/']
 const journal=require('../../site-v2/content/posts/journal.json')
 const today=new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Lisbon'}).format(new Date())
 const articles=[]
 for(const [slug,post] of Object.entries(journal)){
   assert.match(slug,/^[a-z0-9-]+$/)
   assert.match(post.date,/^\d{4}-\d{2}-\d{2}$/)
   assert.equal(new Date(post.date).toISOString().slice(0,10),post.date)
   assert(['draft','published'].includes(post.status))
   if(post.status==='draft'||post.date>today)continue
   assert(['websites','crm','automacao'].includes(post.service))
   for(const lang of langs){
     const copy=post.translations[lang]
     assert(copy.title&&copy.summary&&copy.sections.length)
     assert(copy.sections.every(([title,text])=>title&&text))
   }
   articles.push('blog/'+slug+'/')
 }
 assert(articles.includes('blog/mensagem-ausencia-natal/'))
 const expected=langs.flatMap(lang=>[...fixed,...articles].map(route=>'/'+lang+'/'+route))
 assert.equal(new Set(links).size,links.length)
 assert.deepEqual([...links].sort(),expected.sort())
 console.log('sitemap',links.length)
 const sizes=[[1440,900],[1024,768],[768,1024],[390,844],[360,800],[320,640]]
 for(const link of links){
   await page.goto(host+link)
   if(!await page.locator('header').count()){fail.push([link,'no header']);continue}
   await page.evaluate(async()=>{document.querySelectorAll('img').forEach(i=>i.loading='eager');await document.fonts.ready})
   const meta=await page.evaluate(()=>[document.querySelectorAll('h1').length,document.querySelectorAll('link[hreflang]').length,document.querySelector('link[rel=canonical]')?.href,JSON.parse(document.querySelector('script[type="application/ld+json"]').textContent)['@graph'].length,document.documentElement.lang])
   if(meta[0]!==1||meta[1]!==5||meta[2]!=='https://branct.com'+link||meta[3]<3||!meta[4].startsWith(link.split('/')[1]))fail.push([link,meta])
   for(const [width,height] of sizes){
    await page.setViewportSize({width,height})
    const problems=await page.evaluate(()=>{let out=[];if(document.documentElement.scrollWidth>innerWidth)out.push('width '+document.documentElement.scrollWidth)
     for(const el of document.querySelectorAll('input:not([type=hidden]),h1,h2,.service,.post,.brand,.intro,.pill,.caption,.lang summary,.form-wrap,.pitch')){
      let r=el.getBoundingClientRect();if(!r.width)continue
      if(r.left< -2||r.right>innerWidth+2||el.scrollWidth>el.clientWidth+6)out.push(el.className||el.tagName)
     }
     return out
    });if(problems.length)fail.push([link,width,problems])
   }
   if(process.env.AXE){
     await page.addScriptTag({path:process.env.AXE})
     let issues=await page.evaluate(async()=>(await axe.run(document,{runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']}})).violations.map(v=>[v.id,v.nodes.slice(0,4).map(n=>n.target)]))
     if(issues.length)fail.push(['axe',link,issues])
     console.log('axe',link,JSON.stringify(issues))
   }
 }
 console.log('layout checks',links.length*sizes.length)
 await page.setViewportSize({width:390,height:844})
 await page.goto(host+'/it/crm/?utm_source=ad&gclid=123')
 await page.click('.lang summary')
 await Promise.all([page.waitForURL(/\/hr\/crm\/\?/),page.click('.lang a[hreflang=hr]')])
 assert(page.url().includes('utm_source=ad'))
 await page.goto(host+'/?country=PT');assert.equal(page.url(),host+'/hr/')
 await page.click('#menu');await page.click('#links a[href="/hr/blog/"]');await page.waitForURL(host+'/hr/blog/')
 await page.click('.post:first-child');await page.waitForURL(host+'/hr/blog/*/')
 await page.click('.lang summary');await page.click('.lang a[href*="choose=auto"]')
 await page.waitForURL(host+'/it/blog/*/')
 await page.goto(host+'/?country=BR');assert.equal(page.url(),host+'/pt/')
 await page.goto(host+'/pt/');await page.click('#mode');assert.equal(await page.locator('#mode').getAttribute('aria-checked'),'true')
 for(const lang of langs){
  const root=host+'/'+lang+'/', listing=root+'portfolio/'
  await page.goto(root)
  assert.equal(await page.locator('header a[href$="/portfolio/"]').count(),1)
  await page.click('.hero .pill');await page.waitForURL(listing)
  assert.equal(await page.locator('.case').count(),2)
  await page.click('.case:first-child')
  for(const [slug,live] of [['kb-assessoria-contabil','https://www.kbassessoriacontabil.com.br/'],['arboristra','https://arboristra.com/']]){
   await page.waitForURL(listing+slug+'/')
   assert.equal(await page.locator('.live').getAttribute('href'),live)
   assert.equal(await page.locator('.mock img').count(),2)
   assert.equal(await page.locator('.review .sample').count(),0)
   for(const asset of await page.locator('.mock').evaluateAll(nodes=>nodes.map(el=>el.href))){
    const response=await fetch(asset)
    assert.equal(response.status,200)
    assert.match(response.headers.get('content-type'),/^image\/webp/)
    assert.ok((await response.arrayBuffer()).byteLength>0)
   }
   await page.click('.next-work')
  }
  await page.click('.project-title>.visit');await page.waitForURL(listing)
 }
 console.log('Portfolio navigation and no simulated reviews OK')
 await page.goto(host+'/it/websites/?utm_source=one')
 assert.equal(await page.evaluate(()=>measured.length),0)
 await page.click('[data-consent=no]');assert.equal(await page.evaluate(()=>measured.length),0)
 await page.goto(host+'/pt/websites/?utm_source=test&fbclid=ex1')
 await page.click('.preferences');await page.click('[data-consent=yes]')
 for(const lang of langs)for(const svc of ['crm','websites','automacao']){
    await page.goto(host+'/'+lang+'/'+svc+'/')
    assert.equal(await page.evaluate(()=>document.querySelector('form').checkValidity()),false)
    await page.fill('input[name=name]','Test Example');await page.fill('input[name=email]','test@example.invalid')
    await page.fill('textarea','Teste local de formulário')
    await page.check('[name=consent]')
    const received=page.waitForRequest('**/api/leads')
    await page.click('button[type=submit]')
    const req=(await received).postDataJSON();assert.equal(req.service,svc);if(svc==='crm')assert.equal(req.intent,'contact');assert.equal(req.locale,lang);assert.equal(req.source.utm_source,'test');assert.equal(req.source.fbclid,'ex1')
    await page.waitForFunction(()=>document.querySelector('[role=status]').textContent===document.querySelector('form').dataset.test)
    const leads=await page.evaluate(()=>measured.filter(e=>e.event==='Lead'))
    assert.equal(leads.length,1);assert.equal(leads[0].event_id,req.event_id)
 }
 const invalid=await fetch(host+'/api/leads',{method:'POST',headers:{'Content-Type':'application/json'},body:'{}'})
 assert.equal(invalid.status,422)
 assert.equal((await invalid.json()).success,false)
 const missing=await fetch(host+'/missing')
 assert.equal(missing.status,404)
 await missing.arrayBuffer()
 console.log('8 service forms + 4 CRM footer enquiries + validation + language/consent/switch OK')
 console.log('issues',fail.length,JSON.stringify(fail.slice(0,35)));if(fail.length)process.exitCode=1
}finally{await browser.close()}}
test().catch(err=>{console.error(err);process.exitCode=1})
