import { createApp } from 'vue';
import { createRouter, createWebHashHistory } from 'vue-router';
import App from './App.vue';
import { setup } from './lib/api';

export function start(): void {
  const root = document.getElementById('joomcck-app');

  if (!root) return;

  const boot = setup(root.dataset.boot ?? '{}');
  const upgrade = { beforeEnter: () => boot.upgrade !== 'none' || '/apps' };
  const tags = { beforeEnter: () => boot.tags || '/apps' };
  const comments = { beforeEnter: () => boot.comments || '/apps' };
  const structure = { beforeEnter: () => boot.structure || '/apps' };

  const router = createRouter({
    history: createWebHashHistory(),
    routes: [
      { path: '/', redirect: '/apps' },
      { path: '/apps', component: () => import('./pages/AppsPage.vue') },
      { path: '/apps/new', component: () => import('./pages/NewAppPage.vue'), ...structure },
      { path: '/apps/:id(\\d+)', component: () => import('./pages/AppPage.vue'), props: true, ...structure },
      { path: '/apps/:id(\\d+)/categories', component: () => import('./pages/CategoriesPage.vue'), props: true, ...structure },
      { path: '/apps/:id(\\d+)/categories/:categoryId(\\d+)', component: () => import('./pages/CategoryPage.vue'), props: true, ...structure },
      { path: '/apps/:id(\\d+)/records', component: () => import('./pages/RecordsPage.vue'), props: true },
      { path: '/types', component: () => import('./pages/TypesPage.vue'), ...structure },
      { path: '/types/:id(\\d+)', component: () => import('./pages/TypePage.vue'), props: true, ...structure },
      { path: '/types/:id(\\d+)/forms/:alias', component: () => import('./pages/BuilderPage.vue'), props: ({ params }) => ({ ...params, kind: 'forms' }), ...structure },
      { path: '/apps/:id(\\d+)/filters/:alias', component: () => import('./pages/BuilderPage.vue'), props: ({ params }) => ({ ...params, kind: 'filters' }), ...structure },
      { path: '/themes', component: () => import('./pages/ThemesPage.vue'), ...structure },
      { path: '/themes/:name([a-z0-9_-]+)', component: () => import('./pages/ThemePage.vue'), props: true, ...structure },
      { path: '/tags', component: () => import('./pages/TagsPage.vue'), ...tags },
      { path: '/comments', component: () => import('./pages/CommentsPage.vue'), ...comments },
      { path: '/ratings', component: () => import('./pages/RatingsPage.vue'), ...comments },
      { path: '/upgrade', component: () => import('./pages/UpgradePage.vue'), ...upgrade },
      { path: '/:rest(.*)*', redirect: '/apps' },
    ],
  });

  createApp(App).use(router).mount(root);
}
