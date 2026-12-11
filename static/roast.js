/* "رحلة التحميص": interactive roast simulator — canvas 2D, no libraries. */
(function(){
'use strict';
var root=document.getElementById('roast');if(!root)return;
var cv=root.querySelector('canvas'),ctx=cv.getContext('2d'),range=root.querySelector('input[type=range]');
var elName=root.querySelector('[data-name]'),elTemp=root.querySelector('[data-temp]'),elNotes=root.querySelector('[data-notes]'),playBtn=root.querySelector('[data-play]');
var reduce=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
var W=cv.width,H=cv.height;
var STAGES=[
 {to:.15,name:'حبة خضراء',notes:'لسه ما اتحمصتش: ريحتها عشبية وطعمها بعيد عن القهوة.'},
 {to:.5,name:'تحميص فاتح',notes:'حموضة مرحة ونكهات فواكه وزهور، وجسم خفيف.'},
 {to:.8,name:'تحميص وسط',notes:'متوازن: كراميل وبندق وحلاوة هادية.'},
 {to:2,name:'تحميص غامق',notes:'جسم تقيل ونكهة شيكولاتة داكنة ودخان خفيف ومرارة محببة.'}
];
var TEMP=[[0,25],[.15,150],[.5,196],[.8,212],[1,226]];
var COL=[[0,[138,154,82]],[.15,[201,179,107]],[.35,[176,122,60]],[.65,[106,63,30]],[1,[43,22,11]]];
function lerp(a,b,t){return a+(b-a)*t;}
function sm(a,b,x){x=Math.max(0,Math.min(1,(x-a)/(b-a)));return x*x*(3-2*x);}
function pw(tab,x){for(var i=1;i<tab.length;i++){if(x<=tab[i][0]){var k=(x-tab[i-1][0])/(tab[i][0]-tab[i-1][0]);var a=tab[i-1][1],b=tab[i][1];
  return typeof a==='number'?lerp(a,b,k):[lerp(a[0],b[0],k),lerp(a[1],b[1],k),lerp(a[2],b[2],k)];}}return tab[tab.length-1][1];}
function rgb(c,m){m=m||1;return 'rgb('+Math.max(0,Math.min(255,c[0]*m|0))+','+Math.max(0,Math.min(255,c[1]*m|0))+','+Math.max(0,Math.min(255,c[2]*m|0))+')';}

var r=0,target=0,pulse=0,parts=[],raf=0,visible=false,playing=false,playT0=0,lastStage=-1,prevR=0,tPrev=0;

function stageOf(x){for(var i=0;i<STAGES.length;i++)if(x<STAGES[i].to)return i;return STAGES.length-1;}
function readout(){
  var i=stageOf(r);
  if(i!==lastStage){lastStage=i;elName.textContent=STAGES[i].name;elNotes.textContent=STAGES[i].notes;range.setAttribute('aria-valuetext',STAGES[i].name);}
  elTemp.textContent=Math.round(pw(TEMP,r));
}
function burst(n){for(var i=0;i<n;i++)parts.push({k:'spark',x:W/2+(Math.random()-.5)*80,y:H*.52+(Math.random()-.5)*40,vx:(Math.random()-.5)*260,vy:-80-Math.random()*220,life:1,s:2+Math.random()*3});}
function emit(dt){
  var amt=sm(.12,1,r);if(amt<=0)return;
  if(Math.random()<dt*(10+60*amt)){
    parts.push({k:'smoke',x:W/2+(Math.random()-.5)*70,y:H*.5-60,vx:(Math.random()-.5)*14,vy:-(26+Math.random()*34),life:1,s:18+Math.random()*22,dark:sm(.5,1,r)});
  }
  if(parts.length>140)parts.splice(0,parts.length-140);
}
function drawBean(t){
  var c=pw(COL,r),swell=1+.2*sm(0,.5,r)+.08*pulse;
  var rx=118*swell,ry=84*swell,cx=W/2,cy=H*.54+Math.sin(t*1.1)*3,rot=Math.sin(t*.7)*.05-.12;
  ctx.save();ctx.translate(cx,cy);ctx.rotate(rot);
  ctx.fillStyle='rgba(0,0,0,.28)';ctx.beginPath();ctx.ellipse(10,ry+34,rx*.9,16,0,0,7);ctx.fill();
  var g=ctx.createRadialGradient(-rx*.35,-ry*.45,8,0,0,rx*1.05);
  g.addColorStop(0,rgb(c,1.35));g.addColorStop(.55,rgb(c,1));g.addColorStop(1,rgb(c,.45));
  ctx.fillStyle=g;ctx.beginPath();ctx.ellipse(0,0,rx,ry,0,0,7);ctx.fill();
  var open=sm(.12,.9,r),w=lerp(2.5,13,open);
  ctx.lineCap='round';
  ctx.strokeStyle=rgb(c,r<.12?.75:.22);ctx.lineWidth=w;
  ctx.beginPath();ctx.moveTo(-rx*.86,3);ctx.bezierCurveTo(-rx*.35,-ry*.62,rx*.35,ry*.62,rx*.86,-3);ctx.stroke();
  ctx.strokeStyle='rgba(255,235,200,'+(.1+.2*(1-open))+')';ctx.lineWidth=1.6;
  ctx.beginPath();ctx.moveTo(-rx*.84,-w*.5);ctx.bezierCurveTo(-rx*.35,-ry*.7,rx*.35,ry*.54,rx*.84,-w*.5);ctx.stroke();
  var oil=sm(.72,1,r);
  if(oil>0){var gx=Math.sin(t*.9)*rx*.25;var h=ctx.createRadialGradient(-rx*.3+gx,-ry*.4,0,-rx*.3+gx,-ry*.4,rx*.5);
    h.addColorStop(0,'rgba(255,230,190,'+(.55*oil)+')');h.addColorStop(1,'rgba(255,230,190,0)');
    ctx.fillStyle=h;ctx.beginPath();ctx.ellipse(0,0,rx,ry,0,0,7);ctx.fill();}
  ctx.restore();
}
function drawParts(dt){
  for(var i=parts.length-1;i>=0;i--){var p=parts[i];p.life-=dt*(p.k==='spark'?1.6:.45);if(p.life<=0){parts.splice(i,1);continue;}
    p.x+=p.vx*dt;p.y+=p.vy*dt;
    if(p.k==='spark'){p.vy+=420*dt;ctx.fillStyle='rgba(255,210,120,'+p.life+')';ctx.beginPath();ctx.arc(p.x,p.y,p.s,0,7);ctx.fill();}
    else{p.s+=14*dt;p.vx+=(Math.random()-.5)*20*dt;var col=p.dark>.01?[150,155,165]:[240,235,225],a=.2*p.life*(p.dark>.01?1.1:.8);
      var g=ctx.createRadialGradient(p.x,p.y,0,p.x,p.y,p.s);g.addColorStop(0,'rgba('+col+','+a+')');g.addColorStop(1,'rgba('+col+',0)');
      ctx.fillStyle=g;ctx.beginPath();ctx.arc(p.x,p.y,p.s,0,7);ctx.fill();}
  }
}
function frame(now){
  raf=0;var t=now/1000,dt=Math.min(.05,tPrev?t-tPrev:.016);tPrev=t;
  if(playing){var k=Math.min(1,(now-playT0)/9000);target=k<.5?2*k*k:1-Math.pow(-2*k+2,2)/2;range.value=target*100;if(k>=1){playing=false;playBtn.textContent='ابدأ من جديد ↺';}}
  else target=range.value/100;
  r+=(target-r)*Math.min(1,dt*9);
  if((prevR<.5&&r>=.5)||(prevR>=.5&&r<.5)||(prevR<.96&&r>=.96)){pulse=1;burst(14);}
  prevR=r;pulse*=Math.pow(.02,dt);
  ctx.clearRect(0,0,W,H);
  if(!reduce)emit(dt);
  drawParts(dt);drawBean(t);readout();
  if(visible&&!document.hidden&&(!reduce||Math.abs(target-r)>.002||playing))raf=requestAnimationFrame(frame);
}
function kick(){if(!raf)raf=requestAnimationFrame(frame);}
range.addEventListener('input',function(){playing=false;playBtn.textContent='ابدأ التحميص ▶';kick();});
playBtn.addEventListener('click',function(){
  if(reduce){range.value=range.value>=99?0:100;kick();return;}
  playing=true;range.value=0;r=0;target=0;prevR=0;playT0=performance.now();playBtn.textContent='جاري التحميص…';kick();});
if('IntersectionObserver' in window)new IntersectionObserver(function(es){visible=es[0].isIntersecting;if(visible)kick();},{threshold:.1}).observe(root);
else{visible=true;kick();}
document.addEventListener('visibilitychange',function(){if(!document.hidden)kick();});
readout();frame(performance.now());
})();
