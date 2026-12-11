/* Product showcase: pick a lub type -> whole page re-themes, the giant pouch spins to the new variety,
   a fresh rain of that variety falls (C physics compiled to WebAssembly), outlined word swaps. */
(function(){
'use strict';
var root=document.getElementById('show');if(!root)return;
var reduce=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
var fine=window.matchMedia&&matchMedia('(hover:hover) and (pointer:fine)').matches;
var thumbs=[].slice.call(root.querySelectorAll('.show-thumb')),N=thumbs.length;
var stage=root.querySelector('[data-stage]'),spin=root.querySelector('[data-spin]'),bigPouch=spin.querySelector('.pouch');
var elWord=root.querySelector('[data-word]'),elCur=root.querySelector('[data-cur]'),elName=root.querySelector('[data-name]'),elPrice=root.querySelector('[data-price]');
var forms=[].slice.call(root.querySelectorAll('[data-i].show-form,[data-i].show-more'));
var seedCv=root.querySelector('.show-seeds');

/* ---------- palettes / seed painting ---------- */
var PAL=[['#f7efd9','#d6c79c','#a28d5e'],['#cbd68a','#8c9a4d','#59652f'],['#7a563c','#432a19','#22140b'],['#b88c60','#7a5232','#47301c'],['#fffdf6','#efe6d2','#c9bda0']];
var TONE={syrian:{p:[1,1,1,1,0],s:1,n:70,fall:[1,1,1,0]},super:{p:[0,0,0,4],s:1.3,n:48,fall:[0,0,0,4]},wood:{p:[3,3,3,3,2],s:1,n:70,fall:[3,3,2,3]},white:{p:[4,4,4,0],s:.82,n:86,fall:[4,4,0,4]}};
function rng(seed){var a=seed>>>0;return function(){a=(a+0x6D2B79F5)>>>0;var t=a;t=Math.imul(t^t>>>15,t|1);t^=t+Math.imul(t^t>>>7,t|61);return((t^t>>>14)>>>0)/4294967296;};}
function seedPath(g,rx,ry,k){g.beginPath();g.moveTo(rx*k,0);g.bezierCurveTo(rx*.35*k,-ry*1.12*k,-rx*.95*k,-ry*1.02*k,-rx*k,0);g.bezierCurveTo(-rx*.95*k,ry*1.02*k,rx*.35*k,ry*1.12*k,rx*k,0);g.closePath();}
function seed(g,x,y,L,ang,pal){
  var rx=L/2,ry=L*.3;g.save();g.translate(x,y);g.rotate(ang);
  g.shadowColor='rgba(40,20,5,.45)';g.shadowBlur=L*.12;g.shadowOffsetY=L*.06;
  var gr=g.createRadialGradient(-rx*.25,-ry*.3,1,0,0,rx);gr.addColorStop(0,pal[0]);gr.addColorStop(.62,pal[1]);gr.addColorStop(1,pal[2]);
  g.fillStyle=gr;seedPath(g,rx,ry,1);g.fill();g.shadowColor='transparent';
  g.strokeStyle='rgba(60,40,15,.4)';g.lineWidth=Math.max(.8,L*.04);seedPath(g,rx,ry,.92);g.stroke();
  g.strokeStyle='rgba(255,250,230,.3)';g.lineWidth=Math.max(.6,L*.02);seedPath(g,rx,ry,.84);g.stroke();
  g.restore();
}
function pile(cv,tone){
  var t=TONE[tone]||TONE.white,g=cv.getContext('2d'),W=cv.width,H=cv.height,R=rng(tone.length*977+tone.charCodeAt(0)*31);
  g.clearRect(0,0,W,H);
  var cx=W/2,rimY=H*.68,bw=W*.8;
  function body(){g.beginPath();g.moveTo(cx-bw*.5,rimY);g.bezierCurveTo(cx-bw*.5,H*.9,cx-bw*.28,H*.98,cx,H*.98);g.bezierCurveTo(cx+bw*.28,H*.98,cx+bw*.5,H*.9,cx+bw*.5,rimY);g.closePath();}
  var wood=g.createLinearGradient(0,rimY,0,H);wood.addColorStop(0,'#b07a46');wood.addColorStop(.55,'#8a5a2c');wood.addColorStop(1,'#5b3718');
  g.fillStyle=wood;body();g.fill();g.fillStyle='#4a2d14';g.beginPath();g.ellipse(cx,rimY,bw*.5,H*.075,0,0,7);g.fill();
  var pts=[];for(var i=0;i<t.n;i++){var u=R()*2-1,top=rimY-H*.46*Math.pow(Math.max(0,1-u*u),1.15);pts.push({x:cx+u*bw*.46,y:top+(rimY+H*.02-top)*Math.pow(R(),.8),a:(R()-.5)*2.4+(R()<.5?0:Math.PI),p:PAL[t.p[(R()*t.p.length)|0]]});}
  pts.sort(function(a,b){return a.y-b.y;});var L=W*.2*t.s;pts.forEach(function(p){seed(g,p.x,p.y,L*(.9+R()*.2),p.a,p.p);});
  g.save();g.beginPath();g.rect(0,rimY+H*.012,W,H);g.clip();g.fillStyle=wood;body();g.fill();g.restore();
  g.strokeStyle='#d6a468';g.lineWidth=H*.016;g.beginPath();g.ellipse(cx,rimY,bw*.5,H*.075,0,.04*Math.PI,.96*Math.PI);g.stroke();
  g.strokeStyle='rgba(255,255,255,.18)';g.lineWidth=H*.01;g.beginPath();g.moveTo(cx-bw*.36,rimY+H*.1);g.bezierCurveTo(cx-bw*.3,H*.88,cx-bw*.12,H*.93,cx,H*.93);g.stroke();
}
var TONES=['syrian','super','wood','white'];TONES.forEach(function(t){var im=new Image();im.src='/static/pouch-'+t+'.webp';});
function photo(tone){var u='/static/pouch-'+tone+'.webp';[].forEach.call(bigPouch.querySelectorAll('.p-photo'),function(im){im.src=u;});bigPouch.style.setProperty('--pm','url('+u+')');}

/* ---------- falling seeds: C physics in WebAssembly ---------- */
var seeds=null,spriteCache={};
function sprite(idx){if(spriteCache[idx])return spriteCache[idx];var c=document.createElement('canvas');c.width=160;c.height=112;var g=c.getContext('2d');
  g.translate(80,56);seed(g,0,0,140,0,PAL[idx]);return(spriteCache[idx]=c);}
function Seeds(canvas,wasm){
  var e=wasm.exports,ctx=canvas.getContext('2d'),dpr=Math.min(window.devicePixelRatio||1,2),n=0,W=0,H=0,spr=[];
  function size(){W=canvas.clientWidth;H=canvas.clientHeight;canvas.width=W*dpr|0;canvas.height=H*dpr|0;}
  this.init=function(tone,instant){size();n=Math.min(200,W<700?90:180);spr=TONE[tone].fall.map(sprite);e.init(W,H,n,(Math.random()*4e9)>>>0);
    if(reduce||instant){for(var i=0;i<60*7;i++)e.step(1/60,-999,-999,0,0);}};
  this.resize=function(){var ow=W,oh=H;size();if(ow!==W||oh!==H)e.resize(W,H);};
  this.blast=function(x,y){e.poke(x==null?W/2:x,y==null?H*.72:y,2600);};
  this.poke=function(x,y){e.poke(x,y,1500);};
  this.draw=function(dt,p){
    var mr=0,mx=-999,my=-999;if(p.active&&!reduce){mx=p.x;my=p.y;mr=Math.min(130,W*.12);}
    if(!reduce)e.step(dt,mx,my,mr,11000);
    var X=new Float32Array(e.memory.buffer,e.px(),n),Y=new Float32Array(e.memory.buffer,e.py(),n),Rr=new Float32Array(e.memory.buffer,e.pr(),n),A=new Float32Array(e.memory.buffer,e.pa(),n);
    ctx.setTransform(1,0,0,1,0,0);ctx.clearRect(0,0,canvas.width,canvas.height);
    for(var i=0;i<n;i++){if(Y[i]<-Rr[i]*2)continue;var s=Rr[i]*2.1/160,c=Math.cos(A[i])*s*dpr,sn=Math.sin(A[i])*s*dpr;
      ctx.setTransform(c,sn,-sn,c,X[i]*dpr,Y[i]*dpr);ctx.drawImage(spr[i%spr.length],-80,-56);}
    ctx.setTransform(1,0,0,1,0,0);
  };
}

/* ---------- state + switching ---------- */
var cur=-1,auto=true,timer=0,visible=true,ptr={x:0,y:0,active:false};
function apply(i,animate){
  var th=thumbs[i],tone=th.dataset.tone;cur=i;
  root.dataset.theme=tone;
  thumbs.forEach(function(t,k){t.setAttribute('aria-selected',k===i?'true':'false');});
  elCur.textContent=('0'+(i+1)).slice(-2);elName.textContent=th.dataset.label;elPrice.textContent=th.dataset.price;
  forms.forEach(function(f){f.hidden=(+f.dataset.i!==i);});
  var w=document.createElement('span');w.textContent=th.dataset.word;w.setAttribute('data-word','');elWord.parentNode.replaceChild(w,elWord);elWord=w;
  if(animate&&!reduce){spin.classList.remove('go');void spin.offsetWidth;spin.classList.add('go');setTimeout(function(){photo(tone);},430);
    if(seeds){seeds.blast();setTimeout(function(){seeds.init(tone);},380);}}
  else{photo(tone);if(seeds)seeds.init(tone,true);}
}
function go(i,user){i=(i+N)%N;if(i===cur)return;if(user){auto=false;clearInterval(timer);}apply(i,true);}
thumbs.forEach(function(t,i){t.addEventListener('click',function(){go(i,true);});});
document.addEventListener('keydown',function(e){
  if(!visible||/INPUT|SELECT|TEXTAREA/.test((document.activeElement||{}).tagName||''))return;
  if(e.key==='ArrowLeft')go(cur+1,true);else if(e.key==='ArrowRight')go(cur-1,true);
});
if(!reduce){timer=setInterval(function(){if(auto&&visible&&!ptr.active)go(cur+1,false);},7000);}

/* ---------- tilt, drag-to-spin, swipe ---------- */
var st={rx:0,ry:0,sc:1,lift:0,gx:30,gy:18,drag:0},tg={rx:0,ry:0,sc:1,lift:0,gx:30,gy:18},dragging=false,sx=0,sy=0,dragBase=0,raf=0,tPrev=0;
function setTargets(){
  var b=bigPouch.getBoundingClientRect(),cx=b.left+b.width/2,cy=b.top+b.height/2,r=root.getBoundingClientRect();
  var px=ptr.x+r.left,py=ptr.y+r.top,dx=Math.max(-1.4,Math.min(1.4,(px-cx)/(b.width*2.4))),dy=Math.max(-1.4,Math.min(1.4,(py-cy)/(b.height*2)));
  var inside=px>b.left&&px<b.right&&py>b.top&&py<b.bottom;
  tg.ry=dx*20;tg.rx=-dy*14;tg.sc=inside?1.05:1;tg.lift=inside?-10:0;
  tg.gx=Math.max(0,Math.min(100,(px-b.left)/b.width*100));tg.gy=Math.max(0,Math.min(100,(py-b.top)/b.height*100));
  root.style.setProperty('--wx',(-dx*26).toFixed(1)+'px');
}
function frame(now){
  raf=0;var dt=Math.min(.05,tPrev?(now-tPrev)/1000:.016);tPrev=now;
  if(!ptr.active&&!dragging){tg.rx=0;tg.ry=0;tg.sc=1;tg.lift=0;tg.gx=30;tg.gy=18;}
  if(!dragging)st.drag+=(0-st.drag)*Math.min(1,dt*6);
  ['rx','ry','sc','lift','gx','gy'].forEach(function(k){st[k]+=(tg[k]-st[k])*Math.min(1,dt*9);});
  var ry=st.ry+st.drag;
  bigPouch.style.setProperty('--rx',st.rx.toFixed(2)+'deg');bigPouch.style.setProperty('--ry',ry.toFixed(2)+'deg');
  bigPouch.style.setProperty('--sc',st.sc.toFixed(3));bigPouch.style.setProperty('--lift',st.lift.toFixed(1)+'px');
  bigPouch.style.setProperty('--gx',st.gx.toFixed(0)+'%');bigPouch.style.setProperty('--gy',st.gy.toFixed(0)+'%');
  if(seeds)seeds.draw(dt,ptr);
  if(visible&&!document.hidden&&!reduce)raf=requestAnimationFrame(frame);
}
function kick(){if(!raf){tPrev=0;raf=requestAnimationFrame(frame);}}
function local(e){var r=root.getBoundingClientRect();ptr.x=e.clientX-r.left;ptr.y=e.clientY-r.top;ptr.active=true;}
root.addEventListener('pointermove',function(e){local(e);if(!reduce&&fine)setTargets();
  if(dragging){var dx=e.clientX-sx;st.drag=Math.max(-75,Math.min(75,dragBase+dx*.45));}kick();});
root.addEventListener('pointerleave',function(){ptr.active=false;kick();});
stage.addEventListener('pointerdown',function(e){if(e.target.closest('.show-buy'))return;dragging=true;sx=e.clientX;sy=e.clientY;dragBase=st.drag;stage.setPointerCapture(e.pointerId);local(e);if(seeds&&!reduce)seeds.poke(ptr.x,ptr.y);});
function endDrag(e){if(!dragging)return;dragging=false;var dx=e.clientX-sx,dy=e.clientY-sy;if(Math.abs(dx)>70&&Math.abs(dx)>Math.abs(dy)*1.3)go(cur+(dx<0?1:-1),true);if(e.pointerType!=='mouse')ptr.active=false;kick();}
stage.addEventListener('pointerup',endDrag);stage.addEventListener('pointercancel',endDrag);
root.addEventListener('pointerdown',function(e){if(e.target.closest('.show-stage')||e.target.closest('button,a,.show-buy'))return;local(e);if(seeds&&!reduce)seeds.poke(ptr.x,ptr.y);});
if('IntersectionObserver' in window)new IntersectionObserver(function(es){visible=es[0].isIntersecting;if(visible)kick();},{threshold:.05}).observe(root);
document.addEventListener('visibilitychange',function(){if(!document.hidden)kick();});
if('ResizeObserver' in window){var rt;new ResizeObserver(function(){clearTimeout(rt);rt=setTimeout(function(){if(seeds)seeds.resize();},120);}).observe(root);}

apply(0,false);
if(window.WebAssembly){
  fetch('/static/beans.wasm').then(function(r){return r.arrayBuffer();}).then(function(b){return WebAssembly.instantiate(b,{});})
   .then(function(m){seeds=new Seeds(seedCv,m.instance||m);seeds.init(thumbs[cur].dataset.tone);kick();}).catch(function(){});
}
kick();
})();
