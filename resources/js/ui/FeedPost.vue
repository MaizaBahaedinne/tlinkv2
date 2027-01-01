<script setup lang="ts">
import PostText from './PostText.vue';
import { allVisibilityChoices, initialsOf, plural, reactionLabels, sentimentChoices, type FeedPostData, type FeedStore } from './useFeedPosts';

// Carte d'une publication : la même dans le fil et sur la page d'un membre.
const props = withDefaults(defineProps<{ post: FeedPostData; index: number; feed: FeedStore; sizes?: string }>(), {
  sizes: '(min-width: 1024px) 46vw, 92vw',
});

const { authenticated, csrf, drafts, photo, reactingTo, reacted, chooseReaction, sendComment, share, managePost, trackView: vTrackView } = props.feed;

function openPhoto(url: string, alt: string) {
  photo.value = { url, alt };
}

function photoAlt(post: FeedPostData): string {
  return `Photo publiée par ${post.author?.name ?? 'un membre'}`;
}

function revealImage(event: Event) {
  (event.target as HTMLElement).classList.remove('is-loading');
}

function focusComment(post: FeedPostData) {
  document.getElementById(`comment-${post.id}`)?.focus();
}

function countersOf(post: FeedPostData): string[] {
  const all: Array<[number, string]> = [[post.counts.reactions, 'réaction'], [post.counts.comments, 'commentaire'], [post.counts.shares, 'partage'], [post.counts.views, 'vue']];
  return all.filter(([count]) => count > 0).map(([count, word]) => plural(count, word));
}

function iconForReaction(type: string): string {
  if (type === 'like') return 'fa-thumbs-up';
  if (type === 'support') return 'fa-handshake';
  if (type === 'insightful') return 'fa-lightbulb';
  return 'fa-star';
}

function titleOf(choices: Array<{ value: string; title: string }>, value: string): string {
  return choices.find((item) => item.value === value)?.title ?? value;
}

function iconForVisibility(value: string): string {
  return allVisibilityChoices.find((item) => item.value === value)?.icon ?? 'fa-user-group';
}

function iconForSentiment(value: string): string {
  return sentimentChoices.find((item) => item.value === value)?.icon ?? 'fa-face-meh';
}

function authorInitials(name?: string): string {
  return initialsOf(name ?? 'Membre');
}

const relative = new Intl.RelativeTimeFormat('fr', { numeric: 'auto' });

function timeAgo(value: string | null): string {
  if (!value) return 'Brouillon';
  const seconds = Math.min(0, (Date.parse(value) - Date.now()) / 1000);
  if (seconds > -60) return 'à l’instant';
  const units: Array<[Intl.RelativeTimeFormatUnit, number]> = [['year', 31536000], ['month', 2592000], ['week', 604800], ['day', 86400], ['hour', 3600], ['minute', 60]];
  const [unit, size] = units.find(([, length]) => seconds <= -length) ?? ['minute', 60];
  return relative.format(Math.round(seconds / size), unit);
}

function formatPublishedAt(value: string | null): string {
  if (!value) return 'Brouillon';
  return new Date(value).toLocaleString('fr-FR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}
</script>

<template>
  <article v-track-view class="card feed-card p-4" :style="{ animationDelay: `${Math.min(index % 12, 4) * 60}ms` }" :data-post="post.id">
    <div class="mb-3 flex items-start justify-between gap-3">
      <div class="flex items-start gap-3">
        <img
          v-if="post.author?.avatar_url"
          :src="post.author.avatar_url"
          :alt="post.author?.name ?? 'avatar'"
          class="h-10 w-10 rounded-full border border-slate-200 object-cover"
          loading="lazy"
        />
        <span
          v-else
          class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-tlink-blue text-xs font-semibold text-white"
        >
          {{ authorInitials(post.author?.name) }}
        </span>
        <div>
          <p class="text-sm font-semibold text-slate-800">
            <a v-if="post.author?.id" :href="`/membres/${post.author.id}`" class="hover:text-tlink-blue hover:underline">{{ post.author.name }}</a>
            <template v-else>Membre Tunivisions</template>
            <i v-if="post.author?.verified" class="fa-solid fa-circle-check ml-1 text-[0.9em] text-sky-500" title="Profil vérifié" role="img" aria-label="Profil vérifié"></i>
          </p>
          <p class="text-xs text-slate-500">{{ post.author?.headline || 'Membre Tunivisions' }}</p>
          <p class="mt-0.5 text-xs text-slate-500">
            <time :datetime="post.published_at ?? undefined" :title="formatPublishedAt(post.published_at)">{{ timeAgo(post.published_at) }}</time>
          </p>
        </div>
      </div>
      <div class="flex items-center gap-2">
        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-slate-100 text-xs text-slate-600" role="img" :title="titleOf(allVisibilityChoices, post.visibility)" :aria-label="`Visibilité : ${titleOf(allVisibilityChoices, post.visibility)}`">
          <i class="fa-solid" :class="iconForVisibility(post.visibility)" aria-hidden="true"></i>
        </span>
        <span v-if="post.sentiment !== 'neutral'" class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-rose-50 text-xs text-tlink-blue" role="img" :title="titleOf(sentimentChoices, post.sentiment)" :aria-label="`Ton : ${titleOf(sentimentChoices, post.sentiment)}`">
          <i class="fa-regular" :class="iconForSentiment(post.sentiment)" aria-hidden="true"></i>
        </span>
        <details v-if="post.can_manage" class="relative">
          <summary class="flex h-11 w-11 cursor-pointer list-none items-center justify-center rounded-full border border-slate-300 text-xs text-slate-600 hover:bg-slate-50" title="Gérer la publication" aria-label="Gérer la publication">
            <i class="fa-solid fa-ellipsis"></i>
          </summary>
          <div class="absolute right-0 z-30 mt-2 w-72 rounded-xl border border-slate-200 bg-white p-3 shadow-soft">
            <form :action="`/posts/${post.id}`" method="post" class="space-y-2" @submit.prevent="managePost(post, $event)">
              <input type="hidden" name="_token" :value="csrf" />
              <input type="hidden" name="_method" value="PATCH" />
              <textarea
                name="content"
                rows="3"
                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs outline-none focus:border-tlink-blue"
                required
                :value="post.content"
              ></textarea>
              <button type="submit" class="min-h-11 w-full rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">
                Modifier le post
              </button>
            </form>

            <form :action="`/posts/${post.id}/comments-state`" method="post" class="mt-2" @submit.prevent="managePost(post, $event)">
              <input type="hidden" name="_token" :value="csrf" />
              <input type="hidden" name="_method" value="PATCH" />
              <button type="submit" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs hover:bg-slate-50">
                {{ post.comments_enabled ? 'Désactiver les commentaires' : 'Activer les commentaires' }}
              </button>
            </form>

            <form :action="`/posts/${post.id}`" method="post" class="mt-2" @submit.prevent="managePost(post, $event, 'Supprimer ce post ?')">
              <input type="hidden" name="_token" :value="csrf" />
              <input type="hidden" name="_method" value="DELETE" />
              <button type="submit" class="min-h-11 w-full rounded-lg border border-rose-300 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                Supprimer le post
              </button>
            </form>
          </div>
        </details>
      </div>
    </div>
    <PostText :text="post.content" />

    <div v-if="post.attachments.length" class="mt-3 grid gap-2">
      <template v-for="(attachment, idx) in post.attachments" :key="idx">
        <button v-if="attachment.kind === 'image'" type="button" class="group relative block w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100" :aria-label="`${photoAlt(post)} : voir en entier`" @click="openPhoto(attachment.url, photoAlt(post))">
          <img
            :src="attachment.url"
            :srcset="attachment.srcset ?? undefined"
            :sizes="sizes"
            :alt="photoAlt(post)"
            class="feed-photo is-loading max-h-96 min-h-40 w-full object-cover"
            :loading="index === 0 ? 'eager' : 'lazy'"
            decoding="async"
            @load="revealImage"
            @error="revealImage"
          />
          <span class="absolute bottom-2 right-2 rounded-full bg-black/70 px-3 py-1.5 text-xs font-semibold text-white" aria-hidden="true"><i class="fa-solid fa-expand mr-1.5"></i>Voir en entier</span>
        </button>
        <video
          v-else
          controls
          preload="metadata"
          class="max-h-96 w-full rounded-xl border border-slate-200"
        >
          <source :src="attachment.url" :type="attachment.mime_type" />
        </video>
      </template>
    </div>

    <div v-if="Object.keys(post.reactions).length" class="mt-2 flex flex-wrap gap-2 text-xs text-slate-600">
      <span v-for="(count, key) in post.reactions" :key="key" class="rounded-full bg-rose-50 px-2 py-1 text-tlink-blue" :title="reactionLabels[key] ?? key">
        <i class="fa-regular mr-1" :class="iconForReaction(key)"></i>{{ count }}
      </span>
    </div>

    <p v-if="countersOf(post).length" class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
      <span v-for="counter in countersOf(post)" :key="counter">{{ counter }}</span>
    </p>

    <div v-if="authenticated" class="mt-2 border-t border-slate-100 pt-2">
      <div v-if="reactingTo === post.id" :id="`reactions-${post.id}`" class="mb-2 grid grid-cols-4 gap-1 rounded-2xl border border-slate-200 bg-white p-1 shadow-soft" role="group" aria-label="Choisir une réaction">
        <button
          v-for="(label, reactionType) in reactionLabels"
          :key="reactionType"
          type="button"
          class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-xs font-semibold transition"
          :class="post.my_reaction === reactionType ? 'bg-tlink-blue text-white' : 'text-slate-700 hover:bg-slate-100'"
          :aria-pressed="post.my_reaction === reactionType"
          @click="chooseReaction(post, reactionType)"
        >
          <i class="text-lg" :class="[post.my_reaction === reactionType ? 'fa-solid' : 'fa-regular', iconForReaction(reactionType)]" aria-hidden="true"></i>{{ label }}
        </button>
      </div>
      <div class="flex gap-1">
        <button
          type="button"
          class="flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl text-sm font-semibold transition hover:bg-slate-100"
          :class="post.my_reaction ? 'text-tlink-blue' : 'text-slate-600'"
          :aria-expanded="reactingTo === post.id"
          :aria-controls="`reactions-${post.id}`"
          @click="reactingTo = reactingTo === post.id ? null : post.id"
        >
          <i :key="post.my_reaction ?? 'none'" :class="[post.my_reaction ? 'fa-solid' : 'fa-regular', iconForReaction(post.my_reaction ?? 'like'), reacted === post.id && post.my_reaction ? 'react-pop' : '']" aria-hidden="true"></i>{{ post.my_reaction ? reactionLabels[post.my_reaction] ?? 'Réagir' : 'Réagir' }}
        </button>
        <button v-if="post.comments_enabled" type="button" class="flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl text-sm font-semibold text-slate-600 transition hover:bg-slate-100" @click="focusComment(post)">
          <i class="fa-regular fa-comment" aria-hidden="true"></i>Commenter
        </button>
        <button type="button" class="flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl text-sm font-semibold text-slate-600 transition hover:bg-slate-100" @click="share(post)">
          <i class="fa-solid fa-share-nodes" aria-hidden="true"></i>Partager
        </button>
      </div>
    </div>

    <div v-if="!post.comments_enabled" class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
      Les commentaires sont désactivés pour cette publication.
    </div>

    <div v-if="post.comments_preview.length" class="mt-3 space-y-3">
      <div v-for="comment in post.comments_preview" :key="comment.id" class="rounded-xl bg-slate-50 px-3 py-3 text-xs text-slate-700">
        <div class="flex items-start gap-2">
          <img
            v-if="comment.author_avatar_url"
            :src="comment.author_avatar_url"
            :alt="comment.author"
            class="h-7 w-7 rounded-full border border-slate-200 object-cover"
            loading="lazy"
          />
          <span
            v-else
            class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-slate-200 text-[10px] font-semibold text-slate-700"
          >
            {{ authorInitials(comment.author) }}
          </span>
          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2">
              <strong>
                <a v-if="comment.author_id" :href="`/membres/${comment.author_id}`" class="hover:text-tlink-blue hover:underline">{{ comment.author }}</a>
                <template v-else>{{ comment.author }}</template>
                <i v-if="comment.author_verified" class="fa-solid fa-circle-check ml-1 text-[0.9em] text-sky-500" title="Profil vérifié" role="img" aria-label="Profil vérifié"></i>
              </strong>
              <span class="text-xs text-slate-500"><time :datetime="comment.created_at ?? undefined" :title="formatPublishedAt(comment.created_at)">{{ timeAgo(comment.created_at) }}</time></span>
            </div>
            <p class="mt-0.5 whitespace-pre-line text-xs text-slate-700">{{ comment.content }}</p>

            <div v-if="comment.replies.length" class="mt-2 space-y-2 border-l border-slate-200 pl-3">
              <div v-for="reply in comment.replies" :key="reply.id" class="rounded-lg bg-white px-2 py-2">
                <div class="flex items-start gap-2">
                  <img
                    v-if="reply.author_avatar_url"
                    :src="reply.author_avatar_url"
                    :alt="reply.author"
                    class="h-6 w-6 rounded-full border border-slate-200 object-cover"
                    loading="lazy"
                  />
                  <span
                    v-else
                    class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-slate-200 text-[10px] font-semibold text-slate-700"
                  >
                    {{ authorInitials(reply.author) }}
                  </span>
                  <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                      <strong>
                        <a v-if="reply.author_id" :href="`/membres/${reply.author_id}`" class="hover:text-tlink-blue hover:underline">{{ reply.author }}</a>
                        <template v-else>{{ reply.author }}</template>
                        <i v-if="reply.author_verified" class="fa-solid fa-circle-check ml-1 text-[0.9em] text-sky-500" title="Profil vérifié" role="img" aria-label="Profil vérifié"></i>
                      </strong>
                      <span class="text-xs text-slate-500"><time :datetime="reply.created_at ?? undefined" :title="formatPublishedAt(reply.created_at)">{{ timeAgo(reply.created_at) }}</time></span>
                    </div>
                    <p class="mt-0.5 whitespace-pre-line text-xs text-slate-700">{{ reply.content }}</p>
                  </div>
                </div>
              </div>
            </div>

            <details v-if="authenticated && post.comments_enabled" class="mt-2">
              <summary class="inline-flex min-h-9 cursor-pointer select-none items-center text-xs font-semibold text-tlink-blue">Répondre</summary>
              <form :action="`/posts/${post.id}/comment`" method="post" class="mt-2 flex gap-2" @submit.prevent="sendComment(post, `r-${comment.id}`, comment.id)">
                <input
                  v-model="drafts[`r-${comment.id}`]"
                  type="text"
                  name="content"
                  maxlength="1000"
                  required
                  placeholder="Ta réponse…"
                  :aria-label="`Répondre à ${comment.author}`"
                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-base sm:text-sm"
                />
                <button type="submit" class="min-h-11 min-w-11 rounded-xl bg-tlink-blue px-3 py-2 text-xs font-semibold text-white hover:bg-tlink-blue-700" title="Envoyer la réponse" aria-label="Envoyer la réponse">
                  <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                </button>
              </form>
            </details>
          </div>
        </div>
      </div>
    </div>

    <form v-if="authenticated && post.comments_enabled" :action="`/posts/${post.id}/comment`" method="post" class="mt-3 flex gap-2" @submit.prevent="sendComment(post, `c-${post.id}`)">
      <input
        :id="`comment-${post.id}`"
        v-model="drafts[`c-${post.id}`]"
        type="text"
        name="content"
        maxlength="1000"
        required
        placeholder="Écrire un commentaire…"
        aria-label="Écrire un commentaire"
        class="min-h-11 w-full rounded-xl border border-slate-300 px-3 py-2 text-base sm:text-sm"
      />
      <button type="submit" class="min-h-11 min-w-11 rounded-xl bg-tlink-blue px-3 py-2 text-xs font-semibold text-white hover:bg-tlink-blue-700" title="Envoyer le commentaire" aria-label="Envoyer le commentaire">
        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
      </button>
    </form>
  </article>
</template>
