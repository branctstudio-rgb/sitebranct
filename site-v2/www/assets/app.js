const $=s=>document.querySelector(s),all=s=>[...document.querySelectorAll(s)]
const reduce=matchMedia('(prefers-reduced-motion: reduce)'),mobile=matchMedia('(max-width: 860px)')
const head=$('header'),menu=$('#menu'),mode=$('#mode'),opening=$('.opening'),hero=$('.hero'),scene=$('.narrative')
function nav(open){
  if(!open)servicesMenu.open=false
  menu.setAttribute('aria-expanded',open)
  head.classList.toggle('open',open)
}
menu.onclick=()=>nav(!head.classList.contains('open'))
mobile.addEventListener('change',()=>nav(false))
document.addEventListener('click',e=>{if(e.target.closest('a,.lang')||!head.contains(e.target))nav(false)})
document.addEventListener('focusin',e=>{if(!head.contains(e.target))nav(false)})
const servicesMenu=$('.services-menu'),servicesButton=servicesMenu.querySelector('summary')
for(const type of ['click','focusin'])document.addEventListener(type,e=>{
 if(!servicesMenu.contains(e.target))servicesMenu.open=false
})
document.addEventListener('keydown',e=>{
 if(e.key==='Escape'){
  if(servicesMenu.open){servicesMenu.open=false;servicesButton.focus()}
  else if(head.classList.contains('open')){nav(false);menu.focus()}
 }
 if(e.key==='ArrowDown'&&e.target===servicesButton){
  e.preventDefault()
  servicesMenu.open=true
  servicesMenu.querySelector('a').focus()
 }
})
if(mode)mode.onclick=()=>{
  const active=mode.getAttribute('aria-checked')==='false'
  mode.setAttribute('aria-checked',active)
  $('.bridge').classList.toggle('active',active)
  all('.answer>div').forEach((el,i)=>el.hidden=Boolean(i)!==active)
}
const cards=all('.service,.footbg'),dial=$('.roll>div'),limit=x=>Math.max(0,Math.min(x,1)),ease=x=>x*x*(3-2*x)
let scheduled=false
function refresh(){
 scheduled=false
 const vh=innerHeight,y=scrollY,h=hero?.offsetHeight
 head.classList.toggle('scrolled',y>60)
 if(reduce.matches||!opening)return
 const p=limit(y/h),s=scene.getBoundingClientRect()
 const positions=cards.map(el=>el.getBoundingClientRect())
 opening.style.setProperty('--fade',ease(limit((p-.02)/.77)).toFixed(3))
 opening.style.setProperty('--zoom',1+p*.092)
 opening.style.setProperty('--shift',-p*140+'px')
 if(innerWidth>680&&s.top<vh&&s.bottom>0){
 const t=limit((vh*.5-s.top)/s.height)*3
 const tick=ease(limit((t-.8)/.4))+ease(limit((t-1.8)/.4))
 dial.style.setProperty('--offset',-tick*100/3+'%')
 scene.style.setProperty('--inkline',1-limit((t+.18)/2.9))
 }
 positions.forEach((r,i)=>{
 if(r.top<vh&&r.bottom>0)cards[i].style.setProperty('--drift',((r.top+r.height/2-vh/2)/(vh+r.height)*-r.height*.12).toFixed(1)+'px')
 })
}
function update(){if(!scheduled){scheduled=true;requestAnimationFrame(refresh)}}
addEventListener('scroll',update,{passive:true})
addEventListener('resize',update)
addEventListener('pageshow',update)
reduce.addEventListener('change',()=>{opening?.removeAttribute('style');refresh()})
if('IntersectionObserver' in window){
const observer=new IntersectionObserver(entries=>{
 for(const item of entries)if(item.isIntersecting){item.target.classList.add('in');observer.unobserve(item.target)}
},{rootMargin:'0px 0px -3% 0px'})
for(const el of all('.reveal'))observer.observe(el)
document.documentElement.classList.add('js')
}
document.fonts.ready.then(refresh)
refresh()
const chooser=$('.lang'), cookieBox=$('#consent'),info=document.body.dataset
const isTest=info.preview==='1'
function closePicker(e){if(!chooser.contains(e.target))chooser.open=false}
document.addEventListener('click',closePicker)
document.addEventListener('focusin',closePicker)
document.addEventListener('keydown',e=>{if(e.key==='Escape'){
 if(chooser.open){chooser.open=false;chooser.querySelector('summary').focus();return}
 if(!cookieBox.hidden&&(!cookieBox.classList.contains('inline')||cookieBox.contains(e.target)))dismiss()
}})
const store={
 read(k){try{return sessionStorage.getItem(k)}catch{return null}},
 put(k,v){try{sessionStorage.setItem(k,v)}catch{}},
 forget(k){try{sessionStorage.removeItem(k)}catch{}}
}
const qs=new URLSearchParams(location.search)
const keys=['utm_source','utm_medium','utm_campaign','utm_content','utm_term','utm_id','gclid','fbclid','ref']
function campaignFields(values){
 const entries=[]
 for(const key of keys){
  const value=values[key]
  if(typeof value!=='string'||value.length>200||!value.trim())continue
  if(['gclid','fbclid','utm_id'].includes(key)){
   if(!/^[a-zA-Z0-9_.-]+$/.test(value))continue
  }else if(!/^[\p{L}\d _.,~&+-]+$/u.test(value)||/(?:\d[\s.+-]*){8}/.test(value))continue
  entries.push([key,value])
 }
 return Object.fromEntries(entries)
}
const originalKeys=campaignFields(Object.fromEntries(qs))
const consentKey='branct_measure_v2',noticeKey='branct_ga4_notice'
const gaEnabled=!isTest&&location.hostname==='branct.com'&&/^G-[A-Z0-9]+$/.test(info.ga)
const services=['websites','crm','automacao']
const serviceOf=value=>services.includes(value)?value:'general'
function readConsent(){
 try{
  const stored=localStorage.getItem(consentKey)
  if(stored==='no')return 'no'
  // Previous notices did not identify Analytics. Ask again before loading it.
  if(stored==='yes'&&localStorage.getItem(noticeKey)==='1')return 'yes'
 }catch{}
}
let choice=readConsent()
if(choice!=='yes')store.forget('branct_source')
const trials=all('a[href^="https://app.branct.com/signup?"]')
const trialDestinations=new Map(trials.map(link=>[link,link.href]))
let source={},opener=null,paused=false
function withdrawMeasurement(){
 choice='no'
 source={}
 store.forget('branct_source')
 for(const [link,href] of trialDestinations)link.href=href
 // A loaded tag can flush a pending batch even after ga-disable. A second,
 // stricter policy lasts for this document. Never reload or persist drafts.
 if(active&&!paused&&(gaEnabled||window.fbq)){
  paused=true
  const stop=document.createElement('meta')
  stop.httpEquiv='Content-Security-Policy'
  stop.content="connect-src 'self'; img-src 'self' data: blob:; frame-src 'self'; script-src 'self'"
  document.head.appendChild(stop)
 }
 window.fbq?.('consent','revoke')
 if(gaEnabled){
  window['ga-disable-'+info.ga]=true
  window.gtag?.('consent','update',{analytics_storage:'denied'})
  for(const entry of document.cookie.split(';')){
   const name=entry.trim().split('=')[0]
   if(/^branct_web_ga(?:_[A-Z0-9]+)?$/.test(name))document.cookie=name+'=; Max-Age=0; Path=/; Secure; SameSite=Lax'
  }
 }
}
// A restored tab must stop tracking without discarding a draft in its forms.
function checkConsent(){
 if(choice==='yes'&&readConsent()!=='yes')withdrawMeasurement()
}
addEventListener('storage',e=>{
 if(e.key===null||e.key===consentKey||e.key===noticeKey)checkConsent()
})
addEventListener('pageshow',checkConsent)
addEventListener('focus',checkConsent)
for(const link of trials)for(const event of ['click','auxclick','contextmenu']){
 link.addEventListener(event,checkConsent,true)
}
function dismiss(){
 cookieBox.hidden=true
 store.put('declinedForSession','yes')
 if(opener){opener.focus();opener=null}
}
function hasPendingWork(){
 if($('[data-chat-dialog][open], [data-chat-root] [role=log] > *, [data-chat-root] [aria-busy=true], form button[type=submit]:disabled'))return true
 return all('form input, form textarea, [data-chat-input], [data-edi-allow]').some(field=>
  ['checkbox','radio'].includes(field.type)?field.checked!==field.defaultChecked:field.value!==field.defaultValue)
}
function selectConsent(value){
 const revoke=choice==='yes'&&value==='no'
 choice=value
 try{
  localStorage.setItem(consentKey,choice)
  if(choice==='yes')localStorage.setItem(noticeKey,'1')
  else localStorage.removeItem(noticeKey)
 }catch{choice='no'}
 dismiss()
 if(choice==='yes'){activate()}
 else{
  withdrawMeasurement()
  // Reset the loaded tag on idle pages only. Keep drafts in memory, never in storage.
  if(revoke&&!hasPendingWork())location.reload()
 }
}
all('.preferences').forEach(el=>el.onclick=()=>{
 opener=el;document.body.append(cookieBox);cookieBox.classList.remove('inline');cookieBox.hidden=false
 cookieBox.querySelector('[data-consent]').focus({preventScroll:true})
})
$('.dismiss').onclick=dismiss
all('[data-consent]').forEach(btn=>btn.onclick=()=>selectConsent(btn.dataset.consent))
function id(){
 const bytes=crypto.getRandomValues(new Uint8Array(16))
 bytes[6]=bytes[6]&15|64;bytes[8]=bytes[8]&63|128
 return [...bytes].map((n,i)=>([4,6,8,10].includes(i)?'-':'')+n.toString(16).padStart(2,'0')).join('')
}
// Keep native GA campaign attribution, without sending arbitrary query strings or fragments.
function analyticsLocation(){
 const url=new URL($('link[rel=canonical]').href)
 for(const [key,value] of Object.entries(originalKeys)){
  if(key.startsWith('utm_')||key==='gclid')url.searchParams.set(key,value)
 }
 return url.href
}
function analyticsReferrer(){
 try{
  const ref=new URL(document.referrer)
  return ['https:','http:'].includes(ref.protocol)?ref.origin+'/':''
 }catch{return ''}
}
function analytics(name,placement,service=info.service){
 checkConsent()
 if(!gaEnabled||paused||choice!=='yes'||!window.gtag)return
 const params={send_to:info.ga,site_language:info.lang,service:serviceOf(service)}
 if(placement)params.placement=placement
 window.gtag('event',name,params)
}
const eventNames={PageView:'page_view',Lead:'generate_lead',ViewContent:'view_item',ProposalClick:'proposal_click',
 EnquiryStart:'enquiry_start',TrialClick:'trial_click',SimulationUsed:'simulation_used'}
function measure(event,eventId=id(),placement='',service=info.service){
 checkConsent()
 if(choice!=='yes'||paused)return
 const data={event,event_id:eventId,page:info.page,locale:info.lang,source,placement}
 document.dispatchEvent(new CustomEvent('branct:measure',{detail:data}))
 if(isTest)return
 const type=['ProposalClick','EnquiryStart','TrialClick','SimulationUsed'].includes(event)?'trackCustom':'track'
 window.fbq?.(type,event,{content_name:info.page,placement},{eventID:eventId})
 analytics(eventNames[event],placement,service)
}
let active=false
function activate(){
 checkConsent()
 if(choice!=='yes')return
 if(gaEnabled&&!paused)window['ga-disable-'+info.ga]=false
 try{source=campaignFields(JSON.parse(store.read('branct_source')||'{}'))}catch{source={}}
 if(keys.some(key=>qs.has(key))){
  source={...originalKeys}
  store.put('branct_source',JSON.stringify(source))
 }
 for(const [link,href] of trialDestinations){
  const destination=new URL(href)
  destination.searchParams.set('consent','1')
  for(const [key,value] of Object.entries(source))destination.searchParams.set(key,value)
  link.href=destination.href
 }
 // After a new opt-in the next document can load the tag with a fresh queue.
 if(paused)return
 if(active){
  window.fbq?.('consent','grant')
  if(gaEnabled)window.gtag?.('consent','update',{analytics_storage:'granted'})
  return
 }
 active=true
 const script=url=>{const el=document.createElement('script');el.async=true;el.src=url;document.head.appendChild(el)}
 if(!isTest&&/^\d+$/.test(info.pixel)){
  window.fbq=function(){if(fbq.callMethod)fbq.callMethod.apply(fbq,arguments);else fbq.queue.push(arguments)}
  fbq.queue=[];fbq.loaded=true;fbq.version='2.0';window._fbq=fbq
  fbq('init',info.pixel)
  script('https://connect.facebook.net/en_US/fbevents.js')
 }
 if(gaEnabled){
  window.dataLayer=window.dataLayer||[]
  window.gtag=function(){dataLayer.push(arguments)}
  gtag('consent','default',{analytics_storage:'granted',ad_storage:'denied',ad_personalization:'denied',ad_user_data:'denied'})
  gtag('set','ads_data_redaction',true)
  gtag('js',new Date())
  gtag('config',info.ga,{
   send_page_view:false,page_location:analyticsLocation(),page_referrer:analyticsReferrer(),
   allow_google_signals:false,allow_ad_personalization_signals:false,
   cookie_prefix:'branct_web',cookie_domain:'none',cookie_flags:'SameSite=Lax;Secure',
   cookie_expires:15552000,cookie_update:false
  })
  script('https://www.googletagmanager.com/gtag/js?id='+info.ga)
 }
 measure('PageView')
 if(info.page.startsWith('blog/'))analytics('view_post','article')
 const form=$('#registo')||$('.crm-access')
 if(form&&'IntersectionObserver' in window){
  const io=new IntersectionObserver(([e])=>{if(e.isIntersecting&&e.intersectionRatio>=.5){measure('ViewContent');io.disconnect()}},{threshold:.5})
  io.observe(form)
 }
}
if(choice==='yes')activate()
else if(choice!=='no'&&!store.read('declinedForSession')){
 const slot=$('.crm-intro')||$('.form-wrap')||$('.bridge-copy')||$('.entry')||$('.blog-title')||$('main')
 slot.append(cookieBox)
 cookieBox.classList.add('inline');cookieBox.hidden=false
}

document.addEventListener('click',e=>{
 if(e.target.closest('[data-chat-open]'))return analytics('edi_click','launcher')
 if(e.target.closest('.edi-open'))return analytics('edi_click','footer')
 const a=e.target.closest('a[href]')
 if(!a||choice!=='yes')return
 const area=a.closest('header')?'header':a.closest('footer')?'footer':a.closest('.entry')?'article':'content'
 const url=new URL(a.href)
 if(url.protocol==='mailto:')return analytics('email_click',area)
 if(url.origin!==location.origin){
  if(url.protocol==='https:'&&url.hostname!=='app.branct.com')analytics('outbound_click',area)
  return
 }
 const [,lang,service,rest]=url.pathname.split('/')
 if(lang===info.lang&&services.includes(service)&&rest===''&&!a.closest('.lang')&&url.pathname!==location.pathname){
  analytics('service_click',area,service)
 }
 if(info.page.startsWith('blog/')&&url.hash==='#contacto')analytics('article_contact_click',area)
})
function bindAutomation(form){
 const story=$('.night-sale'),stops=all('.night-stop'),scenes=all('.night-scene')
 const stage=document.createElement('div')
 stage.className='night-stage'
 stage.setAttribute('aria-hidden','true')
 stage.innerHTML=`<svg class="night-orbit" viewBox="0 0 640 640" fill="none" focusable="false">
   <g stroke="currentColor"><circle cx="320" cy="320" r="290"/><circle cx="320" cy="320" r="264" stroke-dasharray="1 9" stroke-width="5"/><circle cx="320" cy="320" r="235"/></g>
   <g class="night-hand"><circle cx="320" cy="30" r="25" fill="#ffffff1f"/><circle cx="320" cy="30" r="10" fill="#fff5c9"/></g>
 </svg>`
 for(const scene of scenes)stage.append(scene.cloneNode(true))
 story.prepend(stage)
 const panels=[...stage.querySelectorAll('.night-scene')]
 let frame=0,needsMeasure=true
 function paintNight(){
   frame=0
   if(needsMeasure){
     needsMeasure=false
     const tallest=Math.max(...panels.map(el=>el.querySelector('.night-panel').offsetHeight))
     const fits=innerHeight>540 && tallest+(mobile.matches?54:76)<=stage.clientHeight
     story.classList.toggle('pinned',!reduce.matches&&fits)
   }
   if(!story.classList.contains('pinned'))return
   const rect=story.getBoundingClientRect()
   if(rect.bottom<0||rect.top>innerHeight)return
   const narrow=mobile.matches
   const height=stage.offsetHeight
   const top=head.offsetHeight
   const focus=top+(innerHeight-top+(narrow?height:0))*.5
   const positions=stops.map(s=>s.getBoundingClientRect())
   const mids=positions.map(r=>r.top+r.height/2)
   let pos=0
   for(let i=1;i<mids.length;i++)pos+=limit((focus-mids[i-1])/(mids[i]-mids[i-1]))
   const progress=limit((focus-positions[0].top)/(positions.at(-1).bottom-positions[0].top))
   stage.style.setProperty('--journey',progress.toFixed(4))
   const active=Math.round(pos)
   panels.forEach((p,i)=>{
     p.classList.toggle('past',i<active)
     p.classList.toggle('on',i===active)
   })
 }
 function queueNight(){
    if(!frame)frame=requestAnimationFrame(paintNight)
 }
 function resizeStory(){
   needsMeasure=true
   queueNight()
 }
 const observer=new ResizeObserver(resizeStory)
 for(const el of [stage,...all('.night-stage .night-panel')])observer.observe(el)
 reduce.addEventListener('change',resizeStory)
 for(const event of ['pageshow','resize'])addEventListener(event,resizeStory)
 addEventListener('scroll',queueNight,{passive:true})
 const choices=form.elements.process
 const note=form.elements.message
 const label=form.querySelector('[data-task-label]')
 const requiredLabel=label.textContent
 function syncChoice(){
   note.required=choices.value===''
   note.minLength=note.required?5:0
   label.textContent=note.required?requiredLabel:label.dataset.optional
 }
 choices.addEventListener('change',syncChoice)
 form.addEventListener('reset',()=>queueMicrotask(syncChoice))
 addEventListener('pageshow',syncChoice)
 syncChoice()
 const menuItems=all('.auto-flows details')
 for(const item of menuItems)item.addEventListener('toggle',()=>{
   if(item.open && item.contains(document.activeElement) && item.getBoundingClientRect().top<head.offsetHeight)
      item.scrollIntoView({block:'start',behavior:reduce.matches?'instant':'smooth'})
 })
 const timer=$('.auto-time'),frequency=$('#auto-times'),duration=$('#auto-minutes'),result=timer.querySelector('output')
 timer.hidden=false
 $('.auto-intro a[href="#tempo"]').hidden=false
 function calculate(){
   for(const field of [frequency,duration]){
     field.previousElementSibling.querySelector('b').textContent=field.value
     field.style.setProperty('--fill',100*(field.value-1)/(field.max-1)+'%')
   }
   const total=4*frequency.valueAsNumber*duration.valueAsNumber
   result.textContent=Math.floor(total/60)+' h'+(total%60?' '+total%60+' min':'')
 }
 timer.addEventListener('input',calculate)
 calculate()
 let simulated=false,lastEstimate=''
 timer.addEventListener('change',()=>{
   if(!simulated&&choice==='yes'){measure('SimulationUsed',id(),'time');simulated=true}
 })
 for(const link of all('a[href="#registo"]'))link.addEventListener('click',()=>{
   if(link.hasAttribute('data-task')){
      choices.value=link.dataset.task
      syncChoice()
      choices.dispatchEvent(new Event('input',{bubbles:true}))
   }
   if(timer.contains(link)){
     if(!note.value.trim()||note.value===lastEstimate){
       lastEstimate=[frequency,duration].map(el=>el.labels[0].textContent).join(' · ')+'\n'+result.previousElementSibling.textContent+' — '+result.textContent
       note.value=lastEstimate
       note.dispatchEvent(new Event('input',{bubbles:true}))
     }
   }
   const placement=link.closest('header,footer,.pitch,.night-sale,.auto-examples,.auto-time,.faq')
   measure('ProposalClick',id(),placement?.id||placement?.classList[0]||'header')
   form.focus({preventScroll:true})
 })
 form.addEventListener('submit',()=>{if(form.checkValidity())measure('ProposalClick',id(),'form')})
}

function updateLanguageLinks(){
 for(const el of all('.lang a')){
  const target=new URL(el.href)
  for(const [key,value] of Object.entries(originalKeys))target.searchParams.set(key,value)
  target.hash=location.hash
  el.href=target.href
 }
}
updateLanguageLinks()
window.addEventListener('hashchange',updateLanguageLinks)
if(info.page==='crm'){
 let simulated=false
 $('.cash-controls').addEventListener('change',()=>{
  if(!simulated&&choice==='yes'){simulated=true;measure('SimulationUsed')}
 })
 for(const link of trials)link.addEventListener('click',()=>{
  const section=link.closest('header,footer,.pitch,.crm-journey,.crm-fin,.module-guide,.faq')
  measure('TrialClick',id(),section?.id||section?.classList[0]||'header')
 })
}
for(const form of all('#registo,#contact-form')){
 const contact=form.id==='contact-form'
 const placement=contact?'footer':'form'
 let eventId=null,started=false
 form.addEventListener('input',e=>{
  if(started||choice!=='yes'||!e.isTrusted)return
  measure('EnquiryStart',id(),placement,form.elements.namedItem('service').value)
  started=true
 })
 if(!contact&&info.page==='automacao')bindAutomation(form)
 if(!contact&&info.page==='websites'){
   for(const link of all('a[href="#registo"]'))link.addEventListener('click',()=>{
     if(link.matches('footer a'))measure('ProposalClick',id(),'footer')
     else measure('ProposalClick',id(),link.closest('header')?'header':link.closest('.pitch')?'hero':link.closest('.storyboard')?'work':link.closest('.weekly')?'weekly':'faq')
     form.focus({preventScroll:true})
   })
   form.addEventListener('submit',()=>{if(form.checkValidity())measure('ProposalClick',id(),'form')})
 }
 const button=form.querySelector('button'),status=form.querySelector('[role=status]'),label=button.innerHTML
 form.addEventListener('focusin',()=>{if(!cookieBox.classList.contains('inline'))cookieBox.hidden=true})
 form.addEventListener('input',()=>{if(!button.disabled)eventId=null})
 form.addEventListener('submit',async e=>{
  e.preventDefault()
  if(button.disabled||!form.reportValidity())return
  const body=Object.fromEntries(new FormData(form))
  eventId??=id()
  checkConsent()
  Object.assign(body,{consent:true,event_id:eventId,tracking:choice==='yes',source})
  button.disabled=true;button.textContent=form.dataset.pending
  status.textContent='';status.classList.remove('error')
  try{
   const res=await fetch('/api/leads',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body),signal:AbortSignal.timeout(18000)})
   const answer=await res.json()
   if(!res.ok||!answer.success)throw Error()
   if(body.tracking&&!answer.duplicate)measure('Lead',eventId,placement,body.service)
   started=false
   status.textContent=isTest?form.dataset.test:form.dataset.ok
   form.reset();eventId=null
  }catch{status.classList.add('error');status.textContent=form.dataset.error
    if(contact)return
    const email=document.createElement('a')
    email.href='mailto:contacto@branct.com'
    email.textContent='contacto@branct.com'
    status.append(' ',email)
  }
  finally{button.disabled=false;button.innerHTML=label}
 })
}
const ediInfo=$('#edi-info')
const ediRoot=$('[data-chat-root]')
if(!ediRoot||!initEdi(ediRoot))$('.edi-open').addEventListener('click',()=>{
 const launcher=$('[data-chat-root] [data-chat-open]')
 if(launcher?.getAttribute('aria-expanded')==='true'){
  $('[data-chat-root] [data-chat-input]')?.focus()
  return
 }
 if(launcher&&!launcher.disabled&&launcher.getClientRects().length){
  launcher.click()
  return
 }
 ediInfo.showModal()
})
ediInfo.querySelector('.close').addEventListener('click',()=>ediInfo.close())
ediInfo.querySelector('.edi-contact').addEventListener('click',()=>{
 ediInfo.close()
 focusContact()
})
function focusContact(){
 const contact=$('#contact-form')
 contact.scrollIntoView({block:'center'})
 const target=contact.elements.service.value?contact.elements.namedItem('name'):contact.querySelector('[name=service]')
 target.focus({preventScroll:true})
}

// One dialog, including when a CTA temporarily occupies the launcher's space.
function initEdi(root){
 const find=s=>root.querySelector(s)
 const dialog=find('[data-chat-dialog]'),launch=find('[data-chat-open]')
 const input=find('[data-chat-input]'),send=find('[data-edi-send]'),allow=find('[data-edi-allow]')
 const read=find('[data-edi-read]'),clear=find('[data-edi-clear]'),human=find('[data-edi-human]')
 const log=find('[role=log]'),status=find('[role=status]'),scroll=find('.edi-scroll')
 const footer=$('.edi-open'),note=footer.querySelector('.edi-note')
 const services=['websites','crm','automacao']
 if(!dialog.showModal||!window.AbortSignal?.timeout||!window.crypto?.getRandomValues)return
 const obstacles=all('header,main a,main button,main summary,footer a,footer button,form,#consent,.lang[open],#links').filter(el=>!root.contains(el))
 let frame,invoker,waiting=false,ready=false,summary='',service='',revision='',timer
 const key='branct_edi_pending_v1'
 let pending=store.read(key)||'',outgoing=null
 const labels={
  pt:['Enviando…','Não enviada. Copie a mensagem para tentar de novo.'],
  en:['Sending…','Not sent. Copy the message to try again.'],
  it:['Invio in corso…','Non inviato. Copia il messaggio per riprovare.'],
  hr:['Slanje…','Nije poslano. Kopirajte poruku i pokušajte ponovno.']
 }[info.lang]
 function place(){
  frame=0
  if(dialog.open)return
  const boxes=obstacles.filter(e=>e.getClientRects().length).map(e=>e.getBoundingClientRect())
  const w=launch.offsetWidth,h=launch.offsetHeight,g=16
  const options=[]
  // Reposition around controls before falling back to the footer alone.
  for(let y=innerHeight-h-g;y>90;y-=h+8)options.push([innerWidth-w-g,y],[g,y])
  const pos=options.find(([x,y])=>y>90&&boxes.every(r=>r.bottom<=y-4||r.top>=y+h+4||r.left>=x+w+4||r.right<=x-4))
  launch.style.visibility=pos&&!head.classList.contains('open')?'visible':'hidden'
  if(pos)launch.style.transform='translate('+pos[0]+'px,'+pos[1]+'px)'
 }
 function schedule(){if(!frame)frame=requestAnimationFrame(place)}
 function fit(){
  if(!dialog.open)return
  const v=window.visualViewport
  dialog.style.setProperty('--vh',(v?.height||innerHeight)+'px')
  dialog.style.setProperty('--vy',(v?.offsetTop||0)+'px')
  scroll.scrollTop=scroll.scrollHeight
 }
 function track(event,topic){
  if(choice!=='yes')return
  const detail={event,locale:info.lang,page:info.page.split('/')[0]}
  if(services.includes(topic))detail.service=topic
  document.dispatchEvent(new CustomEvent('branct:measure',{detail}))
 }
 function controls(){
  const blocked=waiting||!ready||!!pending
  send.disabled=blocked||!!send.dataset.pausa||!allow.checked||!input.value.trim()
  // The next draft stays local. Enter never queues a second request.
  input.readOnly=blocked&&!(ready&&outgoing)
  allow.disabled=blocked
  read.hidden=ready&&!pending
  read.disabled=waiting
  clear.disabled=waiting
  human.disabled=waiting||!!pending
  status.setAttribute('aria-busy',String(waiting))
 }
 function bubble(role,text,lang){
  const node=document.createElement('p')
  node.className='edi-'+role
  node.dir='auto'
  if(role==='reply'){
   node.lang=lang
   const parts=text.split(/\*\*([^*\n]{1,140})\*\*/g)
   for(const [i,part] of parts.entries()){
    if(i%2===0)node.append(document.createTextNode(part))
    else{
     const emphasis=document.createElement('strong')
     emphasis.textContent=part
     node.append(emphasis)
    }
   }
  }else node.textContent=text
  return node
 }
 function showOutgoing(message){
  outgoing=bubble('message',message,info.lang)
  outgoing.dataset.delivery='sending'
  log.append(outgoing)
  input.value=''
  for(const s of ['.edi-hello','.edi-suggest','.edi-permit'])find(s).hidden=true
  scroll.scrollTop=scroll.scrollHeight
 }
 function purge(){
  outgoing=null
  log.replaceChildren()
  find('.edi-hello').hidden=false
  find('.edi-suggest').hidden=false
  find('.edi-permit').hidden=false
  clear.hidden=true
  allow.checked=false
  input.value=summary=service=revision=pending=''
  store.forget(key)
  clearTimeout(timer)
 }
 function render(doc){
  if(!Array.isArray(doc.history)||!doc.history.every(t=>typeof t.message==='string'&&typeof t.reply==='string'))throw Error()
  const nodes=[]
  for(const turn of doc.history){
   for(const role of ['message','reply']){
    nodes.push(bubble(role,turn[role],turn.lang))
   }
  }
  outgoing=null
  log.replaceChildren(...nodes)
  const started=doc.history.length>0
  find('.edi-hello').hidden=started
  find('.edi-suggest').hidden=started
  find('.edi-permit').hidden=started
  clear.hidden=!started&&!pending
  allow.checked=started
  service=services.includes(doc.service)?doc.service:''
  summary=typeof doc.summary==='string'?doc.summary:''
  revision=doc.revision||''
  clearTimeout(timer)
  if(doc.pending&&!pending){pending=doc.pending;store.put(key,pending);status.textContent=status.dataset.pending}
  if(doc.ttl>0)timer=setTimeout(function expire(){
   if(waiting){timer=setTimeout(expire,1000);return}
   purge()
   if(dialog.open)request('abrir')
  },doc.ttl*1000)
  scroll.scrollTop=scroll.scrollHeight
 }
 async function exchange(body){
  const response=await fetch('/api/edi',{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',
   headers:{'Content-Type':'application/json','X-Branct-Chat':'1'},body:JSON.stringify(body),
   signal:AbortSignal.timeout(body.acao_widget==='mensagem'?35000:8000)})
  return {response,doc:await response.json()}
 }
 const changes=window.BroadcastChannel?new BroadcastChannel('edi-session-v1'):null
 let epoch=0
 if(changes)changes.onmessage=e=>{
  if(e.data!=='erased')return
  epoch++
  purge()
  ready=false
  dialog.close()
 }
 async function request(action,message){
  if(waiting)return
  const started=epoch
  waiting=true
  const write=action==='mensagem',reading=action==='ler_resposta_ia'
  const body={acao_widget:action,lang:info.lang,page:info.page,revision}
  if(write)showOutgoing(message)
  status.textContent=write?labels[0]:''
  controls()
  try{
   if(write){
    // Establish the HttpOnly cookie before sending even the first message.
    if(!revision){
     const consent=await exchange({...body,acao_widget:'autorizar',consent:true})
     if(started!==epoch)return
     if(!consent.response.ok||!consent.doc.ok||!consent.doc.revision||consent.doc.history.length)throw Error()
     body.revision=revision=consent.doc.revision
    }
    pending=id()
    store.put(key,pending)
    Object.assign(body,{message,consent:true})
    status.textContent=status.dataset.busy
   }
   if(write||reading)body.message_id=pending
   const {response,doc}=await exchange(body)
   if(started!==epoch)return
   if(!response.ok||doc.ok!==true){
    if(write&&doc.accepted===false&&[409,422,429].includes(response.status)){
     pending='';store.forget(key)
    }
    if(response.status===429)status.textContent=status.dataset.limit
    throw Error()
   }
   if(reading&&doc.revision===''&&!doc.history?.length){
    purge();ready=true;status.textContent='';return
   }
   if(write||reading){
    if(doc.message_id!==pending||!doc.receipt||doc.estado!=='recebida'||
       !doc.history.some(t=>t.message_id===pending&&t.receipt===doc.receipt))throw Error()
   }
   if(action==='apagar'){purge();changes?.postMessage('erased');find('[data-edi-close]').focus()}
   if(write||reading){pending='';store.forget(key)}
   ready=true
   status.textContent=''
   render(doc)
   if(write||reading){
    if(doc.history.length===1)track('EdiConversationStart')
    if(service&&doc.new_interest)track('EdiServiceInterest',service)
    if(doc.qualified_now)track('EdiLeadQualified',service)
   }
  }catch{
   if(started!==epoch)return
   summary=service=''
   if(outgoing&&pending)outgoing.dataset.delivery='uncertain'
   if(!pending){
    ready=false
    log.replaceChildren()
    if(write){
     if(!input.value)input.value=message
     else if(outgoing){
      outgoing.dataset.delivery='failed'
      const note=document.createElement('small')
      note.textContent=labels[1]
      outgoing.append(note)
      log.append(outgoing)
     }
    }
    outgoing=null
   }
   if(status.textContent!==status.dataset.limit)status.textContent=pending?status.dataset.pending:status.dataset.offline
   clear.hidden=!pending&&!revision
  }finally{
   waiting=false
   controls()
   if(dialog.open&&(write||reading)){
    scroll.scrollTop=scroll.scrollHeight
    if(document.activeElement!==input||input.readOnly)(pending||!ready?read:input).focus({preventScroll:true})
   }
  }
 }
 function open(from){
  if(dialog.open){input.focus();return}
  if(root.hasAttribute('data-portrait')&&!portrait.src)portrait.src='/api/edi/portrait'
  invoker=from
  launch.setAttribute('aria-expanded','true')
  dialog.showModal()
  fit()
  track('EdiOpen')
  if(!waiting){
   // Ask the server for this session, never replay a message on navigation.
   ready=false
   summary=service=''
   log.replaceChildren()
   pending=store.read(key)||pending
   request(pending?'ler_resposta_ia':'abrir')
  }
 }
 root.hidden=false
 note.hidden=true
 const portrait=new Image()
 portrait.alt=''
 portrait.onload=()=>{for(const orb of root.querySelectorAll('.edi-orb'))orb.replaceChildren(portrait.cloneNode())}
 for(const orb of root.querySelectorAll('.edi-orb'))orb.append(footer.querySelector('svg').cloneNode(true))
 launch.onclick=()=>open(launch)
 footer.addEventListener('click',()=>open(footer))
 find('[data-edi-close]').onclick=()=>dialog.close()
 dialog.onclose=()=>{
  launch.setAttribute('aria-expanded','false')
  place()
  const target=invoker
  invoker=null
  target?.focus({preventScroll:true})
 }
 find('[data-edi-faq]').onclick=()=>{invoker=null;dialog.close();ediInfo.showModal()}
 clear.onclick=()=>{if(confirm(clear.dataset.prompt))request('apagar')}
 read.onclick=()=>request(pending?'ler_resposta_ia':'abrir')
 for(const button of root.querySelectorAll('[data-service]'))button.onclick=()=>{
  if(!input.value.trim())input.value=button.textContent
  controls()
  const target=allow.checked?input:allow
  target.focus()
 }
 human.onclick=()=>{
  const form=$('#contact-form')
  if(ready&&summary&&!form.elements.message.value.trim()){
   if(!confirm(human.dataset.prompt))return
   form.elements.message.value=summary
   if(service)form.elements.service.value=service
   form.elements.message.dispatchEvent(new Event('input',{bubbles:true}))
   form.querySelector('#contact-agree').checked=false
  }
  invoker=null
  dialog.close()
  focusContact()
 }
 allow.onchange=controls
 input.oninput=controls
 send.onclick=()=>{if(!send.disabled)request('mensagem',input.value.trim())}
 input.onkeydown=e=>{
  if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();send.click()}
 }
 for(const type of ['scroll','resize','pageshow','load'])addEventListener(type,schedule,{passive:true})
 for(const type of ['scroll','resize'])window.visualViewport?.addEventListener(type,fit,{passive:true})
 if(window.ResizeObserver){
  const observer=new ResizeObserver(schedule)
  for(const el of [document.body,head,cookieBox,launch])observer.observe(el)
 }
 document.addEventListener('toggle',schedule,true)
 document.addEventListener('click',schedule)
 addEventListener('pagehide',()=>{log.replaceChildren();if(dialog.open)dialog.close()})
 place()
 return true
}
