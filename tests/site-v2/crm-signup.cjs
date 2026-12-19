const {chromium}=require('playwright'),assert=require('node:assert/strict')
const base='http://127.0.0.1:4379/'
const signup='https://app.branct.com/signup'
const campaign={utm_source:'demonstration',utm_campaign:'Summer & autumn',gclid:'synthetic',fbclid:'mock'}
;(async()=>{
 const b=await chromium.launch({channel:'chrome'})
 try{
 for(const lang of ['pt','it','hr','en'])for(const opt of ['yes','no','unset','no-js']){
  const page=await b.newPage({reducedMotion:'reduce',javaScriptEnabled:opt!=='no-js',viewport:{width:opt==='no'?360:1440,height:800}})
  const url=base+lang+'/crm/?'+new URLSearchParams({...campaign,email:'test@example.invalid',company:'Test',name:'Test',trial:'false',consent:'1'})
  const expected={trial:'true',lang:lang==='pt'?'pt-PT':lang}
  const events=[],posts=[]
  await page.exposeFunction('onMeasure',event=>events.push(event))
  await page.addInitScript(()=>document.addEventListener('branct:measure',e=>window.onMeasure(e.detail.event)))
  await page.route('**/*',async r=>{
   const address=r.request().url()
   if(r.request().method()==='POST')posts.push(address)
   if(address.startsWith(base))return r.continue()
   if(address.startsWith(signup+'?'))return r.fulfill({status:200,contentType:'text/html',body:'<p>Mock signup</p>'})
   return r.abort()
  })
  await page.goto(url)
  assert.equal(await page.locator('main form,a[href="#registo"]').count(),0)
  assert.equal(await page.locator('#contact-form').count(),1)
  assert.equal(await page.locator('.crm-login').getAttribute('href'),'https://app.branct.com/')
  if(opt==='yes'||opt==='no')await page.click('[data-consent='+opt+']')
  if(opt==='yes')Object.assign(expected,campaign,{consent:'1'})
  const links=await page.locator('a[href^="'+signup+'?"]').evaluateAll(els=>els.map(el=>el.href))
  assert.equal(links.length,7)
  for(const href of links)assert.deepEqual(Object.fromEntries(new URL(href).searchParams),expected)
  await page.click('.crm-access .pill')
  await page.waitForURL(signup+'?*',{timeout:5000})
  assert.deepEqual(Object.fromEntries(new URL(page.url()).searchParams),expected)
  assert.deepEqual(posts,[])
  assert.deepEqual(events.filter(e=>['TrialClick','Lead','TrialFormStart'].includes(e)),opt==='yes'?['TrialClick']:[])
  await page.close()
 }
 console.log('16 mocked direct signups, 112 trial links and consent OK')
 }finally{await b.close()}
})()
