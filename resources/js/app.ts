import '@fontsource-variable/oswald/index.css'
import '../css/app.css'
import { createInertiaApp } from '@inertiajs/vue3'
import { createApp, h, type DefineComponent } from 'vue'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'

createInertiaApp({
    progress: false,
    resolve: name => resolvePageComponent(
        './pages/' + name + '.vue',
        import.meta.glob<DefineComponent>('./pages/**/*.vue', { import: 'default' }),
    ),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).mount(el)
    },
})
