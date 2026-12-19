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
const originalKeys=Object.fromEntries(keys.filter(k=>qs.has(k)).map(k=>[k,qs.get(k).slice(0,200)]))
let choice
try{choice=localStorage.getItem('branct_measure_v2')}catch{}
let source={},opener=null
function dismiss(){
 cookieBox.hidden=true
 store.put('declinedForSession','yes')
 if(opener){opener.focus();opener=null}
}
function selectConsent(value){
 const revoke=choice==='yes'&&value==='no'
 choice=value
 try{localStorage.setItem('branct_measure_v2',choice)}catch{}
 dismiss()
 if(value==='yes'){activate()}
 else{
  source={}
  store.forget('branct_source')
  window.fbq?.('consent','revoke')
  if(revoke)location.reload()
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
function measure(event,eventId=id(),placement=''){
 if(choice!=='yes')return
 const data={event,event_id:eventId,page:info.page,locale:info.lang,source,placement}
 document.dispatchEvent(new CustomEvent('branct:measure',{detail:data}))
 if(isTest)return
 const type=['ProposalClick','EnquiryStart','TrialClick','TrialFormStart','SimulationUsed'].includes(event)?'trackCustom':'track'
 window.fbq?.(type,event,{content_name:info.page,placement},{eventID:eventId})
 window.gtag?.('event',({PageView:'page_view',Lead:'generate_lead',ViewContent:'view_item',ProposalClick:'proposal_click',EnquiryStart:'enquiry_start',TrialClick:'trial_click',TrialFormStart:'trial_form_start',SimulationUsed:'simulation_used'})[event],{event_id:eventId,service:info.page,placement})
}
let active=false
function activate(){
 if(active)return
 active=true
 try{const saved=JSON.parse(store.read('branct_source')||'{}');source=Object.fromEntries(keys.filter(k=>typeof saved?.[k]==='string').map(k=>[k,saved[k]]))}catch{}
 if(Object.keys(originalKeys).length){source=originalKeys;store.put('branct_source',JSON.stringify(source))}
 const script=url=>{const el=document.createElement('script');el.async=true;el.src=url;document.head.appendChild(el)}
 if(!isTest&&/^\d+$/.test(info.pixel)){
  window.fbq=function(){if(fbq.callMethod)fbq.callMethod.apply(fbq,arguments);else fbq.queue.push(arguments)}
  fbq.queue=[];fbq.loaded=true;fbq.version='2.0';window._fbq=fbq
  fbq('init',info.pixel)
  script('https://connect.facebook.net/en_US/fbevents.js')
 }
 if(!isTest&&/^G-[A-Z0-9]+$/.test(info.ga)){
  window.dataLayer=window.dataLayer||[]
  window.gtag=function(){dataLayer.push(arguments)}
  gtag('js',new Date());gtag('config',info.ga,{send_page_view:false})
  script('https://www.googletagmanager.com/gtag/js?id='+info.ga)
 }
 measure('PageView')
 const form=$('#registo')
 if(form&&'IntersectionObserver' in window){
  const io=new IntersectionObserver(([e])=>{if(e.isIntersecting&&e.intersectionRatio>=.5){measure('ViewContent');io.disconnect()}},{threshold:.5})
  io.observe(form)
 }
}
if(choice==='yes')activate()
else if(choice!=='no'&&!store.read('declinedForSession')){
 const slot=$('.form-wrap')||$('.bridge-copy')||$('.entry')||$('.blog-title')||$('main')
 slot.append(cookieBox)
 cookieBox.classList.add('inline');cookieBox.hidden=false
}
function updateLanguageLinks(){
 for(const el of all('.lang a')){
  const target=new URL(el.href)
  for(const key of keys)if(qs.has(key))target.searchParams.set(key,qs.get(key))
  target.hash=location.hash
  el.href=target.href
 }
}
updateLanguageLinks()
window.addEventListener('hashchange',updateLanguageLinks)
for(const form of all('#registo,#contact-form')){
 const contact=form.id==='contact-form'
 let eventId=null
 if(!contact&&info.page==='crm'){
   let started=false,simulated=false
   form.addEventListener('input',()=>{
     if(!started&&choice==='yes'){started=true;measure('TrialFormStart')}
   })
   $('.cash-controls').addEventListener('change',()=>{
     if(!simulated&&choice==='yes'){simulated=true;measure('SimulationUsed')}
   })
   for(const link of all('a[href="#registo"]'))link.addEventListener('click',()=>{
     const section=link.closest('header,footer,.pitch,.crm-journey,.crm-fin,.module-guide,.faq')
     measure('TrialClick',id(),section?.id||section?.classList[0]||'header')
     form.focus({preventScroll:true})
   })
 }
 if(!contact&&info.page==='websites'){
   let started=false
   form.addEventListener('input',()=>{
     if(!started&&choice==='yes'){started=true;measure('EnquiryStart')}
   })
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
  Object.assign(body,{consent:true,event_id:eventId,tracking:choice==='yes',source})
  button.disabled=true;button.textContent=form.dataset.pending
  status.textContent='';status.classList.remove('error')
  try{
   const res=await fetch('/api/leads',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body),signal:AbortSignal.timeout(18000)})
   const answer=await res.json()
   if(!res.ok||!answer.success)throw Error()
   if(!answer.duplicate)measure('Lead',eventId,contact?'footer':'')
   if(!contact&&!isTest&&info.page==='crm'){
    const url=new URL('https://app.branct.com/signup')
    url.search=new URLSearchParams({trial:'true',lang:info.lang==='pt'?'pt-PT':info.lang,name:body.name.trim(),email:body.email.trim(),company:body.company.trim()||body.name.trim(),...source})
    if(choice==='yes'){
      url.searchParams.set('consent','1')
      store.put('branct_lead_eventid',eventId)
    }
    location.assign(url.href)
    return
   }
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
