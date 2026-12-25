// Affiche le prix et les magasins de la taille choisie.
const info = document.getElementById('in-store');
const price = document.getElementById('price');
function show() {
    const choice = document.querySelector('input[name=variant_id]:checked');
    if (!choice || !info) return;
    price.textContent = choice.dataset.price;
    info.textContent = `${info.dataset.label} ${choice.dataset.stores}`;
}
document.querySelectorAll('input[name=variant_id]').forEach((input) => input.addEventListener('change', show));
show();
