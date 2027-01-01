<script setup lang="ts">
import { ref, watch } from 'vue';
import type { FeedStore } from './useFeedPosts';

// Par-dessus les publications : photo en entier et message d'erreur d'une action.
const props = defineProps<{ feed: FeedStore }>();
const { photo, toast } = props.feed;
const lightbox = ref<HTMLDialogElement | null>(null);

watch(photo, (shown) => { if (shown) lightbox.value?.showModal(); }, { flush: 'post' });
</script>

<template>
  <dialog ref="lightbox" class="m-auto max-h-[96dvh] max-w-[96vw] border-0 bg-transparent p-0 backdrop:bg-black/85" :aria-label="photo?.alt" @click="lightbox?.close()" @close="photo = null">
    <img v-if="photo" :src="photo.url" :alt="photo.alt" class="max-h-[96dvh] w-auto max-w-full rounded-xl object-contain" />
    <button type="button" class="fixed right-3 top-3 grid h-11 w-11 place-items-center rounded-full bg-black/70 text-lg text-white" aria-label="Fermer la photo"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
  </dialog>

  <div v-if="toast" class="fixed inset-x-0 bottom-[calc(var(--nav-space)+1rem)] z-50 mx-auto w-[90%] max-w-md rounded-2xl bg-tlink-blue px-4 py-3 text-sm font-semibold text-white shadow-soft lg:bottom-6" role="alert">{{ toast }}</div>
</template>
