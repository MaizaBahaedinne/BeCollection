// For You : dessine les éléments sur la maquette et fait tourner l'atelier.
// Unités : la zone fait toujours 1000 de large, quelle que soit la taille de l'écran.
const NS = 'http://www.w3.org/2000/svg';
const SHAPES = {
    circle: 'M50 0a50 50 0 1 0 .01 0Z',
    square: 'M0 0H100V100H0Z',
    triangle: 'M50 4 L100 94 H0Z',
    star: 'M50 0 L62 37 L100 37 L69 59 L81 96 L50 73 L19 96 L31 59 L0 37 L38 37Z',
    heart: 'M50 92 C-28 40 14 -14 50 22 C86 -14 128 40 50 92Z',
    bolt: 'M62 0 L14 56 H44 L34 100 L86 40 H54Z',
    ring: 'M50 0a50 50 0 1 0 .01 0Z M50 16a34 34 0 1 1 -.01 0Z',
    bar: 'M0 42H100V58H0Z',
};
const el = (name, attributes = {}) => {
    const node = document.createElementNS(NS, name);
    Object.entries(attributes).forEach(([key, value]) => node.setAttribute(key, value));
    return node;
};

function drawLayer(layer) {
    const group = el('g', { transform: `translate(${layer.x} ${layer.y}) rotate(${layer.angle})` });
    if (layer.type === 'text') {
        const text = el('text', { class: `f-${layer.font}`, fill: layer.color, 'text-anchor': 'middle', 'dominant-baseline': 'central', style: `font-size:${layer.size}px` });
        text.textContent = layer.text;
        group.append(text);
    } else if (layer.type === 'shape') {
        group.append(el('path', { d: SHAPES[layer.shape], fill: layer.color, 'fill-rule': 'evenodd', transform: `scale(${layer.size / 100}) translate(-50 -50)` }));
    } else {
        const height = layer.size / layer.ratio;
        group.append(el('image', { href: layer.src, x: -layer.size / 2, y: -height / 2, width: layer.size, height, preserveAspectRatio: 'none' }));
    }
    return group;
}

document.querySelectorAll('.stage:not(.editing)').forEach((stage) => {
    const layers = JSON.parse(stage.dataset.layers).filter((layer) => layer.side === stage.dataset.side);
    stage.querySelector('.art').append(...layers.map(drawLayer));
});

const form = document.querySelector('form.for-you');
if (form) studio(form);

function studio(form) {
    const $ = (selector) => form.querySelector(selector);
    const stages = [...form.querySelectorAll('.stage')];
    const panel = $('.edit');
    const rights = $('.rights');
    let layers = [];
    let current = null;
    let side = 'front';

    const stage = () => stages.find((s) => s.dataset.side === side);
    const art = () => stage().querySelector('.art');
    const boxHeight = () => art().viewBox.baseVal.height;

    function draw() {
        stages.forEach((s) => {
            s.hidden = s.dataset.side !== side;
            s.style.color = $('[name=color_id]:checked')?.dataset.hex ?? '#000000';
        });
        const nodes = layers.filter((layer) => layer.side === side).map((layer) => {
            const node = drawLayer(layer);
            node.layer = layer;
            return node;
        });
        art().replaceChildren(...nodes);
        // Une surface invisible rend les textes fins faciles à toucher.
        nodes.forEach((node) => {
            const box = node.getBBox();
            node.prepend(el('rect', { x: box.x, y: box.y, width: box.width, height: box.height, fill: 'transparent' }));
        });
        frame(nodes.find((node) => node.layer === current));
        rights.hidden = !layers.some((layer) => layer.type === 'image');
        $('#rights').required = !rights.hidden;
    }

    function frame(node) {
        const handles = stage().querySelector('.handles');
        handles.replaceChildren();
        if (!node) return;
        const box = node.getBBox();
        const unit = 1000 / art().getBoundingClientRect().width;
        const group = el('g', { transform: node.getAttribute('transform') });
        const pad = 6 * unit;
        group.append(
            el('rect', { x: box.x - pad, y: box.y - pad, width: box.width + 2 * pad, height: box.height + 2 * pad, fill: 'none', stroke: '#fff', 'stroke-width': 3 * unit }),
            el('rect', { x: box.x - pad, y: box.y - pad, width: box.width + 2 * pad, height: box.height + 2 * pad, fill: 'none', stroke: '#000', 'stroke-width': unit }),
            el('circle', { class: 'grip', cx: box.x + box.width + pad, cy: box.y + box.height + pad, r: 20 * unit, fill: 'transparent' }),
            el('rect', { x: box.x + box.width + pad - 7 * unit, y: box.y + box.height + pad - 7 * unit, width: 14 * unit, height: 14 * unit, fill: '#fff', stroke: '#000', 'stroke-width': 2 * unit }),
        );
        handles.append(group);
    }

    function select(layer) {
        current = layer;
        panel.hidden = !layer;
        if (layer) {
            panel.querySelectorAll('[data-for]').forEach((part) => (part.hidden = !part.dataset.for.split(' ').includes(layer.type)));
            if (layer.type === 'text') {
                $('#l-text').value = layer.text;
                $(`[name=l-font][value=${layer.font}]`).checked = true;
            }
            if (layer.color) $('#l-color').value = layer.color;
            sync();
        }
        draw();
    }

    function sync() {
        $('#l-size').value = current.size;
        $('#l-angle').value = current.angle;
    }

    function add(layer) {
        if (layers.length >= 15) return;
        $('#design-error').hidden = true;
        const added = { side, x: 500, y: Math.round(boxHeight() / 2), angle: 0, ...layer };
        layers.push(added);
        select(added);
    }

    // Une couleur qui se voit sur l'article choisi.
    function contrast() {
        const [r, g, b] = getComputedStyle(stage()).color.match(/\d+/g).map(Number);
        return stage().querySelector(':scope > img') || r * 0.3 + g * 0.6 + b * 0.1 > 140 ? '#000000' : '#ffffff';
    }

    const fail = (selector, message) => {
        const node = $(selector);
        node.textContent = message;
        node.hidden = false;
    };

    function addPicture(src, extra) {
        const probe = new Image();
        probe.onload = () => {
            const ratio = Math.min(50, Math.max(0.02, probe.naturalWidth / probe.naturalHeight || 1));
            add({ src, ratio, size: Math.round(Math.min(600, boxHeight() * 0.7 * ratio)), ...extra });
        };
        probe.onerror = () => fail('#design-error', form.dataset.image);
        probe.src = src;
    }

    // Icônes des formes : les mêmes tracés que sur la maquette.
    form.querySelectorAll('[data-shape]').forEach((button) => {
        const icon = el('svg', { viewBox: '0 0 100 100', 'aria-hidden': 'true' });
        icon.append(el('path', { d: SHAPES[button.dataset.shape], fill: 'currentColor', 'fill-rule': 'evenodd' }));
        button.append(icon);
    });

    form.addEventListener('click', (e) => {
        const button = e.target.closest('button[type=button]');
        if (!button) return;
        const { add: kind, act, shape, motif } = button.dataset;
        if (kind === 'text') {
            add({ type: 'text', text: $('#l-text').dataset.default, font: 'bloc', color: contrast(), size: 180 });
            $('#l-text').focus({ preventScroll: true });
            $('#l-text').select();
        }
        if (kind === 'shape') add({ type: 'shape', shape, color: contrast(), size: Math.round(Math.min(350, boxHeight() * 0.6)) });
        if (kind === 'motif') addPicture(button.querySelector('img').src, { type: 'motif', motif: +motif });
        if (act) change(act);
    });

    function change(act) {
        const at = layers.indexOf(current);
        if (at < 0) return;
        if (act === 'delete') {
            layers.splice(at, 1);
            return select(null);
        }
        if (act === 'copy') return add({ ...current, x: current.x + 60, y: current.y + 60 });
        if (act === 'center') Object.assign(current, { x: 500, y: Math.round(boxHeight() / 2) });
        if (act === 'up' || act === 'down') {
            // Avant ou arrière parmi les éléments du même côté.
            const step = act === 'up' ? 1 : -1;
            let to = at + step;
            while (layers[to] && layers[to].side !== side) to += step;
            if (layers[to]) [layers[at], layers[to]] = [layers[to], layers[at]];
        }
        draw();
    }

    $('#picture').addEventListener('change', (e) => {
        const file = e.target.files[0];
        e.target.value = '';
        if (!file) return;
        const files = new Set(layers.filter((layer) => layer.file).map((layer) => layer.file));
        if (file.size > 10 * 1024 * 1024 || !e.target.accept.split(',').includes(file.type) || files.size >= 3) return fail('#design-error', form.dataset.image);
        addPicture(URL.createObjectURL(file), { type: 'image', file });
    });

    form.addEventListener('input', (e) => {
        if (current) {
            if (e.target.id === 'l-text') current.text = e.target.value;
            if (e.target.id === 'l-color') current.color = e.target.value;
            if (e.target.id === 'l-size') current.size = +e.target.value;
            if (e.target.id === 'l-angle') current.angle = +e.target.value;
            if (e.target.name === 'l-font') {
                current.font = e.target.value;
                document.fonts.load(`${e.target.value === 'plume' ? 700 : 400} 20px ${{ bloc: 'Alexandria', affiche: 'Lalezar', plume: "'Aref Ruqaa'" }[e.target.value]}`, current.text || 'a').then(draw);
            }
        }
        if (e.target.name === 'view') {
            side = e.target.value;
            return select(null);
        }
        draw();
    });

    // Glisser déplace ; la poignée agrandit et tourne.
    let grab = null;
    const point = (e) => {
        const rect = art().getBoundingClientRect();
        const unit = 1000 / rect.width;
        return { x: (e.clientX - rect.left) * unit, y: (e.clientY - rect.top) * unit };
    };
    const polar = (p) => ({ length: Math.hypot(p.x - current.x, p.y - current.y), angle: (Math.atan2(p.y - current.y, p.x - current.x) * 180) / Math.PI });
    const clamp = (value, min, max) => Math.round(Math.min(max, Math.max(min, value)));

    stages.forEach((s) => {
        s.addEventListener('pointerdown', (e) => {
            const grip = e.target.closest('.grip');
            const node = e.target.closest('.art g');
            if (!grip) select(node?.layer ?? null);
            if (!current) return;
            const start = point(e);
            grab = { grip, start, layer: { ...current }, polar: polar(start) };
            s.setPointerCapture(e.pointerId);
        });
        s.addEventListener('pointermove', (e) => {
            if (!grab) return;
            const now = point(e);
            if (grab.grip) {
                const { length, angle } = polar(now);
                current.size = clamp((grab.layer.size * length) / Math.max(1, grab.polar.length), 20, 1500);
                let turned = grab.layer.angle + angle - grab.polar.angle;
                turned = ((turned + 540) % 360) - 180;
                // Aimanté aux angles droits.
                const right = Math.round(turned / 90) * 90;
                current.angle = clamp(Math.abs(turned - right) < 5 ? right : turned, -180, 180);
                sync();
            } else {
                current.x = clamp(grab.layer.x + now.x - grab.start.x, 0, 1000);
                current.y = clamp(grab.layer.y + now.y - grab.start.y, 0, boxHeight());
            }
            draw();
        });
        ['pointerup', 'pointercancel'].forEach((name) => s.addEventListener(name, () => (grab = null)));
        s.addEventListener('keydown', (e) => {
            const move = { ArrowLeft: [-10, 0], ArrowRight: [10, 0], ArrowUp: [0, -10], ArrowDown: [0, 10] }[e.key];
            if (e.key === 'Enter') {
                // Entrée passe d'un élément à l'autre.
                e.preventDefault();
                const here = layers.filter((layer) => layer.side === side);
                return select(here[(here.indexOf(current) + 1) % here.length] ?? null);
            }
            if (!current) return;
            if (e.key === 'Delete' || e.key === 'Backspace') change('delete');
            else if (move) {
                current.x = clamp(current.x + move[0], 0, 1000);
                current.y = clamp(current.y + move[1], 0, boxHeight());
                draw();
            } else return;
            e.preventDefault();
        });
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        form.querySelectorAll('#design-error, #form-error').forEach((node) => (node.hidden = true));
        form.querySelectorAll('[id$="-info"] .error').forEach((node) => node.remove());
        const kept = layers.filter((layer) => layer.type !== 'text' || layer.text.trim());
        if (!kept.length) {
            fail('#design-error', form.dataset.empty);
            return $('#design-error').scrollIntoView({ block: 'center' });
        }
        const data = new FormData(form);
        ['view', 'l-font'].forEach((name) => data.delete(name));
        const files = [...new Set(kept.filter((layer) => layer.file).map((layer) => layer.file))];
        files.forEach((file) => data.append('images[]', file));
        data.set('design', JSON.stringify(kept.map(({ src, file, ...layer }) => (file ? { ...layer, file: files.indexOf(file) } : layer))));

        const button = $('.btn');
        button.disabled = true;
        try {
            const response = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
            const answer = await response.json();
            if (response.ok) return location.assign(answer.url);
            if (response.status !== 422) throw new Error(response.status);
            Object.entries(answer.errors).forEach(([name, [message]]) => {
                const info = form.querySelector(`[id="${name}-info"]`);
                if (!info) return fail('#form-error', message);
                const strong = document.createElement('strong');
                strong.className = 'error';
                strong.textContent = message;
                info.prepend(strong);
            });
            form.querySelector('.error:not([hidden])')?.scrollIntoView({ block: 'center' });
        } catch {
            fail('#form-error', form.dataset.failed);
        }
        button.disabled = false;
    });

    new ResizeObserver(draw).observe($('.preview'));
    document.fonts.ready.then(draw);
    draw();
}
