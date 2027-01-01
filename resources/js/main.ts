import { createApp } from 'vue';
import { createPinia } from 'pinia';
import '@fortawesome/fontawesome-free/css/all.min.css';
import '../css/app.css';
import './page-progress';
import App from './ui/App.vue';

createApp(App).use(createPinia()).mount('#tlink-app');
