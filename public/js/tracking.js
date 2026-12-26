// Mesure d'audience : rien n'est chargé sans l'accord du visiteur.
(() => {
    const config = JSON.parse(document.getElementById('tracking').textContent);
    const banner = document.getElementById('consent');
    const KEY = 'be_consent';
    const DAYS = 180;
    const META = { view_item: 'ViewContent', add_to_cart: 'AddToCart', begin_checkout: 'InitiateCheckout', purchase: 'Purchase', generate_lead: 'Lead', sign_up: 'CompleteRegistration' };

    const read = () => {
        try {
            const saved = JSON.parse(localStorage.getItem(KEY));
            return saved && Date.now() - saved.time < DAYS * 864e5 ? saved.answer : null;
        } catch {
            return null;
        }
    };
    const script = (src) => {
        const node = document.createElement('script');
        node.async = true;
        node.src = src;
        document.head.append(node);
    };
    // Une page de suivi a un lien secret : son adresse n'est jamais transmise.
    const address = config.private ? config.url : location.href;

    function google(id) {
        window.dataLayer = window.dataLayer || [];
        window.gtag = function () {
            window.dataLayer.push(arguments);
        };
        gtag('js', new Date());
        gtag('config', id, { page_location: address });
        config.events.forEach(([name, data]) => gtag('event', name, data));
        script(`https://www.googletagmanager.com/gtag/js?id=${id}`);
    }

    function metaData(data) {
        if (!data.items) return {};
        return { currency: data.currency, value: data.value, content_type: 'product', content_ids: data.items.map((item) => item.item_id), contents: data.items.map((item) => ({ id: item.item_id, quantity: item.quantity })) };
    }

    function meta(id) {
        const events = [['PageView', {}], ...config.events.filter(([name]) => META[name]).map(([name, data]) => [META[name], metaData(data)])];
        if (config.private) {
            // Le script de Meta lit l'adresse complète : ici, une simple image avec l'adresse sans secret.
            events.forEach(([name, data]) => {
                const query = new URLSearchParams({ id, ev: name, dl: address, noscript: '1' });
                Object.entries(data).forEach(([key, value]) => query.set(`cd[${key}]`, typeof value === 'object' ? JSON.stringify(value) : value));
                new Image().src = `https://www.facebook.com/tr?${query}`;
            });
            return;
        }
        const fbq = (window.fbq = function () {
            fbq.callMethod ? fbq.callMethod(...arguments) : fbq.queue.push(arguments);
        });
        window._fbq = fbq;
        Object.assign(fbq, { push: fbq, loaded: true, version: '2.0', queue: [] });
        // Pas de lecture automatique des boutons et des formulaires.
        fbq('set', 'autoConfig', false, id);
        fbq('init', id);
        events.forEach(([name, data]) => fbq('track', name, data));
        script('https://connect.facebook.net/fr_FR/fbevents.js');
    }

    const start = () => {
        if (config.ga) google(config.ga);
        if (config.meta) meta(config.meta);
    };

    banner.addEventListener('click', (e) => {
        const answer = e.target.dataset.answer;
        if (!answer) return;
        const before = read();
        localStorage.setItem(KEY, JSON.stringify({ answer, time: Date.now() }));
        banner.hidden = true;
        if (answer === 'yes' && before !== 'yes') start();
        if (answer === 'no' && before === 'yes') {
            document.cookie.split(';').map((c) => c.split('=')[0].trim()).filter((name) => /^(_ga|_fb)/.test(name)).forEach((name) => {
                ['', `;domain=.${location.hostname.replace(/^www\./, '')}`].forEach((domain) => (document.cookie = `${name}=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/${domain}`));
            });
            location.reload();
        }
    });
    document.getElementById('consent-open')?.addEventListener('click', () => {
        banner.hidden = false;
        banner.querySelector('button').focus();
    });

    const answer = read();
    if (answer === 'yes') start();
    if (!answer) banner.hidden = false;
})();
