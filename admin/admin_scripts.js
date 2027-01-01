// admin/admin_scripts.js - Avisa cuando llegan pedidos nuevos a la página de pedidos
document.addEventListener('DOMContentLoaded', () => {
    const aviso = document.querySelector('#aviso-pedidos');
    if (!aviso) return;

    const tituloOriginal = document.title;
    const desde = aviso.dataset.ultimoPedido;
    let ultimoAvisado = Number(desde);

    // El navegador solo permite sonido después de que se haya hecho clic en la página.
    let audio = null;
    document.addEventListener('click', () => { audio ??= new AudioContext(); }, { once: true });

    function sonar() {
        if (!audio) return;
        [0, 0.25].forEach(retraso => {
            const tono = audio.createOscillator();
            const volumen = audio.createGain();
            tono.frequency.value = 880;
            volumen.gain.value = 0.2;
            tono.connect(volumen).connect(audio.destination);
            tono.start(audio.currentTime + retraso);
            tono.stop(audio.currentTime + retraso + 0.15);
        });
    }

    async function buscarPedidos() {
        try {
            const respuesta = await fetch(`api_dashboard.php?ultimo_pedido_id=${desde}`);
            if (respuesta.status === 401) {
                window.location.href = 'login.php';
                return;
            }
            const { nuevos, ultimo } = await respuesta.json();
            if (ultimo <= ultimoAvisado) return;

            ultimoAvisado = ultimo;
            aviso.textContent = nuevos === 1 ? 'Hay 1 pedido nuevo. Ver' : `Hay ${nuevos} pedidos nuevos. Ver`;
            aviso.hidden = false;
            document.title = `(${nuevos}) ${tituloOriginal}`;
            sonar();
        } catch (error) {
            console.error('No se pudieron buscar pedidos nuevos:', error);
        }
    }
    setInterval(buscarPedidos, 15000);
});

// Buscador: filtra las filas mientras se escribe, sin importar tildes ni mayúsculas
document.querySelectorAll('[data-buscar]').forEach(campo => {
    const limpiar = texto => texto.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
    const elementos = [...document.querySelectorAll(campo.dataset.buscar)];
    const textos = elementos.map(el => limpiar(el.textContent));
    const sinResultados = document.createElement('p');
    sinResultados.className = 'vacio';
    sinResultados.setAttribute('role', 'status');
    campo.closest('.barra').after(sinResultados);

    function filtrar() {
        const buscado = limpiar(campo.value.trim());
        let visibles = 0;
        elementos.forEach((el, i) => {
            el.hidden = !textos[i].includes(buscado);
            if (!el.hidden) visibles++;
        });
        sinResultados.textContent = buscado && !visibles ? `Nada coincide con "${campo.value.trim()}".` : '';
    }
    campo.addEventListener('input', filtrar);
    filtrar(); // el navegador puede conservar lo escrito al volver atrás
});

// Interruptores de productos: guardan sin recargar la página. Si algo falla, se envía el formulario normal.
document.querySelectorAll('.form-marcar').forEach(form => {
    form.addEventListener('submit', async evento => {
        evento.preventDefault();
        const boton = form.querySelector('button');
        if (boton.disabled) return;
        boton.disabled = true;
        try {
            const respuesta = await fetch(form.action, { method: 'POST', body: new FormData(form) });
            if (!respuesta.ok || !respuesta.url.endsWith('productos.php')) throw new Error('No se guardó');
            const activo = form.elements.valor.value === '1';
            boton.setAttribute('aria-checked', activo);
            form.elements.valor.value = activo ? '0' : '1';
        } catch {
            form.submit();
        }
        boton.disabled = false;
        boton.focus();
    });
});

// En el celular cada fila se ve como una ficha: aquí recibe el nombre de sus columnas
document.querySelectorAll('.table-container table').forEach(tabla => {
    const columnas = [...tabla.querySelectorAll('thead th')].map(th => th.textContent.trim());
    tabla.querySelectorAll('tbody tr').forEach(fila => {
        if (fila.cells.length === columnas.length) [...fila.cells].forEach((celda, i) => { celda.dataset.columna = columnas[i]; });
    });
    tabla.classList.add('tabla-fichas');
});
