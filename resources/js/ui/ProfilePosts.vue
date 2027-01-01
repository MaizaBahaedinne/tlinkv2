<script setup lang="ts">
import { ref } from 'vue';
import FeedOverlay from './FeedOverlay.vue';
import FeedPost from './FeedPost.vue';
import { useFeedPosts, type FeedPostData } from './useFeedPosts';

// Publications d'un membre, sur sa page : les dernières d'abord, la suite à la demande (le reste du profil est juste en dessous).
const props = defineProps<{ initialPosts: FeedPostData[]; hasMore: boolean; moreUrl: string; csrf: string; own: boolean; firstName: string }>();

const feed = useFeedPosts({ posts: props.initialPosts, csrf: props.csrf, authenticated: true, refresh });
const { posts, call, applyPost } = feed;
const more = ref(props.hasMore);
const loading = ref(false);
const failed = ref(false);

async function refresh() {
  try {
    const json = await call('GET', props.moreUrl);
    (json.posts as FeedPostData[]).forEach((post) => { if (posts.value.some((shown) => shown.id === post.id)) applyPost(post); });
  } catch {
    /* connexion momentanément indisponible : l'erreur de l'action est déjà affichée */
  }
}

async function loadMore() {
  const last = posts.value.at(-1);
  if (loading.value) return;
  loading.value = true;
  failed.value = false;
  try {
    const json = await call('GET', last ? `${props.moreUrl}?avant=${last.id}` : props.moreUrl);
    const known = new Set(posts.value.map((post) => post.id));
    posts.value.push(...(json.posts as FeedPostData[]).filter((post) => !known.has(post.id)));
    more.value = Boolean(json.has_more);
  } catch {
    failed.value = true;
  } finally {
    loading.value = false;
  }
}
</script>

<template>
  <div class="space-y-4">
    <FeedPost v-for="(post, index) in posts" :key="post.id" :post="post" :index="index" :feed="feed" sizes="(min-width: 1200px) 700px, (min-width: 768px) 62vw, 92vw" />

    <div v-if="posts.length === 0 && !more" class="card flex flex-col items-center gap-3 px-6 py-10 text-center">
      <span class="grid h-14 w-14 place-items-center rounded-full bg-rose-50 text-xl text-tlink-blue" aria-hidden="true"><i class="fa-regular fa-newspaper"></i></span>
      <p class="text-sm text-slate-600">{{ own ? 'Tu n’as encore rien publié.' : `${firstName} n’a pas encore de publication à te montrer.` }}</p>
      <a v-if="own" href="/feed" class="btn-secondary">Écrire une publication</a>
    </div>

    <div aria-live="polite" :class="{ '-mt-4': !more && !failed }">
      <p v-if="failed" class="mb-3 text-center text-sm text-slate-700">La suite n’a pas pu être chargée.</p>
      <button v-if="more" type="button" class="btn-secondary w-full" :disabled="loading" :aria-busy="loading" @click="loadMore">
        <i v-if="loading" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>{{ loading ? 'Chargement…' : failed ? 'Réessayer' : 'Voir plus de publications' }}
      </button>
    </div>

    <FeedOverlay :feed="feed" />
  </div>
</template>
