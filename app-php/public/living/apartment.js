import * as THREE from 'three';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';

const palette = {
    stone: 0xe2ddd0, plaster: 0xfff5e4, trim: 0xfaf4e4, edge: 0x394843,
    oak: 0xd6ab78, walnut: 0x946e4d, grout: 0xc6c2b4, white: 0xfbf7ec,
    sage: 0x8eac91, green: 0x315e52, deep: 0x203c34, linen: 0xdfcbb3,
    ivory: 0xf1e3cc, rug: 0xd5bd9e, reed: 0xc7a276, rose: 0xc88d72,
    amber: 0xd6a75c, brass: 0xab8752, black: 0x313431, steel: 0xadb8b4,
    glass: 0xb7e1d7, tile: 0xdcded2, bathroom: 0xb2c9bf, paper: 0xf7e3b8,
    blue: 0x6a93a0, clay: 0xb77053, soil: 0x745646, leaf: 0x587d56, darkLeaf: 0x3f6b49,
};

const anchors = {
    kitchen: [
        [2.35, .94, .5], [3.15, .94, .5], [3.96, .94, 1.78], [2.24, .76, 2.44],
        [1.78, .94, .48], [2.76, .94, .46], [3.52, .94, .46], [4.08, .94, 2.14],
        [1.72, .76, 2.46], [2.6, .76, 2.74], [2.1, .76, 2.88], [1.66, .76, 2.83],
    ],
    living: [
        [-2.3, .48, 1.85], [-3.3, .5, 1.24], [-2.9, .48, 2.12], [-.9, .55, 2.88],
        [-.58, .55, 2.88], [-1.24, .55, 2.88], [-1.62, .55, 2.88], [-2.58, .48, 1.62],
    ],
    bedroom: [[-1.05, .65, -2.77], [-3.75, .64, -1.32], [-3.18, .68, -.55], [-1.03, .72, -.68], [-3.47, .64, -1.32]],
    bathroom: [[3.92, .93, -1.4], [3.65, .93, -1.4], [2.79, 1.12, -3.42], [2.99, 1.12, -3.42], [3.24, 1.12, -3.42]],
};

function randomGenerator(seed) {
    let state = seed;
    return () => {
        state = (Math.imul(state, 1664525) + 1013904223) >>> 0;
        return state / 4294967296;
    };
}

function texture(size, draw) {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = size;
    draw(canvas.getContext('2d'), size);
    const map = new THREE.CanvasTexture(canvas);
    map.colorSpace = THREE.SRGBColorSpace;
    map.anisotropy = 4;
    return map;
}

function shadowTexture() {
    return texture(128, (context, size) => {
        const gradient = context.createRadialGradient(size / 2, size / 2, 0, size / 2, size / 2, size / 2);
        gradient.addColorStop(0, 'rgba(48,33,20,.42)');
        gradient.addColorStop(.48, 'rgba(48,33,20,.29)');
        gradient.addColorStop(1, 'rgba(48,33,20,0)');
        context.fillStyle = gradient;
        context.fillRect(0, 0, size, size);
    });
}

function materials(redraw) {
    const loader = new THREE.TextureLoader();
    const surface = (name, color = false) => {
        const map = loader.load(new URL('./textures/' + name + '.webp', import.meta.url).href, redraw, undefined, () => {
            // Local texture failure must leave the base material usable.
            for (const material of Object.values(all)) {
                if (material.map === map) material.map = null;
                if (material.normalMap === map) material.normalMap = null;
                material.needsUpdate = true;
            }
            redraw();
        });
        if (color) map.colorSpace = THREE.SRGBColorSpace;
        map.wrapS = map.wrapT = THREE.RepeatWrapping;
        map.anisotropy = 4;
        return map;
    };
    const wood = surface('oak', true);
    const grain = surface('grain');
    const stone = surface('stone', true);
    const cloth = surface('linen');
    const all = Object.fromEntries(Object.entries(palette).map(([name, color]) => [
        name,
        new THREE.MeshStandardMaterial({ color, roughness: .82 }),
    ]));
    for (const name of ['oak', 'walnut', 'reed']) {
        all[name].map = wood;
        all[name].normalMap = grain;
        all[name].roughness = .52;
    }
    all.oak.color.setHex(0xfff9ef);
    all.walnut.color.setHex(0x967354);
    all.stone.map = all.tile.map = stone;
    all.stone.roughness = .46;
    all.tile.roughness = .38;
    for (const name of ['linen', 'ivory', 'rug', 'rose', 'sage']) {
        all[name].normalMap = cloth;
        all[name].normalScale.set(.28,.28);
    }
    for (const name of ['steel', 'brass']) {
        all[name].metalness = .55;
        all[name].roughness = .34;
    }
    all.white.roughness = .32;
    all.glass = new THREE.MeshPhysicalMaterial({
        color: palette.glass, roughness: .24, transparent: true, opacity: .27,
        depthWrite: false, side: THREE.DoubleSide, metalness: .02, clearcoat: .6,
    });
    all.shadow = new THREE.MeshBasicMaterial({
        map: shadowTexture(), transparent: true, depthWrite: false, polygonOffset: true,
        polygonOffsetFactor: -1, polygonOffsetUnits: -1,
    });
    for (const [index, color] of [0xe3d8c6, 0xf0e7dc, 0xe4d6c5, 0xe9e1d4, 0xe5d9ce, 0xf9efdc].entries()) {
        all['plank' + index] = new THREE.MeshStandardMaterial({ color, map: wood, normalMap: grain, roughness: .57 });
    }
    return all;
}

function atelier(scene, redraw) {
    const mat = materials(redraw);
    const root = new THREE.Group();
    root.name = 'Căn hộ Tiệm Thiết Yếu';
    scene.add(root);
    let group = root;
    const chunks = new Map();

    const emit = (shape, x, y, z, name, rx = 0, ry = 0, rz = 0) => {
        if (rx || ry || rz) shape.applyMatrix4(new THREE.Matrix4().makeRotationFromEuler(new THREE.Euler(rx, ry, rz)));
        shape.translate(x, y, z);
        if (!chunks.has(group)) chunks.set(group, new Map());
        const batch = chunks.get(group);
        if (!batch.has(name)) batch.set(name, []);
        batch.get(name).push(shape);
    };
    const box = (x, y, z, w, h, d, material, radius = 0, ry = 0, rz = 0) => {
        const geometry = radius ? new RoundedBoxGeometry(w, h, d, 2, radius) : new THREE.BoxGeometry(w, h, d).toNonIndexed();
        // Keep the grain at a consistent physical scale across planks and cabinet doors.
        if (mat[material]?.map || mat[material]?.normalMap) {
            const uv = geometry.attributes.uv;
            const vertical = h > Math.max(w, d);
            const scale = mat[material].normalMap && !mat[material].map ? 1 : .52;
            for (let i = 0; i < uv.count; i++) {
                const u = uv.getX(i) * Math.max(w,d);
                const v = uv.getY(i) * Math.max(h,Math.min(w,d));
                uv.setXY(i, (vertical ? v : u) * scale + x * .73, (vertical ? u : v) * scale + z * .53);
            }
        }
        emit(geometry, x, y, z, material, 0, ry, rz);
    };
    const cyl = (x, y, z, top, bottom, height, name, rx = 0, ry = 0, rz = 0, segments = 20) => {
        emit(new THREE.CylinderGeometry(top, bottom, height, segments).toNonIndexed(), x, y, z, name, rx, ry, rz);
    };
    const ellipsoid = (x, y, z, a, b, c, name, ry = 0, rz = 0) => {
        emit(new THREE.SphereGeometry(1, 14, 9).scale(a, b, c).toNonIndexed(), x, y, z, name, 0, ry, rz);
    };
    const ring = (x, y, z, radius, width, name, rx = 0, ry = 0) => {
        emit(new THREE.TorusGeometry(radius, width, 8, 32).toNonIndexed(), x, y, z, name, rx, ry);
    };
    const rod = (a, b, radius, material) => {
        const start = new THREE.Vector3(...a);
        const end = new THREE.Vector3(...b);
        const vector = end.clone().sub(start);
        const rotation = new THREE.Quaternion().setFromUnitVectors(new THREE.Vector3(0, 1, 0), vector.clone().normalize());
        const midpoint = start.addScaledVector(vector, .5);
        const geometry = new THREE.CylinderGeometry(radius, radius, vector.length(), 10).toNonIndexed().applyQuaternion(rotation);
        emit(geometry, midpoint.x, midpoint.y, midpoint.z, material);
    };
    const contact = (x, z, w, d, y = .006) => {
        emit(new THREE.PlaneGeometry(w, d).toNonIndexed(), x, y, z, 'shadow', -Math.PI / 2);
    };
    function batch(name, draw) {
        const previous = group;
        group = new THREE.Group();
        group.name = name;
        root.add(group);
        draw();
        const result = group;
        group = previous;
        return result;
    }
    function finish() {
        for (const [parent, batch] of chunks) {
            for (const [name, shapes] of batch) {
                const geometry = mergeGeometries(shapes);
                shapes.forEach((shape) => shape.dispose());
                const mesh = new THREE.Mesh(geometry, mat[name]);
                mesh.castShadow = !['shadow', 'glass'].includes(name) && parent !== root;
                mesh.receiveShadow = !['shadow', 'glass'].includes(name);
                if (name === 'shadow') mesh.renderOrder = 1;
                if (name === 'glass') mesh.renderOrder = 2;
                parent.add(mesh);
            }
        }
        chunks.clear();
    }
    return { box, cyl, ellipsoid, ring, rod, contact, batch, finish };
}

function floor(a) {
    const { box } = a;
    box(0, -.23, 0, 9.16, .30, 7.76, 'stone', .045);
    box(0, -.42, 0, 9.2, .10, 7.8, 'edge', .035);
    box(0, -.075, 0, 8.99, .11, 7.57, 'walnut');
    const random = randomGenerator(730);
    for (let row = 0; row < 33; row++) {
        const z = -3.68 + row * .226;
        let x = -4.42;
        const end = (z < -.10 || z > .12) ? -.04 : .09;
        while (x < end - .012) {
            const width = Math.min(.45 + random() * 1.18, end - x);
            box(x + width / 2, -.025, z, Math.max(.005, width - .006), .05, .220, 'plank' + Math.floor(random() * 6));
            x += width;
        }
    }
    box(2.22, -.03, 0, 4.42, .05, 7.56, 'grout');
    for (let row = 0; row < 15; row++) {
        for (let col = 0; col < 9; col++) {
            const x = .26 + col * .49;
            const z = -3.53 + row * .505;
            box(x, -.018, z, .484, .036, .499, z < -.03 ? 'tile' : 'stone');
        }
    }
    box(0, -.012, 0, .052, .024, 7.56, 'brass');
}

function plant(a, x, y, z, scale = 1, pot = 'clay') {
    const { cyl, ellipsoid, rod } = a;
    cyl(x, y + .17 * scale, z, .21 * scale, .153 * scale, .34 * scale, pot);
    cyl(x, y + .34 * scale, z, .196 * scale, .196 * scale, .016 * scale, 'soil');
    for (let i = 0; i < 9; i++) {
        const angle = i * 2.39;
        const dx = Math.cos(angle) * (.17 + (i % 3) * .09) * scale;
        const dz = Math.sin(angle) * (.17 + (i % 3) * .09) * scale;
        const height = y + (.54 + (i % 5) * .075) * scale;
        rod([x, y + .33 * scale, z], [x + dx, height, z + dz], .008 * scale, 'darkLeaf');
        ellipsoid(x + dx, height, z + dz, .059 * scale, .186 * scale, .088 * scale, i % 2 ? 'leaf' : 'darkLeaf', angle, -.36 + i % 3 * .38);
    }
}

function indoorTree(a, x, z) {
    const { cyl, ellipsoid, rod, contact } = a;
    contact(x, z, .82, .75);
    cyl(x, .174, z, .215, .155, .348, 'clay');
    cyl(x, .342, z, .219, .219, .039, 'clay');
    cyl(x, .365, z, .189, .189, .007, 'soil');
    const trunk = [[x, .36, z], [x + .05, .94, z], [x - .04, 1.47, z + .06], [x - .11, 1.93, z + .03]];
    for (let i = 0; i < trunk.length - 1; i++) rod(trunk[i], trunk[i + 1], .026 - .005 * i, 'walnut');
    for (let i = 0; i < 11; i++) {
        const angle = i * 2.39;
        const y = 1.06 + i * .080;
        const reach = .28 + .055 * (i % 4);
        const xx = x + Math.cos(angle) * reach;
        const zz = z + Math.sin(angle) * reach;
        rod([x - .012, y - .09, z + .025], [xx, y, zz], .006, 'walnut');
        const leafLength = .16 + (i % 4) * .016;
        const leafWidth = .077 + (i % 3) * .013;
        const leafAngle = Math.PI / 2 - angle;
        ellipsoid(xx, y + .036, zz, leafWidth, .012, leafLength, i % 3 === 0 ? 'darkLeaf' : 'leaf', leafAngle, -.10 + i % 3 * .14);
        rod(
            [xx - Math.cos(angle) * leafLength * .70, y + .038, zz - Math.sin(angle) * leafLength * .70],
            [xx + Math.cos(angle) * leafLength * .84, y + .043, zz + Math.sin(angle) * leafLength * .84],
            .003, 'darkLeaf',
        );
    }
}

function diningChair(a, x, z, angle) {
    const { box, rod } = a;
    const transform = (lx, y, lz) => [x + lx * Math.cos(angle) + lz * Math.sin(angle), y, z - lx * Math.sin(angle) + lz * Math.cos(angle)];
    box(x, .435, z, .43, .075, .42, 'oak', .028, angle);
    box(x, .487, z, .38, .037, .368, 'linen', .018, angle);
    for (const xx of [-.171, .171]) {
        for (const zz of [-.161, .161]) {
            rod(transform(xx * 1.12, .015, zz * 1.24), transform(xx, .42, zz), .024, 'walnut');
        }
        rod(transform(xx, .43, -.169), transform(xx, .87, -.196), .025, 'walnut');
    }
    box(...transform(0, .806, -.193), .4, .146, .049, 'oak', .023, angle);
}

function kitchen(a) {
    const { box, cyl, ring, rod, contact } = a;
    contact(2.9, .53, 3.9, 1.5);
    contact(4.05, 1.23, .8, 2.3);
    contact(2.13, 2.62, 2.94, 1.63);

    // Built-in refrigerator, green base cabinets and pale-oak uppers.
    box(.88, 1.055, .46, .74, 2.11, .72, 'steel', .03);
    box(.88, 1.28, .84, .71, 1.62, .065, 'trim', .026);
    box(.88, .25, .84, .71, .42, .065, 'trim', .026);
    box(1.14, 1.21, .898, .035, .284, .028, 'brass', .01);
    box(.88, .388, .897, .28, .026, .036, 'brass', .01);
    box(2.60, .075, .47, 2.60, .15, .55, 'deep');
    box(2.60, .509, .47, 2.60, .72, .63, 'green', .012);
    for (const [index, x] of [1.61, 2.28, 2.95, 3.62].entries()) {
        box(x, .49, .80, .641, .69, .046, 'green', .012);
        box(x, .49, .826, .57, .59, .015, 'sage', .009);
        box(x, .745, .846, .17, .024, .025, 'brass', .01);
        if (index === 0) box(x, .565, .839, .59, .012, .018, 'deep', .004);
    }
    box(2.62, .908, .45, 2.71, .064, .77, 'white', .014);
    box(4.03, .503, 1.53, .64, .735, 2.14, 'green', .012);
    box(4.03, .074, 1.53, .55, .148, 2.14, 'deep');
    for (const z of [1.00, 1.54, 2.1]) {
        box(3.693, .50, z, .052, .716, .522, 'sage', .012);
        box(3.653, .737, z, .025, .022, .165, 'brass', .01);
    }
    box(4.005, .908, 1.44, .785, .064, 2.160, 'white', .016);
    box(2.63, .872, .805, 2.685, .016, .042, 'stone', .005);
    box(3.612, .872, 1.59, .04, .013, 1.82, 'stone', .004);
    box(4.03, .489, 2.615, .632, .741, .038, 'green', .011);
    box(4.03, .502, 2.638, .527, .617, .013, 'deep', .004);
    box(4.03, .502, 2.650, .507, .595, .019, 'green', .008);
    // A continuous cabinet back keeps the kitchen legible in cutaway views.
    box(2.79, 1.495, .091, 3.05, 1.19, .075, 'plaster', .009);
    box(2.79, 2.092, .09, 3.07, .03, .095, 'trim', .009);
    box(1.298, 1.48, .141, .042, 1.14, .13, 'oak', .007);
    box(4.297, 1.48, .141, .042, 1.14, .13, 'oak', .007);
    for (let row = 0; row < 5; row++) {
        for (let col = 0; col < 17; col++) {
            box(1.35 + col * .178, .994 + row * .102, .097, .170, .094, .028, (row + col) % 5 === 0 ? 'tile' : 'ivory');
        }
    }
    for (const x of [1.69, 2.42, 3.15, 3.88]) {
        box(x, 1.80, .235, .71, .56, .33, 'oak', .015);
        box(x, 1.80, .413, .688, .536, .032, 'oak', .012);
        box(x + .27, 1.64, .442, .026, .123, .023, 'brass', .01);
        box(x, 1.507, .252, .69, .015, .1, 'paper');
    }
    box(2.86, 1.46, .198, 2.77, .025, .285, 'oak', .009);
    box(2.86, 1.453, .296, 2.68, .009, .053, 'paper', .004);

    // Recessed bowl and tap are approximated with a dark interior and thin rim.
    box(4.026, .942, .676, .458, .015, .451, 'steel', .007);
    box(4.026, .953, .676, .39, .007, .372, 'edge', .017);
    box(4.026, .955, .676, .322, .007, .3, 'steel', .014);
    cyl(4.06, .963, .688, .035, .035, .010, 'black', 0, 0, 0, 14);
    const tap = [[4.29, .947, .67], [4.29, 1.17, .67], [4.24, 1.23, .67], [4.12, 1.23, .67], [4.067, 1.18, .67]];
    for (let i = 0; i < tap.length - 1; i++) rod(tap[i], tap[i + 1], .016, 'brass');
    ring(4.288, .947, .670, .034, .005, 'steel', -Math.PI / 2);
    for (const offset of [-.036, 0, .036]) {
        box(3.77, .944, .715 + offset, .105, .008, .007, 'steel', .002);
    }
    box(4.015, .949, 1.30, .51, .016, .46, 'black', .012);
    for (const [xx, zz] of [[3.88, 1.195], [4.13, 1.20], [3.89, 1.40], [4.13, 1.40]]) {
        ring(xx, .96, zz, .069, .004, 'steel', -Math.PI / 2);
    }
    box(4.04, 2.03, 1.3, .60, .09, .55, 'steel', .018);
    box(4.24, 2.23, 1.3, .24, .35, .25, 'steel', .009);

    // Dining zone with turned legs, a woven runner and a suspended opal light.
    box(2.13, .725, 2.64, 1.55, .07, .97, 'oak', .035);
    box(2.13, .666, 2.64, 1.36, .067, .81, 'walnut', .018);
    for (const x of [1.52, 2.74]) {
        for (const z of [2.30, 2.96]) {
            cyl(x, .34, z, .045, .032, .66, 'walnut');
        }
    }
    box(2.13, .763, 2.64, .32, .006, .92, 'linen', .002);
    diningChair(a, 1.84, 3.31, Math.PI);
    diningChair(a, 2.57, 3.31, Math.PI);
    diningChair(a, 3.03, 2.56, -Math.PI / 2);
    diningChair(a, 1.23, 2.63, Math.PI / 2);
    // The pendant's single cable continues to the open section cut.
    cyl(2.15, 2.50, 2.62, .011, .011, .34, 'brass');
    cyl(2.15, 2.244, 2.62, .083, .255, .208, 'sage');
    cyl(2.15, 2.136, 2.62, .252, .252, .014, 'ivory');
    cyl(2.15, 2.12, 2.62, .067, .067, .024, 'white');
}

function living(a) {
    const { box, cyl, ellipsoid, rod, contact } = a;
    box(-2.68, .014, 2.15, 3.04, .028, 2.52, 'rug', .014);
    for (const z of [.987, 3.30]) box(-2.68, .030, z, 2.93, .004, .025, 'ivory');
    contact(-3.82, 2.54, 1.32, 2.42, .033);
    contact(-2.47, 1.96, 1.62, 1.1, .033);
    for (const x of [-4.14, -3.43]) {
        for (const z of [1.59, 3.26]) cyl(x, .07, z, .034, .023, .14, 'walnut');
    }
    box(-3.83, .217, 2.43, .97, .29, 1.94, 'linen', .075);
    box(-4.195, .553, 2.43, .245, .62, 1.94, 'linen', .088);
    for (const z of [1.52, 3.34]) box(-3.81, .425, z, .96, .39, .24, 'linen', .068);
    for (const z of [1.83, 2.43, 3.03]) {
        box(-3.718, .389, z, .71, .153, .56, 'ivory', .052);
        box(-4.032, .655, z, .188, .46, .54, 'ivory', .071, 0, -.09);
        box(-3.714, .385, z, .715, .012, .563, 'linen', .006);
        rod([-3.90, .578, z - .199], [-3.90, .578, z + .199], .0045, 'linen');
    }
    box(-3.908, .620, 1.79, .20, .37, .34, 'green', .079, -.16, -.27);
    box(-3.937, .645, 3.15, .18, .36, .31, 'rose', .071, .18, -.3);
    box(-3.57, .485, 2.79, .52, .039, .25, 'sage', .018, -.09);
    box(-3.32, .462, 2.801, .09, .071, .248, 'sage', .024, -.07, -.48);
    for (let i = 0; i < 7; i++) rod([-3.278, .45, 2.702 + i * .032], [-3.256, .432, 2.702 + i * .032], .0034, 'ivory');
    for (const x of [-2.92, -2.03]) {
        for (const z of [1.64, 2.22]) cyl(x, .223, z, .032, .023, .41, 'walnut');
    }
    box(-2.46, .446, 1.95, 1.19, .068, .81, 'oak', .034);
    cyl(-3.30, .244, 1.24, .041, .078, .445, 'walnut');
    cyl(-3.30, .46, 1.24, .32, .31, .08, 'oak');
    cyl(-3.30, .037, 1.24, .212, .225, .048, 'walnut');
    box(-1.13, .299, 2.88, 1.70, .433, .37, 'oak', .024);
    box(-1.13, .532, 2.88, 1.72, .036, .374, 'walnut', .017);
    for (const x of [-1.71, -1.13, -.55]) {
        box(x, .303, 3.07, .53, .354, .034, 'oak', .012);
        box(x, .411, 3.098, .14, .022, .025, 'brass', .007);
    }
    cyl(-4.02, .054, .90, .19, .22, .08, 'brass');
    rod([-4.02, .085, .90], [-4.02, 1.60, .90], .022, 'brass');
    cyl(-4.02, 1.68, .90, .178, .26, .25, 'ivory');
    cyl(-4.02, 1.548, .90, .252, .252, .017, 'paper');
    plant(a, -3.44, .005, 3.51, .57, 'ivory');
    indoorTree(a, -3.68, .29);
    // Small ceramic composition set apart from the featured positions.
    cyl(-1.63, .641, 3.00, .043, .083, .16, 'clay', .06);
    for (const offset of [-1, 1]) {
        rod([-1.63, .685, 3], [-1.62 + .065 * offset, .89, 3.02], .006, 'darkLeaf');
        ellipsoid(-1.62 + .065 * offset, .89, 3.02, .033, .034, .035, 'ivory');
    }
}

function bedroom(a) {
    const { box, cyl, ellipsoid, contact, rod } = a;
    box(-2.65, .013, -2.12, 2.58, .026, 2.47, 'linen', .015);
    box(-2.65, .029, -1.02, 2.51, .004, .024, 'rug');
    contact(-2.57, -2.36, 2.37, 2.61, .030);
    box(-2.58, .227, -2.33, 1.80, .36, 2.24, 'oak', .039);
    box(-2.58, .409, -2.27, 1.75, .29, 2.09, 'white', .09);
    box(-2.58, .64, -3.44, 1.89, 1.14, .16, 'walnut', .033);
    box(-2.58, .786, -3.337, 1.73, .746, .07, 'linen', .032);
    for (const x of [-2.98, -2.16]) box(x, .592, -3.052, .72, .17, .45, 'ivory', .084, x < -2.6 ? -.09 : .06);
    box(-2.99, .685, -2.871, .385, .171, .346, 'rose', .075, -.15, -.12);
    box(-2.22, .679, -2.861, .405, .169, .338, 'linen', .074, .14, .08);
    box(-2.62, .66, -2.749, .42, .122, .19, 'green', .059, -.08);
    box(-2.57, .553, -2.045, 1.73, .13, 1.57, 'sage', .061);
    box(-3.425, .477, -2.021, .045, .273, 1.56, 'sage', .021);
    box(-1.716, .481, -2.021, .048, .271, 1.56, 'sage', .022);
    box(-2.57, .620, -1.51, 1.75, .041, .39, 'linen', .019);
    for (const x of [-3.09, -2.57, -2.02]) {
        ellipsoid(x, .612, -2.238, .215, .022, .415, 'sage', .15 - (x + 2.57) * .54, 0);
    }
    rod([-3.34, .609, -2.747], [-1.82, .609, -2.747], .008, 'linen');
    for (let i = 0; i < 9; i++) box(-3.24 + .167 * i, .645, -1.51, .012, .005, .34, 'ivory', .002);
    box(-2.915, .634, -1.425, .536, .028, .427, 'rose', .012, -.02);
    box(-2.915, .592, -1.207, .537, .104, .034, 'rose', .015, -.02);
    for (let i = 0; i < 10; i++) box(-3.143 + .050 * i, .531, -1.197, .013, .046, .018, 'linen', .004);
    box(-1.05, .308, -2.77, .542, .598, .48, 'oak', .024);
    box(-1.05, .63, -2.77, .57, .04, .49, 'walnut', .014);
    box(-1.05, .43, -2.519, .48, .223, .023, 'oak', .007);
    box(-1.05, .432, -2.495, .136, .016, .018, 'brass', .006);
    cyl(-.885, .672, -2.88, .069, .078, .042, 'brass');
    rod([-.885, .69, -2.88], [-.885, .945, -2.88], .013, 'brass');
    cyl(-.885, .965, -2.88, .091, .129, .15, 'ivory');
    box(-3.66, .30, -1.32, .65, .6, .47, 'oak', .027);
    box(-3.66, .622, -1.32, .646, .036, .48, 'walnut', .014);
    box(-3.66, .40, -1.076, .527, .24, .028, 'oak', .014);
    box(-3.67, .40, -1.055, .157, .019, .022, 'brass', .007);
    box(-3.18, .643, -.55, .44, .074, .39, 'oak', .023);
    for (const x of [-3.34, -3.01]) {
        for (const z of [-.68, -.42]) cyl(x, .31, z, .029, .022, .612, 'walnut');
    }
    box(-1.03, .435, -.63, .595, .058, .39, 'oak', .026);
    box(-1.03, .691, -.63, .618, .058, .39, 'oak', .027);
    for (const x of [-1.29, -.77]) {
        for (const z of [-.78, -.48]) rod([x, .017, z], [x, .717, z], .018, 'walnut');
    }
    box(-.42, 1.05, -2.9, .55, 2.10, 1.52, 'oak', .027);
    for (const z of [-3.39, -2.9, -2.41]) {
        box(-.708, 1.08, z, .038, 1.93, .472, 'oak', .011);
        box(-.737, 1.114, z - .163, .024, .25, .025, 'brass', .008);
    }
    plant(a, -3.9, 0, -.50, .56, 'clay');
}

function bathroom(a) {
    const { box, cyl, rod, ring, contact } = a;
    contact(3.91, -1.76, 1.35, 1.07);
    box(3.94, .462, -1.65, .63, .74, .98, 'sage', .026);
    box(3.592, .61, -1.65, .039, .317, .927, 'green', .016);
    box(3.592, .255, -1.65, .039, .304, .927, 'green', .016);
    box(3.559, .614, -1.65, .023, .021, .192, 'brass', .008);
    box(3.559, .255, -1.65, .023, .021, .192, 'brass', .008);
    box(3.91, .896, -1.65, .698, .068, 1.006, 'white', .020);
    cyl(3.91, .938, -1.847, .216, .204, .016, 'steel');
    cyl(3.91, .949, -1.847, .194, .193, .005, 'bathroom');
    cyl(3.91, .954, -1.847, .032, .032, .008, 'steel');
    rod([4.177, .93, -1.845], [4.177, 1.124, -1.845], .018, 'brass');
    rod([4.177, 1.124, -1.845], [4.030, 1.124, -1.845], .015, 'brass');
    // Mirror planes are placed explicitly in the YZ plane.
    box(4.189, 1.484, -1.652, .033, .68, .63, 'steel', .015);
    box(4.169, 1.484, -1.652, .008, .61, .56, 'bathroom', .004);
    box(4.163, 1.64, -1.74, .004, .255, .063, 'tile', .002);
    box(4.162, 1.60, -1.84, .004, .135, .039, 'ivory', .002);
    box(3.00, 1.096, -3.47, .81, .048, .42, 'oak', .017);
    box(3.00, 1.025, -3.65, .72, .095, .055, 'walnut', .015);
    // Walk-in shower base, glazing and brushed-metal fittings.
    box(3.84, .036, -3.03, .97, .071, 1.24, 'bathroom', .025);
    box(3.326, .060, -3.016, .038, .072, 1.23, 'stone', .014);
    box(3.326, 1.06, -3.29, .012, 1.92, .72, 'glass');
    rod([3.326, .08, -3.64], [3.326, 2.02, -3.64], .018, 'brass');
    rod([3.326, .08, -2.94], [3.326, 2.02, -2.94], .013, 'brass');
    rod([3.326, 2.02, -3.64], [3.326, 2.02, -2.94], .013, 'brass');
    rod([4.17, .84, -3.35], [4.17, 2.01, -3.35], .017, 'brass');
    rod([4.17, 2.01, -3.35], [3.91, 2.01, -3.35], .016, 'brass');
    cyl(3.91, 1.982, -3.35, .087, .089, .034, 'steel');
    ring(3.82, .075, -2.69, .038, .006, 'steel', -Math.PI / 2);
    box(2.81, .016, -1.42, .62, .032, .52, 'linen', .016);
    for (let i = 0; i < 11; i++) box(2.54 + i * .052, .034, -1.42, .007, .004, .44, 'ivory', .002);
    // Closed two-piece toilet and rail with layered hand towels.
    box(1.13, .64, -3.54, .43, .56, .24, 'white', .062);
    cyl(1.13, .177, -3.18, .153, .122, .354, 'white');
    box(1.13, .351, -3.18, .441, .209, .594, 'white', .104);
    box(1.13, .469, -3.17, .419, .046, .542, 'ivory', .023);
    cyl(1.13, .932, -3.536, .033, .033, .009, 'brass');
    rod([1.93, 1.21, -3.51], [2.42, 1.21, -3.51], .017, 'brass');
    box(2.16, 1.047, -3.498, .33, .346, .045, 'sage', .016);
    box(2.16, .958, -3.464, .308, .134, .022, 'ivory', .01);
}

function architecture(a) {
    const { box, cyl, rod, batch } = a;
    const height = 2.63;
    const wall = (axis, center, from, to, low = 0, high = height, material = 'plaster', thickness = .145) => {
        const span = (to - from);
        const middle = (to + from) / 2;
        if (axis === 'x') box(center, (high + low) / 2, middle, thickness, high - low, span, material);
        else box(middle, (high + low) / 2, center, span, high - low, thickness, material);
    };
    const skirting = (axis, center, from, to) => wall(axis, center, from, to, 0, .095, 'trim', .178);
    function window(axis, center, start, end, sill = .79, lintel = 2.14) {
        wall(axis, center, start, end, 0, sill);
        wall(axis, center, start, end, lintel, height);
        wall(axis, center, start, end, sill, sill + .065, 'trim', .229);
        wall(axis, center, start, end, lintel - .05, lintel, 'trim', .198);
        for (const point of [start + .025, (start + end) / 2, end - .025]) {
            wall(axis, center, point - .026, point + .026, sill, lintel, 'trim', .113);
        }
        wall(axis, center, start, end, sill + .068, lintel - .045, 'glass', .012);
    }
    function doorway(axis, center, from, to, rise = 2.05) {
        wall(axis, center, from, to, rise, height);
        for (const x of [from, to]) wall(axis, center, x - .038, x + .038, 0, rise + .023, 'oak', .192);
        wall(axis, center, from, to, rise - .03, rise + .025, 'oak', .193);
    }
    function curtains(start, end, top, bottom, textile) {
        rod([-4.287, top, start], [-4.287, top, end], .013, 'brass');
        for (const [origin, direction] of [[start + .018, 1], [end - .018, -1]]) {
            for (let i = 0; i < 7; i++) {
                const z = origin + direction * i * .037;
                const hem = bottom + Math.sin(i * .82) * .019;
                const x = -4.259 + (i % 2 ? .017 : -.018);
                box(x, (top + hem) / 2 - .041, z, .058, top - hem - .068, .047, textile, .018);
                if (i % 2 === 0) rod([-4.287, top + .005, z], [x, top - .069, z], .004, 'brass');
            }
        }
    }
    const left = batch('Tường phía tây', () => {
        wall('x', -4.43, -3.79, -2.92);
        window('x', -4.43, -2.92, -1.39, .84);
        wall('x', -4.43, -1.39, .54);
        window('x', -4.43, .54, 2.02, .83);
        wall('x', -4.43, 2.02, 3.79);
        skirting('x', -4.43, -3.79, 3.79);
        curtains(-3.02, -1.30, 2.28, .58, 'ivory');
        curtains(.44, 2.10, 2.25, .66, 'linen');
        box(-4.34, 1.51, -.82, .042, .61, .47, 'walnut', .019);
        box(-4.315, 1.51, -.82, .010, .55, .41, 'paper');
        box(-4.308, 1.47, -.82, .007, .34, .26, 'ivory');
        cyl(-4.301, 1.592, -.87, .065, .065, .005, 'rose', 0, 0, Math.PI / 2, 24);
        box(-4.302, 1.405, -.811, .008, .146, .208, 'sage', .002);
        box(-4.34, 1.49, 2.91, .038, .75, .85, 'oak', .018);
        box(-4.316, 1.49, 2.91, .013, .67, .77, 'paper', .005);
        box(-4.306, 1.41, 2.84, .008, .24, .40, 'sage', .004);
        box(-4.305, 1.55, 3.08, .008, .20, .22, 'rose', .004);
    });
    const right = batch('Tường phía đông', () => {
        wall('x', 4.43, -3.79, -.44);
        window('x', 4.43, -.44, 1.35, 1.04);
        wall('x', 4.43, 1.35, 3.79);
        skirting('x', 4.43, -3.79, 3.79);
    });
    const back = batch('Tường phía bắc', () => {
        wall('z', -3.73, -4.43, -4.02);
        window('z', -3.73, -4.02, -1.57, .89);
        wall('z', -3.73, -1.57, 1.36);
        window('z', -3.73, 1.36, 2.38, 1.48, 2.34);
        wall('z', -3.73, 2.38, 4.43);
        skirting('z', -3.73, -4.43, 4.43);
    });
    const front = batch('Tường phía nam và cửa vào', () => {
        wall('z', 3.73, -4.43, -3.59);
        window('z', 3.73, -3.59, -1.51, .68);
        wall('z', 3.73, -1.51, -.44);
        doorway('z', 3.73, -.44, .56, 2.21);
        wall('z', 3.73, .56, 1.41);
        window('z', 3.73, 1.41, 3.84, .83);
        wall('z', 3.73, 3.84, 4.43);
        skirting('z', 3.73, -4.43, -.44);
        skirting('z', 3.73, .56, 4.43);
        box(-.39, 1.095, 3.35, .049, 2.18, .74, 'oak', .013, -.15);
        cyl(-.34, .99, 3.07, .028, .028, .049, 'brass', 0, 0, Math.PI / 2);
    });
    const bedroomDivider = batch('Vách phòng ngủ', () => {
        wall('z', -.015, -4.43, -2.09);
        doorway('z', -.015, -2.09, -1.20);
        wall('z', -.015, -1.20, -.09);
        skirting('z', -.015, -4.43, -2.09);
        skirting('z', -.015, -1.20, -.09);
    });
    const bathroomDivider = batch('Vách phòng tắm', () => {
        doorway('z', -.015, .06, .99);
        wall('z', -.015, .99, 4.43);
        skirting('z', -.015, .99, 4.43);
    });
    const middle = batch('Vách ngăn phía bắc', () => {
        wall('x', -.065, -3.73, -1.12);
        doorway('x', -.065, -1.12, -.18);
        wall('x', -.065, -.18, -.015);
        skirting('x', -.065, -3.73, -1.12);
    });
    const cutaway = batch('Vách thấp ở góc nhìn tổng quan', () => {
        function segment(axis, center, from, to) {
            wall(axis, center, from, to, 0, .35);
            wall(axis, center, from, to, .35, .385, 'trim', .164);
            skirting(axis, center, from, to);
        }
        segment('z', -.015, -4.43, -2.09);
        segment('z', -.015, -1.20, -.09);
        segment('z', -.015, .99, 4.43);
        segment('x', -.065, -3.73, -1.12);
        segment('x', -.065, -.18, -.015);
    });

    return function updateWalls(camera, target) {
        const { x, y, z } = camera.position;
        left.visible = x > -4.36;
        right.visible = x < 4.36;
        back.visible = z > -3.61;
        front.visible = z < 3.61;
        const focus = target ?? { x: 0, y: 0, z: 0 };
        const overview = Math.abs(focus.x) < 1 && Math.abs(focus.z) < 1;
        const bedroomFocused = focus.z < -.35 && focus.x < -.45;
        const bathroomFocused = focus.z < -.35 && focus.x > .45;
        const crosses = (a, b, plane) => (a - plane) * (b - plane) < 0;
        const rayHeight = (start, end, plane) => y + (focus.y - y) * ((plane - start) / (end - start));
        const blocksNorth = crosses(z, focus.z, -.015) && rayHeight(z, focus.z, -.015) < height + .12;
        cutaway.visible = overview;
        bedroomDivider.visible = !overview && !bedroomFocused && (!blocksNorth || focus.x > .03);
        bathroomDivider.visible = !overview && !bathroomFocused && (!blocksNorth || focus.x < -.03);
        middle.visible = !overview && (!crosses(x, focus.x, -.065) || rayHeight(x, focus.x, -.065) > height + .12);
    };
}

export function buildApartment(scene, redraw) {
    const a = atelier(scene, redraw);
    floor(a);
    const updateWalls = architecture(a);
    a.batch('Bếp và bàn ăn', () => kitchen(a));
    a.batch('Phòng khách', () => living(a));
    a.batch('Phòng ngủ', () => bedroom(a));
    a.batch('Phòng tắm', () => bathroom(a));
    a.finish();

    return { anchors, updateWalls };
}
