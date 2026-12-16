const {chromium}=require('playwright'),assert=require('node:assert/strict')
const base='http://127.0.0.1:4379/'
;(async()=>{
 const b=await chromium.launch({channel:'chrome'})
 try{
 for(const lang of ['pt','it','hr','en'])for(const opt of ['yes','no']){
 const page=await b.newPage({reducedMotion:'reduce'})
 const url=base+lang+'/crm/?utm_source=demonstration&gclid=synthetic'
 await page.route('**/*',async r=>{
  const address=r.request().url()
  if(address===url){
   const response=await r.fetch()
   return r.fulfill({response,body:(await response.text()).replace('data-preview="1"','data-preview="0"')})
  }
  if(address.startsWith(base))return r.continue()
  if(address.startsWith('https://app.branct.com/signup?'))return r.fulfill({status:200,contentType:'text/html',body:'<p>Mock signup</p>'})
  return r.abort()
 })
 await page.goto(url)
 await page.click('[data-consent='+opt+']')
 await page.fill('input[name=name]','Nome de teste')
 await page.fill('input[name=email]','test@example.invalid')
 await page.fill('input[name=company]','Empresa de teste')
 await page.check('[name=consent]')
 await page.click('button[type=submit]')
 await page.waitForURL('https://app.branct.com/signup?*',{timeout:5000})
 const q=new URL(page.url()).searchParams
 assert.equal(q.get('trial'),'true')
 assert.equal(q.get('lang'),lang==='pt'?'pt-PT':lang)
 assert.equal(q.get('email'),'test@example.invalid')
 assert.equal(q.get('company'),'Empresa de teste')
 assert.equal(q.get('consent'),opt==='yes'?'1':null)
 assert.equal(q.get('utm_source'),opt==='yes'?'demonstration':null)
 assert.equal(q.get('gclid'),opt==='yes'?'synthetic':null)
 await page.close()
 }
 console.log('8 mocked trial handoffs OK')
 }finally{await b.close()}
})()
