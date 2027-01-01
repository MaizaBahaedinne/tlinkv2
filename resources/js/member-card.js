// Carte de membre : le QR code est demandé au serveur et renouvelé toutes les 30 secondes (une capture d'écran devient vite inutile).
import QRCode from 'qrcode';

document.querySelectorAll('[data-card]').forEach((card) => {
    const url = card.getAttribute('data-code-url');
    const qr = card.querySelector('[data-card-qr]');
    const large = card.querySelector('[data-card-qr-large]');
    const bar = card.querySelector('[data-card-bar]');
    const countdown = card.querySelector('[data-card-countdown]');
    const seconds = card.querySelectorAll('[data-card-seconds]');
    const messages = card.querySelectorAll('[data-card-status], [data-card-status-large]');
    const openButton = card.querySelector('[data-card-open]');
    const dialog = card.querySelector('[data-card-dialog]');
    let timer = null;
    let ticker = null;
    let wakeLock = null;

    // Seuls les problèmes sont annoncés : le décompte ne doit pas être lu chaque seconde par un lecteur d'écran.
    const say = (text) => messages.forEach((message) => {
        if (message.textContent !== text) message.textContent = text;
    });

    const count = (duration) => {
        const end = Date.now() + duration * 1000;
        const tick = () => {
            const left = Math.max(0, Math.ceil((end - Date.now()) / 1000));
            seconds.forEach((node) => {
                node.textContent = String(left);
            });
        };
        clearInterval(ticker);
        tick();
        ticker = setInterval(tick, 500);
        countdown.hidden = false;

        bar.style.transition = 'none';
        bar.style.transform = `scaleX(${Math.min(1, duration / 30)})`;
        void bar.offsetWidth;
        bar.style.transition = `transform ${duration}s linear`;
        bar.style.transform = 'scaleX(0)';
    };

    const draw = async (code) => {
        // Marge de 4 modules : le minimum demandé par la norme pour une lecture fiable.
        const svg = await QRCode.toString(code, { type: 'svg', margin: 4, errorCorrectionLevel: 'M', color: { dark: '#0f172a', light: '#ffffff' } });
        [qr, large].forEach((target) => {
            target.innerHTML = svg;
            target.classList.remove('p-2');
            const node = target.querySelector('svg');
            node.setAttribute('role', 'img');
            node.setAttribute('aria-label', 'QR code de ta carte de membre');
            node.style.width = '100%';
            node.style.height = 'auto';
        });
    };

    const refresh = async () => {
        clearTimeout(timer);

        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
            const data = await response.json();

            if (!data.valid) {
                clearInterval(ticker);
                countdown.hidden = true;
                openButton.hidden = true;
                dialog.close();
                qr.textContent = 'Code indisponible';
                say(data.message ?? 'Carte indisponible.');

                return;
            }

            await draw(data.code);
            say('');
            const next = Math.max(3, data.refresh_in);
            count(next);
            openButton.hidden = false;
            timer = setTimeout(refresh, next * 1000);
        } catch {
            say('Connexion perdue : le code affiché peut être périmé. Il sera actualisé dès ton retour en ligne.');
            timer = setTimeout(refresh, 8000);
        }
    };

    // Écran maintenu allumé pendant le plein écran ; sans effet si l'appareil ne le permet pas.
    const keepAwake = async () => {
        try {
            const lock = await navigator.wakeLock?.request('screen');
            if (dialog.open) wakeLock = lock;
            else await lock?.release();
        } catch {
            // Économie d'énergie ou navigateur ancien : le code s'affiche quand même.
        }
    };

    openButton.addEventListener('click', () => {
        dialog.showModal();
        keepAwake();
    });
    card.querySelector('[data-card-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        wakeLock?.release().catch(() => {});
        wakeLock = null;
    });

    refresh();
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) return;
        refresh();
        if (dialog.open) keepAwake();
    });
});
