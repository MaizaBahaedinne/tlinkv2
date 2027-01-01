// Barre rouge en haut de l'écran pendant qu'une page se charge (liens et formulaires internes).
// Un téléchargement ne change pas de page : la barre disparaît alors d'elle-même.
const SHOW_AFTER = 120;
const GIVE_UP_AFTER = 10000;

const bar = document.createElement('div');
bar.className = 'page-progress';
bar.setAttribute('aria-hidden', 'true');

let showTimer: number | undefined;
let giveUpTimer: number | undefined;

function stop() {
  window.clearTimeout(showTimer);
  window.clearTimeout(giveUpTimer);
  bar.remove();
}

function start() {
  stop();
  showTimer = window.setTimeout(() => document.body.append(bar), SHOW_AFTER);
  giveUpTimer = window.setTimeout(stop, GIVE_UP_AFTER);
}

document.addEventListener('click', (event) => {
  const link = (event.target as Element | null)?.closest?.('a[href]') as HTMLAnchorElement | null;
  if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
  if ((link.target && link.target !== '_self') || link.hasAttribute('download') || link.origin !== location.origin) return;
  if (link.hash && link.pathname === location.pathname && link.search === location.search) return;
  start();
});

document.addEventListener('submit', (event) => {
  const form = event.target as HTMLFormElement;
  if (!event.defaultPrevented && form.method !== 'dialog' && (!form.target || form.target === '_self')) start();
});

// Retour arrière : la page revient telle quelle de la mémoire du navigateur.
window.addEventListener('pageshow', stop);
