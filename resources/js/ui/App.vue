<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import PartnersCarousel from './PartnersCarousel.vue';
import FeedOverlay from './FeedOverlay.vue';
import FeedPost from './FeedPost.vue';
import PendingMemberships from './PendingMemberships.vue';
import StoriesBar from './StoriesBar.vue';
import UpcomingActivities from './UpcomingActivities.vue';
import { allVisibilityChoices, initialsOf, plural, sentimentChoices, useFeedPosts, type FeedPostData } from './useFeedPosts';

type RootData = {
  auth: {
    isAuthenticated: boolean;
    canAdmin?: boolean;
    hasOffice?: boolean;
    user?: { id: number; name: string; email: string; avatar_url?: string | null };
  };
  feed: FeedPostData[];
  feedHasMore?: boolean;
  composer: {
    can_publish_public: boolean;
    allowed_visibilities: string[];
  };
  partners?: Array<{ id: number; name: string; logo_url: string; url: string | null }>;
  advert?: { id: number; title: string; image_url: string; url: string | null } | null;
  links?: { mission?: string; badges?: string; academy?: string; challenges?: string; clubs?: string };
  myBadges?: Array<{ id: number; name: string; tier: string; tier_key?: string; chip?: string; icon: string; gradient: string }>;
  menu?: Array<{ key: string; label: string; href: string; icon: string; tone: string; badge: number; logo?: string | null }>;
  welcome?: { first_name: string; badges: number; action: { text: string; label: string; href: string } } | null;
  storiesEnabled?: boolean;
  stories?: Array<{
    user: { id: number; name: string; avatar_url: string | null; is_me: boolean };
    all_seen: boolean;
    items: Array<{ id: number; type: 'image' | 'video'; url: string; caption: string | null; created_at: string | null; seen: boolean; views: number | null }>;
  }>;
  governorates: Array<{ id: number; name: string; slug: string }>;
  upcoming?: Array<{ id: number; title: string; club: string | null; type: string; day: string; time: string; location: string | null; url: string }>;
  upcomingEnabled?: boolean;
  pendingMemberships?: { total: number; url: string; items: Array<{ id: number; name: string; photo_url: string | null; position: string | null; ago: string | null }> } | null;
  csrf: string;
};

const data = (window.__TLINK__ ?? {
  auth: { isAuthenticated: false },
  feed: [],
  composer: { can_publish_public: false, allowed_visibilities: ['authenticated', 'entity', 'department', 'club'] },
  partners: [],
  links: {},
  myBadges: [],
  governorates: [],
  upcoming: [],
  pendingMemberships: null,
  csrf: '',
}) as RootData;

const form = reactive({
  content: '',
  visibility: 'authenticated',
  sentiment: 'neutral',
});

const photoInput = ref<HTMLInputElement | null>(null);
const videoInput = ref<HTMLInputElement | null>(null);
const uploadState = reactive({
  photos: 0,
  hasVideo: false,
});

const feed = useFeedPosts({ posts: data.feed, csrf: data.csrf, authenticated: data.auth.isAuthenticated, refresh: () => refreshLive() });
const { posts, inFlight, showError, call, applyPost } = feed;

// ---- Suite du fil : les publications plus anciennes se chargent à l'approche du bas de page. ----
const hasMore = ref(Boolean(data.feedHasMore));
const loadingMore = ref(false);
const loadFailed = ref(false);
const feedEnd = ref<HTMLElement | null>(null);
let endObserver: IntersectionObserver | null = null;

async function loadMore() {
  const last = posts.value.at(-1);
  if (!last || loadingMore.value || !hasMore.value) return;
  loadingMore.value = true;
  loadFailed.value = false;
  try {
    const json = await call('GET', `/feed/posts/${last.id}/precedentes`);
    const known = new Set(posts.value.map((post) => post.id));
    posts.value.push(...(json.posts as FeedPostData[]).filter((post) => !known.has(post.id)));
    hasMore.value = Boolean(json.has_more);
  } catch {
    loadFailed.value = true;
  } finally {
    loadingMore.value = false;
  }
  // La zone de fin peut être restée visible : l'observateur ne se redéclenche que si on la lui redonne.
  if (!loadFailed.value && feedEnd.value) {
    endObserver?.unobserve(feedEnd.value);
    endObserver?.observe(feedEnd.value);
  }
}

// ---- Actions en temps réel : aucune page n'est rechargée, l'écran suit la réponse du serveur. ----
const publishing = ref(false);
const incoming = ref<FeedPostData[]>([]);

function focusComposer() {
  document.getElementById('composer')?.focus();
}

async function publish(event: Event) {
  if (publishing.value) return;
  const formElement = event.target as HTMLFormElement;
  publishing.value = true;
  try {
    const json = await call('POST', formElement.action, new FormData(formElement));
    if (json?.post) applyPost(json.post, true);
    form.content = '';
    uploadState.photos = 0;
    uploadState.hasVideo = false;
    if (photoInput.value) photoInput.value.value = '';
    if (videoInput.value) videoInput.value.value = '';
  } catch (error) {
    showError((error as Error).message);
  } finally {
    publishing.value = false;
  }
}

// Actualisation en direct : réactions, commentaires et publications des autres membres apparaissent sans rien faire.
async function refreshLive() {
  if (!data.auth.isAuthenticated) return;
  try {
    const json = await call('GET', '/feed/posts');
    const fresh: FeedPostData[] = json.posts ?? [];
    const known = new Set(posts.value.map((post) => post.id));
    const freshIds = new Set(fresh.map((post) => post.id));
    const oldest = fresh.length >= 12 ? Math.min(...fresh.map((post) => Date.parse(post.published_at ?? '') || 0)) : -Infinity;

    for (const post of fresh) {
      if (known.has(post.id)) {
        if (!inFlight.has(post.id)) applyPost(post);
      } else if (!incoming.value.some((item) => item.id === post.id)) {
        incoming.value.push(post);
      }
    }
    incoming.value = incoming.value.filter((post) => freshIds.has(post.id)).map((post) => fresh.find((item) => item.id === post.id) ?? post);
    posts.value = posts.value.filter((post) => freshIds.has(post.id) || inFlight.has(post.id) || (Date.parse(post.published_at ?? '') || 0) < oldest);
  } catch {
    /* connexion momentanément indisponible : on réessaiera */
  }
}

function showIncoming() {
  const ordered = [...incoming.value].sort((a, b) => (Date.parse(b.published_at ?? '') || 0) - (Date.parse(a.published_at ?? '') || 0));
  posts.value = [...ordered, ...posts.value];
  incoming.value = [];
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

let liveTimer: number | undefined;

function onVisible() {
  if (!document.hidden) void refreshLive();
}

// Badges regroupés par type, du plus courant au plus élevé.
const TIER_ORDER = ['bronze', 'silver', 'gold', 'platinum'];
const badgeGroups = computed(() => {
  const groups = new Map<string, { key: string; label: string; chip: string; badges: NonNullable<RootData['myBadges']> }>();
  for (const badge of data.myBadges ?? []) {
    const key = badge.tier_key ?? badge.tier;
    if (!groups.has(key)) groups.set(key, { key, label: badge.tier, chip: badge.chip ?? 'border-slate-200 bg-slate-50 text-slate-700', badges: [] });
    groups.get(key)?.badges.push(badge);
  }
  return [...groups.values()].sort((a, b) => {
    const rank = (key: string) => (TIER_ORDER.includes(key) ? TIER_ORDER.indexOf(key) : TIER_ORDER.length);
    return rank(a.key) - rank(b.key);
  });
});

const initials = computed(() => initialsOf(data.auth.user?.name ?? 'Invité'));

const visibilityChoices = computed(() => {
  const allowed = new Set(data.composer?.allowed_visibilities ?? []);
  return allVisibilityChoices.filter((item) => allowed.has(item.value));
});

const openMenu = ref<'visibility' | 'sentiment' | null>(null);
const composerMenus = ref<HTMLElement | null>(null);

const currentVisibility = computed(() => visibilityChoices.value.find((item) => item.value === form.visibility) ?? visibilityChoices.value[0]);
const currentSentiment = computed(() => sentimentChoices.find((item) => item.value === form.sentiment) ?? sentimentChoices[0]);

function toggleMenu(name: 'visibility' | 'sentiment') {
  openMenu.value = openMenu.value === name ? null : name;
}

function chooseVisibility(value: string) {
  form.visibility = value;
  openMenu.value = null;
}

function chooseSentiment(value: string) {
  form.sentiment = value;
  openMenu.value = null;
}

function closeMenuOutside(event: Event) {
  if (composerMenus.value && !composerMenus.value.contains(event.target as Node)) {
    openMenu.value = null;
  }
}

function closeMenuOnEscape(event: KeyboardEvent) {
  if (event.key === 'Escape') {
    openMenu.value = null;
  }
}

onMounted(() => {
  if ('IntersectionObserver' in window && feedEnd.value) {
    endObserver = new IntersectionObserver((entries) => { if (entries.some((entry) => entry.isIntersecting)) void loadMore(); }, { rootMargin: '600px' });
    endObserver.observe(feedEnd.value);
  }
  document.addEventListener('click', closeMenuOutside);
  document.addEventListener('keydown', closeMenuOnEscape);
  document.addEventListener('visibilitychange', onVisible);
  liveTimer = window.setInterval(() => {
    if (!document.hidden) void refreshLive();
  }, 12000);
});

onBeforeUnmount(() => {
  endObserver?.disconnect();
  document.removeEventListener('click', closeMenuOutside);
  document.removeEventListener('keydown', closeMenuOnEscape);
  document.removeEventListener('visibilitychange', onVisible);
  window.clearInterval(liveTimer);
});

function triggerPhotos() {
  photoInput.value?.click();
}

function triggerVideo() {
  videoInput.value?.click();
}

function onPhotosChanged(event: Event) {
  const target = event.target as HTMLInputElement;
  uploadState.photos = target.files?.length ?? 0;
}

function onVideoChanged(event: Event) {
  const target = event.target as HTMLInputElement;
  uploadState.hasVideo = (target.files?.length ?? 0) > 0;
}

const greeting = new Date().getHours() >= 18 || new Date().getHours() < 5 ? 'Bonsoir' : 'Bonjour';

if (!visibilityChoices.value.some((item) => item.value === form.visibility)) {
  form.visibility = visibilityChoices.value[0]?.value ?? 'authenticated';
}
</script>

<template>
  <div class="flow-root pb-12 text-slate-800">
    <main id="contenu" class="app-container mt-6" tabindex="-1">
      <h1 class="sr-only">Fil d’actualité T.Link</h1>
      <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <aside class="hidden lg:col-span-3 lg:block">
          <div class="sticky top-[5.25rem] space-y-4">
            <nav class="card p-4" aria-label="Explorer">
              <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Explorer</p>
              <ul class="space-y-1 text-sm">
                <li v-for="item in data.menu ?? []" :key="item.key">
                  <a
                    :href="item.href"
                    class="flex min-h-11 items-center gap-3 rounded-xl px-2 py-1 font-medium text-slate-700 hover:bg-slate-50"
                  >
                    <img v-if="item.logo" :src="item.logo" alt="" width="36" height="36" class="h-9 w-9 shrink-0" />
                    <span v-else class="grid h-9 w-9 shrink-0 place-items-center rounded-xl" :class="item.tone"><i :class="item.icon" aria-hidden="true"></i></span>
                    <span class="min-w-0 flex-1 truncate">{{ item.label }}</span>
                    <span v-if="item.badge > 0" class="inline-flex min-w-[1.25rem] items-center justify-center rounded-full bg-tlink-blue px-1.5 text-[10px] font-bold leading-5 text-white">{{ item.badge > 99 ? '99+' : item.badge }}</span>
                  </a>
                </li>
              </ul>
            </nav>

            <section class="card p-4">
              <div class="mb-3 flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Mes badges</p>
                <a :href="data.links?.badges ?? '/badges'" class="text-xs font-semibold text-tlink-blue hover:underline">Missions</a>
              </div>
              <div v-if="badgeGroups.length" class="space-y-3">
                <div v-for="group in badgeGroups" :key="group.key">
                  <p class="mb-1.5 flex items-center gap-2">
                    <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide" :class="group.chip">{{ group.label }}</span>
                    <span class="text-xs text-slate-400">{{ group.badges.length }}</span>
                  </p>
                  <ul class="flex flex-wrap gap-2">
                    <li v-for="badge in group.badges" :key="badge.id">
                      <span
                        class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br text-base text-white shadow-soft ring-2 ring-white"
                        :class="badge.gradient"
                        :title="`${badge.name} · ${badge.tier}`"
                      >
                        <i :class="badge.icon" aria-hidden="true"></i>
                      </span>
                    </li>
                  </ul>
                </div>
              </div>
              <a v-else :href="data.links?.badges ?? '/badges'" class="flex items-center gap-3 rounded-xl border border-dashed border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-600 hover:bg-slate-100">
                <i class="fa-solid fa-award text-lg text-slate-400"></i>
                <span>Relève des missions pour gagner tes premiers badges.</span>
              </a>
            </section>
          </div>
        </aside>

        <section class="space-y-4 lg:col-span-6">
        <section v-if="data.welcome" class="welcome-banner flex flex-wrap items-center gap-x-5 gap-y-4 rounded-3xl p-5 text-white shadow-card" aria-label="Accueil">
          <div class="min-w-0 flex-1 basis-60">
            <p class="font-display text-xl font-semibold">{{ greeting }} {{ data.welcome.first_name }}</p>
            <p class="mt-1 text-sm text-white/95">{{ data.welcome.action.text }}</p>
            <a v-if="data.welcome.badges > 0" :href="data.links?.badges ?? '/badges'" class="mt-3 inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1.5 text-xs font-semibold hover:bg-white/25"><i class="fa-solid fa-award" aria-hidden="true"></i>{{ plural(data.welcome.badges, 'badge') }}</a>
          </div>
          <a :href="data.welcome.action.href" class="btn-secondary shrink-0 border-white text-tlink-blue">{{ data.welcome.action.label }}</a>
        </section>
        <StoriesBar
          v-if="data.auth.isAuthenticated && data.storiesEnabled"
          :groups="data.stories ?? []"
          :csrf="data.csrf"
          :me-name="data.auth.user?.name ?? ''"
          :me-avatar="data.auth.user?.avatar_url"
        />
        <PendingMemberships v-if="data.pendingMemberships" v-bind="data.pendingMemberships" class="lg:hidden" />
        <form v-if="data.auth.isAuthenticated" action="/posts" method="post" enctype="multipart/form-data" class="card p-4" @submit.prevent="publish">
          <input type="hidden" name="_token" :value="data.csrf" />
          <div class="flex items-start gap-3">
            <img
              v-if="data.auth.user?.avatar_url"
              :src="data.auth.user.avatar_url"
              :alt="data.auth.user.name"
              class="h-10 w-10 shrink-0 rounded-full border border-slate-200 object-cover"
            />
            <span v-else class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-tlink-blue text-xs font-semibold text-white" aria-hidden="true">
              {{ initials }}
            </span>
            <textarea
              id="composer"
              v-model="form.content"
              name="content"
              rows="2"
              class="min-h-[4.5rem] w-full flex-1 resize-y rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition focus:border-tlink-blue focus:bg-white"
              aria-label="Écrire une publication"
              placeholder="Partage une actualité de ton club, projet ou événement…"
              required
            ></textarea>
          </div>
          <input ref="photoInput" type="file" name="photos[]" accept="image/*" multiple class="hidden" @change="onPhotosChanged" />
          <input ref="videoInput" type="file" name="video" accept="video/mp4,video/webm,video/quicktime" class="hidden" @change="onVideoChanged" />
          <div class="mt-3 flex items-center justify-between gap-2 sm:pl-[3.25rem]">
          <div class="flex min-w-0 flex-wrap items-center gap-1.5">
            <button type="button" class="inline-flex h-9 items-center gap-1 rounded-full border border-slate-200 px-3 text-sm text-slate-600 hover:bg-slate-50" title="Ajouter des photos" aria-label="Ajouter des photos" @click="triggerPhotos">
              <i class="fa-regular fa-image"></i>
              <span v-if="uploadState.photos" class="text-xs font-semibold text-tlink-blue">{{ uploadState.photos }}</span>
            </button>
            <button type="button" class="inline-flex h-9 items-center gap-1 rounded-full border border-slate-200 px-3 text-sm text-slate-600 hover:bg-slate-50" title="Ajouter une vidéo" aria-label="Ajouter une vidéo" @click="triggerVideo">
              <i class="fa-solid fa-video"></i>
              <span v-if="uploadState.hasVideo" class="text-xs font-semibold text-tlink-blue">1</span>
            </button>
            <span class="mx-1 hidden h-5 w-px bg-slate-200 sm:block" aria-hidden="true"></span>
            <input type="hidden" name="visibility" :value="form.visibility" />
            <input type="hidden" name="sentiment" :value="form.sentiment" />
            <div ref="composerMenus" class="flex flex-wrap items-center gap-1.5">
              <div class="relative">
                <button
                  type="button"
                  class="flex h-9 items-center gap-2 rounded-full border border-slate-200 px-3 text-sm text-slate-700 hover:bg-slate-50"
                  aria-haspopup="listbox"
                  :aria-expanded="openMenu === 'visibility'"
                  :aria-label="`Qui peut voir cette publication : ${currentVisibility?.title ?? ''}`"
                  :title="`Qui peut voir cette publication : ${currentVisibility?.title ?? ''}`"
                  @click="toggleMenu('visibility')"
                >
                  <i class="fa-solid w-4 text-center text-tlink-blue" :class="currentVisibility?.icon"></i>
                  <span class="hidden sm:inline">{{ currentVisibility?.title }}</span>
                  <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                </button>
                <ul v-if="openMenu === 'visibility'" role="listbox" class="absolute left-0 z-20 mt-1 min-w-44 rounded-xl border border-slate-200 bg-white p-1 shadow-lg">
                  <li v-for="item in visibilityChoices" :key="item.value" role="option" :aria-selected="form.visibility === item.value">
                    <button
                      type="button"
                      class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm"
                      :class="form.visibility === item.value ? 'bg-slate-100 text-tlink-blue' : 'text-slate-700 hover:bg-slate-50'"
                      @click="chooseVisibility(item.value)"
                    >
                      <i class="fa-solid w-4 text-center" :class="item.icon"></i>
                      <span>{{ item.title }}</span>
                    </button>
                  </li>
                </ul>
              </div>

              <div class="relative">
                <button
                  type="button"
                  class="flex h-9 items-center gap-2 rounded-full border border-slate-200 px-3 text-sm text-slate-700 hover:bg-slate-50"
                  aria-haspopup="listbox"
                  :aria-expanded="openMenu === 'sentiment'"
                  :aria-label="`Ton de la publication : ${currentSentiment?.title ?? ''}`"
                  :title="`Ton de la publication : ${currentSentiment?.title ?? ''}`"
                  @click="toggleMenu('sentiment')"
                >
                  <i class="fa-regular w-4 text-center text-tlink-blue" :class="currentSentiment?.icon"></i>
                  <span class="hidden sm:inline">{{ currentSentiment?.title }}</span>
                  <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                </button>
                <ul v-if="openMenu === 'sentiment'" role="listbox" class="absolute left-0 z-20 mt-1 min-w-44 rounded-xl border border-slate-200 bg-white p-1 shadow-lg">
                  <li v-for="item in sentimentChoices" :key="item.value" role="option" :aria-selected="form.sentiment === item.value">
                    <button
                      type="button"
                      class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm"
                      :class="form.sentiment === item.value ? 'bg-rose-50 text-tlink-blue' : 'text-slate-700 hover:bg-slate-50'"
                      @click="chooseSentiment(item.value)"
                    >
                      <i class="fa-regular w-4 text-center" :class="item.icon"></i>
                      <span>{{ item.title }}</span>
                    </button>
                  </li>
                </ul>
              </div>
            </div>
          </div>
            <button class="btn-primary shrink-0" type="submit" :disabled="publishing || !form.content.trim()" :aria-busy="publishing">
              <i v-if="publishing" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>{{ publishing ? 'Envoi…' : 'Publier' }}
            </button>
          </div>
        </form>

        <button v-if="incoming.length" type="button" class="flex w-full items-center justify-center gap-2 rounded-full bg-tlink-blue px-4 py-2.5 text-sm font-semibold text-white shadow-soft hover:bg-tlink-blue-700" @click="showIncoming">
          <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
          {{ incoming.length }} nouvelle{{ incoming.length > 1 ? 's' : '' }} publication{{ incoming.length > 1 ? 's' : '' }}
        </button>

        <template v-for="(post, postIndex) in posts" :key="post.id">
        <FeedPost :post="post" :index="postIndex" :feed="feed" />

        <aside v-if="data.advert && (postIndex === 1 || (postIndex === 0 && posts.length === 1))" class="card overflow-hidden p-0" aria-label="Publicité">
          <a v-if="data.advert.url" :href="data.advert.url" target="_blank" rel="noopener noreferrer sponsored" class="block">
            <img :src="data.advert.image_url" :alt="data.advert.title" class="w-full object-cover" loading="lazy" />
          </a>
          <img v-else :src="data.advert.image_url" :alt="data.advert.title" class="w-full object-cover" loading="lazy" />
          <p class="px-4 py-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Publicité</p>
        </aside>
        </template>

        <div v-if="posts.length === 0" class="card flex flex-col items-center gap-3 px-6 py-10 text-center">
          <span class="grid h-16 w-16 place-items-center rounded-full bg-rose-50 text-2xl text-tlink-blue" aria-hidden="true"><i class="fa-regular fa-comments"></i></span>
          <p class="font-display text-lg font-semibold text-slate-900">Le fil commence avec toi</p>
          <p class="max-w-sm text-sm text-slate-600">Partage une actualité, une photo ou une idée avec la communauté.</p>
          <button v-if="data.auth.isAuthenticated" type="button" class="btn-primary" @click="focusComposer">Écrire une publication</button>
        </div>

        <div ref="feedEnd" aria-live="polite">
          <div v-if="loadingMore" class="space-y-4">
            <span class="sr-only">Chargement des publications</span>
            <div v-for="n in 2" :key="n" class="card p-4" aria-hidden="true">
              <div class="flex items-center gap-3"><span class="skeleton h-10 w-10 rounded-full"></span><span class="skeleton h-4 w-40"></span></div>
              <span class="skeleton mt-4 h-4 w-full"></span><span class="skeleton mt-2 h-4 w-2/3"></span><span class="skeleton mt-4 h-40 w-full"></span>
            </div>
          </div>
          <div v-else-if="loadFailed" class="card flex flex-wrap items-center justify-center gap-3 p-4 text-sm text-slate-700">
            La suite n’a pas pu être chargée.
            <button type="button" class="btn-secondary" @click="loadMore">Réessayer</button>
          </div>
          <p v-else-if="!hasMore && posts.length" class="py-6 text-center text-sm font-semibold text-slate-500"><i class="fa-regular fa-circle-check mr-2 text-emerald-600" aria-hidden="true"></i>Tu es à jour</p>
        </div>
        </section>

        <aside class="hidden lg:col-span-3 lg:block">
          <div class="sticky top-[5.25rem] space-y-4">
            <PartnersCarousel v-if="data.partners?.length" :partners="data.partners" :per-page="2" />
            <UpcomingActivities v-if="data.upcomingEnabled" :entries="data.upcoming ?? []" :challenges-url="data.links?.challenges" :clubs-url="data.links?.clubs" />
            <PendingMemberships v-if="data.pendingMemberships" v-bind="data.pendingMemberships" />
          </div>
        </aside>
      </div>
    </main>

    <FeedOverlay :feed="feed" />
  </div>
</template>
