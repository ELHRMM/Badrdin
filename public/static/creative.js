/* Badr El Din — creative layer.
   GLSL fragment shader (WebGL) + C physics compiled to WebAssembly + vanilla JS.
   Everything degrades: no WebGL -> CSS gradient, no WASM -> no beans, reduced motion -> still frames. */
(function(){
'use strict';
var reduce=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
var fine=window.matchMedia&&matchMedia('(hover:hover) and (pointer:fine)').matches;
var hero=document.querySelector('.store-hero');
function ready(f){document.readyState==='loading'?document.addEventListener('DOMContentLoaded',f):f();}

/* ---------- shared pointer state (hero-local coordinates) ---------- */
var ptr={x:-9999,y:-9999,vx:0,vy:0,active:false,last:0};

/* ---------- 1. GLSL: flowing espresso & crema ---------- */
var FRAG=[
'#ifdef GL_FRAGMENT_PRECISION_HIGH','precision highp float;','#else','precision mediump float;','#endif',
'#define K 5',
'uniform vec2 uRes;uniform float uTime;uniform vec2 uMouse;uniform float uEnergy;uniform vec3 uBean;uniform vec2 uTilt;',
'float hash(vec2 p){p=fract(p*vec2(123.34,456.21));p+=dot(p,p+45.32);return fract(p.x*p.y);}',
'float noise(vec2 p){vec2 i=floor(p),f=fract(p);f=f*f*(3.-2.*f);',
' return mix(mix(hash(i),hash(i+vec2(1,0)),f.x),mix(hash(i+vec2(0,1)),hash(i+vec2(1,1)),f.x),f.y);}',
'float fbm(vec2 p){float v=0.,a=.5;mat2 r=mat2(.8,-.6,.6,.8);for(int i=0;i<5;i++){v+=a*noise(p);p=r*p*2.02+7.1;a*=.5;}return v;}',
'mat3 rx(float a){float c=cos(a),s=sin(a);return mat3(1.,0.,0.,0.,c,s,0.,-s,c);}',
'mat3 ry(float a){float c=cos(a),s=sin(a);return mat3(c,0.,-s,0.,1.,0.,s,0.,c);}',
'mat3 rz(float a){float c=cos(a),s=sin(a);return mat3(c,s,0.,-s,c,0.,0.,0.,1.);}',
'mat3 SR[K];vec3 SC[K];float SS[K];',
/* a "lub" seed: flat teardrop = ellipsoid (1,.64,.2) whose y/z radii taper toward the +x tip */
'float sdSeed(vec3 p){float t=smoothstep(-.7,1.,p.x);p.y/=1.-.5*t;p.z/=1.-.3*t;vec3 r=vec3(1.,.58,.14);',
' float k0=length(p/r),k1=length(p/(r*r));return k0*(k0-1.)/max(k1,1e-4);}',
'float map(vec3 q){float d=1e5;for(int i=0;i<K;i++){d=min(d,sdSeed(SR[i]*(q-SC[i])/SS[i])*SS[i]*.62);}return d;}',
'vec3 nrm(vec3 p){vec2 e=vec2(1.,-1.)*.0022;return normalize(e.xyy*map(p+e.xyy)+e.yyx*map(p+e.yyx)+e.yxy*map(p+e.yxy)+e.xxx*map(p+e.xxx));}',
'vec3 env(vec3 r){vec3 base=mix(vec3(.05,.03,.02),vec3(.60,.40,.20),smoothstep(-.6,.9,r.y));',
' base+=vec3(1.,.92,.75)*pow(max(dot(r,normalize(vec3(-.45,.8,.55))),0.),38.)*2.2;',
' base+=vec3(1.,.6,.25)*pow(max(dot(r,normalize(vec3(.9,.1,.3))),0.),20.)*.8;return base;}',
'void main(){',
' vec2 p=(gl_FragCoord.xy-.5*uRes)/uRes.y;',
' vec2 m=(uMouse-.5*uRes)/uRes.y;',
' float t=uTime*.06;',
' vec2 d=p-m;float r=length(d);',
' float sw=exp(-r*r*7.)*uEnergy;',
' p+=vec2(-d.y,d.x)*sw*2.2;',
' vec2 q=vec2(fbm(p*1.8+t),fbm(p*1.8+vec2(5.2,1.3)-t));',
' vec2 s=vec2(fbm(p*1.8+3.5*q+vec2(1.7,9.2)+t*1.6),fbm(p*1.8+3.5*q+vec2(8.3,2.8)-t*1.3));',
' float f=fbm(p*1.8+3.5*s);',
' vec3 espresso=vec3(.075,.04,.025),roast=vec3(.30,.16,.075),caramel=vec3(.72,.46,.20),crema=vec3(.97,.84,.60);',
' vec3 col=mix(espresso,roast,smoothstep(.15,.6,f));',
' col=mix(col,caramel,smoothstep(.35,1.,length(q))*.55);',
' col=mix(col,crema,smoothstep(.55,1.,f*f*1.5+s.x*.35)*.42);',
' col+=vec3(.9,.6,.25)*exp(-r*5.)*.18*uEnergy;',
' col*=1.-.45*dot(gl_FragCoord.xy/uRes-.5,gl_FragCoord.xy/uRes-.5)*2.;',
' float aspect=uRes.x/uRes.y;',
' vec2 bq=(gl_FragCoord.xy/uRes-uBean.xy)*vec2(aspect,1.)/uBean.z;',
' float bl=length(bq);',
' col*=1.-.5*exp(-dot(bq*vec2(.7,1.4)-vec2(.0,-1.15),bq*vec2(.7,1.4)-vec2(.0,-1.15))*1.1);',
' if(bl<3.2){',
'  float T=uTime,ta=-.35+uTilt.y*.4,tb=uTilt.x*.8;',
'  mat3 Tw=rx(ta)*ry(tb),Tf=ry(-tb)*rx(-ta);',
'  for(int i=0;i<K;i++){float fi=float(i);',
'   float sgn=mod(fi,2.)<.5?1.:-1.;float a=T*(.5-.06*fi)*sgn+fi*1.37;float rad=1.7+.2*fi;',
'   vec3 c=Tw*vec3(cos(a)*rad*.85,.45*sin(a*1.3+fi)*rad*.6,sin(a)*rad);',
'   float a1=T*(.45+.12*fi)+fi*1.7,a2=.65*sin(T*.5+fi*2.),a3=fi*.9-.3;',
'   if(i==0){c=vec3(0.);a1=.9*sin(T*.55);a2=.35*sin(T*.7);a3=-.25;}',
'   SC[i]=c;SR[i]=rz(-a3)*rx(-a2)*ry(-a1)*Tf;SS[i]=(i==0)?1.2:.55+.08*mod(fi,3.);}',
'  vec3 ro=vec3(0.,0.,5.4),rd=normalize(vec3(bq,-3.6));float tt=1.6,md=9.;bool hit=false;',
'  for(int i=0;i<64;i++){float h=map(ro+rd*tt);md=min(md,h);if(h<.0012){hit=true;break;}tt+=h;if(tt>10.)break;}',
'  float cover=hit?1.:1.-smoothstep(0.,.016,md);',
'  if(cover>.002){',
'   vec3 pp=ro+rd*tt,n=nrm(pp),v=-rd,l=normalize(vec3(-.5,.75,.6));',
'   float bd=1e5;vec3 lp=vec3(0.);int id=0;',
'   for(int i=0;i<K;i++){vec3 qq=SR[i]*(pp-SC[i])/SS[i];float di=sdSeed(qq)*SS[i];if(di<bd){bd=di;lp=qq;id=i;}}',
'   float t2=smoothstep(-.7,1.,lp.x);float re=length(vec2(lp.x,lp.y/(.58*(1.-.5*t2))));float rim=smoothstep(.7,1.,re);',
'   vec3 ivory=vec3(.96,.91,.77),olive=vec3(.56,.62,.30),brown=vec3(.30,.18,.10);',
'   vec3 alb=(id==2)?olive:((id==3)?brown:ivory);',
'   float gr=noise(lp.xy*9.)*.5+noise(lp.xy*38.)*.25;',
'   alb*=.95+.08*gr;alb*=.975+.025*sin(lp.y*34.+gr*2.)*(1.-rim);',
'   alb=mix(alb,alb*vec3(.66,.56,.40),rim*.85);alb=mix(alb,alb*vec3(.8,.7,.55),smoothstep(.8,1.,lp.x));',
'   float ndl=max(dot(n,l),0.),ndv=max(dot(n,v),0.);',
'   float ao=clamp(map(pp+n*.12)/.12,0.,1.);ao=mix(.35,1.,ao);',
'   vec3 dif=alb*(vec3(1.,.84,.62)*ndl*1.25+vec3(.25,.16,.1)*(.5+.5*n.y))*ao;',
'   dif+=alb*vec3(1.,.75,.4)*pow(1.-ndl,2.)*.1*(1.-rim);',                     /* soft translucency */
'   vec3 rf=reflect(rd,n);float fr=.05+.95*pow(1.-ndv,5.);',
'   vec3 spec=env(rf)*fr*(id==3?.9:.5)*ao;',
'   float hl=pow(max(dot(n,normalize(l+v)),0.),45.)*(id==3?1.:.45);',
'   vec3 bc=dif+spec+vec3(1.,.9,.75)*hl+vec3(.9,.55,.2)*pow(1.-ndv,3.)*.18;',
'   col=mix(col,bc,cover);}',
' }',
' gl_FragColor=vec4(col,1.);}'
].join('\n');
var VERT='attribute vec2 a;void main(){gl_Position=vec4(a,0.,1.);}';

function startShader(canvas){
  var gl=canvas.getContext('webgl',{antialias:false,alpha:false,powerPreference:'low-power'})||canvas.getContext('experimental-webgl');
  if(!gl)return null;
  function sh(type,src){var s=gl.createShader(type);gl.shaderSource(s,src);gl.compileShader(s);return gl.getShaderParameter(s,gl.COMPILE_STATUS)?s:null;}
  var vs=sh(gl.VERTEX_SHADER,VERT),fs=sh(gl.FRAGMENT_SHADER,FRAG);if(!vs||!fs)return null;
  var pr=gl.createProgram();gl.attachShader(pr,vs);gl.attachShader(pr,fs);gl.linkProgram(pr);
  if(!gl.getProgramParameter(pr,gl.LINK_STATUS))return null;
  gl.useProgram(pr);
  var buf=gl.createBuffer();gl.bindBuffer(gl.ARRAY_BUFFER,buf);
  gl.bufferData(gl.ARRAY_BUFFER,new Float32Array([-1,-1,3,-1,-1,3]),gl.STATIC_DRAW);
  var loc=gl.getAttribLocation(pr,'a');gl.enableVertexAttribArray(loc);gl.vertexAttribPointer(loc,2,gl.FLOAT,false,0,0);
  var U={bean:gl.getUniformLocation(pr,'uBean'),tilt:gl.getUniformLocation(pr,'uTilt'),res:gl.getUniformLocation(pr,'uRes'),time:gl.getUniformLocation(pr,'uTime'),mouse:gl.getUniformLocation(pr,'uMouse'),energy:gl.getUniformLocation(pr,'uEnergy')};
  var scale=Math.min(window.devicePixelRatio||1,1.5)*(window.innerWidth<700?.5:.75); /* render at reduced res; blur-free because it is smooth noise */
  var mx=0,my=0,energy=0,tiltX=0,tiltY=0;
  function resize(){var w=canvas.clientWidth,h=canvas.clientHeight;canvas.width=Math.max(2,w*scale|0);canvas.height=Math.max(2,h*scale|0);gl.viewport(0,0,canvas.width,canvas.height);}
  resize();
  mx=canvas.width*.3;my=canvas.height*.5;
  function draw(t){
    var tx=ptr.active?ptr.x/canvas.clientWidth*canvas.width:canvas.width*.3;
    var ty=ptr.active?(1-ptr.y/canvas.clientHeight)*canvas.height:canvas.height*.5;
    mx+=(tx-mx)*.08;my+=(ty-my)*.08;
    energy+=((ptr.active?1:.25)-energy)*.05;
    var wide=canvas.clientWidth>820,bx=wide?.34:.5,by=wide?.56:.955,bs=wide?.3:.055;
    var nx=ptr.active?(ptr.x/canvas.clientWidth-bx)*2:0,ny=ptr.active?(1-ptr.y/canvas.clientHeight-by)*2:0;
    tiltX+=(Math.max(-1,Math.min(1,nx))-tiltX)*.06;tiltY+=(Math.max(-1,Math.min(1,ny))-tiltY)*.06;
    gl.uniform3f(U.bean,bx,by+Math.sin(t/900)*.008,bs);gl.uniform2f(U.tilt,tiltX,tiltY);
    gl.uniform2f(U.res,canvas.width,canvas.height);
    gl.uniform1f(U.time,(t/1000)%600);
    gl.uniform2f(U.mouse,mx,my);gl.uniform1f(U.energy,energy);
    gl.drawArrays(gl.TRIANGLES,0,3);
  }
  return {draw:draw,resize:resize};
}

/* ---------- 2. C -> WebAssembly: bean physics, drawn on 2D canvas ---------- */
function beanSprite(tone){ /* a seed ("lub") sprite: ivory / olive / brown */
  var c=document.createElement('canvas'),W=160,H=112;c.width=W;c.height=H;var g=c.getContext('2d');
  var cx=W/2,cy=H/2,rx=70,ry=44;
  var pal=[['#f3ead2','#d3c397','#9f8a5c'],['#c9d38a','#8a964c','#586331'],['#7a563c','#432a19','#22140b']][tone];
  function shape(k){g.beginPath();g.moveTo(cx+rx*k,cy);g.bezierCurveTo(cx+rx*.35*k,cy-ry*1.12*k,cx-rx*.95*k,cy-ry*1.02*k,cx-rx*k,cy);
    g.bezierCurveTo(cx-rx*.95*k,cy+ry*1.02*k,cx+rx*.35*k,cy+ry*1.12*k,cx+rx*k,cy);g.closePath();}
  g.save();g.shadowColor='rgba(0,0,0,.5)';g.shadowBlur=9;g.shadowOffsetY=5;
  var gr=g.createRadialGradient(cx-16,cy-14,4,cx,cy,rx);gr.addColorStop(0,pal[0]);gr.addColorStop(.62,pal[1]);gr.addColorStop(1,pal[2]);
  g.fillStyle=gr;shape(1);g.fill();g.restore();
  g.strokeStyle='rgba(60,40,15,.45)';g.lineWidth=3;shape(.93);g.stroke();            /* raised rim */
  g.strokeStyle='rgba(255,250,230,.35)';g.lineWidth=1.4;shape(.86);g.stroke();
  g.strokeStyle='rgba(70,50,20,.18)';g.lineWidth=1.2;
  for(var i=-2;i<=2;i++){g.beginPath();g.moveTo(cx-rx*.55,cy+i*8);g.quadraticCurveTo(cx,cy+i*10,cx+rx*.5,cy+i*5);g.stroke();} /* fine ridges */
  var hl=g.createRadialGradient(cx-22,cy-18,0,cx-22,cy-18,34);hl.addColorStop(0,'rgba(255,255,240,.5)');hl.addColorStop(1,'rgba(255,255,240,0)');
  g.fillStyle=hl;shape(1);g.fill();
  return c;
}

function startBeans(canvas,wasm){
  var e=wasm.exports,ctx=canvas.getContext('2d');
  var dpr=Math.min(window.devicePixelRatio||1,2),sprites=[beanSprite(0),beanSprite(1),beanSprite(2)];
  var n=0,W=0,H=0;
  function size(){W=canvas.clientWidth;H=canvas.clientHeight;canvas.width=W*dpr|0;canvas.height=H*dpr|0;ctx.setTransform(dpr,0,0,dpr,0,0);}
  size();
  n=Math.min(200,W<700?90:190);
  e.init(W,H,n,(Math.random()*4e9)>>>0);
  if(reduce){for(var i=0;i<60*8;i++)e.step(1/60,-999,-999,0,0);} /* pre-settle: static pile */
  function view(p){return new Float32Array(e.memory.buffer,p,n);}
  function draw(dt){
    var mx=-999,my=-999,mr=0;
    if(ptr.active&&!reduce){mx=ptr.x;my=ptr.y;mr=Math.min(130,W*.12);}
    if(!reduce)e.step(dt,mx,my,mr,11000);
    var X=view(e.px()),Y=view(e.py()),R=view(e.pr()),A=view(e.pa());
    ctx.clearRect(0,0,W,H);
    for(var i=0;i<n;i++){
      var y=Y[i];if(y<-R[i]*2)continue;
      var s=R[i]*2.1/160;
      ctx.setTransform(dpr*Math.cos(A[i])*s,dpr*Math.sin(A[i])*s,-dpr*Math.sin(A[i])*s,dpr*Math.cos(A[i])*s,X[i]*dpr,y*dpr);
      ctx.drawImage(sprites[i%3],-80,-56);
    }
    ctx.setTransform(dpr,0,0,dpr,0,0);
  }
  return {draw:draw,resize:function(){size();e.resize(W,H);},poke:function(x,y){e.poke(x,y,1500);}};
}

/* ---------- loop: only runs while the hero is on screen & tab visible ---------- */
function initHero(){
  if(!hero)return;
  var gl=hero.querySelector('.hero-gl'),bc=hero.querySelector('.hero-beans');
  var shader=gl?startShader(gl):null,beans=null,visible=true,raf=0,prev=0;
  if(shader)hero.classList.add('has-gl');
  function frame(t){
    raf=0;if(!visible||document.hidden)return;
    var dt=prev?(t-prev)/1000:1/60;prev=t;
    if(shader)shader.draw(t);if(beans)beans.draw(dt);
    if(!reduce)raf=requestAnimationFrame(frame);
  }
  function kick(){if(!raf&&!reduce){prev=0;raf=requestAnimationFrame(frame);}}
  function boot(){ if(shader)shader.draw(performance.now()); if(beans)beans.draw(1/60); kick(); }

  if(bc&&window.WebAssembly){
    fetch('/static/beans.wasm').then(function(r){return r.arrayBuffer();})
      .then(function(b){return WebAssembly.instantiate(b,{});})
      .then(function(m){beans=startBeans(bc,m.instance?m.instance:m);hero.classList.add('has-beans');boot();})
      .catch(function(){boot();});
  }else boot();

  function local(ev){var r=hero.getBoundingClientRect();ptr.x=ev.clientX-r.left;ptr.y=ev.clientY-r.top;ptr.active=true;}
  hero.addEventListener('pointermove',local);
  hero.addEventListener('pointerdown',function(ev){local(ev);if(beans&&!reduce)beans.poke(ptr.x,ptr.y);});
  hero.addEventListener('pointerleave',function(){ptr.active=false;});
  hero.addEventListener('pointerup',function(ev){if(ev.pointerType!=='mouse')ptr.active=false;});
  if('IntersectionObserver' in window)new IntersectionObserver(function(es){visible=es[0].isIntersecting;if(visible)kick();}).observe(hero);
  document.addEventListener('visibilitychange',function(){if(!document.hidden)kick();});
  var rt;window.addEventListener('resize',function(){clearTimeout(rt);rt=setTimeout(function(){if(shader)shader.resize();if(beans)beans.resize();if(reduce)boot();},150);});
}

/* ---------- 3. interaction polish ---------- */
function polish(){
  /* scroll progress bar */
  var bar=document.createElement('div');bar.className='progress';bar.setAttribute('aria-hidden','true');document.body.appendChild(bar);
  var tick=false;function upd(){tick=false;var h=document.documentElement.scrollHeight-innerHeight;bar.style.transform='scaleX('+(h>0?Math.min(1,scrollY/h):0)+')';}
  addEventListener('scroll',function(){if(!tick){tick=true;requestAnimationFrame(upd);}},{passive:true});upd();

  /* headline: reveal word by word (words, not letters, so Arabic letters keep joining) */
  var h1=document.querySelector('.store-hero h1');
  if(h1&&!h1.dataset.split){
    h1.dataset.split='1';var words=h1.textContent.trim().split(/\s+/);h1.setAttribute('aria-label',words.join(' '));
    h1.innerHTML=words.map(function(w,i){return '<span class="w" aria-hidden="true"><span style="--d:'+(i*110)+'ms">'+w+'</span></span>';}).join(' ');
  }

  /* count-up numbers */
  var nums=[].slice.call(document.querySelectorAll('[data-count]'));
  if(nums.length&&'IntersectionObserver' in window){
    var io=new IntersectionObserver(function(es){es.forEach(function(e){if(!e.isIntersecting)return;io.unobserve(e.target);
      var el=e.target,to=+el.dataset.count;if(reduce){el.textContent=to;return;}
      var t0=performance.now();(function s(t){var k=Math.min(1,(t-t0)/1200);k=1-Math.pow(1-k,3);el.textContent=Math.round(to*k);if(k<1)requestAnimationFrame(s);})(t0);});},{threshold:.6});
    nums.forEach(function(n){io.observe(n);});
  }
  if(reduce||!fine)return;

  /* magnetic buttons (CSS `translate` property, so it never fights hover transforms) */
  [].forEach.call(document.querySelectorAll('.store-hero .btn'),function(b){
    b.addEventListener('pointermove',function(ev){var r=b.getBoundingClientRect();
      b.style.setProperty('--mx',((ev.clientX-r.left-r.width/2)*.28).toFixed(1)+'px');b.style.setProperty('--my',((ev.clientY-r.top-r.height/2)*.4).toFixed(1)+'px');});
    b.addEventListener('pointerleave',function(){b.style.setProperty('--mx','0px');b.style.setProperty('--my','0px');});
  });

  /* 3D tilt + glare on product art */
  [].forEach.call(document.querySelectorAll('.product'),function(card){
    var art=card.querySelector('.product-art,.product-photo');if(!art)return;
    card.addEventListener('pointermove',function(ev){var r=art.getBoundingClientRect();
      var x=(ev.clientX-r.left)/r.width,y=(ev.clientY-r.top)/r.height;
      art.style.setProperty('--ry',((x-.5)*16).toFixed(1)+'deg');art.style.setProperty('--rx',((.5-y)*14).toFixed(1)+'deg');
      art.style.setProperty('--gx',(x*100).toFixed(0)+'%');art.style.setProperty('--gy',(y*100).toFixed(0)+'%');});
    card.addEventListener('pointerleave',function(){art.style.setProperty('--ry','0deg');art.style.setProperty('--rx','0deg');});
  });
}

ready(function(){initHero();polish();});
})();
