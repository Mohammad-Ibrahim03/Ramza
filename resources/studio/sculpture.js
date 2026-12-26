import * as THREE from 'three'
import {RoundedBoxGeometry} from 'three/addons/geometries/RoundedBoxGeometry.js'
import {RoomEnvironment} from 'three/addons/environments/RoomEnvironment.js'

// A single instanced draw call for the entire set of metallic fins.
export function mount(host,reduced,palette) {
    const renderer = new THREE.WebGLRenderer({alpha:true,antialias:true,powerPreference:'low-power'})
    renderer.toneMapping=THREE.ACESFilmicToneMapping
    renderer.toneMappingExposure=1.14
    const scene=new THREE.Scene()
    const camera=new THREE.PerspectiveCamera(38,1,.1,50)
    camera.position.z=7
    const pmrem=new THREE.PMREMGenerator(renderer)
    const room=new RoomEnvironment()
    const env=pmrem.fromScene(room,.035)
    scene.environment=env.texture
    room.dispose()
    pmrem.dispose()
    const light=new THREE.DirectionalLight(0xffedd9,3.4)
    light.position.set(-3,5,2)
    scene.add(light)
    const count=96
    const geometry=new RoundedBoxGeometry(.068,.94,.58,2,.026)
    const metal=new THREE.MeshStandardMaterial({color:0xc2ac91,metalness:.94,roughness:.25})
    function recolor(){
        if (palette) metal.color.set(palette())
    }
    recolor()
    const ring=new THREE.InstancedMesh(geometry,metal,count)
    ring.frustumCulled=false
    ring.instanceMatrix.setUsage(THREE.DynamicDrawUsage)
    const piece=new THREE.Object3D()
    scene.add(ring)
    host.append(renderer.domElement)
    let target=0, progress=0, clock=0, frame=0, previous=0, visible=false, narrow=false
    const phase=(a,b)=>THREE.MathUtils.smoothstep(progress,a,b)
    function draw(){
        const open=phase(.04,.44), glide=phase(.24,.68), exit=phase(.74,1)
        const expand=open*(1-glide)
        ring.rotation.set(.22+open*.56,-.4+progress*2.7,-.21+clock*.085+progress*1.7)
        renderer.toneMappingExposure=.38+.62*glide
        ring.position.set(glide*(narrow?1.15:camera.aspect*1.25),.02+Math.sin(clock*.5)*.045+glide*.15,0)
        ring.scale.setScalar(Math.min(1,camera.aspect*1.06)*(.91+expand*.32-glide*.17))
        const alpha=(1-exit)*(narrow?1-.84*glide:1)
        host.style.opacity=String(alpha)
        if(alpha<.005)return
        for(let i=0;i<count;i++){
            const a=i*Math.PI*2/count
            const r=1.48+.42*expand+.15*Math.sin(3*a+clock*.24)
            piece.position.set(r*Math.cos(a),r*Math.sin(a),(.31+.45*expand)*Math.sin(a*2+progress*5))
            piece.rotation.set(a*1.5+clock*.21+progress*4,0,a+Math.PI/2,'ZXY')
            piece.updateMatrix()
            ring.setMatrixAt(i,piece.matrix)
        }
        ring.instanceMatrix.needsUpdate=true
        renderer.render(scene,camera)
    }
    function animate(now){
        if(!visible||document.hidden||reduced){frame=0;return}
        clock+=Math.min(.05,(now-previous)/1000)
        progress+=(target-progress)*(1-Math.exp(-Math.min(50,now-previous)*.018))
        previous=now
        draw()
        frame=requestAnimationFrame(animate)
    }
    function resume(){if(!frame&&visible&&!reduced&&!document.hidden)frame=requestAnimationFrame(animate)}
    const observer=new IntersectionObserver(([e])=>{visible=e.isIntersecting;resume()})
    observer.observe(host)
    const size=new ResizeObserver(()=>{
        const {clientWidth:w,clientHeight:h}=host
        if(!w||!h)return
        narrow=w<800
        camera.aspect=w/h
        camera.updateProjectionMatrix()
        renderer.setPixelRatio(Math.min(devicePixelRatio,1.5,Math.sqrt(1800000/(w*h))))
        renderer.setSize(w,h,false)
        draw()
    })
    size.observe(host)
    document.addEventListener('visibilitychange',resume)
    return {
        refresh(){recolor();draw()},
        set(value){target=value;if(!visible||reduced){progress=value;draw()}},
        dispose(){
            size.disconnect(); observer.disconnect();cancelAnimationFrame(frame)
            document.removeEventListener('visibilitychange',resume)
            ring.dispose(); geometry.dispose();metal.dispose();env.dispose()
            renderer.dispose();renderer.domElement.remove()
        }
    }
}
