import{a as z,d as j,e as R,g as U,i as V,j as H,k as q,m as F,n as W,o as _,p as S,s as $,w as K,y as J}from"./chunk-VEZBYGAF.js";import"./chunk-6DHFEWGX.js";function ae(e,n,c){let h=document.createElement("canvas");h.width=n,h.height=c;let r=h.getContext("2d");return r.drawImage(e,0,0,n,c),r.getImageData(0,0,n,c).data}function N(e){let n=new Image;return n.src=e,n.decode().then(()=>n)}function le(){let e=new W;return e.moveTo(71,15),e.lineTo(122,15),e.bezierCurveTo(167,15,171,61,133,69),e.lineTo(158,102),e.lineTo(128,102),e.lineTo(108,77),e.bezierCurveTo(85,96,51,120,29,91),e.bezierCurveTo(65,97,71,69,107,64),e.bezierCurveTo(125,61,140,58,140,48),e.bezierCurveTo(140,40,132,36,120,36),e.lineTo(100,36),e.bezierCurveTo(85,36,75,29,71,15),new _(e,{depth:12,curveSegments:44,bevelEnabled:!0,bevelThickness:1.45,bevelSize:1.1,bevelSegments:8}).center()}var Y=.72,Z=.94,Q=`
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
uniform float entrance;

varying vec4 paint;
mat2 turn(float t){ return mat2(cos(t),sin(t),-sin(t),cos(t)); }
void main(){
    #ifdef SOLID
    float t=1.;
    vec2 origin=center;
    vec3 voxel=position*width;
    #else
    float seed=start.z;
    float t=smoothstep(0.025+seed*.23,.71+seed*.09,progress);
    float wave=sin(t*3.14159);
    vec2 base=start.xy*viewport;
    vec2 drift=vec2(cos(time*.46+seed*62.),sin(time*.34+seed*83.))*12.;
    vec2 arc=turn(seed*6.283+progress*2.6)*vec2(viewport.x*.18,viewport.y*.12);
    vec2 origin=mix(base+drift,center,t)+arc*wave;
    // Keep the pixel layer shallow so reversing never exposes long side faces.
    vec3 scale=vec3(1.,1.,1.+.6*smoothstep(.65,1.,t));
    vec3 voxel=(target+position*scale)*width;
    #endif
    mat2 yaw=turn(-.37+1.75*(1.-t));
    mat2 pitch=turn(.16);
    mat2 roll=turn(-.035+1.65*(1.-t));
    voxel.xz=yaw*voxel.xz;
    voxel.yz=pitch*voxel.yz;
    voxel.xy=roll*voxel.xy;
    vec3 n=normal;
    n.xz=yaw*n.xz;
    n.yz=pitch*n.yz;
    n.xy=roll*n.xy;
    vec2 pos=origin+voxel.xy*t;
    #ifndef SOLID
    pos+=position.xy*(1.-t)*(.95+2.05*seed);
    #endif
    gl_Position=vec4((pos/viewport*2.-1.)*vec2(1.,-1.),-voxel.z/1600.,1.);
    float blend=smoothstep(${Y},${Z},progress);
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
    float density=max(entrance,smoothstep(.01,.24,progress));
    float visibility=smoothstep(0.,.08,density*1.08-fract(seed*131.71));
    float contrast=mix(1.,.58+.42*smoothstep(.65,.95,t),light);
    float fade=1.-smoothstep(.12,.95,blend);
    paint=vec4(mix(particle,face,t),visibility*mix(opacity,1.,smoothstep(.15,.9,t))*fade*contrast);
    #endif
}`,X=`
varying vec4 paint;
void main(){if(paint.a<.002)discard;gl_FragColor=paint;}
`;function de(e){let n=new J({alpha:!0,antialias:!0}),c=new V,h=new $,r=new K,y=new F;r.index=y.index,r.setAttribute("position",y.attributes.position),r.setAttribute("normal",y.attributes.normal);let s={viewport:{value:new R},center:{value:new R},entrance:{value:0},width:{value:0},time:{value:0},progress:{value:0},sky:{value:null},light:{value:0}},M=new S({vertexShader:Q,fragmentShader:X,uniforms:s,transparent:!0,side:z}),g=new H(r,M);g.frustumCulled=!1;let a=new H(le(),new S({uniforms:s,vertexShader:Q,fragmentShader:X,defines:{SOLID:1},transparent:!0,side:z}));a.onBeforeRender=t=>t.clearDepth(),a.renderOrder=1,a.frustumCulled=!1,c.add(a),e.append(n.domElement);let m=!1,E=!1,b=!0,d,C=0,w=e.closest(".logo-story"),ee=w.querySelector(".landing-hero");function I(){let t=++C,o=getComputedStyle(ee).getPropertyValue("--hero-art").match(/url\(["']?([^"')]+)/)?.[1];o&&N(new URL(o,location.origin+"/css/theme.css")).then(u=>{m||t!==C||(d?.dispose(),d=new U(u),d.needsUpdate=!0,s.sky.value=d,v(),s.light.value=document.documentElement.dataset.bsTheme==="light"?1:0)}).catch(()=>{m||w.classList.remove("has-object")})}I(),N("/images/ramza-icon-light.png").then(t=>{if(m)return;let o=166,u=Math.round(o*t.height/t.width),f=ae(t,o,u),x=[];for(let i=0;i<u;i++)for(let l=0;l<o;l++){let p=(i*o+l)*4;f[p+3]>110&&x.push([l,i,p])}let O=x.map(i=>i[0]),A=x.map(i=>i[1]),ne=(Math.max(...O)+Math.min(...O))/2,oe=(Math.max(...A)+Math.min(...A))/2,B=[],G=[],P=[];for(let[i,l,p]of x){B.push(i-ne,l-oe,0);let ie=Math.random(),se=Math.random()<.5?-1:1,re=Math.random();G.push(.5+se*(.49-Math.pow(Math.random(),2)*.48),re,ie),P.push(f[p]/255,f[p+1]/255,f[p+2]/255)}for(let[i,l]of Object.entries({target:B,start:G,hue:P}))r.setAttribute(i,new q(new Float32Array(l),3));r.instanceCount=x.length,c.add(g),v()}).catch(()=>{m||w.classList.remove("has-object")});let T=!0,L;function te(t){b&&(b=!1,!(!E||m||document.hidden)&&(d&&T&&(L??=t,s.entrance.value=j.smoothstep(t-L,0,1100)),s.time.value=t/1e3,(d||a.visible)&&n.render(c,h),b=g.visible))}function v(){b=!0}let k=new IntersectionObserver(([t])=>{E=t.isIntersecting,v()});k.observe(e),document.addEventListener("visibilitychange",v);let D=new ResizeObserver(()=>{let t=e.clientWidth,o=e.clientHeight;!t||!o||(n.setPixelRatio(Math.min(devicePixelRatio,1.5,Math.sqrt(18e5/(t*o)))),n.setSize(t,o,!1),s.viewport.value.set(t,o),v())});return D.observe(e),{refresh:I,tick:te,set(t,o,u,f){t>=.24&&(T=!1,s.entrance.value=0),g.visible=t<Z&&(T||t>.01),a.visible=t>Y,n.domElement.hidden=!g.visible&&!a.visible,s.progress.value=t,E&&v(),s.center.value.set(o,u),s.width.value=f/130},dispose(){m=!0,document.removeEventListener("visibilitychange",v),k.disconnect(),D.disconnect(),d?.dispose(),a.geometry.dispose(),a.material.dispose(),r.dispose(),M.dispose(),n.dispose(),n.domElement.remove()}}}export{de as mount};
