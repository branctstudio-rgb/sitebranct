(()=>{
 const board=document.querySelector('.storyboard')
 const offer=document.querySelector('.theme-websites')
 if(!board||!CSS.supports('width','1cqw'))return
 const motion=matchMedia('(prefers-reduced-motion: no-preference) and (min-height: 480px)')
 const small=matchMedia('(max-width:860px)')
 const art=board.querySelector('.story-art')
 const brandScene=art.querySelector('.brand-scene'), line=art.querySelector('.trace')
 const laptop=art.querySelector('.notebook'),lid=art.querySelector('.lid'),phone=art.querySelector('.handset')
 const meter=art.querySelector('.chapter-meter'),number=meter.querySelector('span')
 const chapters=[...board.querySelectorAll('.story-step')]
 const zooms=chapters.slice(1).map(chapter=>chapter.querySelector('.mock'))
 const activeDevice=(device,link)=>{
   device.style.cursor='zoom-in'
   device.addEventListener('click',()=>link.click())
 }
 activeDevice(laptop,zooms[0])
 activeDevice(phone,zooms[1])
 const copies=chapters.map(el=>el.querySelector('.story-copy'))
 const review=document.querySelector('.project .review blockquote')
 const clamp=x=>Math.max(0,Math.min(1,x))
 const ramp=(x,start,end)=>clamp((x-start)/(end-start))
 const smooth=x=>x*x*(3-2*x)
 let frame=0
 function paint(){
   frame=0
   if(!motion.matches)return
   const h=document.documentElement.clientHeight
   const bounds=board.getBoundingClientRect()
   const mobile=small.matches
   const picture=art.getBoundingClientRect()
   const starts=copies.map(el=>el.parentElement.getBoundingClientRect().top)
   const reviewY=review?.parentElement.getBoundingClientRect().top
   if(offer&&bounds.top>0)offer.style.setProperty('--depth',Math.min(74,scrollY*.12)+'px')
   if(bounds.bottom<0 && (!review || reviewY < -h))return
   // Keep the changeover tied to the incoming chapter, including after fonts resize it.
   const end=mobile?Math.min(h*.74,picture.height+120):h*.43
   const change=y=>smooth(ramp(y,h*.95,end))
   const desk=change(starts[1]),cell=change(starts[2])
   const drift=ramp(bounds.top,h*.6,-h*.6)
   const progress=clamp((h*.45-bounds.top)/Math.max(1,bounds.height-h*.35))
   const fade=smooth(ramp(desk,0,.78))
   brandScene.style.opacity=1-fade
   brandScene.style.transform='translate3d(0,'+(-5*desk)+'%,0) scale('+(1+.055*drift+.14*desk)+')'
   art.style.setProperty('--shade',1-fade)
   line.style.strokeDashoffset=1.02-1.09*progress
   const rise=smooth(ramp(desk,.06,.93))
   laptop.style.opacity=rise*(1-cell)
   laptop.style.pointerEvents=rise>.5&&cell<.68?'auto':'none'
   laptop.style.transform='translate3d('+(-50-55*cell)+'%,'+(-50+83*(1-rise)+3*cell)+'%,0) scale('+(.85+.15*rise-.28*cell)+') rotate('+(-6*cell)+'deg)'
   lid.style.transform='rotateX('+(-69*(1-rise))+'deg)'
   phone.style.opacity=cell
   phone.style.pointerEvents=cell>.44?'auto':'none'
   phone.style.transform='translate3d('+(-50+126*(1-cell))+'%,'+(-50+64*(1-cell))+'%,0) rotate('+(17*(1-cell))+'deg) scale('+(.78+.22*cell)+')'
   meter.style.color=desk>.44?'#12261e':'white'
   meter.style.setProperty('--read',progress*100+'%')
   number.style.transform='translateY('+(-100*(desk+cell)/3)+'%)'
   copies.forEach((copy,i)=>{
     const enter=i?smooth(ramp(starts[i],h*.98,h*.68)):1
     copy.style.transform='translate3d(0,'+(1-enter)*44+'px,0)'
     copy.style.opacity=.55+.45*enter
     const ink=smooth(ramp(starts[i],h*.94,mobile?end:h*.29))
     copy.style.setProperty('--ink-stop',(ink*124-12)+'%')
   })
   if(review){
     const visible=smooth(ramp(reviewY,h*.92,h*.35))
     review.style.transform='scale('+(.925+.075*visible)+')'
   }
 }
 function update(){
   if(!frame&&motion.matches)frame=requestAnimationFrame(paint)
 }
 function mode(){
   board.classList.toggle('moving',motion.matches)
   if(motion.matches)paint()
   else {offer?.style.removeProperty('--depth');for(const node of [...copies,review])node?.removeAttribute('style')}
 }
 mode()
 motion.addEventListener('change',mode)
 addEventListener('scroll',update,{passive:true})
 addEventListener('resize',update)
 addEventListener('pageshow',update)
 document.fonts.ready.then(update)
 if('ResizeObserver' in window)new ResizeObserver(update).observe(board)
})()
