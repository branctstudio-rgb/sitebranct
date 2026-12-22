{
 const topics=document.querySelector('.topics')
 if(topics){
  const cards=[...document.querySelectorAll('.posts [data-topic]')]
  topics.hidden=false
  topics.addEventListener('click',event=>{
   const button=event.target.closest('button')
   if(!button)return
   for(const option of topics.querySelectorAll('button'))option.setAttribute('aria-pressed',String(option===button))
   for(const card of cards)card.hidden=button.dataset.filter!=='all'&&card.dataset.topic!==button.dataset.filter
  })
 }
 for(const button of document.querySelectorAll('[data-copy]')){
  const label=button.querySelector('span'),initial=label.textContent
  const quote=button.parentElement.querySelector('blockquote')
  let timer
  button.hidden=false
  button.addEventListener('click',async()=>{
   const value=quote?.textContent||document.querySelector('link[rel=canonical]').href
   try{
    await navigator.clipboard.writeText(value)
    label.textContent=button.dataset.done
   }catch{
    if(quote){
     const range=document.createRange(),selection=getSelection()
     range.selectNodeContents(quote)
     selection.removeAllRanges()
     selection.addRange(range)
     label.textContent=button.dataset.failed
    }else window.prompt(initial,value)
   }
   clearTimeout(timer)
   timer=setTimeout(()=>{label.textContent=initial},2500)
  })
 }
 const article=document.querySelector('.story-page')
 if(article){
  const progress=article.querySelector('.read-progress')
  const sections=[...article.querySelectorAll('.reading-section')]
  const toc=[...article.querySelectorAll('.outline a')]
  let busy=false,active=-1
  function paint(){
   busy=false
   const bounds=article.getBoundingClientRect()
   const ratio=Math.max(0,Math.min(1,-bounds.top/Math.max(1,bounds.height-innerHeight)))
   const index=sections.findLastIndex(section=>section.getBoundingClientRect().top<=Math.max(150,innerHeight*.28))
   progress.style.transform='scaleX('+ratio+')'
   if(index!==active){
    if(toc[active])toc[active].removeAttribute('aria-current')
    if(toc[index])toc[index].setAttribute('aria-current','location')
    active=index
   }
  }
  function queue(){if(!busy){busy=true;requestAnimationFrame(paint)}}
  addEventListener('scroll',queue,{passive:true})
  addEventListener('resize',queue)
  addEventListener('pageshow',queue)
  document.fonts.ready.then(queue)
 }
}
