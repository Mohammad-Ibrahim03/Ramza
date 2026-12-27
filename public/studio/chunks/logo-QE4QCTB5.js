import{a as F,e as w,g as q,i as B,j as P,k as j,m as D,n as G,q as O,u as V,w as U}from"./chunk-ONPNHBBE.js";import"./chunk-6DHFEWGX.js";function Y(o,t,l){let h=document.createElement("canvas");h.width=t,h.height=l;let i=h.getContext("2d");return i.drawImage(o,0,0,t,l),i.getImageData(0,0,t,l).data}function W(o){let t=new Image;return t.src=o,t.decode().then(()=>t)}var Z=`
attribute vec3 target;
attribute vec3 start;
attribute vec3 hue;
uniform vec2 viewport;
uniform vec2 center;
uniform float width;
uniform float progress;
uniform float time;
uniform sampler2D sky;
uniform float light;
varying vec4 paint;
mat2 turn(float t){ return mat2(cos(t),sin(t),-sin(t),cos(t)); }
void main(){
    float seed=start.z;
    float t=smoothstep(0.025+seed*.23,.89+seed*.11,progress);
    float wave=sin(t*3.14159);
    vec2 base=start.xy*viewport;
    vec2 drift=vec2(cos(time*.46+seed*62.),sin(time*.34+seed*83.))*12.;
    vec2 arc=turn(seed*6.283+progress*2.6)*vec2(viewport.x*.18,viewport.y*.12);
    vec2 origin=mix(base+drift,center,t)+arc*wave;
    vec3 scale=vec3(1.,1.,1.+7.*smoothstep(.65,1.,t));
    vec3 voxel=(target+position*scale)*width;
    mat2 yaw=turn(-.29+.18*sin(time*.54)+1.75*(1.-t));
    mat2 pitch=turn(.15+.11*cos(time*.48));
    mat2 roll=turn(-.055+.053*sin(time*.42)+1.65*(1.-t));
    voxel.xz=yaw*voxel.xz;
    voxel.yz=pitch*voxel.yz;
    voxel.xy=roll*voxel.xy;
    vec3 n=normal;
    n.xz=yaw*n.xz;
    n.yz=pitch*n.yz;
    n.xy=roll*n.xy;
    vec2 pos=origin+voxel.xy*t+position.xy*(1.-t)*(.95+2.05*seed);
    gl_Position=vec4((pos/viewport*2.-1.)*vec2(1.,-1.),-voxel.z/1600.,1.);
    vec3 sampleColor=texture2D(sky,vec2(start.x,1.-start.y)).rgb;
    vec3 glint=mix(vec3(.89,.71,1.),vec3(.33,.12,.54),light);
    vec3 particle=mix(sampleColor,glint,.50);
    float shine=pow(max(0.,dot(n,normalize(vec3(.25,-.14,1.)))),14.);
    vec3 face=hue*(.43+.56*max(n.z,0.))+.055*shine;
    float opacity=(.21+.42*seed)*(.8+.2*sin(time+seed*77.));
    paint=vec4(mix(particle,face,t),mix(opacity,1.,smoothstep(.15,.9,t)));
}`,$=`
varying vec4 paint;
void main(){gl_FragColor=paint;}
`;function te(o){let t=new U({alpha:!0,antialias:!0}),l=new B,h=new O,i=new V,x=new D;i.index=x.index,i.setAttribute("position",x.attributes.position),i.setAttribute("normal",x.attributes.normal);let s={viewport:{value:new w},center:{value:new w},width:{value:0},time:{value:0},progress:{value:0},sky:{value:null},light:{value:0}},E=new G({vertexShader:Z,fragmentShader:$,uniforms:s,transparent:!0,side:F}),b=new P(i,E);b.frustumCulled=!1,o.append(t.domElement);let c=!1,R=!1,p=0,m,z=0,g=o.closest(".logo-story"),_=g.querySelector(".landing-hero");function T(){let e=++z,n=getComputedStyle(_).getPropertyValue("--hero-art").match(/url\(["']?([^"')]+)/)?.[1];n&&W(new URL(n,location.origin+"/css/theme.css")).then(u=>{c||e!==z||(m?.dispose(),m=new q(u),m.needsUpdate=!0,s.sky.value=m,s.light.value=document.documentElement.dataset.bsTheme==="light"?1:0)}).catch(()=>{c||g.classList.remove("has-object")})}T(),W("/images/ramza-icon-light.png").then(e=>{if(c)return;let n=166,u=Math.round(n*e.height/e.width),v=Y(e,n,u),f=[];for(let r=0;r<u;r++)for(let a=0;a<n;a++){let d=(r*n+a)*4;v[d+3]>110&&f.push([a,r,d])}let C=f.map(r=>r[0]),S=f.map(r=>r[1]),J=(Math.max(...C)+Math.min(...C))/2,K=(Math.max(...S)+Math.min(...S))/2,I=[],L=[],k=[];for(let[r,a,d]of f){I.push(r-J,a-K,0);let N=Math.random(),Q=Math.random()<.5?-1:1,X=Math.random();L.push(.5+Q*(.49-Math.pow(Math.random(),2)*.48),X,N),k.push(v[d]/255,v[d+1]/255,v[d+2]/255)}for(let[r,a]of Object.entries({target:I,start:L,hue:k}))i.setAttribute(r,new j(new Float32Array(a),3));i.instanceCount=f.length,l.add(b)}).catch(()=>{c||g.classList.remove("has-object")});function H(e){p=0,!(!R||c||document.hidden)&&(s.time.value=e/1e3,m&&t.render(l,h),p=requestAnimationFrame(H))}function y(){!p&&!c&&(p=requestAnimationFrame(H))}let M=new IntersectionObserver(([e])=>{R=e.isIntersecting,y()});M.observe(o),document.addEventListener("visibilitychange",y);let A=new ResizeObserver(()=>{let e=o.clientWidth,n=o.clientHeight;!e||!n||(t.setPixelRatio(Math.min(devicePixelRatio,1.5,Math.sqrt(18e5/(e*n)))),t.setSize(e,n,!1),s.viewport.value.set(e,n))});return A.observe(o),{refresh:T,set(e,n,u,v){s.progress.value=e,s.center.value.set(n,u),s.width.value=v/130},dispose(){c=!0,cancelAnimationFrame(p),document.removeEventListener("visibilitychange",y),M.disconnect(),A.disconnect(),m?.dispose(),i.dispose(),E.dispose(),t.dispose(),t.domElement.remove()}}}export{te as mount};
