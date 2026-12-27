<script setup lang="ts">
import { useStore, type Department } from '../gear'
import { useStoreText } from '../i18n'

defineProps<{ selected?: string[] }>()
defineEmits<{ select: [department: Department] }>()
const page = useStore()
const { t } = useStoreText()
</script>

<template>
    <nav class="wrap categories" :aria-label="t('departments')">
        <button v-for="item in page.props.departments" :key="item.slug"
            :aria-current="selected?.includes(item.slug) || undefined" @click="$emit('select', item)">
            <img :src="item.image" alt="" width="360" height="360">
            <span>{{ item.name }}</span>
        </button>
    </nav>
</template>
