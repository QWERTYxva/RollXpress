// roll.js - Dibuja un roll cortado según sus ingredientes.
// Uso: <svg class="roll" data-roll="Salmón, Palta"></svg> o dibujarRoll(svg, ['Salmón', 'Palta'])
(() => {
    const T = '#1d1a18';
    const linea = `stroke="${T}" stroke-width="4" stroke-linejoin="round" stroke-linecap="round"`;
    const rect = (color, detalle) => `<rect x="-26" y="-22" width="52" height="44" rx="13" fill="${color}" ${linea}/>${detalle}`;
    const vetas = `<path d="M-14 -20L-22 2M4 -20L-10 20M20 -16L8 20" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round"/>`;
    const surcos = `<path d="M-14 -7Q-4 -13 8 -7M-10 8Q4 2 15 8" fill="none" ${linea}/>`;

    // Rellenos: van al centro. El primero que coincide gana.
    const RELLENOS = [
        [/salm[oó]n/i, rect('#ff8a5c', vetas)],
        [/at[uú]n/i, rect('#d8415a', vetas)],
        [/camar[oó]n|kanikama/i, `<path d="M-24 14C-30 -22 20 -34 26 0C27 16 10 24 2 16C12 8 8 -6 -4 -4C-14 -2 -10 18 -24 14Z" fill="#ffb199" ${linea}/><path d="M-13 -15L-7 -5M6 -22L5 -6M22 -11L11 -2" ${linea}/>`],
        [/pollo|carne|cerdo/i, rect('#b9743a', surcos)],
        [/palta/i, `<path d="M-28 4C-28 -32 28 -32 28 4C22 24 -22 24 -28 4Z" fill="#7fae3f" ${linea}/><path d="M-18 2C-18 -18 18 -18 18 2C12 12 -12 12 -18 2Z" fill="#dbe8a0"/>`],
        [/queso/i, `<circle r="23" fill="#fff6d6" ${linea}/><path d="M-9 -4Q0 -12 9 -4" fill="none" ${linea}/>`],
        [/ceboll[ií]n/i, `<g fill="#dcefa8" stroke="#3f7d3a" stroke-width="5"><circle cx="-11" cy="-8" r="9"/><circle cx="12" cy="-4" r="9"/><circle cx="-1" cy="13" r="9"/></g>`],
        [/pepino/i, `<circle r="22" fill="#d5eab0" stroke="#3f7d3a" stroke-width="6"/><path d="M-6 0h.1M6 -5h.1M4 7h.1" ${linea}/>`],
    ];
    // Coberturas: van por fuera.
    const COBERTURAS = [
        [/s[eé]samo/i, 'sesamo'],
        [/ciboulette/i, 'ciboulette'],
        [/panko|frit/i, 'panko'],
    ];

    const pol = (r, grados) => {
        const a = grados * Math.PI / 180;
        return [(r * Math.cos(a)).toFixed(1), (r * Math.sin(a)).toFixed(1)];
    };

    function cobertura(tipo) {
        let s = '';
        if (tipo === 'panko') {
            const puntos = [];
            for (let i = 0; i < 60; i++) puntos.push(pol(i % 2 ? 139 : 151 + (i * 7) % 6, i * 6).join(','));
            return `<polygon points="${puntos.join(' ')}" fill="#e9a542" ${linea}/>`;
        }
        s = `<circle r="147" fill="#fbfaf6" ${linea}/>`;
        for (let i = 0; i < 36; i++) {
            const [x, y] = pol(i % 2 ? 142 : 135, i * 10);
            s += tipo === 'sesamo'
                ? `<ellipse cx="${x}" cy="${y}" rx="5" ry="3" fill="${i % 3 ? '#e3b866' : T}" transform="rotate(${i * 47} ${x} ${y})"/>`
                : `<path d="M${x} ${y}l7 4" stroke="#3f7d3a" stroke-width="5" stroke-linecap="round" transform="rotate(${i * 53} ${x} ${y})"/>`;
        }
        return s;
    }

    let arroz = '';
    for (let i = 0; i < 22; i++) {
        const [x, y] = pol(i % 2 ? 103 : 92, i * 16.4);
        arroz += `<path d="M${x} ${y}l6 3" stroke="#cbc2b2" stroke-width="5" stroke-linecap="round" transform="rotate(${i * 61} ${x} ${y})"/>`;
    }

    window.dibujarRoll = (svg, nombres) => {
        const antes = new Set((svg.dataset.puestos || '').split('|'));
        const rellenos = [];
        let capa = '';
        nombres.forEach(nombre => {
            const c = COBERTURAS.find(([re]) => re.test(nombre));
            // "Camarón Panko" es un relleno, no una cobertura
            const r = RELLENOS.find(([re]) => re.test(nombre));
            if (r) rellenos.push([nombre, r[1]]);
            else if (c) capa = `<g class="pieza ${antes.has(nombre) ? '' : 'nueva'}">${cobertura(c[1])}</g>`;
            else rellenos.push([nombre, `<circle r="21" fill="#e8c9f0" ${linea}/>`]); // ingrediente nuevo sin dibujo propio
        });

        const n = rellenos.length;
        const seno = Math.sin(Math.PI / n);
        const radio = n < 2 ? 0 : 92 / (1 + seno);
        const escala = n < 2 ? 2.2 : (92 - radio) / 27;
        const piezas = rellenos.map(([nombre, dibujo], i) => {
            const [x, y] = n < 2 ? [0, 0] : pol(radio, -90 + i * 360 / n);
            const nueva = antes.has(nombre) ? '' : 'nueva';
            return `<g transform="translate(${x} ${y}) scale(${escala.toFixed(2)}) rotate(${i * 25 - 12})"><g class="pieza ${nueva}" style="animation-delay:${nueva ? i * 90 : 0}ms">${dibujo}</g></g>`;
        }).join('');

        svg.setAttribute('viewBox', '-162 -162 324 324');
        svg.innerHTML = `${capa}
            <circle r="127" fill="#24402c" stroke="#fbfaf6" stroke-width="5"/>
            <path d="M-112 -14C-116 -74 -62 -116 4 -113C72 -112 114 -64 112 2C113 68 66 114 -2 112C-70 113 -110 56 -112 -14Z" fill="#fbfaf6"/>
            ${arroz}
            ${n ? piezas : '<circle r="62" fill="none" stroke="#8b827b" stroke-width="4" stroke-dasharray="10 10"/>'}`;
        svg.dataset.puestos = nombres.join('|');
    };

    document.querySelectorAll('svg[data-roll]').forEach(svg =>
        dibujarRoll(svg, svg.dataset.roll.split(',').map(s => s.trim()).filter(Boolean)));
})();
