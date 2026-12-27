<script setup lang="ts">
import { ChevronLeft, ChevronRight, X, ZoomIn } from '@lucide/vue'
import { computed, ref, useTemplateRef } from 'vue'
import { useStoreText } from '../i18n'

const props = defineProps<{ images: { path: string, alt: string }[] }>()
const { t } = useStoreText()
const index = ref(0)
const current = computed(() => props.images[index.value])
const multiple = computed(() => props.images.length > 1)
const modal = useTemplateRef('modal')

function move(step: number) {
    const count = props.images.length
    index.value = (index.value + step + count) % count
}
</script>

<template>
    <div class="gallery" @keydown.left.prevent="move(-1)" @keydown.right.prevent="move(1)">
        <div v-if="multiple" class="thumbnails">
            <button v-for="(image, i) in images" :key="image.path" :aria-pressed="index === i" @click="index = i">
                <img :src="image.path" :alt="image.alt">
            </button>
        </div>
        <button class="main-photo" :aria-label="t('zoom') + ' — ' + current.alt" @click="modal?.showModal()">
            <img :src="current.path" :alt="current.alt">
            <ZoomIn :size="22" />
        </button>
        <dialog ref="modal" class="zoom" :aria-label="t('zoom')">
            <button class="icon" :aria-label="t('close')" @click="modal?.close()"><X /></button>
            <img :src="current.path" :alt="current.alt">
            <template v-if="multiple">
                <button class="icon" :aria-label="t('previousImage')" @click="move(-1)"><ChevronLeft /></button>
                <button class="icon" :aria-label="t('nextImage')" @click="move(1)"><ChevronRight /></button>
            </template>
        </dialog>
    </div>
</template>
