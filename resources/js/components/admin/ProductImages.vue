<script lang="ts">
import type { Texts } from '../../directory'

export type GalleryItem = { id?: number, path: string, alt: Texts, file?: File }
</script>

<script setup lang="ts">
import { ArrowDown, ArrowUp, GripVertical, ImagePlus, Star, Trash2, X } from '@lucide/vue'
import { computed, onBeforeUnmount, ref, useTemplateRef } from 'vue'
import { languages, useStoreText, type Locale } from '../../i18n'

const props = defineProps<{
    options: string[], readonly: boolean, published: boolean, processing: boolean,
    errors: Record<string, string>, progress?: number | null,
}>()
const emit = defineEmits<{ change: [] }>()
const items = defineModel<GalleryItem[]>({ required: true })
const { t } = useStoreText()
const tab = ref<Locale>('en')
const picker = useTemplateRef('picker')
const zoom = useTemplateRef('zoom')
const enlarged = ref<GalleryItem>()
const dragging = ref<number | null>(null)
const over = ref(false)
const rejected = ref<string[]>([])
const available = computed(() => props.options.filter(path => !items.value.some(image => image.path === path)))
const locked = computed(() => props.readonly || props.processing)
const lastPublished = computed(() => props.published && items.value.length === 1)
function error(index: number) {
    const key = 'gallery.' + index
    return Object.entries(props.errors).find(([name]) => name === key || name.startsWith(key + '.'))?.[1]
}
function selectLocal(event: Event) {
    const select = event.target as HTMLSelectElement
    if (!select.value || locked.value || items.value.length >= 8) return
    items.value.push({ path: select.value, alt: {} })
    select.value = ''
    emit('change')
}
function add(files?: FileList | null) {
    over.value = false
    if (locked.value || !files?.length) return
    rejected.value = []
    for (const file of Array.from(files)) {
        if (items.value.length >= 8) rejected.value.push(file.name + ' · ' + t('photoFull'))
        else if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || !/\.(jpe?g|png|webp)$/i.test(file.name)
            || !file.size || file.size > 5 * 1024 * 1024) rejected.value.push(file.name + ' · ' + t('photoInvalid'))
        else items.value.push({ file, path: URL.createObjectURL(file), alt: {} })
    }
    if (picker.value) picker.value.value = ''
    emit('change')
}
function release(image: GalleryItem) {
    if (image.file) URL.revokeObjectURL(image.path)
}
onBeforeUnmount(() => items.value.forEach(release))
function remove(index: number) {
    if (locked.value || lastPublished.value || !window.confirm(t('photoConfirm'))) return
    release(items.value.splice(index, 1)[0])
    rejected.value = []
    emit('change')
}
function move(from: number, to: number) {
    if (locked.value || from === to || to < 0 || to >= items.value.length) return
    items.value.splice(to, 0, items.value.splice(from, 1)[0])
    emit('change')
}
function drop(event: DragEvent, index: number) {
    if (dragging.value !== null) move(dragging.value, index)
    else add(event.dataTransfer?.files)
    dragging.value = null
}
function inspect(image: GalleryItem) {
    enlarged.value = image
    zoom.value?.showModal()
}
</script>

<template>
    <section class="sheet" :aria-busy="processing" @dragover.prevent @drop.prevent="add($event.dataTransfer?.files)">
        <h2>{{ t('productImages') }} · {{ items.length }}/8</h2>
        <div class="stack padded">
            <template v-if="!readonly">
                <input ref="picker" type="file" hidden multiple accept="image/jpeg,image/png,image/webp" :disabled="processing"
                    @change="add(picker?.files)">
                <button type="button" class="drop" :class="{ over }" :disabled="processing || items.length >= 8"
                    @click="picker?.click()" @dragover.prevent="over = true" @dragleave="over = false">
                    <ImagePlus :size="21" />{{ t('pickPhotos') }}
                </button>
                <small>{{ t('photoLimits') }}</small>
                <label v-if="available.length && items.length < 8">{{ t('addImage') }}
                    <select name="image" :disabled="processing" @change="selectLocal">
                        <option value="">{{ t('choose') }}</option>
                        <option v-for="path in available" :key="path" :value="path">{{ path.split('/').pop() }}</option>
                    </select>
                </label>
            </template>
            <p v-if="processing && items.some(image => image.file)" role="status" class="accent">
                {{ progress != null && progress < 100 ? t('photoUploading') + ' · ' + progress + '%' : t('photoProcessing') }}
            </p>
            <ul v-if="rejected.length" role="alert" class="blocked">
                <li v-for="(message, i) in rejected" :key="i">{{ message }}</li>
            </ul>
            <p v-if="errors.gallery || errors.removed" role="alert" class="blocked">{{ errors.gallery || errors.removed }}</p>
            <p v-if="!items.length" class="attention">{{ t('issue_image') }}</p>
            <div v-else class="switches" role="group" :aria-label="t('photoAlt')">
                <button v-for="(language, code) in languages" :key="code" type="button" :aria-pressed="tab === code"
                    :aria-label="language" @click="tab = code">{{ code.toUpperCase() }}</button>
            </div>
            <ol class="photos">
                <li v-for="(image, index) in items" :key="image.path" @dragover.prevent @drop.stop.prevent="drop($event, index)">
                    <button type="button" class="thumb" :aria-label="t('zoom') + ' ' + (index + 1)" @click="inspect(image)">
                        <img :src="image.path" :alt="image.alt[tab] || image.alt.en || ''" draggable="false">
                        <span v-if="index === 0">{{ t('photoCover') }}</span>
                    </button>
                    <div>
                        <label>{{ t('photoAlt') }} · {{ tab.toUpperCase() }} · {{ index + 1 }}
                            <input v-model="image.alt[tab]" :lang="tab" maxlength="255" :readonly="locked">
                        </label>
                        <div v-if="!readonly" class="record-actions">
                            <span v-if="items.length > 1" class="handle" :draggable="!locked" aria-hidden="true"
                                @dragstart="dragging = index; $event.dataTransfer?.setData('text/plain', String(index))"
                                @dragend="dragging = null"><GripVertical :size="17" /></span>
                            <button v-for="action in [
                                { icon: Star, title: t('makeCover'), to: 0 },
                                { icon: ArrowUp, title: t('photoEarlier'), to: index - 1 },
                                { icon: ArrowDown, title: t('photoLater'), to: index + 1 },
                            ]" :key="action.title" type="button" class="icon" :title="action.title"
                                :aria-label="action.title + ' ' + (index + 1)" :disabled="locked || action.to === index || action.to < 0 || action.to >= items.length"
                                @click="move(index, action.to)"><component :is="action.icon" :size="16" /></button>
                            <button type="button" class="icon" :disabled="locked || lastPublished" :title="lastPublished ? t('photoKeep') : t('photoRemove')"
                                :aria-label="t('photoRemove') + ' ' + (index + 1)" @click="remove(index)"><Trash2 :size="16" /></button>
                        </div>
                        <p v-if="error(index)" role="alert" class="blocked">
                            <span v-if="image.file">{{ image.file.name }} · </span>{{ error(index) }}
                        </p>
                    </div>
                </li>
            </ol>
        </div>
        <dialog ref="zoom" class="zoom" :aria-label="t('zoom')" @click.self="zoom?.close()">
            <button type="button" class="icon" :aria-label="t('close')" @click="zoom?.close()"><X /></button>
            <img v-if="enlarged" :src="enlarged.path" :alt="enlarged.alt[tab] || enlarged.alt.en || ''">
        </dialog>
    </section>
</template>

<style scoped>
input[hidden] { display: none !important; }
.drop { display: flex; align-items: center; justify-content: center; gap: 9px; padding: 16px; border: 1px dashed var(--secondary); }
.drop.over, .drop:hover { border-color: var(--action); background: var(--hover); }
.drop svg { color: var(--action); flex: none; }
small { color: var(--secondary); }
.photos { list-style: none; padding: 0; margin: 0; }
.photos li { display: grid; grid-template-columns: 96px minmax(0, 1fr); align-items: center; gap: 12px; }
.photos li + li { border-top: var(--line); padding-top: 12px; margin-top: 12px; }
.thumb { position: relative; aspect-ratio: 1; background: var(--photo); cursor: zoom-in; }
.thumb img, .zoom img { width: 100%; height: 100%; object-fit: contain; }
.thumb img { position: absolute; inset: 0; padding: 4px; }
.thumb span { position: absolute; bottom: 0; left: 0; padding: 2px 7px; background: var(--action); color: var(--header); font: 500 13px var(--display); text-transform: uppercase; }
.record-actions { margin-top: 6px; flex-wrap: wrap; }
.handle { display: grid; place-items: center; color: var(--secondary); cursor: grab; }
button:disabled { opacity: .45; cursor: default; }
.blocked { overflow-wrap: anywhere; }
@media (max-width: 600px) {
    .photos li { grid-template-columns: 76px minmax(0, 1fr); gap: 8px; }
    .handle { display: none; }
}
</style>
