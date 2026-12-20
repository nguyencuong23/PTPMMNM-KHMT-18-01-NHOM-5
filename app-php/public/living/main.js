import {openProduct, closeProduct} from './panel.js';

const root = document.querySelector('#living-space');
const get = s => root.querySelector(s);
const rooms = [...root.querySelectorAll('[data-room]')];
const status = get('.ls-status');
const list = get('#room-list');
const items = window.livingItems;
let scene, room = 'all', previousRoom, selected, suspended = false;

function setRoom(key) {
    room = key;
    for (const tab of rooms) tab.setAttribute('aria-pressed', tab.dataset.room === room);
    for (const group of list.querySelectorAll('[data-group]')) group.hidden = key !== 'all' && group.dataset.group !== key;
    const count = items.filter(item => key === 'all' || item.room === key).length;
    get('.ls-list-link').textContent = 'Xem sản phẩm (' + count + ') ↓';
    get('.ls-list-head span').textContent = key === 'all' ? '' : '· ' + get('[data-room="'+key+'"]').textContent;
}
function select(item) {
    if (!selected) previousRoom = room;
    selected = item;
    setRoom(item.room);
    openProduct(item);
    scene?.focus(item);
}
for (const tab of rooms) tab.onclick = () => {
    closeProduct();
    scene?.related([]);
    setRoom(tab.dataset.room);
    scene?.visit(room);
};
document.addEventListener('living:select', e => select(e.detail));
const pairs = get('.ls-pairs');
document.addEventListener('living:related', e => {
    const codes = e.detail;
    scene?.related(codes);
    pairs.hidden = !codes.length;
    pairs.onclick = () => {
        const target = items.find(i => codes.includes(i.code));
        if (!target) return;
        closeProduct();
        setRoom(target.room);
        scene?.visit(target.room);
        scene?.related(codes);
    };
});
document.addEventListener('living:close', () => {
    selected = null;
    setRoom(previousRoom);
    scene?.restore();
});
list.addEventListener('click', e => {
    const a = e.target.closest('[data-code]');
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return;
    e.preventDefault();
    root.scrollIntoView({behavior:'instant'});
    select(items.find(i => i.code === a.dataset.code));
});
const header = document.querySelector('.mp-header');
new ResizeObserver(() => root.style.setProperty('--ls-top',header.offsetHeight+'px')).observe(header);
const full = get('[data-tool=full]');
full.hidden = !document.fullscreenEnabled;
full.onclick = async () => {
    if (document.fullscreenElement) await document.exitFullscreen();
    else await root.requestFullscreen();
};
document.addEventListener('fullscreenchange', () => {
    full.setAttribute('aria-pressed', !!document.fullscreenElement);
    root.scrollIntoView({behavior:'instant'});
});
get('[data-tool=home]').onclick = () => get('[data-room=all]').click();
get('[data-tool=in]').onclick = () => scene?.zoom(1.25);
get('[data-tool=out]').onclick = () => scene?.zoom(.8);
for (const [selector,action] of [['[data-tool=pins]','pins'],['.ls-lite','lite']]) {
    const button = get(selector);
    button.onclick = () => {
        const on = button.getAttribute('aria-pressed') !== 'true';
        button.setAttribute('aria-pressed',on);
        scene?.[action](on);
    };
}
function fallback() {
    scene?.dispose();
    scene = null;
    root.classList.add('ls-failed');
    status.hidden = false;
    status.querySelector('p').textContent = 'Không tải được căn hộ 3D. Bạn vẫn có thể chọn phòng và xem danh sách sản phẩm bên dưới.';
    status.querySelector('button').hidden = false;
    status.querySelector('button').onclick = () => location.reload();
}
async function start() {
    status.hidden = false;
    try {
        const {createScene} = await import('./scene.js');
        if (suspended) return;
        scene = createScene(root, items, select);
        scene.visit(room, true);
        scene.pins(get('[data-tool=pins]').getAttribute('aria-pressed') === 'true');
        if (selected) scene.focus(selected);
        status.hidden = true;
    } catch (error) {
        console.error(error);
        fallback();
    }
}
get('canvas').addEventListener('webglcontextlost', fallback, {once:true});
window.addEventListener('pagehide', () => {
    suspended = true;
    scene?.dispose();
    scene = null;
});
window.addEventListener('pageshow', event => {
    if (!event.persisted) return;
    suspended = false;
    if (!root.classList.contains('ls-failed')) start();
});
const requested = new URLSearchParams(location.search).get('sku');
const returning = items.find(i => i.code === requested);
if (returning) select(returning);
start();
