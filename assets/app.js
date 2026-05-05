import './styles/app.css'
import { createApp } from 'vue'

// Mount Vue components declared in Twig templates
document.querySelectorAll('[data-vue-component]').forEach(el => {
    const name = el.dataset.vueComponent
    const props = el.dataset.props ? JSON.parse(el.dataset.props) : {}

    import(`./components/${name}.vue`).then(module => {
        createApp(module.default, props).mount(el)
    })
})
