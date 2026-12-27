<script setup lang="ts">
import { ref } from 'vue'
import { languages, useStoreText, type Locale } from '../../i18n'
import type { Texts } from '../../directory'

const props = defineProps<{ initial?: Texts, slug?: string, readonly?: boolean }>()
const emit = defineEmits<{ save: [name: Record<Locale,string>, slug: string] }>()
const { t } = useStoreText()
const tab = ref<Locale>('en')
const names = ref({ en: '', es: '', 'pt-BR': '', ...props.initial })
const slug = ref(props.slug ?? '')
const edited = ref(false)
function suggest(value: string) {
    if (!props.slug && !edited.value && tab.value === 'en') {
        slug.value = value.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().replace(/[^a-z0-9]+/g, '-')
            .slice(0, 80).replace(/^-|-$/g, '')
    }
}
function submit() {
    if (!names.value.en.trim()) tab.value = 'en'
    emit('save', names.value, slug.value)
}
</script>

<template>
    <form class="stack padded" novalidate @submit.prevent="!readonly && submit()">
        <div class="switches" role="group" :aria-label="t('language')">
            <button v-for="(language, code) in languages" :key="code" type="button" :aria-label="language"
                :aria-pressed="tab === code" @click="tab = code">
                {{ code.toUpperCase() }} <span v-if="!names[code].trim()" class="attention">•</span>
            </button>
        </div>
        <label>{{ t('name') }} · {{ languages[tab] }} {{ tab === 'en' ? '*' : '' }}
            <input v-model="names[tab]" :readonly="readonly" :name="'name.'+tab" :lang="tab" :required="tab==='en'" maxlength="255"
                @input="suggest(($event.target as HTMLInputElement).value)">
        </label>
        <small v-if="!names[tab].trim()" class="attention">{{ t('incompleteLocale') }}</small>
        <label>{{ t('slug') }} *
            <input v-model="slug" name="slug" required maxlength="80" :readonly="!!props.slug" @input="edited = true">
            <small>{{ t('fixedSlug') }}</small>
        </label>
        <slot />
    </form>
</template>
