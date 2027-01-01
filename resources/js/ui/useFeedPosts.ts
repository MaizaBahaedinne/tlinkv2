import { onBeforeUnmount, reactive, ref } from 'vue';

// Publications affichées avec leurs actions (réagir, commenter, partager, gérer) : partagé par le fil et la page d'un membre.

export type FeedComment = {
  id: number;
  content: string;
  author: string;
  author_id?: number | null;
  author_verified?: boolean;
  author_avatar_url?: string | null;
  created_at: string | null;
};

export type FeedPostData = {
  id: number;
  content: string;
  type: string;
  visibility: string;
  sentiment: string;
  comments_enabled: boolean;
  can_manage: boolean;
  published_at: string | null;
  author?: { id: number; name: string; headline?: string | null; avatar_url?: string | null; verified?: boolean };
  attachments: Array<{ url: string; srcset?: string | null; mime_type: string; kind: 'image' | 'video' }>;
  counts: { comments: number; reactions: number; shares: number; views: number };
  reactions: Record<string, number>;
  my_reaction?: string | null;
  comments_preview: Array<FeedComment & { replies: FeedComment[] }>;
};

type Options = {
  posts: FeedPostData[];
  csrf: string;
  authenticated: boolean;
  /** Recharge les publications après une action refusée, pour effacer l'affichage anticipé. */
  refresh: () => Promise<void>;
};

const VIEW_DELAY = 1500;

export function useFeedPosts(options: Options) {
  const posts = ref<FeedPostData[]>(options.posts.map((post) => ({ ...post })));
  const drafts = reactive<Record<string, string>>({});
  const inFlight = new Set<number>();

  const photo = ref<{ url: string; alt: string } | null>(null);
  const toast = ref<string | null>(null);
  let toastTimer: number | undefined;

  const reactingTo = ref<number | null>(null);
  const reacted = ref<number | null>(null);

  function showError(message: string) {
    toast.value = message;
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => (toast.value = null), 4500);
  }

  async function call(method: 'GET' | 'POST', url: string, body?: FormData | Record<string, unknown>): Promise<any> {
    const headers: Record<string, string> = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': options.csrf };
    let payload: FormData | string | undefined;
    if (body instanceof FormData) {
      payload = body;
    } else if (body) {
      headers['Content-Type'] = 'application/json';
      payload = JSON.stringify(body);
    }
    const response = await fetch(url, { method, headers, body: payload, credentials: 'same-origin' });
    const json = await response.json().catch(() => ({}));
    if (!response.ok) {
      const first = json?.errors ? (Object.values(json.errors)[0] as string[] | undefined)?.[0] : null;
      throw new Error(first ?? json?.message ?? 'Action impossible pour le moment.');
    }
    return json;
  }

  function applyPost(updated: FeedPostData, front = false) {
    const at = posts.value.findIndex((post) => post.id === updated.id);
    if (at >= 0) posts.value[at] = updated;
    else if (front) posts.value.unshift(updated);
  }

  async function act(post: FeedPostData, run: () => Promise<any>) {
    inFlight.add(post.id);
    try {
      const json = await run();
      if (json?.deleted) posts.value = posts.value.filter((item) => item.id !== post.id);
      else if (json?.post) applyPost(json.post);
    } catch (error) {
      showError((error as Error).message);
      await options.refresh();
    } finally {
      inFlight.delete(post.id);
    }
  }

  function react(post: FeedPostData, type: string) {
    // Affichage immédiat, puis alignement sur la réponse du serveur.
    const previous = post.my_reaction ?? null;
    const counts = { ...post.reactions };
    if (previous) {
      counts[previous] = (counts[previous] ?? 1) - 1;
      if (counts[previous] <= 0) delete counts[previous];
    }
    if (previous === type) {
      post.my_reaction = null;
      post.counts.reactions = Math.max(0, post.counts.reactions - 1);
    } else {
      counts[type] = (counts[type] ?? 0) + 1;
      post.my_reaction = type;
      if (!previous) post.counts.reactions += 1;
    }
    post.reactions = counts;
    void act(post, () => call('POST', `/posts/${post.id}/react`, { reaction_type: type }));
  }

  function chooseReaction(post: FeedPostData, type: string) {
    reactingTo.value = null;
    reacted.value = post.id;
    react(post, type);
  }

  async function sendComment(post: FeedPostData, key: string, parentId: number | null = null) {
    const content = (drafts[key] ?? '').trim();
    if (!content) return;
    drafts[key] = '';
    await act(post, () => call('POST', `/posts/${post.id}/comment`, { content, parent_id: parentId }));
  }

  function share(post: FeedPostData) {
    void act(post, () => call('POST', `/posts/${post.id}/share`, { channel: 'internal' }));
  }

  // Formulaires de gestion d'une publication (modifier, commentaires, supprimer) : envoyés sans recharger.
  function managePost(post: FeedPostData, event: Event, confirmation?: string) {
    if (confirmation && !window.confirm(confirmation)) return;
    const form = event.target as HTMLFormElement;
    form.closest('details')?.removeAttribute('open');
    void act(post, () => call('POST', form.action, new FormData(form)));
  }

  // Une publication compte comme vue quand elle est restée à l'écran un instant (une fois par membre, côté serveur).
  const viewTimers = new Map<Element, number>();
  const viewObserver = 'IntersectionObserver' in window && options.authenticated
    ? new IntersectionObserver((entries) => {
        for (const entry of entries) {
          window.clearTimeout(viewTimers.get(entry.target));
          if (entry.isIntersecting) viewTimers.set(entry.target, window.setTimeout(() => markViewed(entry.target as HTMLElement), VIEW_DELAY));
        }
      }, { threshold: 0.3 })
    : null;

  function markViewed(element: HTMLElement) {
    viewObserver?.unobserve(element);
    const post = posts.value.find((item) => item.id === Number(element.dataset.post));
    const key = `tlink.viewed.${element.dataset.post}`;
    if (!post || post.can_manage || sessionStorage.getItem(key)) return;
    sessionStorage.setItem(key, '1');
    call('POST', `/posts/${post.id}/view`).catch(() => sessionStorage.removeItem(key));
  }

  const trackView = {
    mounted: (element: HTMLElement) => viewObserver?.observe(element),
    unmounted: (element: HTMLElement) => viewObserver?.unobserve(element),
  };

  onBeforeUnmount(() => {
    viewObserver?.disconnect();
    window.clearTimeout(toastTimer);
  });

  return { authenticated: options.authenticated, csrf: options.csrf, posts, drafts, inFlight, photo, toast, reactingTo, reacted, showError, call, applyPost, chooseReaction, sendComment, share, managePost, trackView };
}

export type FeedStore = ReturnType<typeof useFeedPosts>;

export const reactionLabels: Record<string, string> = {
  like: 'J’aime',
  support: 'Soutien',
  insightful: 'Inspirant',
  celebrate: 'Bravo',
};

export const allVisibilityChoices = [
  { value: 'public', icon: 'fa-earth-africa', title: 'Public' },
  { value: 'authenticated', icon: 'fa-user-group', title: 'Communauté' },
  { value: 'entity', icon: 'fa-building', title: 'Entité' },
  { value: 'department', icon: 'fa-diagram-project', title: 'Département' },
  { value: 'club', icon: 'fa-people-group', title: 'Club' },
  { value: 'restricted', icon: 'fa-lock', title: 'Restreint' },
];

export const sentimentChoices = [
  { value: 'neutral', icon: 'fa-face-meh', title: 'Neutre' },
  { value: 'positive', icon: 'fa-face-smile', title: 'Positif' },
  { value: 'negative', icon: 'fa-face-frown', title: 'Négatif' },
  { value: 'inspired', icon: 'fa-lightbulb', title: 'Inspiré' },
  { value: 'grateful', icon: 'fa-hands-praying', title: 'Reconnaissant' },
];

export function plural(count: number, word: string): string {
  return `${count} ${word}${count > 1 ? 's' : ''}`;
}

export function initialsOf(name: string): string {
  return name.trim().split(/\s+/).map((part) => part[0]).join('').slice(0, 2).toUpperCase();
}
