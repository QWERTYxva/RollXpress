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
