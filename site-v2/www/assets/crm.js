(()=>{
 const doc=document,one=s=>doc.querySelector(s)
 const journey=one('.crm-journey'),stage=one('.crm-frames'),art=one('.crm-canvas')
 const steps=Array.from(journey.querySelectorAll('.crm-step'))
 const previews=steps.map(s=>s.querySelector('.sample-window'))
 const animated=matchMedia('(prefers-reduced-motion:no-preference) and (min-height:480px)')
 const mobile=matchMedia('(max-width:860px)')
 const hero=one('.theme-crm'),loops=one('.crm-loops')
 function smooth(p){
  p=Math.min(1,Math.max(0,p))
  return p*p*(3-2*p)
 }
 let frame=0
 function paint(){
  frame=0
  if(!animated.matches)return
  const vh=document.documentElement.clientHeight
  const rect=journey.getBoundingClientRect()
  if(rect.bottom<0)return
  const end=mobile.matches?Math.min(vh*.78,art.offsetHeight+134):vh*.43
  const positions=steps.map(s=>s.getBoundingClientRect().top)
  const progress=positions.slice(1).map(y=>smooth((vh*.94-y)/(vh*.94-end)))
  const t=progress[0]+progress[1]
  hero.style.setProperty('--shiftCRM',Math.min(scrollY*.1,85)+'px')
  loops.style.transform='rotate('+(t*22)+'deg) scale(1.35)'
  previews.forEach((card,i)=>{
   const distance=i-t
   const near=Math.max(0,1-Math.abs(distance))
   card.style.opacity=smooth(near)
   card.style.transform='translate3d(0,'+distance*37+'%,0) scale('+(.86+.14*near)+') rotate('+(distance*5)+'deg)'
   card.style.visibility=near===0?'hidden':'visible'
  })
  steps.forEach((step,i)=>{
   const visible=smooth((vh-positions[i])/(vh*.35))
   step.style.setProperty('--lift',(1-visible)*30+'px')
  })
 }
 function queue(){if(animated.matches&&!frame)frame=requestAnimationFrame(paint)}
 function mode(){
  journey.classList.toggle('is-telling',animated.matches)
  previews.forEach((card,i)=>{
   if(animated.matches)stage.appendChild(card)
   else {steps[i].prepend(card);card.removeAttribute('style');steps[i].removeAttribute('style')}
  })
  hero.style.removeProperty('--shiftCRM')
  paint()
 }
 mode()
 animated.addEventListener('change',mode)
 addEventListener('scroll',queue,{passive:true})
 addEventListener('resize',queue)
 addEventListener('pageshow',queue)
 doc.fonts.ready.then(queue)
 if('ResizeObserver' in window)new ResizeObserver(queue).observe(journey)
 const money=new Intl.NumberFormat(doc.documentElement.lang,{style:'currency',currency:'EUR',maximumFractionDigits:0,minimumFractionDigits:0,useGrouping:'always'})
 const controls=one('.cash-controls'),extra=one('#extra-cost'),reset=one('.cash-reset')
 function plot(){
  const delay=Number(controls.querySelector(':checked').value)
  const incoming=5+delay
  const amounts=new Map([[incoming,2400],[8,-1800],[15,-1100],[24,-900]])
  let total=4200-(extra.checked?1500:0),minimum=total,dayLow=0
  const y=value=>146-value/50
  let d='M0 '+y(total)
  for(let day=1;day<=30;day++){
   total+=amounts.get(day)||0
   if(total<minimum){minimum=total;dayLow=day}
   d+=' L'+(16*day)+' '+y(total)
  }
  one('#cash-line').setAttribute('d',d)
  one('#cash-fill').setAttribute('d',d+' V165 H0 Z')
  one('#low-point').setAttribute('cx',Math.min(474,Math.max(6,dayLow*16)))
  one('#low-point').setAttribute('cy',y(minimum))
  one('#lowest').textContent=money.format(minimum)
  one('#lowest').classList.toggle('negative',minimum<0)
  one('#closing').textContent=money.format(total)
  reset.disabled=!extra.checked&&!delay
 }
 controls.addEventListener('change',plot)
 reset.onclick=()=>{controls.querySelector('input').checked=true;extra.checked=false;plot();controls.querySelector('input').focus({preventScroll:true})}
 plot()
 controls.hidden=false
 reset.hidden=false
 one('.cash-graph').hidden=false
})()
