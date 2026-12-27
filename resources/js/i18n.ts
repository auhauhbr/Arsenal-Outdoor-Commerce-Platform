import { usePage } from '@inertiajs/vue3'
import { attributeMessages } from './attributeMessages'
import { adminMessages } from './adminMessages'
import { directoryMessages } from './directoryMessages'

export const languages = { en: 'English', es: 'Español', 'pt-BR': 'Português brasileiro' }
export type Locale = keyof typeof languages

const copy = {
    ...adminMessages,
    ...attributeMessages,
    ...directoryMessages,
    details: ['Product details', 'Detalles del producto', 'Detalhes do produto'],
    description: ['Description', 'Descripción', 'Descrição'],
    specifications: ['Specifications', 'Especificaciones', 'Especificações'],
    related: ['Related gear', 'Productos relacionados', 'Produtos relacionados'],
    more: ['Show more', 'Ver más', 'Mostrar mais'],
    less: ['Show less', 'Ver menos', 'Mostrar menos'],
    zoom: ['Enlarge image', 'Ampliar imagen', 'Ampliar imagem'],
    previousImage: ['Previous image', 'Imagen anterior', 'Imagem anterior'],
    nextImage: ['Next image', 'Imagen siguiente', 'Próxima imagem'],
    sku: ['SKU', 'SKU', 'SKU'],
    title: ['Outdoor Gear & Apparel', 'Equipo y ropa de aventura', 'Equipamentos e roupas para aventura'],
    skip: ['Skip to content', 'Ir al contenido', 'Ir para o conteúdo'],
    close: ['Close', 'Cerrar', 'Fechar'],
    announcement: ['Weekend special • 20% off select camping gear', 'Especial de fin de semana • 20% de descuento en artículos de camping seleccionados', 'Especial de fim de semana • 20% de desconto em itens de camping selecionados'],
    store: ['Arsenal Outdoor Supply', 'Arsenal Outdoor Supply', 'Arsenal Outdoor Supply'],
    language: ['Language', 'Idioma', 'Idioma'],
    about: ['Our story', 'Nuestra historia', 'Nossa história'],
    help: ['Help center', 'Ayuda', 'Central de ajuda'],
    account: ['My account', 'Mi cuenta', 'Minha conta'],
    staffLogin: ['Staff Sign In', 'Acceso del personal', 'Acesso da equipe'],
    email: ['Email Address', 'Correo electrónico', 'E-mail'],
    password: ['Password', 'Contraseña', 'Senha'],
    showPassword: ['Show password', 'Mostrar contraseña', 'Mostrar senha'],
    hidePassword: ['Hide password', 'Ocultar contraseña', 'Ocultar senha'],
    signIn: ['Sign In', 'Iniciar sesión', 'Entrar'],
    signingIn: ['Signing in…', 'Iniciando sesión…', 'Entrando…'],
    signOut: ['Sign Out', 'Cerrar sesión', 'Sair'],
    signingOut: ['Signing out…', 'Cerrando sesión…', 'Saindo…'],
    backToStore: ['Back to Store', 'Volver a la tienda', 'Voltar à loja'],
    administration: ['Administration', 'Administración', 'Administração'],
    navigation: ['Navigation', 'Navegación', 'Navegação'],
    signedInAs: ['Signed in as', 'Sesión iniciada como', 'Sessão iniciada como'],
    role: ['Role', 'Rol', 'Papel'],
    admin: ['Administrator', 'Administrador', 'Administrador'],
    editor: ['Editor', 'Editor', 'Editor'],
    staffOnly: ['Account access is reserved for store staff.', 'El acceso está reservado al personal de la tienda.', 'O acesso é reservado à equipe da loja.'],
    cart: ['Cart', 'Carrito', 'Carrinho'],
    empty: ['Your cart is empty.', 'Tu carrito está vacío.', 'Seu carrinho está vazio.'],
    demo: ['Sample prices in USD. This catalog is for browsing only.', 'Precios de ejemplo en USD. Catálogo solo para consulta.', 'Preços ilustrativos em USD. Catálogo apenas para consulta.'],
    search: ['Search', 'Buscar', 'Buscar'],
    placeholder: ['Search gear, brands & more', 'Busca equipo, marcas y más', 'Busque equipamentos, marcas e mais'],
    noResults: ['No matches. Try a different brand or department.', 'Sin resultados. Prueba otra marca o sección.', 'Nenhum resultado. Tente outra marca ou seção.'],
    departments: ['Departments', 'Departamentos', 'Departamentos'],
    sale: ['Sale', 'Ofertas', 'Ofertas'],
    event: ['Fall gear event', 'Especial de otoño', 'Especial de outono'],
    discount: ['Up to 30% off', 'Hasta 30% menos', 'Até 30% de desconto'],
    tagline: ['On select boots, outerwear & camping gear', 'En botas, chaquetas y equipo de camping seleccionados', 'Em botas, jaquetas e itens de camping selecionados'],
    deals: ['Explore deals', 'Ver ofertas', 'Ver ofertas'],
    featured: ['Featured gear', 'Selección especial', 'Em destaque'],
    top: ['Top picks', 'Favoritos', 'Favoritos'],
    arrivals: ['New arrivals', 'Novedades', 'Novidades'],
    new: ['New', 'Nuevo', 'Novo'],
    previous: ['Previous products', 'Productos anteriores', 'Produtos anteriores'],
    next: ['Next products', 'Productos siguientes', 'Próximos produtos'],
    view: ['Quick view', 'Vista rápida', 'Ver detalhes'],
    original: ['Regular price', 'Precio regular', 'Preço original'],
    highlights: ['Explore departments', 'Explora las secciones', 'Explore os departamentos'],
    essentials: ['Campsite essentials', 'Esenciales de camping', 'Essenciais de camping'],
    heritage: ['From the Ozarks', 'Desde los Ozarks', 'Direto dos Ozarks'],
    motto: ['Rooted in the outdoors', 'Raíces al aire libre', 'Raízes na natureza'],
    story: ['Arsenal began in a lakeside cabin in the Ozarks, where a good pair of boots and a dry tent were all you needed for a weekend away.', 'Arsenal nació en una cabaña junto al lago en los Ozarks, donde bastaban unas buenas botas y una tienda seca para pasar el fin de semana.', 'A Arsenal nasceu em uma cabana à beira de um lago nos Ozarks, onde um bom par de botas e uma barraca seca bastavam para um fim de semana fora.'],
    support: ['Store information', 'Información de la tienda', 'Informações da loja'],
    instructions: ['Browse by department or search for a product. Select Quick view to see details and sample prices.', 'Explora las secciones o busca un producto. Abre la vista rápida para ver detalles y precios de ejemplo.', 'Explore os departamentos ou busque um produto. Use Ver detalhes para conferir as informações e os preços ilustrativos.'],
    back: ['Back to top', 'Volver arriba', 'Voltar ao topo'],
    home: ['Home', 'Inicio', 'Início'],
    filters: ['Filters', 'Filtros', 'Filtros'],
    activeFilters: ['Active filters', 'Filtros activos', 'Filtros ativos'],
    clear: ['Clear all', 'Borrar todo', 'Limpar tudo'],
    category: ['Category', 'Categoría', 'Categoria'],
    brand: ['Brand', 'Marca', 'Marca'],
    range: ['Price range', 'Rango de precios', 'Faixa de preço'],
    minimum: ['Minimum', 'Mínimo', 'Mínimo'],
    maximum: ['Maximum', 'Máximo', 'Máximo'],
    apply: ['Apply', 'Aplicar', 'Aplicar'],
    results: ['Results', 'Resultados', 'Resultados'],
    showResults: ['Show results', 'Ver resultados', 'Ver resultados'],
    sort: ['Sort by', 'Ordenar por', 'Ordenar por'],
    perPage: ['Per page', 'Por página', 'Por página'],
    newest: ['Newest', 'Más recientes', 'Mais recentes'],
    'name-asc': ['Name A–Z', 'Nombre A–Z', 'Nome A–Z'],
    'name-desc': ['Name Z–A', 'Nombre Z–A', 'Nome Z–A'],
    'price-asc': ['Price low to high', 'Menor precio', 'Menor preço'],
    'price-desc': ['Price high to low', 'Mayor precio', 'Maior preço'],
    pages: ['Pages', 'Páginas', 'Páginas'],
    previousPage: ['Previous page', 'Página anterior', 'Página anterior'],
    nextPage: ['Next page', 'Página siguiente', 'Próxima página'],
    yes: ['Yes', 'Sí', 'Sim'],
    no: ['No', 'No', 'Não'],
    catalog: ["Catalog", "Catálogo", "Catálogo"],
} as const satisfies Record<string, readonly [string, string?, string?]>

export type Message = keyof typeof copy

export function useStoreText() {
    const page = usePage<{ locale: Locale }>()
    const index = { en: 0, es: 1, 'pt-BR': 2 }
    function t(key: Message) {
        const row = copy[key]
        return row[index[page.props.locale]] ?? row[0]
    }
    function price(cents: number) {
        return new Intl.NumberFormat(page.props.locale, { style: 'currency', currency: 'USD' }).format(cents / 100)
    }
    return { t, price }
}
