// Une seule pluie de confettis par nouveau badge, sur la page « Mes badges ».
const KEY = 'tlink-badge-celebrated';
const COLORS = ['#d00031', '#f59e0b', '#0ea5e9', '#8b5cf6', '#10b981'];
const PIECES = 60;

function rain() {
  const layer = document.createElement('div');
  layer.style.cssText = 'position:fixed;inset:0;z-index:95;pointer-events:none;overflow:hidden';
  layer.setAttribute('aria-hidden', 'true');
  document.body.append(layer);

  const falls = Array.from({ length: PIECES }, (_, index) => {
    const piece = document.createElement('span');
    piece.style.cssText = `position:absolute;left:50%;top:30%;width:8px;height:12px;border-radius:2px;background:${COLORS[index % COLORS.length]}`;
    layer.append(piece);
    const angle = Math.random() * Math.PI * 2;
    const reach = 120 + Math.random() * 260;
    const x = Math.cos(angle) * reach;
    const y = Math.sin(angle) * reach;
    return piece.animate([
      { transform: 'translate(0, 0) rotate(0)', opacity: 1 },
      { transform: `translate(${x}px, ${y}px) rotate(${Math.random() * 360}deg)`, opacity: 1, offset: 0.55 },
      { transform: `translate(${x * 1.15}px, ${y + 180}px) rotate(${Math.random() * 720}deg)`, opacity: 0 },
    ], { duration: 800 + Math.random() * 300, easing: 'cubic-bezier(0.2, 0.8, 0.4, 1)', fill: 'forwards' }).finished;
  });
  void Promise.allSettled(falls).then(() => layer.remove());
}

const stamp = document.querySelector<HTMLElement>('[data-celebrate]')?.dataset.celebrate;

if (stamp) {
  try {
    if (localStorage.getItem(KEY) !== stamp) {
      localStorage.setItem(KEY, stamp);
      if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) rain();
    }
  } catch { /* stockage indisponible : pas de confettis plutôt qu'à chaque visite */ }
}
