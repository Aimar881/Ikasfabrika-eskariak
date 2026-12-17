/*
 * Hobekuntza progresiboak: aplikazioak JavaScript-ik gabe ere funtzionatzen du
 * (formularioak, iragazkiak eta Gantt zerbitzarian sortzen dira).
 */

const tamaina = (b) =>
    b >= 1048576 ? `${(b / 1048576).toFixed(1).replace('.', ',')} MB` : `${Math.max(1, Math.round(b / 1024))} KB`;
const luzapena = (izena) => (izena.split('.').pop() || '').toUpperCase().slice(0, 4);

// Aurrerapen-graduatzailea: balioa zuzenean erakutsi.
document.querySelectorAll('input[type=range][data-irteera]').forEach((input) => {
    const irteera = document.getElementById(input.dataset.irteera);
    input.addEventListener('input', () => {
        irteera.textContent = `% ${input.value}`;
    });
});

// Ekintza arriskutsuak berretsi (ezeztatu, ezabatu).
document.addEventListener('click', (ev) => {
    const botoia = ev.target.closest('[data-berretsi]');
    if (botoia && !window.confirm(botoia.dataset.berretsi)) {
        ev.preventDefault();
    }
});

// Fitxategi-hautatzaileak: zerrenda, tamaina-egiaztapena eta kentzeko botoia.
document.querySelectorAll('input[type=file][data-max-mb]').forEach((input) => {
    const zerrenda = document.querySelector(`[data-fitxategi-zerrenda="${input.id}"]`);
    const max = Number(input.dataset.maxMb) * 1048576;
    let fitxategiak = [];

    const sinkronizatu = () => {
        const dt = new DataTransfer();
        fitxategiak.forEach((f) => dt.items.add(f));
        input.files = dt.files;
        zerrenda.replaceChildren(
            ...fitxategiak.map((f, i) => {
                const li = document.createElement('li');
                const th = document.createElement('span');
                th.className = 'th';
                if (f.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.alt = '';
                    img.src = URL.createObjectURL(f);
                    th.append(img);
                } else {
                    th.textContent = luzapena(f.name);
                }
                const testua = document.createElement('span');
                testua.textContent = f.name;
                const txiki = document.createElement('small');
                txiki.textContent = tamaina(f.size);
                testua.append(txiki);
                const kendu = document.createElement('button');
                kendu.type = 'button';
                kendu.textContent = '✕';
                kendu.setAttribute('aria-label', `Kendu ${f.name}`);
                kendu.addEventListener('click', () => {
                    fitxategiak.splice(i, 1);
                    sinkronizatu();
                });
                li.append(th, testua, kendu);
                return li;
            }),
        );
    };

    const gehitu = (berriak) => {
        const handiegiak = [];
        for (const f of berriak) {
            if (f.size > max) handiegiak.push(f.name);
            else fitxategiak.push(f);
        }
        sinkronizatu();
        let errorea = zerrenda.nextElementSibling;
        if (!errorea || !errorea.matches('.err[data-js]')) {
            errorea = document.createElement('p');
            errorea.className = 'err';
            errorea.dataset.js = '';
            errorea.setAttribute('role', 'alert');
            zerrenda.after(errorea);
        }
        errorea.hidden = !handiegiak.length;
        errorea.textContent = handiegiak.length
            ? `Handiegia (${input.dataset.maxMb} MB baino gehiago): ${handiegiak.join(', ')}`
            : '';
    };

    input.addEventListener('change', () => gehitu([...input.files]));

    const eremua = document.querySelector(`[data-dropzone="${input.id}"]`);
    if (eremua) {
        ['dragenter', 'dragover'].forEach((m) =>
            eremua.addEventListener(m, (ev) => {
                ev.preventDefault();
                eremua.classList.add('on');
            }),
        );
        ['dragleave', 'drop'].forEach((m) => eremua.addEventListener(m, () => eremua.classList.remove('on')));
        eremua.addEventListener('drop', (ev) => {
            ev.preventDefault();
            gehitu([...ev.dataTransfer.files]);
        });
    }
});

// Irudien aurrebista (lightbox). Klik ertainak edo Ctrl+klikak deskargatzen jarraitzen du.
const lb = document.getElementById('lb');
if (lb) {
    document.addEventListener('click', (ev) => {
        const esteka = ev.target.closest('a[data-lb]');
        if (!esteka || ev.ctrlKey || ev.metaKey || ev.shiftKey || ev.button !== 0) return;
        ev.preventDefault();
        const img = document.createElement('img');
        img.src = esteka.dataset.lb;
        img.alt = esteka.querySelector('b')?.textContent ?? '';
        document.getElementById('lbt').textContent = img.alt;
        const deskarga = document.createElement('a');
        deskarga.href = esteka.href;
        deskarga.className = 'btn';
        deskarga.textContent = 'Deskargatu';
        document.getElementById('lbb').replaceChildren(img, deskarga);
        lb.showModal();
    });
    lb.querySelector('[data-lb-itxi]').addEventListener('click', () => lb.close());
    lb.addEventListener('click', (ev) => {
        if (ev.target === lb) lb.close();
    });
}
