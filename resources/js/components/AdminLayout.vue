<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3'
import '../../css/admin.css'
import { ClipboardCheck, FolderTree, ListFilter, LayoutDashboard, LogOut, Menu, Package, Store, Tags, X } from '@lucide/vue'
import { computed, ref, useTemplateRef } from 'vue'
import { useStoreText, type Locale } from '../i18n'
import LanguageSelector from './LanguageSelector.vue'
import Wordmark from './Wordmark.vue'

const page = usePage<{ locale: Locale, directory?: string, staff: { name: string, role: 'admin' | 'editor' } }>()
const store = computed(() => '/' + page.props.locale.toLowerCase())
const { t } = useStoreText()
const logout = useForm({})
const expanded = ref(false)
const toggle = useTemplateRef('toggle')

function closeMenu() {
    if (expanded.value) {
        expanded.value = false
        toggle.value?.focus()
    }
}
</script>

<template>
    <div class="admin-layout" @keydown.esc="closeMenu">
        <a class="skip" href="#main">{{ t('skip') }}</a>
        <header>
            <Wordmark />
            <LanguageSelector />
            <button ref="toggle" class="icon" :aria-label="t(expanded ? 'close' : 'navigation')"
                aria-controls="admin-nav" :aria-expanded="expanded" @click="expanded = !expanded">
                <X v-if="expanded" /><Menu v-else />
            </button>
        </header>
        <nav id="admin-nav" :aria-label="t('navigation')" :class="{ expanded }">
            <Link :href="store + '/admin'" :aria-current="page.component === 'Admin/Home' ? 'page' : undefined" @click="closeMenu">
                <LayoutDashboard :size="19" />{{ t('dashboard') }}
            </Link>
            <Link :href="store + '/admin/catalog-health'" :aria-current="page.component === 'Admin/CatalogHealth' ? 'page' : undefined" @click="closeMenu">
                <ClipboardCheck :size="19" />{{ t('catalogHealth') }}
            </Link>
            <h2>{{ t('catalog') }}</h2>
            <Link :href="store + '/admin/products'" :aria-current="page.component === 'Admin/Products' ? 'page' : undefined" @click="closeMenu">
                <Package :size="19" />{{ t('products') }}
            </Link>
            <Link :href="store + '/admin/brands'" :aria-current="page.props.directory === 'brands' ? 'page' : undefined" @click="closeMenu">
                <Tags :size="19" />{{ t('brands') }}
            </Link>
            <Link :href="store + '/admin/categories'" :aria-current="page.props.directory === 'categories' ? 'page' : undefined" @click="closeMenu">
                <FolderTree :size="19" />{{ t('categories') }}
            </Link>
            <Link :href="store + '/admin/attributes'" :aria-current="page.props.directory === 'attributes' ? 'page' : undefined" @click="closeMenu">
                <ListFilter :size="19" />{{ t('attributeList') }}
            </Link>
            <a :href="store"><Store :size="19" />{{ t('backToStore') }}</a>
            <button :disabled="logout.processing" @click="logout.post(store + '/admin/logout')">
                <LogOut :size="19" />{{ t(logout.processing ? 'signingOut' : 'signOut') }}
            </button>
        </nav>
        <main id="main" tabindex="-1">
            <div class="identity">
                <span>{{ t('signedInAs') }} <strong>{{ page.props.staff.name }}</strong></span>
                <span class="staff-role"><span class="sr-only">{{ t('role') }}</span>{{ t(page.props.staff.role) }}</span>
            </div>
            <slot />
        </main>
    </div>
</template>

<style scoped>
.admin-layout { display: grid; grid-template: auto 1fr / 248px minmax(0, 1fr); min-height: 100svh; }
header { grid-column: 1 / -1; display: flex; align-items: center; gap: 16px; border-bottom: var(--line); background: var(--header); padding: 16px var(--gutter); }
header .wordmark { margin-right: auto; font-size: 32px; }
header .language { min-height: 30px; font-size: 14px; }
header .icon { display: none; }
nav { padding: 24px 14px; background: var(--surface); border-right: var(--line); }
nav h2 { padding: 18px 12px 8px; margin-top: 12px; border-top: var(--line); font-size: 14px; letter-spacing: .1em; color: var(--secondary); }
nav a:last-of-type { margin-top: 12px; border-top: var(--line); }
nav svg { flex-shrink: 0; }
nav a, nav button { width: 100%; min-height: 46px; display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: bold; color: var(--secondary); padding: 6px 12px; }
nav [aria-current] { background: var(--background); color: var(--action); box-shadow: inset 3px 0 var(--action); }
nav a:hover, nav button:hover { background: var(--hover); color: var(--action); }
nav button { margin-top: 12px; padding-top: 12px; border-top: var(--line); }
main { min-width: 0; padding: clamp(18px, 2.2vw, 38px); }
.identity { font-size: 14px; display: flex; flex-wrap: wrap; align-items: center; gap: 12px; color: var(--secondary); overflow-wrap: anywhere; }
strong { color: var(--text); }
.staff-role { border: var(--line); color: var(--action); padding: 4px 10px; font: 500 14px var(--display); text-transform: uppercase; letter-spacing: .04em; }
@media (max-width: 760px) {
    .admin-layout { display: block; }
    header { gap: 12px; }
    header .wordmark { font-size: clamp(21px, 7vw, 30px); }
    header .icon { display: inline-flex; }
    nav { display: none; border-right: 0; border-bottom: var(--line); padding-block: 14px; }
    nav.expanded { display: block; }
    main { padding-inline: var(--gutter); }
}
</style>
