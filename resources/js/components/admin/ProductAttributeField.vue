<script setup lang="ts">
import { ref } from 'vue'
import { useAttributes, type Attribute } from '../../attributes'
import type { Texts } from '../../directory'
import { languages, useStoreText, type Locale } from '../../i18n'

withDefaults(defineProps<{ item: Attribute, required: boolean, readonly?: boolean, enforce?: boolean }>(), { enforce: true })
const { t } = useStoreText()
const { label } = useAttributes()
const value = defineModel<string | boolean>({ default: '' })
const translations = defineModel<Texts>('translations', { default: () => ({}) })
const tab = ref<Locale>('en')
</script>

<template>
    <div v-if="item.type === 'text'">
        <div class="switches" role="group" :aria-label="label(item)">
            <button v-for="(language, code) in languages" :key="code" type="button" :aria-pressed="tab === code"
                :aria-label="language" @click="tab = code">{{ code.toUpperCase() }}</button>
        </div>
        <label>{{ label(item) }} · {{ languages[tab] }} {{ required && tab === 'en' ? '*' : '' }}
            <textarea :readonly="readonly" :lang="tab" :value="translations[tab] ?? ''" rows="2" :required="enforce && required && tab === 'en'"
                @input="translations = { ...translations, [tab]: ($event.target as HTMLTextAreaElement).value }" />
        </label>
    </div>
    <label v-else>{{ label(item) }} {{ item.unit ? '(' + item.unit + ')' : '' }} {{ required ? '*' : '' }}
        <select v-if="item.type === 'select'" v-model="value" :disabled="readonly" :required="enforce && required">
            <option value="">{{ t('choose') }}</option>
            <option v-for="option in item.options" :key="option.id" :value="option.slug">{{ label(option) }}</option>
        </select>
        <select v-else-if="item.type === 'boolean'" v-model="value" :disabled="readonly" :required="enforce && required">
            <option value="">{{ t('choose') }}</option>
            <option :value="true">{{ t('yes') }}</option><option :value="false">{{ t('no') }}</option>
        </select>
        <input v-else :readonly="readonly" :value="value" type="number" step="0.0001" min="-9999999999.9999"
            max="9999999999.9999" :required="enforce && required" @input="value = ($event.target as HTMLInputElement).value">
    </label>
</template>
