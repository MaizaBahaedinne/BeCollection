// Aperçu d'un article personnalisé.
const stage = document.querySelector('.stage');
const zone = stage.querySelector('.zone');
const art = stage.querySelector('.art');
const img = art.querySelector('img');
const text = art.querySelector('span');
const form = document.querySelector('form.for-you');

// Le texte prend la largeur choisie, sans dépasser la moitié de la zone en hauteur.
function fit() {
    const width = (zone.clientWidth * art.dataset.width) / 100;
    img.style.maxHeight = `${(zone.clientHeight * (text.textContent ? 0.65 : 1) * art.dataset.width) / 100}px`;
    text.style.fontSize = '100px';
    const size = text.offsetWidth ? (100 * width) / text.offsetWidth : 0;
    text.style.fontSize = `${Math.min(size, zone.clientHeight * 0.4)}px`;
}

if (form) {
    const field = form.elements;
    const file = field.image;
    let url = null;

    const draw = () => {
        const variant = form.querySelector('[name=variant_id]:checked');
        const motif = form.querySelector('[name=motif_id]:checked');
        const src = url ?? (motif?.value ? motif.parentElement.querySelector('img').src : null);
        stage.style.color = variant?.dataset.hex ?? '#000000';
        stage.querySelector('use').setAttribute('href', `#${stage.dataset.shape}${field.side.value === 'back' ? '-back' : ''}`);
        img.hidden = !src;
        if (src && img.src !== src) img.src = src;
        if (!src) img.removeAttribute('src');
        text.textContent = field.text.value;
        text.className = `f-${field.font.value}`;
        text.style.color = field.text_color.value;
        art.dataset.width = field.width.value;
        art.style.left = `${field.x.value}%`;
        art.style.top = `${field.y.value}%`;
        art.style.width = `${field.width.value}%`;
        fit();
        // La police choisie peut arriver après le premier dessin.
        const style = getComputedStyle(text);
        document.fonts.load(`${style.fontWeight} 20px ${style.fontFamily}`, text.textContent || 'a').then(fit);
    };

    const dropFile = () => {
        if (url) URL.revokeObjectURL(url);
        url = null;
    };

    file.addEventListener('change', () => {
        const chosen = file.files[0];
        dropFile();
        const bad = chosen && (chosen.size > 10 * 1024 * 1024 || !file.accept.split(',').includes(chosen.type));
        file.setCustomValidity(bad ? file.dataset.error : '');
        if (bad) file.reportValidity();
        field.rights.required = Boolean(chosen);
        if (chosen && !bad) {
            url = URL.createObjectURL(chosen);
            const none = form.querySelector('[name=motif_id][value=""]');
            if (none) none.checked = true;
        }
        draw();
    });

    form.addEventListener('change', (e) => {
        // Un motif remplace la photo, et l'inverse.
        if (e.target.name === 'motif_id' && e.target.value) {
            dropFile();
            file.value = '';
            file.setCustomValidity('');
            field.rights.required = false;
        }
        if (e.target !== file) draw();
    });
    form.addEventListener('input', (e) => e.target !== file && draw());

    let grab = null;
    art.addEventListener('pointerdown', (e) => {
        grab = { px: e.clientX, py: e.clientY, x: +field.x.value, y: +field.y.value };
        art.setPointerCapture(e.pointerId);
    });
    art.addEventListener('pointermove', (e) => {
        if (!grab) return;
        field.x.value = Math.round(grab.x + ((e.clientX - grab.px) / zone.clientWidth) * 100);
        field.y.value = Math.round(grab.y + ((e.clientY - grab.py) / zone.clientHeight) * 100);
        draw();
    });
    ['pointerup', 'pointercancel'].forEach((name) => art.addEventListener(name, () => (grab = null)));
    draw();
}

document.fonts.ready.then(fit);
new ResizeObserver(fit).observe(zone);
