(function(){
 var root=document.documentElement;
 root.classList.add('js');
 function ready(fn){document.readyState==='loading'?document.addEventListener('DOMContentLoaded',fn):fn();}
 ready(function(){
  var secs=[].slice.call(document.querySelectorAll('[data-reveal]'));
  secs.forEach(function(s){[].forEach.call(s.querySelectorAll('.product'),function(p,i){p.style.setProperty('--i',Math.min(i,8));});});
  if(!('IntersectionObserver' in window)){secs.forEach(function(s){s.classList.add('in');});return;}
  var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target);}});},{rootMargin:'0px 0px -60px 0px',threshold:0});
  secs.forEach(function(s){io.observe(s);});
  // highlight the chip of the section currently on screen
  var chips=[].slice.call(document.querySelectorAll('[data-chip]'));
  if(!chips.length)return;
  var map={};chips.forEach(function(c){map[c.getAttribute('data-chip')]=c;});
  var spy=new IntersectionObserver(function(es){es.forEach(function(e){
    if(!e.isIntersecting)return;
    chips.forEach(function(c){c.classList.remove('active');});
    var c=map[e.target.id];if(c){c.classList.add('active');
      var bar=c.parentNode,left=c.offsetLeft-bar.clientWidth/2+c.clientWidth/2;
      if(bar.scrollTo)bar.scrollTo({left:left,behavior:'smooth'});}
  });},{rootMargin:'-30% 0px -60% 0px'});
  [].forEach.call(document.querySelectorAll('.cat-section'),function(s){spy.observe(s);});
 });

 /* live price for the chosen weight: same rounding as the server ((price*g+500)//1000, in piastres) */
 document.addEventListener('change',function(e){
  var r=e.target;if(!r.matches||!r.matches('.buy input[name=grams]'))return;
  var f=r.closest('.buy'),t=f.querySelector('[data-total]');if(!t)return;
  var v=Math.floor((parseInt(f.dataset.price,10)*parseInt(r.value,10)+500)/1000)/100;
  t.textContent=v.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})+' ج.م';
  t.classList.remove('bump');void t.offsetWidth;t.classList.add('bump');
 });

 /* add to cart without leaving the page: bean flies to the cart button, toast confirms */
 var fab=null,pids={},reduceM=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
 ready(function(){fab=document.querySelector('.cart-fab');if(fab)(fab.dataset.pids||'').split(',').forEach(function(x){if(x)pids[x]=1;});});
 function toast(msg,ok,link){
  var t=document.createElement('div');t.className='toast'+(ok?'':' err');t.setAttribute('role','status');
  t.appendChild(document.createTextNode(msg));
  if(link){var a=document.createElement('a');a.href='/cart';a.textContent='افتح السلة';t.appendChild(a);}
  document.body.appendChild(t);requestAnimationFrame(function(){t.classList.add('show');});
  setTimeout(function(){t.classList.remove('show');setTimeout(function(){t.remove();},400);},3200);
 }
 function fly(from){
  if(reduceM||!fab||!from.animate)return;
  var a=from.getBoundingClientRect(),b=fab.getBoundingClientRect(),el=document.createElement('div');
  el.className='fly-bean';el.style.left=(a.left+a.width/2-14)+'px';el.style.top=(a.top+a.height/2-10)+'px';document.body.appendChild(el);
  var dx=b.left+b.width/2-(a.left+a.width/2),dy=b.top+b.height/2-(a.top+a.height/2);
  el.animate([{transform:'translate(0,0) rotate(0) scale(1)',opacity:1},
   {transform:'translate('+dx*.45+'px,'+(Math.min(dy,0)*.5-110)+'px) rotate(200deg) scale(1.15)',opacity:1,offset:.5},
   {transform:'translate('+dx+'px,'+dy+'px) rotate(420deg) scale(.35)',opacity:.6}],{duration:760,easing:'cubic-bezier(.4,.1,.3,1)'}).onfinish=function(){el.remove();};
 }
 document.addEventListener('submit',function(e){
  var f=e.target;if(!f.matches||!f.matches('.buy')||!window.fetch||!window.FormData)return;
  e.preventDefault();
  var btn=f.querySelector('button'),card=f.closest('.product'),name=card?card.querySelector('h3').textContent:(f.dataset.name||''),
      pick=f.querySelector('input[name=grams]:checked'),lab=pick?pick.nextElementSibling.textContent:'',tot=f.querySelector('[data-total]'),
      pid=f.querySelector('[name=pid]').value;
  btn.disabled=true;
  fetch('/add',{method:'POST',body:new FormData(f),credentials:'same-origin'}).then(function(r){
    if(!r.ok)throw new Error('x');
    pids[pid]=1;fly(btn);
    setTimeout(function(){
      if(fab){fab.querySelector('b').textContent=Object.keys(pids).length;fab.classList.remove('pop');void fab.offsetWidth;fab.classList.add('pop');}
      toast('تمت الإضافة: '+name+' · '+lab+(tot?' · '+tot.textContent:''),true,true);
    },reduceM?0:640);
  }).catch(function(){toast('تعذّرت الإضافة: الكمية غير متوفرة',false);})
  .then(function(){btn.disabled=false;});
 });
})();
