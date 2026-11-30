<script setup>
/**
 * Ficha detallada de una figura, abierta desde la colección.
 *
 * El componente mantiene un `visible` independiente de la prop para que la
 * transición de salida alcance a dibujarse: si se ocultara apenas la prop
 * pasa a `null`, el modal desaparecería de golpe. Escape y el bloqueo del
 * scroll y el foco los maneja `useDismissableOverlay`, igual que el revelado de tiradas.
 *
 * El extracto se muestra solo para personajes descubiertos: es la regla
 * anti-spoiler que mantiene la gracia de la colección.
 */
import { computed, ref, watch } from 'vue';
import { rarityMeta } from '../lib/rarity';
import { useDismissableOverlay } from '../composables/useDismissableOverlay';
import CharacterPortrait from './CharacterPortrait.vue';
import CloseButton from './CloseButton.vue';
import RarityBadge from './RarityBadge.vue';
import RarityStars from './RarityStars.vue';

const props = defineProps({
    character: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const displayed = ref(null);
const dialog = ref(null);
const meta = computed(() => (displayed.value ? rarityMeta(displayed.value.rarity) : rarityMeta(1)));
const linkLabel = computed(() => {
    const url = displayed.value?.wiki_url ?? '';

    if (!url) {
        return '';
    }

    if (url.includes('wikipedia.org')) {
        return 'Leer el artículo completo en Wikipedia';
    }

    try {
        return `Ver más en ${new URL(url).hostname.replace(/^www\./, '')}`;
    } catch {
        return 'Ver más información';
    }
});

function close() {
    emit('close');
}

watch(
    () => props.character,
    (character) => {
        if (character) {
            displayed.value = character;
        }
    },
    { immediate: true },
);

function onAfterLeave() {
    if (!props.character) {
        displayed.value = null;
    }
}

useDismissableOverlay({ active: () => Boolean(props.character), onEscape: close, container: dialog });
</script>

<template>
    <Teleport to="body">
        <Transition name="modal" @after-leave="onAfterLeave">
            <div v-if="character && displayed" ref="dialog" tabindex="-1" class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-6" role="dialog" aria-modal="true" :aria-label="`Detalle de ${displayed.name}`">
                <div class="absolute inset-0 bg-night-950/85 backdrop-blur-md" @click="close" />

                <div
                    class="relative z-10 flex max-h-[92vh] w-full max-w-3xl flex-col overflow-hidden rounded-t-3xl border bg-night-900 shadow-[0_40px_120px_-40px_rgba(0,0,0,1)] sm:rounded-3xl md:grid md:grid-cols-[300px_1fr]"
                    :style="{ borderColor: meta.border }"
                >
                    <CloseButton class="absolute right-3 top-3 z-20" label="Cerrar detalle de la figura" @click="close" />

                    <div class="relative h-64 shrink-0 overflow-hidden md:h-auto">
                        <CharacterPortrait :image="displayed.image" :name="displayed.name" :owned="displayed.owned" />

                        <div class="absolute inset-0 bg-gradient-to-t from-night-900 via-transparent to-transparent md:bg-gradient-to-r" />
                        <RarityBadge
                            class="absolute bottom-4 left-4"
                            size="lg"
                            :rarity="displayed.rarity"
                            :label="`${meta.label} · ${displayed.rarity}★`"
                        />
                    </div>

                    <div class="flex flex-1 flex-col overflow-y-auto p-5 sm:p-7">
                        <div class="flex items-center gap-2">
                            <RarityStars :rarity="displayed.rarity" size="lg" />
                            <span class="text-[10px] uppercase tracking-[0.22em] text-bone-400">{{ displayed.category }}</span>
                        </div>

                        <h2 class="mt-2 font-display text-2xl font-semibold leading-tight text-bone-50 sm:text-3xl">
                            {{ displayed.name }}
                        </h2>
                        <p class="mt-1 text-sm text-gold-300/90">{{ displayed.role }}</p>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <span class="chip">{{ displayed.era }}</span>
                            <span class="chip">{{ displayed.quantity }} {{ displayed.quantity === 1 ? 'copia' : 'copias' }}</span>
                            <span v-if="!displayed.owned" class="chip border-rare-1/30 text-rare-1">No descubierto</span>
                        </div>

                        <div class="divider my-5" />

                        <template v-if="displayed.owned">
                            <p class="text-[13.5px] leading-relaxed text-bone-200/90">
                                {{ displayed.extract || 'Sin resumen disponible.' }}
                            </p>

                            <a
                                v-if="displayed.wiki_url"
                                :href="displayed.wiki_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="mt-6 inline-flex items-center gap-2 text-xs font-semibold text-gold-300 transition hover:text-gold-200"
                            >
                                {{ linkLabel }}
                                <svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M7 17L17 7M9 7h8v8" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </a>
                        </template>

                        <template v-else>
                            <div class="rounded-xl border border-dashed line-strong surface-2 p-4 text-center">
                                <p class="font-display text-sm text-bone-200">Figura sin descubrir</p>
                                <p class="mt-1 text-xs leading-relaxed text-bone-400">
                                    Este personaje todavía no está en tu colección. Tirá de la palanca para revelar su retrato y su historia.
                                </p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.modal-enter-active,
.modal-leave-active {
    transition: opacity 0.22s ease;
}

.modal-enter-active > div:last-child,
.modal-leave-active > div:last-child {
    transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
}

.modal-enter-from,
.modal-leave-to {
    opacity: 0;
}

.modal-enter-from > div:last-child,
.modal-leave-to > div:last-child {
    transform: translateY(24px) scale(0.98);
}
</style>
