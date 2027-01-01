import { createApp } from 'vue';
import { createPinia } from 'pinia';
import '@fortawesome/fontawesome-free/css/all.min.css';
import '../css/app.css';
import '../css/dark.css';
import './page-progress';
import './confetti';
import App from './ui/App.vue';

// Lien « Aller au contenu » : le premier <main> de la page reçoit le focus, quel que soit son identifiant.
document.querySelector('[data-skip-link]')?.addEventListener('click', (event) => {
  const main = document.querySelector('main');
  if (!main) return;
  event.preventDefault();
  main.tabIndex = -1;
  main.focus();
});

createApp(App).use(createPinia()).mount('#tlink-app');
