// Fenêtre « Prépare ton application » du fil.
//  1. Téléphone, dans un navigateur : l'installation de T.Link est obligatoire, la fenêtre ne se ferme pas.
//  2. Application installée (ou application mobile) : un bouton demande à la suite les notifications, la position et la caméra.
//     Le système affiche toujours sa propre confirmation pour chacune ; position et caméra ne sont demandées qu'une fois, même refusées.
//  3. Ordinateur : seules les notifications sont demandées.
// La position obtenue n'est ni conservée ni envoyée, et la caméra est aussitôt refermée : seule l'autorisation compte.

(function () {
    const dialog = document.querySelector('[data-app-setup]');
    if (!dialog || typeof dialog.showModal !== 'function') { return; }

    const ASKED_KEY = 'tlink.setup.asked';
    const ua = navigator.userAgent;
    const ios = /iphone|ipad|ipod/i.test(ua) || (/macintosh/i.test(ua) && navigator.maxTouchPoints > 1);
    const android = /android/i.test(ua);
    const phone = ios || android;
    const native = !!window.Capacitor?.isNativePlatform?.();
    const embedded = /FBAN|FBAV|FB_IAB|Instagram|TikTok|musical_ly|Snapchat/i.test(ua);
    // WebView Android sans pont Capacitor : ancienne version de l'application mobile, déjà installée.
    const oldApp = !embedded && /; wv\)/.test(ua);
    const standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;

    const find = (selector) => dialog.querySelector(selector);

    function open(panel, title) {
        find('[data-setup-title]').textContent = title;
        dialog.querySelectorAll('[data-setup-panel]').forEach((section) => { section.hidden = section.dataset.setupPanel !== panel; });
        if (!dialog.open) { dialog.showModal(); }
    }

    // Échap et le bouton retour d'Android ne ferment pas la fenêtre.
    dialog.addEventListener('cancel', (event) => event.preventDefault());
    dialog.addEventListener('keydown', (event) => { if (event.key === 'Escape') { event.preventDefault(); } });

    /* ---------- 1. Installation ---------- */

    function requireInstall() {
        const button = find('[data-setup-install]');
        let prompt = null;

        const show = (steps) => dialog.querySelectorAll('[data-setup-steps]').forEach((item) => { item.hidden = item.dataset.setupSteps !== steps; });
        const installed = () => { button.hidden = true; find('[data-setup-intro]').hidden = true; show('installed'); };

        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            prompt = event;
            button.hidden = false;
            show(null);
        });
        window.addEventListener('appinstalled', installed);

        button.addEventListener('click', () => {
            const current = prompt;
            prompt = null;
            button.hidden = true;
            show('android');
            current?.prompt();
        });

        show(embedded ? 'embedded' : ios ? 'ios' : 'android');
        open('install', 'Installe T.Link sur ton téléphone');

        navigator.getInstalledRelatedApps?.().then((apps) => { if (apps.length > 0) { installed(); } }).catch(() => { /* détection indisponible */ });
    }

    /* ---------- 2. Autorisations ---------- */

    const askLocation = () => new Promise((resolve) => {
        if (!navigator.geolocation) { resolve(false); return; }
        // Une position introuvable (code 2 ou 3) n'est pas un refus.
        navigator.geolocation.getCurrentPosition(() => resolve(true), (error) => resolve(error.code !== 1), { timeout: 15000, maximumAge: Infinity });
    });

    const askCamera = async () => {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ video: true });
            stream.getTracks().forEach((track) => track.stop());
            return true;
        } catch {
            return false;
        }
    };

    function setState(permission, granted) {
        const state = find(`[data-setup-permission="${permission}"] [data-setup-state]`);
        state.textContent = granted ? 'Autorisé' : 'Refusé';
        state.className = `text-xs font-semibold ${granted ? 'text-emerald-700' : 'text-rose-700'}`;
    }

    function explain(message) {
        const box = find('[data-setup-message]');
        box.textContent = message;
        box.hidden = false;
        find('[data-setup-allow]').textContent = 'Réessayer';
    }

    async function requestPermissions(push) {
        let asked = null;
        try { asked = localStorage.getItem(ASKED_KEY); } catch { /* stockage indisponible */ }

        const needsPush = push !== null && !(await push.isOn());
        const needsDevice = phone && asked === null;
        if (!needsPush && !needsDevice) { return; }

        find('[data-setup-permission="notifications"]').hidden = !needsPush;
        ['location', 'camera', 'files'].forEach((name) => { find(`[data-setup-permission="${name}"]`).hidden = !needsDevice; });
        open('permissions', phone ? 'Active ton application' : 'Active les notifications');

        const button = find('[data-setup-allow]');
        let deviceDone = !needsDevice;

        button.addEventListener('click', async () => {
            button.disabled = true;
            find('[data-setup-message]').hidden = true;

            // Les notifications d'abord : le navigateur n'accepte de les demander que juste après l'appui.
            const permission = needsPush ? await Notification.requestPermission() : 'granted';
            if (needsPush) { setState('notifications', permission === 'granted'); }

            if (!deviceDone) {
                setState('location', await askLocation());
                setState('camera', await askCamera());
                deviceDone = true;
                try { localStorage.setItem(ASKED_KEY, String(Date.now())); } catch { /* stockage indisponible */ }
            }

            try {
                if (permission !== 'granted') {
                    explain(ios
                        ? 'Les notifications sont bloquées. Ouvre Réglages, Notifications, T.Link, autorise-les, puis réessaie.'
                        : android
                            ? 'Les notifications sont bloquées. Ouvre les paramètres du téléphone, Applications, T.Link, Notifications, autorise-les, puis réessaie.'
                            : 'Les notifications sont bloquées. Clique sur l’icône à gauche de l’adresse du site, autorise-les, puis réessaie.');
                    return;
                }
                if (needsPush) { await push.enable(); }
                dialog.close();
            } catch {
                explain('Activation impossible pour le moment. Vérifie ta connexion, puis réessaie.');
            } finally {
                button.disabled = false;
            }
        });
    }

    if (phone && !native && !standalone && !oldApp) {
        requireInstall();
    } else if (native || oldApp || dialog.dataset.push !== '1') {
        // Application mobile : native-push.js s'occupe des notifications.
        void requestPermissions(null);
    } else if (window.tlinkPush !== undefined) {
        void requestPermissions(window.tlinkPush);
    } else {
        document.addEventListener('tlink:push-ready', () => void requestPermissions(window.tlinkPush), { once: true });
    }
})();
