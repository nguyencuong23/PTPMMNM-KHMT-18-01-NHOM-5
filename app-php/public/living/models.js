import * as T from 'three';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';

// Illustrations, not measured replicas. Work in centimetres, export in metres.
const palette = {
    porcelain: 0xfff6dd, white: 0xfffdf7, jade: 0x186757, sage: 0x98bca1,
    berry: 0xbe4337, rose: 0xe1a1a2, ink: 0x263d43, honey: 0xe6ac42,
    brass: 0xb38750, steel: 0xb7c5c7, sky: 0x5284a5, mist: 0xbedcd7,
    shadow: 0x729da3, cane: 0xd4a66a, oak: 0xaf7947, linen: 0xe6d5af,
};
const materials = {
    glaze: new T.MeshStandardMaterial({ vertexColors: true, roughness: .29 }),
    satin: new T.MeshStandardMaterial({ vertexColors: true, roughness: .69 }),
    metal: new T.MeshStandardMaterial({ vertexColors: true, metalness: .56, roughness: .32 }),
    glass: new T.MeshStandardMaterial({ vertexColors: true, roughness: .17, metalness: .18 }),
};
const templates = new Map();
const tau = Math.PI * 2;
const vec = ([x,y,z]) => new T.Vector3(x,y,z);

function workshop() {
    const pieces = [];
    function add(g, tint, x=0, y=0, z=0, rx=0, ry=0, rz=0) {
        g.rotateX(rx).rotateY(ry).rotateZ(rz).translate(x,y,z);
        const color = new T.Color(palette[tint]);
        const colors = new Float32Array(3 * g.attributes.position.count);
        for (let i=0; i<colors.length; i+=3) color.toArray(colors, i);
        g.setAttribute('color', new T.BufferAttribute(colors,3));
        // RoundedBoxGeometry is non-indexed. Retain the index of every other part.
        if (!g.index) g.setIndex(Array.from({length:g.attributes.position.count}, (_,i)=>i));
        pieces.push(g);
    }
    function lathe(profile, tint, x=0,y=0,z=0, n=32) {
        add(new T.LatheGeometry(profile.map(([r,h])=>new T.Vector2(r,h)),n), tint,x,y,z);
    }
    function brick(w,h,d,r,tint,...pose) {
        add(new RoundedBoxGeometry(w,h,d,1,r), tint,...pose);
    }
    function oval(w,h,d,tint,...pose) {
        add(new T.SphereGeometry(1,...(Math.max(w,h,d) < 1.4 ? [9,5] : [14,8])).scale(w,h,d), tint,...pose);
    }
    function loop(r,width,tint,x,y,z=0,rx=Math.PI/2, n=28) {
        add(new T.TorusGeometry(r,width,6,n),tint,x,y,z,rx);
    }
    function cord(path,width,tint,segments=16) {
        add(new T.TubeGeometry(new T.CatmullRomCurve3(path.map(vec)),segments,width,8),tint);
    }
    function disc(radius,height,tint,x,y,z=0,n=28) {
        add(new T.CylinderGeometry(radius,radius,height,n), tint,x,y,z);
    }
    function dots(radius,y,tint,count=12,size=.53,offset=0,lean=0) {
        for(let i=0;i<count;i++) {
            const a = (i+offset)*tau/count;
            const g=new T.SphereGeometry(1,8,3).scale(size,size,.105);
            add(g,tint,radius*Math.sin(a),y,radius*Math.cos(a),lean,a);
        }
    }
    function finish(finish) {
        const g=mergeGeometries(pieces);
        for (const piece of pieces) piece.dispose();
        g.computeBoundingBox();
        g.translate(0,-g.boundingBox.min.y,0).scale(.01,.01,.01);
        g.computeBoundingBox();
        g.computeBoundingSphere();
        return new T.Mesh(g,materials[finish]);
    }
    return {add,lathe,brick,oval,loop,cord,disc,dots,finish};
}

function kitchen(kind,w) {
    const {lathe,brick,oval,loop,cord,disc,dots}=w;
    switch(kind) {
    case 'teapot':
        lathe([[0,.4],[5,.4],[5,0],[6,0],[6.4,.8],[7.7,1.6],[9.1,3.5],[9.7,6.3],[9.5,8.8],[8.5,11],[6.5,12.6],[5.2,13],[5.4,13.6],[4.8,13.7],[4.7,13],[0,13]],'berry');
        loop(5.3,.28,'porcelain',0,13.55);
        lathe([[0,13.55],[5,13.6],[5.3,14],[5,14.6],[2.8,15.4],[1,15.6],[0,15.6]],'porcelain');
        oval(1.65,1.25,1.65,'berry',0,16.4,0);
        cord([[-7,10,0],[-12,12,0],[-14,9,0],[-13.5,5,0],[-8,2.5,0]],.92,'berry');
        cord([[7.4,5,0],[10.4,6,0],[13,10,0],[15.7,13.3,0]],1.5,'berry');
        oval(3,2.25,2.2,'berry',9,5.7,0,0,0,.6);
        loop(1.48,.27,'porcelain',15.6,13.2,0,Math.PI/2);
        disc(1.24,.12,'ink',15.6,13.28);
        dots(9.69,6.5,'porcelain',16,.73);
        dots(9.09,9.75,'porcelain',16,.69,.5,-.42);
        dots(9.1,3.4,'porcelain',16,.69,.5,.42);
        break;
    case 'mug':
    case 'jug': {
        const milk=kind==='jug';
        const profile=milk ? [[3.8,0],[4.3,.5],[5.2,3],[5.1,5],[4.3,8],[4.6,10],[5,10.8]]
            : [[3.6,0],[4,.6],[4.35,5],[4.5,9.8],[4.4,10]];
        // Shape the pouring lip and its inside wall together.
        function cupWall(points, color) {
            const shell=new T.LatheGeometry(points.map(([r,h])=>new T.Vector2(r,h)),40);
            if (milk) {
                const p=shell.attributes.position;
                for(let i=0;i<p.count;i++) {
                    const t=Math.max(0,(p.getY(i)-8)/3) * Math.pow(Math.max(0,-p.getX(i)/5),18);
                    p.setX(i,p.getX(i)-1.6*t);
                    p.setY(i,p.getY(i)+.63*t);
                }
                shell.computeVertexNormals();
            }
            w.add(shell,color);
        }
        cupWall([[0,.32],[3,.32],[3,0],...profile],'berry');
        const h=milk?10.8:10;
        const r=milk?5:4.4;
        cupWall([[r,h],[r-.25,h+.16],[r-.5,h],...(milk ? [[4.1,10],[3.7,8]] : []),[3.45,2],[3.1,1],[0,1]],'porcelain');
        cord([[3.9,8,0],[7.4,8.4,0],[8.2,6,0],[7.4,3.6,0],[4,2.3,0]],.68,'berry');
        [2.2,5,7.8].forEach((y,i)=>dots(milk?[4.95,5.1,4.38][i]:[4.1,4.33,4.41][i],y,'white',9,.51,i%2*.5));
        break;
    }
    case 'stand':
        lathe([[0,0],[6.6,0],[6.7,.35],[6,.85],[3,1.6],[1.65,3],[1.5,8.8],[3,10.4],[7,10.75],[11.8,11.2],[12.4,11.7],[12.4,12],[11.6,12.1],[10,11.65],[0,11.65]],'berry');
        loop(12.22,.25,'porcelain',0,12);
        loop(1.75,.38,'porcelain',0,5);
        for(let i=0;i<20;i++) oval(.52,.09,.52,'white',10.8*Math.sin(tau*i/20),11.89,10.8*Math.cos(tau*i/20));
        break;
    case 'bowl':
    case 'blueBowl':
    case 'pudding':
    case 'sugar': {
        const tint=kind==='sugar'?'berry':kind==='bowl'?'porcelain':'sky';
        const r=kind==='bowl'?10:8;
        lathe([[0,.25],[3,.25],[3,0],[4,0],[4,.7],[r*.72,1.8],[r*.9,4],[r,7],[r,7.5]],tint);
        lathe([[r,7.5],[r-.28,7.7],[r-.6,7.4],[r*.84,4],[r*.65,2.5],[3,1.5],[0,1.5]],'porcelain');
        loop(r,.15,tint==='porcelain'?'jade':'white',0,7.42);
        if(kind==='bowl') {
            for(let i=0;i<9;i++){
                const a=i*tau/9;
                oval(.9,1.15,.19,'berry',9.32*Math.sin(a),5,9.32*Math.cos(a),.25,a);
                oval(.86,.34,.22,'jade',9.58*Math.sin(a),6,9.58*Math.cos(a),.25,a);
            }
        } else {
            dots(r*.941,5.5,'porcelain',14,.57,0,.25);
            if(kind==='blueBowl') loop(6.8,.16,'porcelain',0,3.45);
        }
        if(kind==='sugar'){
            lathe([[0,7.5],[7.6,7.5],[7.5,8],[6,9],[2,10.3],[0,10.3]],'berry');
            oval(1.35,1.3,1.35,'porcelain',0,11,0);
        }
        break;
    }
    case 'jar':
    case 'jam':
    case 'candy': {
        const r=kind==='jam'?5:7;
        const h=kind==='candy'?13:kind==='jam'?10:16;
        lathe([[0,0],[r-.5,0],[r,.7],[r,h-2],[r-.8,h-1],[r-1,h],[0,h]],'mist');
        if(kind==='jar') {
            for(let i=0;i<20;i++){
                const a=tau*i/20;
                disc(.32,h-3.2,'mist',r*Math.sin(a),h/2-.55,r*Math.cos(a),6);
            }
        }
        loop(r-.15,.26,'shadow',0,.7);
        const lid=kind==='jam'?'jade':kind==='jar'?'porcelain':'mist';
        lathe([[0,h-.2],[r-.6,h-.2],[r-.36,h],[r-.36,h+1.3],[r-.7,h+1.6],[0,h+1.6]],lid);
        if(kind!=='jam') {
            oval(r-.8,1.45,r-.8,lid,0,h+1.4,0);
            oval(1.7,1.8,1.7,lid,0,h+3.5,0);
        }
        break;
    }
    case 'tins':
        for(let i=-1;i<=1;i++){
            const x=i*10.5;
            const color=['jade','porcelain','sage'][i+1];
            const trim=i===0?'jade':'porcelain';
            const h=15-i*1.45;
            disc(4.8,h,color,x,h/2);
            loop(4.74,.18,'brass',x,.33);
            disc(5,1.4,'brass',x,h+.5);
            disc(4.6,.27,color,x,h+1.24);
            oval(3.1,2.55,.98,trim,x,h*.55,4.2);
            brick(3,.29,.23,.1,color,x,h*.55,5.18);
        }
        break;
    case 'crate':
        brick(26,.85,18,.38,'oak',0,.45,0);
        for(let x=-8;x<=8;x+=8) for(const z of [-4,4]){
            lathe([[0,0],[3.4,0],[3.6,.4],[3.6,9.5],[3.25,11],[2.1,13],[1.6,14],[1.6,17],[0,17]],'porcelain',x,.85,z,16);
            disc(1.96,1.2,'berry',x,17.64,z,16);
        }
        for(const side of [-1,1]){
            for(const y of [2.6,7.6]){
                brick(26,3,.72,.28,'cane',0,y,side*8.6);
                brick(.72,3,16.5,.28,'cane',side*12.63,y,0);
            }
            for(const z of [-7.72,7.72]) brick(1.4,10,1.45,.3,'oak',side*11.6,5,z);
        }
        break;
    default: return false;
    }
    return true;
}

function household(kind,w) {
    const {lathe,brick,oval,loop,cord,disc,dots}=w;
    switch(kind) {
    case 'frame':
    case 'linenFrame': {
        const linen=kind==='linenFrame';
        const edge=linen?'linen':'steel';
        const width=linen?15:18;
        const height=width*1.2;
        brick(width,height,1.45,.65,edge,0,height/2,0);
        brick(width-2,height-2,.36,.18,'porcelain',0,height/2,.81);
        brick(width-4,height-4,.18,.09,'mist',0,height/2,1.03);
        oval(1.55,1.55,.18,'honey',2,height*.68,1.14);
        oval(width*.27,2.5,.2,'sage',-width*.1,5.2,1.17);
        oval(width*.25,1.95,.2,'jade',width*.11,4.15,1.4);
        for(const side of [-1,1]) {
            brick(width-1.45,.2,.18,.08,'brass',0,height/2+side*(height/2-.72),.77);
            brick(.2,height-1.45,.18,.08,'brass',side*(width/2-.72),height/2,.77);
        }
        brick(4,height*.58,.9,.3,'oak',0,height*.257,-3.6,.51);
        break;
    }
    case 'yellowCandle':
    case 'greenCandle': {
        const color=kind==='greenCandle'?'jade':'honey';
        lathe([[0,0],[4.7,0],[5,.4],[4.7,1.1],[2.9,1.6],[1.8,3],[2.3,6.2],[4.7,8.4],[5,9.5],[4.85,10.4],[4.5,10.4],[3.7,9],[0,9]],color);
        loop(4.8,.31,'sky',0,10.35);
        loop(2.25,.54,'sky',0,5);
        loop(4.8,.28,'sky',0,.65);
        disc(3,.5,'porcelain',0,9.36);
        break;
    }
    case 'lamp':
        lathe([[0,0],[7,0],[7.2,.6],[6.8,1],[3.5,1.85],[2.7,3.2],[4.2,6],[4.4,8],[3.7,10],[1.65,12],[1.65,14],[0,14]],'berry');
        disc(1,12,'brass',0,17);
        lathe([[12.8,18],[13,18.4],[8.6,31],[8.25,31.1],[8,30.9],[12.45,18.3],[12.8,18]],'porcelain');
        loop(12.83,.34,'berry',0,18.4);
        loop(8.41,.28,'berry',0,31);
        oval(3.5,4.4,3.5,'honey',0,24,0);
        dots(11.89,21.6,'berry',18,.82,0,-.33);
        dots(9.98,27,'berry',18,.82,.5,-.33);
        break;
    case 'basket':
        lathe([[0,0],[9.6,0],[10.1,.8],[12.7,11.6],[12,11.9],[9.2,1],[0,1]],'cane');
        for(let i=0;i<9;i++) loop(10.1+.31*i,.48,i%2?'cane':'oak',0,.9+1.3*i,0,Math.PI/2,20);
        for(let i=0;i<18;i++){
            const a=i*tau/18;
            cord([[10*Math.sin(a),.6,10*Math.cos(a)],[12.8*Math.sin(a),11.7,12.8*Math.cos(a)]],.29,'linen',2);
        }
        for(const side of [-1,1]) cord([[side*12,10,-4],[side*13,15,-3],[side*13.4,16,0],[side*13,15,3],[side*12,10,4]],.69,'cane');
        break;
    case 'lace':
        disc(5,1,'porcelain',0,.5);
        loop(4.85,.35,'white',0,7.4);
        for(let i=0;i<14;i++){
            const a=i*tau/14;
            for(const side of [-1,1]) cord([[4.8*Math.sin(a),1,4.8*Math.cos(a)],[4.8*Math.sin(a+side*.44),7.4,4.8*Math.cos(a+side*.44)]],.31,'porcelain',3);
        }
        disc(3.4,2.5,'linen',0,2.15);
        disc(.14,1,'ink',0,3.8);
        break;
    case 'redTissue':
    case 'tissue': {
        const red=kind==='redTissue';
        const tint=red?'berry':'sage';
        brick(16,10,15,1,tint,0,5,0);
        brick(16.4,1.6,15.4,.68,tint,0,10,0);
        oval(6,.2,1.5,'ink',0,10.78,0);
        brick(8,5,.55,.26,'white',-.54,13.2,0,-.19,0,.16);
        brick(6,5,.45,.22,'porcelain',1,12.7,.4,.22,0,-.46);
        if(red){
            for(let i=-2;i<=2;i++) for(const y of [2,5,8]) oval(.57,.57,.14,'white',i*2.9,y,7.5);
        }else brick(9,3.4,.4,.2,'porcelain',0,5.5,7.52);
        break;
    }
    case 'clock':
    case 'pinkClock': {
        const tint=kind==='clock'?'ink':'rose';
        brick(16,16,5.6,1.84,tint,0,8,0);
        loop(6.6,.49,'brass',0,8,2.93,0);
        oval(6.5,6.5,.48,'porcelain',0,8,2.92);
        for(let i=0;i<12;i++){
            const a=i*tau/12;
            brick(.28,i%3===0?1.25:.64,.19,.08,'ink',5.1*Math.sin(a),8+5.1*Math.cos(a),3.34,0,0,-a);
        }
        brick(.4,4.6,.22,.09,'ink',1.63,9.62,3.55,0,0,-.79);
        brick(.5,3.4,.2,.09,'ink',-1.45,8.87,3.62,0,0,1.04);
        oval(.62,.62,.35,'berry',0,8,3.78);
        break;
    }
    case 'jewelry':
        brick(17,6,12,.72,'porcelain',0,3,0);
        brick(17.6,2,12.6,.69,'berry',0,6.99,0);
        for(let i=-3;i<=3;i++) brick(.84,.15,12.18,.07,'rose',i*2.3,8,0);
        for(let i=-2;i<=2;i++) brick(17.1,.13,.83,.06,'rose',0,8.07,i*2.35);
        oval(1.3,.98,.47,'brass',0,5.8,6.18);
        for(let i=0;i<6;i++) oval(1.3,.68,1.3,'berry',1.6*Math.sin(i*tau/6),8.43,1.6*Math.cos(i*tau/6));
        oval(1.26,.9,1.26,'rose',0,8.7,0);
        break;
    case 'brush':
        brick(12.4,.91,1.64,.45,'jade',-2,.58,0);
        brick(10,.68,1.23,.3,'sage',5,.42,0);
        brick(4.1,.75,1.62,.34,'jade',9,.48,0);
        for(let i=0;i<7;i++) brick(.44,1.44,1.39,.16,i%3?'white':'mist',7.43+.51*i,1.43,0);
        break;
    case 'paste': {
        disc(2.23,2.65,'jade',0,1.33);
        const g=new T.LatheGeometry([[0,2.4],[2,2.4],[2.74,3.7],[2.75,16.4],[2.75,17.7],[0,17.7]].map(([r,h])=>new T.Vector2(r,h)),24);
        const pos=g.attributes.position;
        for(let i=0;i<pos.count;i++){
            const t=Math.max(0,(pos.getY(i)-4)/14);
            pos.setX(i,pos.getX(i)*(1+t*.31));
            pos.setZ(i,pos.getZ(i)*(1-t*.97));
        }
        g.computeVertexNormals();
        w.add(g,'white');
        brick(7.3,1,.64,.22,'jade',0,17.7,0);
        oval(1.85,2.1,.32,'jade',0,7,2.15,-.18);
        brick(2.28,.4,.28,.11,'white',0,7,2.45);
        brick(.41,2.24,.28,.11,'white',0,7,2.46,-.18);
        break;
    }
    case 'catBottle':
        lathe([[0,0],[3.9,0],[4.7,1],[4.7,11],[4.42,12.6],[2,14],[1.65,14.3],[1.65,16],[0,16]],'mist');
        disc(1.95,2.52,'brass',0,16.12);
        oval(2.5,2.18,.67,'ink',0,6.4,4.42);
        for(const side of [-1,1]){
            w.add(new T.ConeGeometry(1.1,2.6,8),'ink',side*1.5,8.3,4.49,0,0,-side*.29);
            oval(.32,.42,.2,'honey',side*.97,6.81,5);
        }
        break;
    case 'dish': {
        const profile=[[0,.25],[3,.25],[3,0],[3.6,0],[4,.55],[6.8,1.6],[7.5,2.6],[7.3,2.9],[6.6,2.3],[4.1,1.23],[0,1.1]];
        const g=new T.LatheGeometry(profile.map(([r,h])=>new T.Vector2(r,h)),60);
        const pos=g.attributes.position;
        for(let i=0;i<pos.count;i++){
            const a=Math.atan2(pos.getX(i),pos.getZ(i));
            const f=(1+.053*Math.cos(12*a))*(1+.32*Math.cos(a));
            pos.setXYZ(i,pos.getX(i)*f,pos.getY(i),pos.getZ(i)*.78*f-1.8);
        }
        g.computeVertexNormals();
        w.add(g,'porcelain');
        for(const x of [-2,0,2]) oval(.29,.12,.29,'shadow',x,1.11,-1.7);
        break;
    }
    case 'sponge':
        for(const [r,y,tint] of [[6.8,.1,'jade'],[6.26,.18,'porcelain'],[5.87,.26,'berry']]){
            const g=new T.CylinderGeometry(r,r,2.8,22,1,false,-Math.PI/2,Math.PI);
            w.add(g,tint,0,y+1.4,-3);
        }
        brick(13.56,2.74,.48,.23,'berry',0,1.66,-3);
        for(let i=-2;i<=2;i++) oval(.2,.1,.48,'ink',1.9*i,3.05,1.1-.56*i*i,0,i*.32);
        break;
    default: return false;
    }
    return true;
}

export function buildProduct(kind) {
    if (!templates.has(kind)) {
        const w=workshop();
        if (!kitchen(kind,w) && !household(kind,w)) throw new Error('Unknown product model: '+kind);
        const finish=['jar','jam','candy','catBottle'].includes(kind)?'glass'
            :['crate','basket','sponge','tissue','redTissue','linenFrame','jewelry','lamp','brush'].includes(kind)?'satin'
            :['frame','clock','pinkClock','tins'].includes(kind)?'metal':'glaze';
        templates.set(kind,w.finish(finish));
    }
    const mesh = templates.get(kind).clone();
    mesh.name = kind;
    mesh.castShadow = true;
    mesh.receiveShadow = true;
    return mesh;
}

export function clearTemplates() {
    templates.clear();
}
