// Mur de photos : la photo survolée ou atteinte au clavier s'ouvre.
const wall = document.querySelector('.wall');
wall?.querySelectorAll('a').forEach((panel) => {
    const open = () => {
        wall.querySelector('.open')?.classList.remove('open');
        panel.classList.add('open');
    };
    panel.addEventListener('pointerenter', (e) => e.pointerType === 'mouse' && open());
    panel.addEventListener('focus', open);
});

// Menu : transparent sur la photo, blanc ensuite.
const header = document.querySelector('header.over');
if (header && wall) {
    new IntersectionObserver(([entry]) => header.classList.toggle('over', entry.isIntersecting), { rootMargin: '-80px 0px 0px' }).observe(wall);
}

// Pied de page : le « e » du logo roule jusqu'à sa place, une seule fois.
const mark = document.querySelector('footer .be');
if (mark) {
    mark.classList.add('wait');
    const seen = new IntersectionObserver(([entry]) => {
        if (entry.isIntersecting) {
            mark.classList.replace('wait', 'roll');
            seen.disconnect();
        }
    }, { threshold: 0.35 });
    seen.observe(mark);
}
