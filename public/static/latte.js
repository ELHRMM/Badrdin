/* Latte art: C (Navier-Stokes stable fluids) compiled to WebAssembly, painted via Canvas 2D. */
(function(){
'use strict';
var root=document.getElementById('latte');if(!root||!window.WebAssembly)return;
var cv=root.querySelector('canvas'),ctx=cv.getContext('2d'),pourBtn=root.querySelector('[data-pour]'),clearBtn=root.querySelector('[data-clear]');
var reduce=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
var fl=null,N=0,small=document.createElement('canvas'),sctx,img,visible=false,raf=0,auto=null,down=false,last=null;
function sm(a,b,x){x=Math.max(0,Math.min(1,(x-a)/(b-a)));return x*x*(3-2*x);}
function mix(a,b,t){return a+(b-a)*t;}

function paint(){
  var D=new Float32Array(fl.memory.buffer,fl.fl_dens(),(N+2)*(N+2)),px=img.data,W=N+2;
  for(var j=1;j<=N;j++)for(var i=1;i<=N;i++){
    var d=D[i+W*j],gx=D[i+1+W*j]-D[i-1+W*j],gy=D[i+W*(j+1)]-D[i+W*(j-1)];
    var edge=Math.min(1,(Math.abs(gx)+Math.abs(gy))*2.4);
    var vx=(i-N/2)/(N/2),vy=(j-N/2)/(N/2),vig=1-.28*(vx*vx+vy*vy);
    var r=58*vig,g=31*vig,b=16*vig;                      /* espresso */
    var rim=sm(.02,.16,d)*(1-sm(.16,.5,d));              /* caramel halo around the milk */
    r=mix(r,170,rim*.7);g=mix(g,106,rim*.7);b=mix(b,52,rim*.7);
    var m=sm(.1,.5,d);
    r=mix(r,248,m);g=mix(g,233,m);b=mix(b,205,m);        /* milk foam */
    var shade=1-edge*.32;r*=shade;g*=shade;b*=shade;
    var o=((j-1)*N+(i-1))*4;px[o]=r;px[o+1]=g;px[o+2]=b;px[o+3]=255;
  }
  sctx.putImageData(img,0,0);
  ctx.imageSmoothingEnabled=true;ctx.imageSmoothingQuality='high';
  ctx.drawImage(small,0,0,cv.width,cv.height);
}
function frame(){
  raf=0;
  if(auto){
    var t=(performance.now()-auto.t0)/1000;
    if(t<2.6){var k=t/2.6,amp=.13*(1-.4*k),x=.5+amp*Math.sin(t*11),y=.22+.3*k,dx=amp*11*Math.cos(t*11)*.016*N*.3;
      fl.fl_splat(x,y,dx,.22,.95,3.1);}
    else if(t<3.5){var k2=(t-2.6)/.9;fl.fl_splat(.5,.5+k2*.4,0,.9,.35,1.9);}      /* pull-through */
    else auto=null;
  }
  fl.fl_step(1/60);fl.fl_step(1/60);
  paint();
  if(visible&&!document.hidden&&!reduce)raf=requestAnimationFrame(frame);
}
function kick(){if(!raf)raf=requestAnimationFrame(frame);}
function pos(e){var r=cv.getBoundingClientRect();return {x:(e.clientX-r.left)/r.width,y:(e.clientY-r.top)/r.height};}
cv.style.touchAction='none';
cv.addEventListener('pointerdown',function(e){down=true;last=pos(e);cv.setPointerCapture(e.pointerId);fl.fl_splat(last.x,last.y,0,0,.9,3.2);kick();});
cv.addEventListener('pointermove',function(e){
  if(!down)return;var p=pos(e),dx=(p.x-last.x)*N*1.4,dy=(p.y-last.y)*N*1.4;
  var cl=function(v){return Math.max(-3,Math.min(3,v));};fl.fl_splat(p.x,p.y,cl(dx*.2),cl(dy*.2),.8,3.2);last=p;kick();
  if(reduce){fl.fl_step(1/60);paint();}
});
['pointerup','pointercancel','pointerleave'].forEach(function(n){cv.addEventListener(n,function(){down=false;});});
pourBtn.addEventListener('click',function(){
  fl.fl_clear();auto={t0:performance.now()};kick();
  if(reduce){for(var i=0;i<220;i++){var t=i/60;if(t<2.6){var k=t/2.6,amp=.13*(1-.4*k);fl.fl_splat(.5+amp*Math.sin(t*11),.22+.3*k,amp*11*Math.cos(t*11)*.016*N*.3,.22,.95,3.1);}
    else if(t<3.5)fl.fl_splat(.5,.5+(t-2.6)/.9*.4,0,.9,.35,1.9);fl.fl_step(1/60);}auto=null;paint();}
});
clearBtn.addEventListener('click',function(){fl.fl_clear();paint();kick();});

fetch('/static/fluid.wasm').then(function(r){return r.arrayBuffer();}).then(function(b){return WebAssembly.instantiate(b,{});}).then(function(m){
  fl=m.instance.exports;N=fl.fl_size();small.width=small.height=N;sctx=small.getContext('2d');img=sctx.createImageData(N,N);fl.fl_clear();paint();
  if('IntersectionObserver' in window)new IntersectionObserver(function(es){visible=es[0].isIntersecting;if(visible)kick();},{threshold:.15}).observe(root);
  document.addEventListener('visibilitychange',function(){if(!document.hidden)kick();});
}).catch(function(){root.hidden=true;});
})();
