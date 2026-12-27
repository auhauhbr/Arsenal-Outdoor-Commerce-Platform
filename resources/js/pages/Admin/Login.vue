<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3'
import { ArrowLeft, ArrowRight, Eye, EyeOff, LoaderCircle } from '@lucide/vue'
import { computed, ref, useTemplateRef } from 'vue'
import LanguageSelector from '../../components/LanguageSelector.vue'
import Wordmark from '../../components/Wordmark.vue'
import { useStoreText, type Locale } from '../../i18n'

const page = usePage<{ locale: Locale }>()
const store = computed(() => '/' + page.props.locale.toLowerCase())
const { t } = useStoreText()
const form = useForm({ email: '', password: '' })
const visible = ref(false)
const email = useTemplateRef('email')
const password = useTemplateRef('password')

function submit() {
    if (form.processing) return
    visible.value = false
    form.post(store.value + '/admin/login', {
        onError: errors => {
            form.reset('password')
            if (errors.email) email.value?.focus()
            else password.value?.focus()
        },
    })
}
</script>

<template>
    <Head :title="t('staffLogin') + ' — Arsenal'" />
    <div class="staff-login">
        <header>
            <a :href="store"><ArrowLeft :size="17" />{{ t('backToStore') }}</a>
            <LanguageSelector :preserve-state="false" />
        </header>
        <main>
            <Wordmark />
            <form method="post" :action="store + '/admin/login'" novalidate :aria-busy="form.processing" @submit.prevent="submit">
                <h1>{{ t('staffLogin') }}</h1>
                <p v-if="page.props.errors.credentials" class="login-error" role="alert">{{ page.props.errors.credentials }}</p>
                <div>
                    <label for="email">{{ t('email') }}</label>
                    <input id="email" ref="email" v-model="form.email" type="email" name="email" required
                        autocomplete="username" autocapitalize="none" maxlength="255" :readonly="form.processing"
                        :aria-invalid="!!form.errors.email" :aria-describedby="form.errors.email ? 'email-error' : undefined">
                    <p v-if="form.errors.email" id="email-error" role="alert">{{ form.errors.email }}</p>
                </div>
                <div>
                    <label for="password">{{ t('password') }}</label>
                    <div class="password-field">
                        <input id="password" ref="password" v-model="form.password" :type="visible ? 'text' : 'password'"
                            name="password" required autocomplete="current-password" :readonly="form.processing"
                            :aria-invalid="!!form.errors.password" :aria-describedby="form.errors.password ? 'password-error' : undefined">
                        <button type="button" class="icon" :disabled="form.processing"
                            :aria-label="t(visible ? 'hidePassword' : 'showPassword')" @click="visible = !visible">
                            <EyeOff v-if="visible" :size="20" /><Eye v-else :size="20" />
                        </button>
                    </div>
                    <p v-if="form.errors.password" id="password-error" role="alert">{{ form.errors.password }}</p>
                </div>
                <button class="primary" :disabled="form.processing">
                    {{ t(form.processing ? 'signingIn' : 'signIn') }}
                    <LoaderCircle v-if="form.processing" class="motion-safe:animate-spin" :size="19" />
                    <ArrowRight v-else :size="19" />
                </button>
            </form>
        </main>
    </div>
</template>

<style scoped>
.staff-login { min-height: 100svh; display: flex; flex-direction: column; }
header { display: flex; align-items: center; justify-content: space-between; padding: 12px var(--gutter); background: var(--header); border-bottom: var(--line); font-size: 14px; }
header a { display: inline-flex; gap: 9px; align-items: center; min-height: 36px; font-weight: bold; color: var(--secondary); }
header a:hover { color: var(--action); }
header .language { min-height: 30px; }
main { width: min(100% - 2 * var(--gutter), 420px); margin: auto; padding-block: 40px clamp(40px, 11vh, 120px); }
main .wordmark { display: flex; width: fit-content; margin: 0 auto 28px; font-size: 42px; }
form { display: grid; gap: 22px; padding: clamp(22px, 5vw, 36px); background: var(--surface); border: var(--line); border-top: 3px solid var(--action); }
form h1 { margin: 0; padding-bottom: 20px; font-size: 28px; border-bottom: var(--line); }
form label { display: block; font-size: 14px; font-weight: bold; margin-bottom: 8px; }
input { width: 100%; background: var(--background); height: 48px; padding-inline: 12px; border: 1px solid #606366; }
.password-field { position: relative; }
.password-field input { padding-right: 50px; }
.password-field button { position: absolute; inset: 2px 2px auto auto; width: 44px; height: 44px; color: var(--secondary); }
input[aria-invalid=true] { border-color: #ff9696; }
.login-error { margin: 0; padding-left: 12px; border-left: 2px solid currentColor; }
p { color: #ffaaaa; font-size: 14px; margin-top: 6px; }
.primary { margin-top: 4px; min-height: 48px; }
.primary:disabled { opacity: .8; color: var(--header); }
</style>
