import{a as T,e as z,g as G,i as q,j as R,k as P,m as j,n as V,o as U,p as H,s as W,w as _,y as J}from"./chunk-VEZBYGAF.js";import"./chunk-6DHFEWGX.js";function ne(e,n,l){let f=document.createElement("canvas");f.width=n,f.height=l;let s=f.getContext("2d");return s.drawImage(e,0,0,n,l),s.getImageData(0,0,n,l).data}function K(e){let n=new Image;return n.src=e,n.decode().then(()=>n)}function ie(){let e=new V;return e.moveTo(71,15),e.lineTo(122,15),e.bezierCurveTo(167,15,171,61,133,69),e.lineTo(158,102),e.lineTo(128,102),e.lineTo(108,77),e.bezierCurveTo(85,96,51,120,29,91),e.bezierCurveTo(65,97,71,69,107,64),e.bezierCurveTo(125,61,140,58,140,48),e.bezierCurveTo(140,40,132,36,120,36),e.lineTo(100,36),e.bezierCurveTo(85,36,75,29,71,15),new U(e,{depth:12,curveSegments:44,bevelEnabled:!0,bevelThickness:1.45,bevelSize:1.1,bevelSegments:8}).center()}var N=`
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
uniform float opening;
varying vec4 paint;
mat2 turn(float t){ return mat2(cos(t),sin(t),-sin(t),cos(t)); }
void main(){
    #ifdef SOLID
    float t=1.;
    vec2 origin=center;
    vec3 voxel=position*width;
    #else
    float seed=start.z;
    float t=smoothstep(0.025+seed*.23,.83+seed*.09,progress);
    float wave=sin(t*3.14159);
    vec2 base=start.xy*viewport;
    vec2 drift=vec2(cos(time*.46+seed*62.),sin(time*.34+seed*83.))*12.;
    vec2 arc=turn(seed*6.283+progress*2.6)*vec2(viewport.x*.18,viewport.y*.12);
    vec2 origin=mix(base+drift,center,t)+arc*wave;
    vec3 scale=vec3(1.,1.,1.+13.*smoothstep(.65,1.,t));
    vec3 voxel=(target+position*scale)*width;
    #endif
    mat2 yaw=turn(-.16+.56*sin(time*.82)+1.75*(1.-t));
    mat2 pitch=turn(.16+.18*cos(time*.67));
    mat2 roll=turn(-.055+.053*sin(time*.42)+1.65*(1.-t));
    voxel.xz=yaw*voxel.xz;
    voxel.yz=pitch*voxel.yz;
    voxel.xy=roll*voxel.xy;
    vec3 n=normal;
    n.xz=yaw*n.xz;
    n.yz=pitch*n.yz;
    n.xy=roll*n.xy;
    vec2 pos=origin+voxel.xy*t;
    #ifndef SOLID
    pos+=position.xy*(1.-t)*(.75+1.75*seed);
    #endif
    gl_Position=vec4((pos/viewport*2.-1.)*vec2(1.,-1.),-voxel.z/1600.,1.);
    float blend=smoothstep(.87,.98,progress);
    #ifdef SOLID
    float diagonal=clamp(.5+position.x*.005+position.y*.007,0.,1.);
    vec3 lavender=mix(vec3(1.,.81,1.),vec3(.53,.28,1.),diagonal);
    float edge=pow(1.-abs(n.z),2.);
    float gleam=pow(max(0.,dot(n,normalize(vec3(.36,-.32,1.)))),24.);
    vec3 color=lavender*(.53+.45*max(n.z,0.))+.24*gleam+edge*vec3(.09,.035,.13);
    paint=vec4(color,blend);
    #else
    vec3 sampleColor=texture2D(sky,vec2(start.x,1.-start.y)).rgb;
    vec3 glint=mix(vec3(.89,.71,1.),vec3(.33,.12,.54),light);
    vec3 particle=mix(sampleColor,glint,.50);
    float shine=pow(max(0.,dot(n,normalize(vec3(.25,-.14,1.)))),14.);
    vec3 face=hue*(.43+.56*max(n.z,0.))+.055*shine;
    float opacity=(.21+.42*seed)*(.8+.2*sin(time+seed*77.));
    float density=mix(opening*.26,1.,smoothstep(.10,.64,progress));
    float visibility=smoothstep(0.,.08,density*1.08-fract(seed*131.71));
    paint=vec4(mix(particle,face,t),visibility*mix(opacity,1.,smoothstep(.15,.9,t))*(1.-blend));
    #endif
}`,Q=`
varying vec4 paint;
void main(){if(paint.a<.002)discard;gl_FragColor=paint;}
`;function re(e){let n=new J({alpha:!0,antialias:!0}),l=new q,f=new W,s=new _,y=new j;s.index=y.index,s.setAttribute("position",y.attributes.position),s.setAttribute("normal",y.attributes.normal);let r={viewport:{value:new z},center:{value:new z},opening:{value:1},width:{value:0},time:{value:0},progress:{value:0},sky:{value:null},light:{value:0}},S=new H({vertexShader:N,fragmentShader:Q,uniforms:r,transparent:!0,side:T}),h=new R(s,S);h.frustumCulled=!1;let a=new R(ie(),new H({uniforms:r,vertexShader:N,fragmentShader:Q,defines:{SOLID:1},transparent:!0,side:T}));a.renderOrder=1,a.frustumCulled=!1,l.add(a),e.append(n.domElement);let v=!1,E=!1,g=0,d,M=0,w=e.closest(".logo-story"),X=w.querySelector(".landing-hero");function C(){let t=++M,i=getComputedStyle(X).getPropertyValue("--hero-art").match(/url\(["']?([^"')]+)/)?.[1];i&&K(new URL(i,location.origin+"/css/theme.css")).then(m=>{v||t!==M||(d?.dispose(),d=new G(m),d.needsUpdate=!0,r.sky.value=d,r.light.value=document.documentElement.dataset.bsTheme==="light"?1:0)}).catch(()=>{v||w.classList.remove("has-object")})}C(),K("/images/ramza-icon-light.png").then(t=>{if(v)return;let i=166,m=Math.round(i*t.height/t.width),u=ne(t,i,m),x=[];for(let o=0;o<m;o++)for(let c=0;c<i;c++){let p=(o*i+c)*4;u[p+3]>110&&x.push([c,o,p])}let O=x.map(o=>o[0]),k=x.map(o=>o[1]),Y=(Math.max(...O)+Math.min(...O))/2,Z=(Math.max(...k)+Math.min(...k))/2,D=[],B=[],F=[];for(let[o,c,p]of x){D.push(o-Y,c-Z,0);let $=Math.random(),ee=Math.random()<.5?-1:1,te=Math.random();B.push(.5+ee*(.49-Math.pow(Math.random(),2)*.48),te,$),F.push(u[p]/255,u[p+1]/255,u[p+2]/255)}for(let[o,c]of Object.entries({target:D,start:B,hue:F}))s.setAttribute(o,new P(new Float32Array(c),3));s.instanceCount=x.length,l.add(h)}).catch(()=>{v||w.classList.remove("has-object")});function I(t){g=0,!(!E||v||document.hidden)&&(r.time.value=t/1e3,(d||a.visible)&&n.render(l,f),!(!a.visible&&!h.visible)&&(g=requestAnimationFrame(I)))}function b(){!g&&!v&&(g=requestAnimationFrame(I))}let L=new IntersectionObserver(([t])=>{E=t.isIntersecting,b()});L.observe(e),document.addEventListener("visibilitychange",b);let A=new ResizeObserver(()=>{let t=e.clientWidth,i=e.clientHeight;!t||!i||(n.setPixelRatio(Math.min(devicePixelRatio,1.5,Math.sqrt(18e5/(t*i)))),n.setSize(t,i,!1),r.viewport.value.set(t,i))});return A.observe(e),{refresh:C,set(t,i,m,u){t>=.65&&(r.opening.value=0),h.visible=t<.98&&(t>.1||r.opening.value===1),a.visible=t>.87,n.domElement.hidden=!h.visible&&!a.visible,r.progress.value=t,E&&b(),r.center.value.set(i,m),r.width.value=u/130},dispose(){v=!0,cancelAnimationFrame(g),document.removeEventListener("visibilitychange",b),L.disconnect(),A.disconnect(),d?.dispose(),a.geometry.dispose(),a.material.dispose(),s.dispose(),S.dispose(),n.dispose(),n.domElement.remove()}}}export{re as mount};
