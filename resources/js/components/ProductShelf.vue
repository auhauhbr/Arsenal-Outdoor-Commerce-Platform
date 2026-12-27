<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue'
import { computed, onMounted, onUnmounted, ref, useTemplateRef } from 'vue'
import type { Product } from '../gear'
import { useStoreText } from '../i18n'
import ProductCard from './ProductCard.vue'

const props = defineProps<{ camping?: boolean, products: Product[], arrivals?: Product[] }>()
defineEmits<{ view: [item: Product] }>()
const { t } = useStoreText()
const groups = ['top', 'arrivals'] as const
const group = ref<typeof groups[number]>('top')
const items = computed(() => group.value === 'arrivals' && props.arrivals ? props.arrivals : props.products)
const track = useTemplateRef('track')
const start = ref(true)
const end = ref(false)

function update() {
    const el = track.value!
    start.value = el.scrollLeft < 2
    end.value = el.scrollLeft + el.clientWidth >= el.scrollWidth - 2
}

function selectGroup(tab: typeof groups[number]) {
    group.value = tab
    track.value?.scrollTo({ left: 0, behavior: 'instant' })
}

function slide(direction: number) {
    const el = track.value!
    const gap = parseFloat(getComputedStyle(el).columnGap)
    el.scrollBy({ left: direction * (el.clientWidth + gap) })
}

const observer = new ResizeObserver(update)
onMounted(() => observer.observe(track.value!))
onUnmounted(() => observer.disconnect())
</script>

<template>
    <section class="wrap shelf" :aria-label="t(camping ? 'essentials' : 'featured')">
        <div class="section-head">
            <h2>{{ t(camping ? 'essentials' : 'featured') }}</h2>
            <div v-if="!camping" class="tabs flex">
                <button v-for="tab in groups" :key="tab" :aria-pressed="group === tab"
                    @click="selectGroup(tab)">{{ t(tab) }}</button>
            </div>
            <div class="controls flex gap-2">
                <button class="icon" :disabled="start" :aria-label="t('previous')" @click="slide(-1)"><ChevronLeft /></button>
                <button class="icon" :disabled="end" :aria-label="t('next')" @click="slide(1)"><ChevronRight /></button>
            </div>
        </div>
        <div ref="track" class="track" @scroll="update">
            <ProductCard v-for="item in items" :key="item.id" :item="item" @view="$emit('view', $event)" />
        </div>
    </section>
</template>
