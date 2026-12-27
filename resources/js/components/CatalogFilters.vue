<script setup lang="ts">
import { ChevronDown } from '@lucide/vue'
import { ref, watch } from 'vue'
import type { FilterGroup, Selection } from '../catalog'
import { useStoreText } from '../i18n'

const props = defineProps<{ groups: FilterGroup[], selection: Selection }>()
const emit = defineEmits<{ toggle: [key: string, value: string], change: [selection: Selection] }>()
const { t } = useStoreText()
const minimum = ref('')
const maximum = ref('')

watch(() => props.selection, ({ min, max }) => {
    minimum.value = min ? String(Number(min) / 100) : ''
    maximum.value = max ? String(Number(max) / 100) : ''
}, { immediate: true })

function cents(value: string) {
    if (!value) return undefined
    const [whole, fraction = ''] = Number(value).toFixed(2).split('.')
    return String(Number(whole + fraction))
}

function apply() {
    emit('change', { min: cents(minimum.value), max: cents(maximum.value) })
}
</script>

<template>
    <div class="filter-list">
        <template v-for="group in groups" :key="group.key">
            <details v-if="group.type === 'brand' || group.type === 'category' || selection.filters?.[group.key] || group.options.some(option => option.count)"
                :open="group.type !== 'number' || !!selection.filters?.[group.key]">
                <summary>{{ group.name || t(group.key === 'category' ? 'category' : 'brand') }}<ChevronDown :size="18" /></summary>
                <label v-for="option in group.options" :key="option.value">
                    <input type="checkbox" :name="group.key" :value="option.value"
                        :checked="selection.filters?.[group.key]?.includes(option.value) ?? false"
                        @change="emit('toggle', group.key, option.value)">
                    {{ option.label }}
                    <span class="ml-auto">({{ option.count }})</span>
                </label>
            </details>
            <details v-if="group.type === 'brand'" open>
                <summary>{{ t('range') }} (USD)<ChevronDown :size="18" /></summary>
                <form class="range" @submit.prevent="apply">
                    <input :value="minimum" type="number" min="0" max="21474836.47" step="0.01"
                        :placeholder="t('minimum')" :aria-label="t('minimum')" @input="minimum = ($event.target as HTMLInputElement).value">
                    <input :value="maximum" type="number" :min="minimum || 0" max="21474836.47" step="0.01"
                        :placeholder="t('maximum')" :aria-label="t('maximum')" @input="maximum = ($event.target as HTMLInputElement).value">
                    <button class="primary">{{ t('apply') }}</button>
                </form>
            </details>
        </template>
    </div>
</template>
