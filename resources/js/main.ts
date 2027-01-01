import { createApp } from 'vue';
import { createPinia } from 'pinia';
import '@fortawesome/fontawesome-free/css/all.min.css';
import '../css/app.css';
import '../css/dark.css';
import '../css/profile.css';
import './page-progress';
import './confetti';
import App from './ui/App.vue';
import ProfilePosts from './ui/ProfilePosts.vue';

// Lien « Aller au contenu » : le premier <main> de la page reçoit le focus, quel que soit son identifiant.
document.querySelector('[data-skip-link]')?.addEventListener('click', (event) => {
  const main = document.querySelector('main');
  if (!main) return;
  event.preventDefault();
  main.tabIndex = -1;
  main.focus();
});

if (document.querySelector('#tlink-app')) createApp(App).use(createPinia()).mount('#tlink-app');

// Publications de la page d'un membre : mêmes cartes que le fil.
const profilePosts = document.querySelector('#profile-posts');
const profilePostsData = document.querySelector('#profile-posts-data')?.textContent;
if (profilePosts && profilePostsData) createApp(ProfilePosts, JSON.parse(profilePostsData)).mount(profilePosts);
