// Animations du site vitrine. Tout est facultatif : sans ce script, ou si le visiteur demande moins d'animations, la page reste complète.
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

window.siteAnimationsReady = true;

/** Appelle `callback` une seule fois, quand l'élément entre à l'écran. */
function onceVisible(elements, threshold, callback) {
    const observer = new IntersectionObserver((entries) => {
        entries.filter((entry) => entry.isIntersecting).forEach((entry) => {
            observer.unobserve(entry.target);
            callback(entry.target);
        });
    }, { threshold });

    elements.forEach((element) => observer.observe(element));
}

// Espace insécable : même écriture que le serveur, et ordre des chiffres conservé en arabe.
const formatNumber = (value) => String(value).replace(/\B(?=(\d{3})+(?!\d))/g, '\u00a0');

function countUp(element) {
    const target = Number(element.dataset.count);
    const duration = 1600;
    const start = performance.now();

    const step = (now) => {
        const progress = Math.min((now - start) / duration, 1);
        element.textContent = formatNumber(Math.round(target * (1 - (1 - progress) ** 4)));

        if (progress < 1) {
            requestAnimationFrame(step);
        }
    };

    requestAnimationFrame(step);
}

function reveal(element) {
    element.classList.add('is-visible');
    // L'apparition terminée, l'élément retrouve ses propres transitions de survol.
    setTimeout(() => {
        element.removeAttribute('data-reveal');
        element.classList.remove('is-visible');
    }, 1300);
}

/** Le bouton est légèrement attiré par la souris. */
function magnetic(button) {
    const limit = (value) => Math.max(-5, Math.min(5, value));

    button.addEventListener('pointermove', (event) => {
        const box = button.getBoundingClientRect();
        const x = (event.clientX - box.left - box.width / 2) * 0.18;
        const y = (event.clientY - box.top - box.height / 2) * 0.28;
        button.style.translate = `${limit(x)}px ${limit(y)}px`;
    });
    button.addEventListener('pointerleave', () => { button.style.translate = ''; });
}

/** Anneau qui suit la souris ; la flèche, elle, est un vrai curseur CSS et n'a donc aucun retard. */
function cursorRing() {
    const ring = document.createElement('div');
    ring.className = 'cursor-ring';
    ring.setAttribute('aria-hidden', 'true');
    document.body.append(ring);

    let x = 0;
    let y = 0;
    let targetX = 0;
    let targetY = 0;
    let frame = null;

    const follow = () => {
        x += (targetX - x) * 0.2;
        y += (targetY - y) * 0.2;
        ring.style.transform = `translate3d(${x}px, ${y}px, 0)`;
        frame = Math.abs(targetX - x) + Math.abs(targetY - y) > 0.2 ? requestAnimationFrame(follow) : null;
    };

    document.addEventListener('pointermove', (event) => {
        targetX = event.clientX;
        targetY = event.clientY;

        if (!ring.classList.contains('is-on')) {
            x = targetX;
            y = targetY;
        }

        const over = event.target instanceof Element ? event.target : null;
        ring.classList.toggle('is-on', !over?.closest('input, textarea, select, iframe, .clubs-map'));
        ring.classList.toggle('is-active', Boolean(over?.closest('a, button, summary, label')));
        frame ??= requestAnimationFrame(follow);
    }, { passive: true });

    document.documentElement.addEventListener('pointerleave', () => ring.classList.remove('is-on'));
}

const reveals = document.querySelectorAll('[data-reveal]');

if (reducedMotion) {
    reveals.forEach((element) => element.removeAttribute('data-reveal'));
} else {
    reveals.forEach((element) => {
        if (!element.style.getPropertyValue('--i')) {
            // Les cartes d'une même rangée apparaissent l'une après l'autre.
            const siblings = [...element.parentElement.children].filter((child) => child.hasAttribute('data-reveal'));
            element.style.setProperty('--i', String(siblings.indexOf(element) % 4));
        }
    });
    onceVisible(reveals, 0.1, reveal);

    const counters = [...document.querySelectorAll('[data-count]')].filter((element) => Number(element.dataset.count) > 0);
    onceVisible(counters, 0.4, countUp);

    if (finePointer) {
        document.querySelectorAll('.site-btn').forEach(magnetic);
        cursorRing();
    }
}

document.querySelectorAll('[data-marquee-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const paused = document.getElementById(button.getAttribute('aria-controls')).classList.toggle('is-paused');
        button.textContent = paused ? button.dataset.play : button.dataset.pause;
    });
});

// Ligne de filtres : l'élément actif est ramené à l'écran, et un fondu signale qu'il en reste à découvrir.
document.querySelectorAll('[data-scroll-row]').forEach((row) => {
    const active = row.querySelector('[aria-current]');
    const update = () => row.classList.toggle('has-more', row.scrollWidth - row.clientWidth - Math.abs(row.scrollLeft) > 4);

    if (active) {
        const box = active.getBoundingClientRect();
        const frame = row.getBoundingClientRect();
        row.scrollLeft += box.left + box.width / 2 - (frame.left + frame.width / 2);
    }

    update();
    row.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
});
