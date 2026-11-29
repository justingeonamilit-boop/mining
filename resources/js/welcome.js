import './bootstrap';
import { createApp } from 'vue';
import Welcome from './components/Welcome.vue';

const app = createApp(Welcome, {
  isAuthenticated: window.laravelAuth?.isAuthenticated || false,
  hasLoginRoute: window.laravelAuth?.hasLoginRoute !== false,
  hasRegisterRoute: window.laravelAuth?.hasRegisterRoute !== false,
});
app.mount('#welcome-app');
