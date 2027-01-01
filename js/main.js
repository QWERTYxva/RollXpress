// main.js - Navegación, carrito, filtros del menú y creador de rolls

document.addEventListener('DOMContentLoaded', () => {
    const $ = (selector) => document.querySelector(selector);
    const pesos = (n) => `$${n.toLocaleString('es-CL')}`;
    const escapar = (texto) => {
        const div = document.createElement('div');
        div.textContent = texto ?? '';
        return div.innerHTML;
    };
    const conSesion = document.body.classList.contains('logged-in');

    // --- AVISOS ---
    const aviso = $('.aviso');
    let avisoTimer;
    function avisar(texto, error = false) {
        aviso.querySelector('span').textContent = texto;
        aviso.querySelector('button').hidden = error;
        aviso.classList.toggle('error', error);
        aviso.classList.add('visible');
        clearTimeout(avisoTimer);
        avisoTimer = setTimeout(() => aviso.classList.remove('visible'), 5000);
    }
    aviso.querySelector('button').addEventListener('click', () => abrirCarrito());

    // --- NAVEGACIÓN ---
    const nav = $('.nav');
    const navToggle = $('.nav-toggle');
    function mostrarNav(abierta) {
        nav.classList.toggle('nav--visible', abierta);
        document.body.classList.toggle('no-scroll', abierta);
        navToggle.setAttribute('aria-expanded', abierta);
        navToggle.querySelector('i').className = abierta ? 'fas fa-xmark' : 'fas fa-bars';
    }
    navToggle.addEventListener('click', () => mostrarNav(!nav.classList.contains('nav--visible')));
    window.matchMedia('(min-width: 860px)').addEventListener('change', () => mostrarNav(false));

    const userToggle = $('.dropdown-toggle');
    const userMenu = $('.dropdown-menu');
    function mostrarUsuario(abierto) {
        if (!userMenu) return;
        userMenu.classList.toggle('active', abierto);
        userToggle.setAttribute('aria-expanded', abierto);
    }
    if (userToggle) {
        userToggle.addEventListener('click', () => mostrarUsuario(!userMenu.classList.contains('active')));
        document.addEventListener('click', (e) => { if (!e.target.closest('.user-menu')) mostrarUsuario(false); });
    }

    // --- CARRITO ---
    const cartSidebar = $('.cart-sidebar');
    const cartOverlay = $('.cart-overlay');
    const cartBody = $('.cart-body');
    const cartCount = $('.cart-item-count');
    let carrito = [];
    let focoAnterior = null;

    async function api(action, data = {}) {
        try {
            const respuesta = await fetch('carrito_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action, ...data })
            });
            return await respuesta.json();
        } catch (error) {
            console.error('Error en la API del carrito:', error);
            return { success: false, message: 'No pudimos conectar con la tienda. Revisa tu conexión e inténtalo de nuevo.' };
        }
    }

    async function cargarCarrito() {
        if (!conSesion) return;
        const datos = await api('get');
        if (!datos.success) return avisar(datos.message, true);
        carrito = datos.cart;
        pintarCarrito();
    }

    function pintarCarrito() {
        cartBody.innerHTML = carrito.length ? carrito.map(item => `
            <div class="cart-item" data-item-id="${item.id}">
                <div>
                    <h3>${escapar(item.nombre)}</h3>
                    ${item.descripcion ? `<p class="cart-item-description">${escapar(item.descripcion)}</p>` : ''}
                    ${item.agotado ? `<p class="cart-item-agotado">${escapar(item.agotado)}. Elimínalo para poder pagar.</p>` : ''}
                </div>
                <p class="cart-item-price">${pesos(item.precio * item.cantidad)}</p>
                <div class="cart-item-quantity">
                    <button type="button" class="quantity-btn" data-cambio="-1" aria-label="Quitar uno">−</button>
                    <span>${item.cantidad}</span>
                    <button type="button" class="quantity-btn" data-cambio="1" aria-label="Agregar uno">+</button>
                </div>
                <button type="button" class="cart-item-remove">Eliminar</button>
            </div>`).join('') : `
            <div class="cart-empty">
                <p>Todavía no has añadido nada.</p>
                <a href="menu.php" class="btn btn-primary">Ver el menú</a>
            </div>`;

        cartCount.textContent = carrito.reduce((suma, item) => suma + item.cantidad, 0);
        $('#cart-total-price').textContent = pesos(carrito.reduce((suma, item) => suma + item.precio * item.cantidad, 0));
        $('.cart-footer').hidden = !carrito.length;
    }

    function abrirCarrito() {
        focoAnterior = document.activeElement;
        aviso.classList.remove('visible');
        mostrarNav(false);
        cartSidebar.classList.add('is-open');
        cartOverlay.classList.add('is-visible');
        document.body.classList.add('no-scroll');
        $('.cart-close-btn').focus();
    }
    function cerrarCarrito() {
        if (!cartSidebar.classList.contains('is-open')) return;
        cartSidebar.classList.remove('is-open');
        cartOverlay.classList.remove('is-visible');
        document.body.classList.remove('no-scroll');
        focoAnterior?.focus();
    }
    $('.cart-open-btn')?.addEventListener('click', abrirCarrito);
    $('.cart-close-btn').addEventListener('click', cerrarCarrito);
    cartOverlay.addEventListener('click', cerrarCarrito);
    // El foco del teclado no sale del carrito mientras está abierto
    cartSidebar.addEventListener('keydown', (e) => {
        if (e.key !== 'Tab') return;
        const focos = [...cartSidebar.querySelectorAll('button, a')].filter(el => el.offsetParent);
        const borde = e.shiftKey ? focos[0] : focos[focos.length - 1];
        if (document.activeElement === borde) {
            e.preventDefault();
            (e.shiftKey ? focos[focos.length - 1] : focos[0]).focus();
        }
    });
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        cerrarCarrito();
        mostrarUsuario(false);
        if (nav.classList.contains('nav--visible')) mostrarNav(false);
    });

    async function anadir(datos, nombre, boton) {
        boton.disabled = true;
        const resultado = await api('add', datos);
        boton.disabled = false;
        if (!resultado.success) {
            avisar(resultado.message || 'No se pudo añadir. Inténtalo de nuevo.', true);
            return false;
        }
        await cargarCarrito();
        cartCount.classList.remove('salto');
        void cartCount.offsetWidth; // reinicia la animación
        cartCount.classList.add('salto');
        avisar(`${nombre} añadido`);
        return true;
    }

    document.addEventListener('click', (e) => {
        const boton = e.target.closest('.add-to-cart-btn');
        if (!boton) return;
        if (!conSesion) {
            window.location.href = 'login.php?redirect=menu';
            return;
        }
        const { id, name } = boton.closest('.menu-item').dataset;
        anadir({ producto_id: id, cantidad: 1 }, name, boton);
    });

    cartBody.addEventListener('click', async (e) => {
        const boton = e.target.closest('button');
        if (!boton) return;
        const id = Number(boton.closest('.cart-item').dataset.itemId);
        const item = carrito.find(i => i.id === id);
        const cantidad = boton.dataset.cambio ? item.cantidad + Number(boton.dataset.cambio) : 0;
        const selector = boton.dataset.cambio ? `[data-item-id="${id}"] [data-cambio="${boton.dataset.cambio}"]` : null;
        cartBody.querySelectorAll('button').forEach(b => { b.disabled = true; });
        const resultado = await api('update', { item_id: id, cantidad });
        if (!resultado.success) avisar(resultado.message, true);
        else if ($('#comuna')) return window.location.assign('checkout.php'); // al pagar, el resumen también debe cambiar
        await cargarCarrito();
        cartBody.querySelectorAll('button').forEach(b => { b.disabled = false; });
        ((selector && cartBody.querySelector(selector)) || $('.cart-close-btn')).focus();
    });

    // --- PAGO: el envío depende de la comuna ---
    const comuna = $('#comuna');
    comuna?.addEventListener('change', () => {
        const elegida = comuna.selectedOptions[0];
        const envio = Number(elegida.dataset.envio);
        const total = Number(comuna.dataset.subtotal) + (envio || 0);
        $('#envio').textContent = !elegida.value ? 'Elige tu comuna' : envio ? pesos(envio) : 'Gratis';
        $('#total').textContent = pesos(total);
        const pagar = $('#pagar');
        if (!pagar.disabled) pagar.textContent = `Pagar ${pesos(total)} con Webpay`;
    });

    // --- FILTROS DEL MENÚ ---
    const filtros = $('.menu-filters');
    filtros?.addEventListener('click', (e) => {
        const boton = e.target.closest('.filter-btn');
        if (!boton) return;
        filtros.querySelectorAll('.filter-btn').forEach(b => {
            b.classList.toggle('active', b === boton);
            b.setAttribute('aria-pressed', b === boton);
        });
        document.querySelectorAll('.menu-item[data-category]').forEach(item => {
            item.classList.toggle('hidden', boton.dataset.filter !== 'all' && item.dataset.category !== boton.dataset.filter);
        });
    });

    // Añade un roll propio. Sin sesión, lo guarda y pide entrar; el creador lo recupera después.
    async function pedirRoll(ingredientes, boton) {
        if (!conSesion) {
            sessionStorage.setItem('roll', JSON.stringify(ingredientes));
            window.location.href = 'login.php?redirect=roll';
            return false;
        }
        // Solo enviamos los IDs: el servidor calcula el nombre y el precio.
        return anadir({ custom_product: { ingredientes } }, 'Tu roll', boton);
    }

    // --- ROLL DE LA PORTADA ---
    const heroRoll = $('.hero-roll');
    if (heroRoll) {
        const chips = [...document.querySelectorAll('.chip')];
        const activos = () => chips.filter(c => c.getAttribute('aria-pressed') === 'true');
        const seguir = $('#hero-seguir');
        const pintar = () => {
            const lista = activos();
            dibujarRoll(heroRoll, lista.map(c => c.textContent));
            const total = lista.reduce((suma, c) => suma + Number(c.dataset.precio), 4990);
            seguir.textContent = lista.length ? `Pedir este roll, ${pesos(total)}` : 'Crear mi roll';
        };
        chips.forEach(chip => chip.addEventListener('click', () => {
            const activar = chip.getAttribute('aria-pressed') !== 'true';
            // Solo cabe una cobertura
            if (activar && chip.dataset.tipo === 'topping') {
                chips.filter(c => c.dataset.tipo === 'topping').forEach(c => c.setAttribute('aria-pressed', false));
            }
            chip.setAttribute('aria-pressed', activar);
            pintar();
        }));
        seguir.addEventListener('click', () => {
            const ingredientes = activos().map(c => Number(c.dataset.id));
            if (!ingredientes.length) window.location.href = 'personalizado.php';
            else pedirRoll(ingredientes, seguir);
        });
        pintar();
    }

    // --- CREADOR DE ROLLS ---
    const creador = $('#sushi-builder-form');
    if (creador) {
        const PRECIO_BASE = 4990; // solo para mostrar: el precio real lo calcula carrito_api.php
        const boton = $('#add-custom-to-cart');
        const elegidos = () => [...creador.querySelectorAll('input[data-precio]:checked')];

        const actualizar = () => {
            const lista = elegidos();
            dibujarRoll($('.builder-roll'), lista.map(i => i.dataset.nombre));
            $('#summary-list').innerHTML = lista.map(i =>
                `<div class="summary-item"><span>${escapar(i.dataset.nombre)}</span><span>${pesos(Number(i.dataset.precio))}</span></div>`).join('');
            $('#final-price').textContent = pesos(lista.reduce((suma, i) => suma + Number(i.dataset.precio), PRECIO_BASE));
            boton.disabled = !lista.length;
            boton.textContent = lista.length ? 'Añadir al pedido' : 'Elige un ingrediente';
        };

        // Recupera el roll que se armó antes de iniciar sesión
        const guardado = JSON.parse(sessionStorage.getItem('roll') || '[]');
        sessionStorage.removeItem('roll');
        creador.reset();
        guardado.forEach(id => { const i = document.getElementById(`ing-${id}`); if (i && !i.disabled) i.checked = true; });

        creador.addEventListener('change', actualizar);
        creador.addEventListener('submit', (e) => e.preventDefault());
        boton.addEventListener('click', async () => {
            if (await pedirRoll(elegidos().map(i => Number(i.value)), boton)) {
                creador.reset();
                actualizar();
            }
        });
        actualizar();
    }

    cargarCarrito();
});
