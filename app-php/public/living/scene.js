import * as T from 'three';
import {OrbitControls} from 'three/addons/controls/OrbitControls.js';
import {buildApartment} from './apartment.js';
import {buildProduct, clearTemplates} from './models.js';

import {daylight} from './daylight.js';

const presets = {
    // target x,y,z, azimuth, elevation, visible width, visible height (metres)
    all:      [0, .74, 0, .52, .77, 12.8, 11.1],
    kitchen:  [2.48, .83, 1.8, -.48, .75, 6, 5.1],
    living:   [-2.32, .7, 1.87, .50, .73, 6, 5.1],
    bedroom:  [-2.30, .78, -1.98, .38, .78, 5.9, 5.1],
    bathroom: [2.48, .82, -2, -.49, .77, 5.8, 5],
};
const vec = (...args) => new T.Vector3(...args);
const reduced = matchMedia('(prefers-reduced-motion: reduce)');
export function createScene(root, items, select) {
    const stage = root.querySelector('.ls-canvas');
    const canvas = stage.querySelector('canvas');
    const tip = stage.querySelector('.ls-tip');
    const pins = stage.querySelector('.ls-pins');
    const renderer = new T.WebGLRenderer({canvas,alpha:true,antialias:true});
    const scene = new T.Scene();
    const camera = new T.OrthographicCamera(-1,1,1,-1,.1,60);
    const controls = new OrbitControls(camera,canvas);
    controls.enablePan = false;
    controls.rotateSpeed = .52;
    controls.minPolarAngle = .24;
    controls.maxPolarAngle = 1.21;
    controls.touches.TWO = T.TOUCH.DOLLY_ROTATE;
    const sun = new T.DirectionalLight(0xffefd8,2.43);
    sun.position.set(3.8,6.5,9);
    sun.castShadow = true;
    Object.assign(sun.shadow.camera,{left:-7,right:7,top:7,bottom:-7,near:.1,far:23});
    sun.shadow.camera.updateProjectionMatrix();
    sun.shadow.mapSize.set(2048,2048);
    sun.shadow.normalBias = .009;
    sun.shadow.bias = -.00015;
    sun.shadow.radius = 3;
    scene.add(new T.HemisphereLight(0xe9f2ff,0xe7d1b9,.68),sun);
    renderer.shadowMap.type = T.PCFSoftShadowMap;
    renderer.shadowMap.autoUpdate = false;
    const light = daylight(renderer,scene);
    const {anchors, updateWalls} = buildApartment(scene,invalidate);
    const ray = new T.Raycaster();
    const entries = new Map();
    let width,height,frame,flight,selected,saved,hovered,down,wallState;
    let room = 'all', related = [], show = true, disposed = false;
    let lite = navigator.hardwareConcurrency <= 4 || navigator.deviceMemory <= 2;
    root.querySelector('.ls-lite').setAttribute('aria-pressed',lite);
    function invalidate() {
        if (!frame && !disposed) frame = requestAnimationFrame(draw);
    }
    function highlight(entry) {
        if (hovered === entry) return;
        hovered = entry;
        canvas.style.cursor = entry ? 'pointer' : '';
        tip.hidden = !entry;
        if (entry) tip.textContent = entry.label;
        invalidate();
    }
    for (const item of items) {
        const anchor = anchors[item.room]?.[item.index];
        if (!anchor) continue;
        const mesh = buildProduct(item.kind);
        mesh.position.fromArray(anchor);
        mesh.material = mesh.material.clone();
        scene.add(mesh);
        const box = new T.Box3().setFromObject(mesh);
        const center = box.getCenter(vec());
        const pin = document.createElement('button');
        const label = item.name+' · '+item.priceLabel;
        pin.type = 'button';
        pin.dataset.sku = item.code;
        pin.className = 'ls-pin';
        pin.hidden = true;
        pin.setAttribute('aria-label',label);
        pins.append(pin);
        const entry = {item,mesh,pin,label,center,top:vec(center.x,box.max.y,center.z)};
        entries.set(mesh,entry);
        pin.onclick = () => select(item);
        pin.onpointerenter = pin.onfocus = () => highlight(entry);
        pin.onpointerleave = pin.onblur = () => highlight(null);
    }
    const objects = [...entries.values()];
    const walls = [];
    const visibleMeshes = [];
    scene.traverse(o=>{ if (o.isGroup) walls.push(o); });
    function cast(x,y) {
        ray.setFromCamera({x,y},camera);
        return ray.intersectObjects(visibleMeshes,false)[0];
    }
    function pick(e) {
        const rect = canvas.getBoundingClientRect();
        const hit = cast((e.clientX-rect.left)/width*2-1,1-(e.clientY-rect.top)/height*2);
        return entries.get(hit?.object);
    }
    canvas.onpointerdown = e => { down = e.isPrimary ? [e.clientX,e.clientY] : null; highlight(null); };
    canvas.onpointermove = e => {
        if (down && Math.hypot(e.clientX-down[0],e.clientY-down[1])>5) down = null;
        if (e.buttons || e.pointerType !== 'mouse' || flight) return;
        highlight(pick(e));
    };
    canvas.onpointerleave = () => highlight(null);
    canvas.onclick = e => {
        if (!down || Math.hypot(e.clientX-down[0],e.clientY-down[1])>5) return;
        const hit = pick(e);
        if (hit) select(hit.item);
    };
    function positionPins() {
        const placed = [];
        const overview = room === 'all';
        const limit = overview ? 4 : width<650 ? 6 : 12;
        const mobile = matchMedia('(max-width:760px) and (orientation:portrait)').matches;
        const ordered = objects.slice().sort((a,b)=>Number(b.pin.classList.contains('related'))-Number(a.pin.classList.contains('related')) || a.item.index-b.item.index);
        for (const o of ordered) {
            const p = o.top.clone().project(camera);
            const x = Math.round((p.x+1)*width/2), y = Math.round((1-p.y)*height/2)-16;
            const allowed = (show || related.includes(o.item.code)) && o !== selected && (!selected || related.includes(o.item.code)) &&
                (overview || o.item.room === room) && placed.length < limit &&
                x>22 && x<width-22 && y>(selected?22:91) && y<height-(selected?22:mobile?138:76) &&
                (mobile || selected || x<width-84 || Math.abs(y-height/2)>142) &&
                !placed.some(a=>Math.hypot(a.x-x,a.y-y)<49 || overview && a.room===o.item.room);
            let visible = false;
            if (allowed) {
                const q = o.center.clone().project(camera);
                const hit = cast(q.x,q.y);
                visible = !hit || hit.object===o.mesh || hit.point.clone().project(camera).z >= q.z-.004;
            }
            o.pin.hidden = !visible;
            if (visible) {
                placed.push({x,y,room:o.item.room});
                o.pin.style.transform = 'translate('+x+'px,'+y+'px)';
            }
            if (o===hovered) {
                tip.style.left = Math.max(4,Math.min(width-tip.offsetWidth-4,x-tip.offsetWidth/2))+'px';
                tip.style.top = Math.max(4,y-tip.offsetHeight-25)+'px';
            }
        }
    }
    function draw(now) {
        frame = 0;
        if (flight) {
            const {from,to,start,duration} = flight;
            const f = Math.min(1,(now-start)/duration);
            const t = f*f*(3-2*f);
            const angle = from.angle+Math.atan2(Math.sin(to.angle-from.angle),Math.cos(to.angle-from.angle))*t;
            apply({target:from.target.clone().lerp(to.target,t),angle,
                elevation:T.MathUtils.lerp(from.elevation,to.elevation,t),zoom:T.MathUtils.lerp(from.zoom,to.zoom,t)});
            if (f===1) flight=null;
            else invalidate();
        }
        updateWalls(camera,controls.target);
        const state = walls.map(w=>+w.visible).join('');
        if (wallState !== state) {
            renderer.shadowMap.needsUpdate = true;
            visibleMeshes.length = 0;
            scene.traverseVisible(o=>{ if (o.isMesh && !o.material.transparent) visibleMeshes.push(o); });
            wallState = state;
        }
        for (const o of objects) {
            o.mesh.material.emissive.setHex(o===hovered ? 0x79642b : related.includes(o.item.code) ? 0x805410 : 0);
        }
        light.render(camera,lite);
        pins.hidden = !!flight;
        if (!flight) positionPins();
    }
    function snapshot() {
        return {target:controls.target.clone(),angle:controls.getAzimuthalAngle(),elevation:Math.PI/2-controls.getPolarAngle(),zoom:camera.zoom};
    }
    function apply(view) {
        controls.target.copy(view.target);
        camera.position.setFromSphericalCoords(18,Math.PI/2-view.elevation,view.angle).add(view.target);
        camera.zoom = view.zoom;
        camera.updateProjectionMatrix();
        controls.update();
    }
    function fit([x,y,z,angle,elevation,w,h]) {
        const available = selected ? height*.93 : height-(width<=760?145:126);
        const zoom = Math.min(width/(w*(width <= 760 ? .985 : 1)),Math.max(120,available)/h);
        return {target:vec(x,y,z),angle,elevation,zoom};
    }
    function move(to,duration) {
        highlight(null);
        flight = null;
        if (reduced.matches || !duration) apply(to);
        else flight = {from:snapshot(),to,start:performance.now(),duration};
        invalidate();
    }
    function resize() {
        width = stage.clientWidth;
        height = stage.clientHeight;
        renderer.setPixelRatio(lite ? .85 : Math.min(devicePixelRatio,1.6));
        renderer.setSize(width,height,false);
        renderer.shadowMap.enabled = !lite;
        renderer.shadowMap.needsUpdate = true;
        Object.assign(camera,{left:-width/2,right:width/2,top:height/2,bottom:-height/2});
        controls.minZoom = Math.min(width/14,height/13);
        controls.maxZoom = Math.min(width,height)*1.9;
        camera.updateProjectionMatrix();
        invalidate();
    }
    function visit(key,initial=false) {
        saved = selected = null;
        room = key;
        resize();
        const to = fit(presets[key]);
        let intro = false;
        if (initial && !reduced.matches) {
            try { intro = !sessionStorage.livingSeen; sessionStorage.livingSeen='1'; } catch {}
            if (intro) apply({...to,angle:to.angle-.22,zoom:to.zoom*.82});
        }
        move(to,initial ? (intro?1350:0) : 780);
    }
    function focus(item) {
        const entry = objects.find(o=>o.item===item);
        if (!entry) return;
        if (!selected) saved = {room,view:flight?.to || snapshot()};
        selected = entry;
        room = item.room;
        resize();
        const {x,y,z} = entry.center;
        move(fit([x,y,z,presets[room][3],.72,1.5,1.12]),620);
    }
    const observer = new ResizeObserver(()=>{
        if (width===stage.clientWidth && height===stage.clientHeight) return;
        if (selected) focus(selected.item);
        else visit(room);
    });
    observer.observe(stage);
    controls.addEventListener('start',()=>{flight=null;highlight(null);invalidate();});
    controls.addEventListener('change',invalidate);
    return {
        visit, focus,
        restore() {
            if (!saved) return;
            room = saved.room;
            selected = null;
            resize();
            move(saved.view,560);
            saved = null;
        },
        zoom(factor) {
            const view = snapshot();
            view.zoom = T.MathUtils.clamp(view.zoom*factor,controls.minZoom,controls.maxZoom);
            move(view,210);
        },
        related(codes) {
            related = codes;
            for (const o of objects) o.pin.classList.toggle('related',codes.includes(o.item.code));
            invalidate();
        },
        pins(on) { show=on; invalidate(); },
        lite(on) { lite=on; resize(); },
        dispose() {
            disposed = true;
            observer.disconnect();
            canvas.onpointerdown = canvas.onpointermove = canvas.onpointerleave = canvas.onclick = null;
            pins.replaceChildren();
            tip.hidden = true;
            clearTemplates();
            controls.dispose();
            cancelAnimationFrame(frame);
            scene.traverse(o=>{
                o.geometry?.dispose();
                o.material?.map?.dispose();
                o.material?.normalMap?.dispose();
                o.material?.dispose();
            });
            scene.clear();
            sun.shadow.dispose();
            light.dispose();
            renderer.dispose();
        },
    };
}
