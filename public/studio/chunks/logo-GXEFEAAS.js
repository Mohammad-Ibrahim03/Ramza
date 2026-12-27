import{a as z,d as P,e as R,g as j,i as U,j as H,k as V,m as W,n as _,o as $,p as S,s as K,w as J,y as N}from"./chunk-VEZBYGAF.js";import"./chunk-6DHFEWGX.js";function ae(e,n,c){let p=document.createElement("canvas");p.width=n,p.height=c;let s=p.getContext("2d");return s.drawImage(e,0,0,n,c),s.getImageData(0,0,n,c).data}function Q(e){let n=new Image;return n.src=e,n.decode().then(()=>n)}function le(){let e=new _;return e.moveTo(71,15),e.lineTo(122,15),e.bezierCurveTo(167,15,171,61,133,69),e.lineTo(158,102),e.lineTo(128,102),e.lineTo(108,77),e.bezierCurveTo(85,96,51,120,29,91),e.bezierCurveTo(65,97,71,69,107,64),e.bezierCurveTo(125,61,140,58,140,48),e.bezierCurveTo(140,40,132,36,120,36),e.lineTo(100,36),e.bezierCurveTo(85,36,75,29,71,15),new $(e,{depth:12,curveSegments:44,bevelEnabled:!0,bevelThickness:1.45,bevelSize:1.1,bevelSegments:8}).center()}var Z=.72,ee=.94,X=`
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
    float blend=smoothstep(${Z},${ee},progress);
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
}`,Y=`
varying vec4 paint;
void main(){if(paint.a<.002)discard;gl_FragColor=paint;}
`;function de(e){let n=new N({alpha:!0,antialias:!0}),c=new U,p=new K,s=new J,y=new W;s.index=y.index,s.setAttribute("position",y.attributes.position),s.setAttribute("normal",y.attributes.normal);let r={viewport:{value:new R},center:{value:new R},entrance:{value:0},width:{value:0},time:{value:0},progress:{value:0},sky:{value:null},light:{value:0}},M=new S({vertexShader:X,fragmentShader:Y,uniforms:r,transparent:!0,side:z}),h=new H(s,M);h.frustumCulled=!1;let a=new H(le(),new S({uniforms:r,vertexShader:X,fragmentShader:Y,defines:{SOLID:1},transparent:!0,side:z}));a.onBeforeRender=t=>t.clearDepth(),a.renderOrder=1,a.frustumCulled=!1,c.add(a),e.append(n.domElement);let d=!1,E=!1,g=0,v,C=0,w=e.closest(".logo-story"),te=w.querySelector(".landing-hero");function I(){let t=++C,o=getComputedStyle(te).getPropertyValue("--hero-art").match(/url\(["']?([^"')]+)/)?.[1];o&&Q(new URL(o,location.origin+"/css/theme.css")).then(m=>{d||t!==C||(v?.dispose(),v=new j(m),v.needsUpdate=!0,r.sky.value=v,r.light.value=document.documentElement.dataset.bsTheme==="light"?1:0)}).catch(()=>{d||w.classList.remove("has-object")})}I(),Q("/images/ramza-icon-light.png").then(t=>{if(d)return;let o=166,m=Math.round(o*t.height/t.width),u=ae(t,o,m),b=[];for(let i=0;i<m;i++)for(let l=0;l<o;l++){let f=(i*o+l)*4;u[f+3]>110&&b.push([l,i,f])}let k=b.map(i=>i[0]),B=b.map(i=>i[1]),ne=(Math.max(...k)+Math.min(...k))/2,oe=(Math.max(...B)+Math.min(...B))/2,F=[],G=[],q=[];for(let[i,l,f]of b){F.push(i-ne,l-oe,0);let ie=Math.random(),re=Math.random()<.5?-1:1,se=Math.random();G.push(.5+re*(.49-Math.pow(Math.random(),2)*.48),se,ie),q.push(u[f]/255,u[f+1]/255,u[f+2]/255)}for(let[i,l]of Object.entries({target:F,start:G,hue:q}))s.setAttribute(i,new V(new Float32Array(l),3));s.instanceCount=b.length,c.add(h)}).catch(()=>{d||w.classList.remove("has-object")});let T=!0,L;function A(t){g=0,!(!E||d||document.hidden)&&(v&&T&&(L??=t,r.entrance.value=P.smoothstep(t-L,0,1100)),r.time.value=t/1e3,(v||a.visible)&&n.render(c,p),h.visible&&(g=requestAnimationFrame(A)))}function x(){!g&&!d&&(g=requestAnimationFrame(A))}let D=new IntersectionObserver(([t])=>{E=t.isIntersecting,x()});D.observe(e),document.addEventListener("visibilitychange",x);let O=new ResizeObserver(()=>{let t=e.clientWidth,o=e.clientHeight;!t||!o||(n.setPixelRatio(Math.min(devicePixelRatio,1.5,Math.sqrt(18e5/(t*o)))),n.setSize(t,o,!1),r.viewport.value.set(t,o),x())});return O.observe(e),{refresh:I,set(t,o,m,u){t>=.24&&(T=!1,r.entrance.value=0),h.visible=t<ee&&(T||t>.01),a.visible=t>Z,n.domElement.hidden=!h.visible&&!a.visible,r.progress.value=t,E&&x(),r.center.value.set(o,m),r.width.value=u/130},dispose(){d=!0,cancelAnimationFrame(g),document.removeEventListener("visibilitychange",x),D.disconnect(),O.disconnect(),v?.dispose(),a.geometry.dispose(),a.material.dispose(),s.dispose(),M.dispose(),n.dispose(),n.domElement.remove()}}}export{de as mount};
