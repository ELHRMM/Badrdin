// فيزيا حبات اللب: كل حبة قضيب من نقطتين (Position Based Dynamics) — C متحوّلة لـ WebAssembly
#define MAX 700
#define P2 (MAX*2)
#define EX __attribute__((visibility("default")))
#define G 40
#define CELL 0.46f
typedef float f;
static f X[P2],Y[P2],Z[P2],A[P2],B[P2],C[P2],U[P2],V[P2],W[P2],NM[MAX*3];
static f OUT[MAX*16];
static int start[G*G*G+1],cellOf[P2],items[P2];
static int n=0,mode=0,impacts=0,stirOn=0; static f stX,stZ,yaw=0,energy=0;
static f rmX=5.2f,rmZ=3.5f,arm=0,armV=0; static f nzX=0,nzY=10,nzZ=0;
static const f R=0.2f,LEN=0.5f;
static const f RB=6.5f,RIM=3.2f;
static unsigned s=2463534242u;
static f rnd(void){s^=s<<13;s^=s>>17;s^=s<<5;return (f)(s&0xffffff)/16777216.f;}
static f rs(void){return rnd()*2.f-1.f;}
static f sn_(f x){f k=(f)(int)(x/6.2831853f+(x<0?-.5f:.5f));x-=k*6.2831853f;f a=x<0?-x:x;f y=1.27323954f*x-.405284735f*x*a;f b=y<0?-y:y;return .225f*(y*b-y)+y;}
static f cs_(f x){return sn_(x+1.57079633f);}
static f sq(f v){return __builtin_sqrtf(v);} static f ab(f v){return __builtin_fabsf(v);}
static f mn(f a,f b){return a<b?a:b;} static f mx(f a,f b){return a>b?a:b;}
static void spawn(int i){
  f ax=rs(),ay=rs()*.6f,az=rs(),l=sq(ax*ax+ay*ay+az*az)+1e-5f; ax/=l;ay/=l;az/=l;
  f sp=mode==2?3.4f:mode?rmX*.62f:.75f; f x=nzX+rs()*sp,y=nzY+rnd()*2.2f,z=nzZ+rs()*(mode==2?3.4f:mode?1.6f:.75f);
  if(mode==1&&ab(z)<.95f&&ab(x)<2.1f) z=z<0?z-1.f:z+1.f;
  for(int k=0;k<2;k++){int p=i*2+k; f q=(k?.5f:-.5f)*LEN; X[p]=x+ax*q;Y[p]=y+ay*q;Z[p]=z+az*q;U[p]=rs()*.8f;V[p]=-5.f+rs()*2.f;W[p]=rs()*.8f;A[p]=X[p];B[p]=Y[p];C[p]=Z[p];}
  NM[i*3]=rs()*.5f;NM[i*3+1]=mode==2&&rnd()<.45f?-1:1;NM[i*3+2]=rs()*.5f;
}
EX f* out(void){return OUT;} EX int count(void){return n;} EX f speed(void){return energy;}
EX int hits(void){int h=impacts;impacts=0;return h;}
EX void reset(int m){mode=m;n=0;stirOn=0;yaw=0;}
EX void nozzle(f x,f y,f z){nzX=x;nzY=y;nzZ=z;}
EX void room(f x,f z){rmX=x;rmZ=z;}
EX void arms(f a,f v){arm=a;armV=v;}
// طقة البن: الحبة بتنط لوحدها
EX void pop(int i,f p){if(i<0||i>=n)return;for(int k=0;k<2;k++){int q=i*2+k;U[q]+=rs()*p*.4f;V[q]+=p*(.7f+rnd()*.5f);W[q]+=rs()*p*.4f;}}
EX void add(int k){while(k-->0&&n<MAX)spawn(n++);}
EX void drop(int k){n-=k;if(n<0)n=0;}
EX void stir(int on,f x,f z){stirOn=on;stX=x;stZ=z;}
EX void turn(f y){yaw=y;}
EX void burst(f p){for(int i=0;i<n;i++){f a=rs()*p*.35f,b=p*(.5f+rnd()*.6f),c=rs()*p*.35f;for(int k=0;k<2;k++){int q=i*2+k;U[q]+=a+rs();V[q]+=b+rs();W[q]+=c+rs();}}}
static int ci(f v,f o){int c=(int)((v-o)/CELL);return c<0?0:c>=G?G-1:c;}
static void grid(void){
  int m=n*2; for(int i=0;i<=G*G*G;i++)start[i]=0;
  for(int i=0;i<m;i++){int c=ci(X[i],-9.2f)+G*(ci(Y[i],-1.f)+G*ci(Z[i],-9.2f));cellOf[i]=c;start[c+1]++;}
  for(int i=0;i<G*G*G;i++)start[i+1]+=start[i];
  for(int i=m-1;i>=0;i--){int c=cellOf[i];items[--start[c+1]]=i;}
  // start[c+1] بقت بداية الخلية c
}
static void contact(int i,f nx,f ny,f nz,f pen,f mu){
  X[i]+=nx*pen;Y[i]+=ny*pen;Z[i]+=nz*pen;
  f dx=X[i]-A[i],dy=Y[i]-B[i],dz=Z[i]-C[i],d=dx*nx+dy*ny+dz*nz; dx-=d*nx;dy-=d*ny;dz-=d*nz;
  f l=sq(dx*dx+dy*dy+dz*dz)+1e-7f,k=mn(mu*pen/l,1.f); X[i]-=dx*k;Y[i]-=dy*k;Z[i]-=dz*k;
}
static void walls(int i){
  if(mode==2){ // صينية تبريد المحمصة: أرضية وحيطة ودراعين بيقلبوا
    if(Y[i]<R)contact(i,0,1,0,R-Y[i],.7f);
    f h=sq(X[i]*X[i]+Z[i]*Z[i])+1e-5f; if(h>5.5f-R&&Y[i]<9.f){f k=1.f/h;contact(i,-X[i]*k,0,-Z[i]*k,mn(h-(5.5f-R),.2f),.2f);}
    if(armV!=0&&Y[i]<1.15f){f c=cs_(arm),sn=sn_(arm);f al=X[i]*c+Z[i]*sn,pr=-X[i]*sn+Z[i]*c;if(ab(al)<5.2f&&ab(al)>.5f&&ab(pr)<.34f){f e=al>0?1.f:-1.f;f pe=mn(.34f-e*pr,.1f);if(e*pr>-.2f){X[i]+=-sn*e*pe;Z[i]+=c*e*pe;Y[i]+=pe*.5f;}}}
    if(ab(X[i])<.55f&&ab(Z[i])<.55f&&h<.55f&&Y[i]<1.4f){f k=(.55f-h)/h;X[i]+=X[i]*k*.5f;Z[i]+=Z[i]*k*.5f;}
  }else
  if(!mode){
    f h2=X[i]*X[i]+Z[i]*Z[i];
    if(Y[i]<RIM+.05f&&h2<6.f*6.f){f dy=Y[i]-RB,d=sq(h2+dy*dy);if(d>RB-R){f k=1.f/d;contact(i,-X[i]*k,-dy*k,-Z[i]*k,d-(RB-R),.75f);}}
  }else{
    if(Y[i]<R)contact(i,0,1,0,R-Y[i],.9f);
    f ex=X[i]/rmX,ez=Z[i]/rmZ,e=ex*ex+ez*ez; if(e>1.f){f k=1.f/sq(e);f tx=X[i]*k-X[i],tz=Z[i]*k-Z[i];X[i]+=tx*.15f;Z[i]+=tz*.15f;}
    if(Y[i]<6.f){f c=cs_(yaw),sn=sn_(yaw);f lx=X[i]*c-Z[i]*sn,lz=X[i]*sn+Z[i]*c;f a=2.05f,b=1.02f,q=lx*lx/(a*a)+lz*lz/(b*b);
      if(q<1.f){f k=1.f/(sq(q)+1e-4f);f nx=lx*k-lx,nz=lz*k-lz;f l=sq(nx*nx+nz*nz)+1e-6f,pp=mn(l,.12f);nx/=l;nz/=l;contact(i,nx*c+nz*sn,0,-nx*sn+nz*c,pp,.5f);}}
  }
  if(stirOn&&Y[i]<7.f){f dx=X[i]-stX,dz=Z[i]-stZ,d2=dx*dx+dz*dz;if(d2<.81f){f d=sq(d2)+1e-4f,pe=mn(.9f-d,.09f);X[i]+=dx/d*pe;Z[i]+=dz/d*pe;Y[i]+=pe*.35f;}}
}
EX void step(f dt){
  const int SUB=4; f h=dt/SUB; int m=n*2; energy=0;
  for(int sb=0;sb<SUB;sb++){
    for(int i=0;i<m;i++){A[i]=X[i];B[i]=Y[i];C[i]=Z[i];V[i]-=26.f*h;X[i]+=U[i]*h;Y[i]+=V[i]*h;Z[i]+=W[i]*h;}
    grid();
    for(int it=0;it<2;it++){
      for(int i=0;i<m;i++){
        int cx=ci(X[i],-9.2f),cy=ci(Y[i],-1.f),cz=ci(Z[i],-9.2f);
        for(int z=cz>0?cz-1:0;z<=cz+1&&z<G;z++)for(int y=cy>0?cy-1:0;y<=cy+1&&y<G;y++)for(int x=cx>0?cx-1:0;x<=cx+1&&x<G;x++){
          int c=x+G*(y+G*z),e=c+2<=G*G*G?start[c+2]:m;
          for(int k=start[c+1];k<e;k++){int j=items[k]; if(j<=i||(j>>1)==(i>>1))continue;
            f dx=X[i]-X[j],dy=Y[i]-Y[j],dz=Z[i]-Z[j],d2=dx*dx+dy*dy+dz*dz; if(d2>=4*R*R)continue;
            f d=sq(d2)+1e-6f,pe=(2*R-d)*.5f;dx/=d;dy/=d;dz/=d;
            X[i]+=dx*pe;Y[i]+=dy*pe;Z[i]+=dz*pe;X[j]-=dx*pe;Y[j]-=dy*pe;Z[j]-=dz*pe;
            f tx=(X[i]-A[i])-(X[j]-A[j]),ty=(Y[i]-B[i])-(Y[j]-B[j]),tz=(Z[i]-C[i])-(Z[j]-C[j]),t=tx*dx+ty*dy+tz*dz;tx-=t*dx;ty-=t*dy;tz-=t*dz;
            f l=sq(tx*tx+ty*ty+tz*tz)+1e-7f,q=mn(.8f*pe*2/l,1.f)*.5f; if(it==0&&l>.03f&&pe>.02f)impacts++;
            X[i]-=tx*q;Y[i]-=ty*q;Z[i]-=tz*q;X[j]+=tx*q;Y[j]+=ty*q;Z[j]+=tz*q;
          }}
      }
      for(int i=0;i<n;i++){int a=i*2,b=a+1;f dx=X[b]-X[a],dy=Y[b]-Y[a],dz=Z[b]-Z[a],d=sq(dx*dx+dy*dy+dz*dz)+1e-6f,k=(d-LEN)/d*.5f;X[a]+=dx*k;Y[a]+=dy*k;Z[a]+=dz*k;X[b]-=dx*k;Y[b]-=dy*k;Z[b]-=dz*k;}
      for(int i=0;i<m;i++)walls(i);
    }
    f ih=1.f/h;
    for(int i=0;i<m;i++){f u=(X[i]-A[i])*ih,v=(Y[i]-B[i])*ih,w=(Z[i]-C[i])*ih,q=u*u+v*v+w*w;f k=q>900.f?30.f/sq(q):1.f;k*=.9985f;if(q<.02f)k*=.8f;U[i]=u*k;V[i]=v*k;W[i]=w*k;if(sb==SUB-1)energy+=q;}
  }
  if(m)energy/=m;
  for(int i=0;i<n;i++){int a=i*2,b=a+1;
    if(Y[a]<-7.f||Y[a]!=Y[a]){spawn(i);}
    f x=X[b]-X[a],y=Y[b]-Y[a],z=Z[b]-Z[a],l=sq(x*x+y*y+z*z)+1e-6f;x/=l;y/=l;z/=l;
    f*N=NM+i*3;f d=N[0]*x+N[1]*y+N[2]*z;f a0=N[0]-d*x,a1=N[1]-d*y,a2=N[2]-d*z;l=sq(a0*a0+a1*a1+a2*a2);
    if(l<1e-3f){a0=-y;a1=x;a2=.1f;l=sq(a0*a0+a1*a1+a2*a2);} a0/=l;a1/=l;a2/=l;N[0]=a0;N[1]=a1;N[2]=a2;
    f*o=OUT+i*16;o[0]=x;o[1]=y;o[2]=z;o[3]=0;o[4]=a0;o[5]=a1;o[6]=a2;o[7]=0;o[8]=y*a2-z*a1;o[9]=z*a0-x*a2;o[10]=x*a1-y*a0;o[11]=0;
    o[12]=(X[a]+X[b])*.5f;o[13]=(Y[a]+Y[b])*.5f;o[14]=(Z[a]+Z[b])*.5f;o[15]=1;}
}
