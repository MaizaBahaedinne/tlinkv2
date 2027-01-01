<script setup lang="ts">
import { computed, ref } from 'vue';

// Texte d'une publication : adresses cliquables et raccourcies, long texte replié.
const LIMIT = 420;
const MAX_LINES = 8;

const props = defineProps<{ text: string }>();
const expanded = ref(false);

const isLong = computed(() => props.text.length > LIMIT * 1.2 || props.text.split('\n').length > MAX_LINES + 2);

const visible = computed(() => {
  if (expanded.value || !isLong.value) return props.text;
  const lines = props.text.split('\n').slice(0, MAX_LINES).join('\n');
  if (lines.length <= LIMIT) return `${lines}…`;
  const space = Math.max(lines.lastIndexOf(' ', LIMIT), lines.lastIndexOf('\n', LIMIT));
  return `${lines.slice(0, space > LIMIT / 2 ? space : LIMIT).replace(/[\s.,;:…]+$/, '')}…`;
});

const parts = computed(() => visible.value.split(/(https?:\/\/[^\s<>"]+)/g).filter(Boolean).flatMap((part) => {
  if (!/^https?:\/\//.test(part)) return [{ text: part, url: null, domain: '' }];
  // La ponctuation qui suit une adresse n'en fait pas partie.
  const url = part.replace(/[.,;:!?)\]…]+$/, '');
  try {
    const parsed = new URL(url);
    const path = `${parsed.pathname}${parsed.search}`.replace(/\/$/, '');
    const label = parsed.hostname.replace(/^www\./, '') + (path.length > 24 ? `${path.slice(0, 24)}…` : path);
    return [{ text: label, url: parsed.href }, { text: part.slice(url.length), url: null }];
  } catch {
    return [{ text: part, url: null }];
  }
}));
</script>

<template>
  <p class="whitespace-pre-line text-[15px] leading-6 text-slate-700 [overflow-wrap:anywhere]">
    <template v-for="(part, index) in parts" :key="index"><a v-if="part.url" :href="part.url" target="_blank" rel="noopener noreferrer nofollow" class="font-semibold text-tlink-blue hover:underline">{{ part.text }}</a><template v-else>{{ part.text }}</template></template>
  </p>
  <button v-if="isLong" type="button" class="mt-1 inline-flex min-h-11 items-center text-sm font-semibold text-slate-600 hover:text-tlink-blue" :aria-expanded="expanded" @click="expanded = !expanded">{{ expanded ? 'Voir moins' : 'Voir plus' }}</button>
</template>
