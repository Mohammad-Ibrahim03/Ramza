import * as THREE from 'three'

function pixels(image,w,h){
    const canvas=document.createElement('canvas')
    canvas.width=w
    canvas.height=h
    const ctx=canvas.getContext('2d')
    ctx.drawImage(image,0,0,w,h)
    return ctx.getImageData(0,0,w,h).data
}
function load(url){
    const img=new Image()
    img.src=url
    return img.decode().then(()=>img)
}
// Cubic outline in the coordinate system of ramza-icon-light.png.
function logoGeometry(){
    const path=new THREE.Shape()
    path.moveTo(71,15)
    path.lineTo(122,15)
    path.bezierCurveTo(167,15,171,61,133,69)
    path.lineTo(158,102)
    path.lineTo(128,102)
    path.lineTo(108,77)
    path.bezierCurveTo(85,96,51,120,29,91)
    path.bezierCurveTo(65,97,71,69,107,64)
    path.bezierCurveTo(125,61,140,58,140,48)
    path.bezierCurveTo(140,40,132,36,120,36)
    path.lineTo(100,36)
    path.bezierCurveTo(85,36,75,29,71,15)
    const solid=new THREE.ExtrudeGeometry(path,{
        depth:12,curveSegments:44,bevelEnabled:true,
        bevelThickness:1.45,bevelSize:1.1,bevelSegments:8
    })
    return solid.center()
}
// Use the same transition limits for draw calls and shader opacity.
const dissolveStart=.72, dissolveEnd=.94
const vertexShader=`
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
    float blend=smoothstep(${dissolveStart},${dissolveEnd},progress);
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
}`
const fragmentShader=`
varying vec4 paint;
void main(){if(paint.a<.002)discard;gl_FragColor=paint;}
`

export function mount(host){
    const renderer=new THREE.WebGLRenderer({alpha:true,antialias:true})
    const scene=new THREE.Scene(),camera=new THREE.Camera()
    const geometry=new THREE.InstancedBufferGeometry()
    const cube=new THREE.BoxGeometry()
    geometry.index=cube.index
    geometry.setAttribute('position',cube.attributes.position)
    geometry.setAttribute('normal',cube.attributes.normal)
    const uniforms={
        viewport:{value:new THREE.Vector2()},center:{value:new THREE.Vector2()},
        entrance:{value:0},width:{value:0},time:{value:0},progress:{value:0},sky:{value:null},light:{value:0}
    }
    const material=new THREE.ShaderMaterial({vertexShader,fragmentShader,uniforms,transparent:true,side:THREE.BackSide})
    const mesh=new THREE.Mesh(geometry,material)
    mesh.frustumCulled=false
    const solid=new THREE.Mesh(logoGeometry(),new THREE.ShaderMaterial({
        uniforms,vertexShader,fragmentShader,defines:{SOLID:1},transparent:true,side:THREE.BackSide
    }))
    // Fading voxels must not punch holes through the solid during reverse scroll.
    solid.onBeforeRender = renderer => renderer.clearDepth()
    solid.renderOrder=1
    solid.frustumCulled=false
    scene.add(solid)
    host.append(renderer.domElement)
    let disposed=false,visible=false,dirty=true,texture,revision=0
    const story=host.closest('.logo-story')
    const hero=story.querySelector('.landing-hero')
    function refresh(){
        const current=++revision
        const url=getComputedStyle(hero).getPropertyValue('--hero-art').match(/url\(["']?([^"')]+)/)?.[1]
        if(!url)return
        load(new URL(url,location.origin+'/css/theme.css')).then(img=>{
            if(disposed||current!==revision)return
            texture?.dispose()
            texture=new THREE.Texture(img)
            texture.needsUpdate=true
            uniforms.sky.value=texture
            resume()
            uniforms.light.value=document.documentElement.dataset.bsTheme==='light'?1:0
        }).catch(()=>{if(!disposed)story.classList.remove('has-object')})
    }
    refresh()
    load('/images/ramza-icon-light.png').then(img=>{
        if(disposed)return
        const w=166,h=Math.round(w*img.height/img.width),rgba=pixels(img,w,h)
        const points=[]
        for(let y=0;y<h;y++)for(let x=0;x<w;x++){
            const i=(y*w+x)*4
            if(rgba[i+3]>110)points.push([x,y,i])
        }
        const xs=points.map(p=>p[0]),ys=points.map(p=>p[1])
        const cx=(Math.max(...xs)+Math.min(...xs))/2,cy=(Math.max(...ys)+Math.min(...ys))/2
        const target=[],start=[],hue=[]
        for(const [x,y,i] of points){
            target.push(x-cx,y-cy,0)
            const seed=Math.random()
            const side=Math.random()<.5?-1:1
            const v=Math.random()
            start.push(.5+side*(.49-Math.pow(Math.random(),2)*.48),v,seed)
            hue.push(rgba[i]/255,rgba[i+1]/255,rgba[i+2]/255)
        }
        for(const [name,values] of Object.entries({target,start,hue})){
            geometry.setAttribute(name,new THREE.InstancedBufferAttribute(new Float32Array(values),3))
        }
        geometry.instanceCount=points.length
        scene.add(mesh)
        resume()
    }).catch(()=>{if(!disposed)story.classList.remove('has-object')})
    let opening=true,startedAt
    function animate(now){
        if(!dirty)return
        dirty=false
        if(!visible||disposed||document.hidden)return
        if(texture&&opening){
            startedAt??=now
            uniforms.entrance.value=THREE.MathUtils.smoothstep(now-startedAt,0,1100)
        }
        uniforms.time.value=now/1000
        if(texture||solid.visible)renderer.render(scene,camera)
        dirty=mesh.visible
    }
    function resume(){dirty=true}
    const observer=new IntersectionObserver(([e])=>{visible=e.isIntersecting;resume()})
    observer.observe(host)
    document.addEventListener('visibilitychange',resume)
    const resize=new ResizeObserver(()=>{
        const w=host.clientWidth,h=host.clientHeight
        if(!w||!h)return
        renderer.setPixelRatio(Math.min(devicePixelRatio,1.5,Math.sqrt(1800000/(w*h))))
        renderer.setSize(w,h,false)
        uniforms.viewport.value.set(w,h)
        resume()
    })
    resize.observe(host)
    return {
        refresh,
        tick:animate,
        set(t,x,y,w){
            if(t>=.24){
                opening=false
                uniforms.entrance.value=0
            }
            mesh.visible=t<dissolveEnd && (opening||t>.01)
            solid.visible=t>dissolveStart
            renderer.domElement.hidden=!mesh.visible&&!solid.visible
            uniforms.progress.value=t
            if(visible)resume()
            uniforms.center.value.set(x,y)
            uniforms.width.value=w/130
        },
        dispose(){
            disposed=true
            document.removeEventListener('visibilitychange',resume)
            observer.disconnect()
            resize.disconnect()
            texture?.dispose()
            solid.geometry.dispose()
            solid.material.dispose()
            geometry.dispose()
            material.dispose()
            renderer.dispose()
            renderer.domElement.remove()
        }
    }
}
