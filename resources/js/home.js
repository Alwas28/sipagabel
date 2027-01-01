const allowsMotion = window.matchMedia('(prefers-reduced-motion: no-preference)').matches;

const tilt = (element, x, z) => {
    element.style.setProperty('--tilt-x', x.toFixed(1));
    element.style.setProperty('--tilt-z', z.toFixed(1));
};

const scene = document.querySelector('[data-scene]');

if (scene && allowsMotion) {
    window.addEventListener('pointermove', (event) => {
        if (event.pointerType === 'mouse' && window.scrollY < window.innerHeight) {
            tilt(scene, (0.5 - event.clientY / window.innerHeight) * 12, (0.5 - event.clientX / window.innerWidth) * 36);
        }
    });

    // Touch screens have no pointer to follow, so scrolling turns the model instead.
    if (window.matchMedia('(hover: none)').matches) {
        window.addEventListener('scroll', () => tilt(scene, 0, Math.min(window.scrollY / 15, 30) - 10), { passive: true });
    }
}

if (allowsMotion) {
    document.querySelectorAll('[data-tilt]').forEach((element) => {
        element.addEventListener('pointermove', (event) => {
            if (event.pointerType === 'mouse') {
                const box = element.getBoundingClientRect();
                tilt(element, (0.5 - (event.clientY - box.top) / box.height) * 12, ((event.clientX - box.left) / box.width - 0.5) * 20);
            }
        });
        element.addEventListener('pointerleave', () => tilt(element, 0, 0));
    });
}

const cube = document.querySelector('[data-cube]');

if (cube) {
    const faces = [...cube.querySelectorAll('.cube-face')];
    const controls = document.querySelector('[data-cube-controls]');
    const buttons = [...controls.querySelectorAll('[data-cube-to]')];
    let turn = 0;

    const show = (index) => {
        // Turn the short way round: three steps forward is one step back.
        const steps = (index - (((turn % 4) + 4) % 4) + 4) % 4;
        turn += steps === 3 ? -1 : steps;
        cube.style.setProperty('--turn', turn);
        faces.forEach((face, position) => (face.inert = position !== index));
        buttons.forEach((button, position) => button.setAttribute('aria-pressed', String(position === index)));
    };

    cube.classList.add('is-3d');
    controls.hidden = false;
    controls.addEventListener('click', (event) => {
        const button = event.target.closest('[data-cube-to]');

        if (button) {
            show(Number(button.dataset.cubeTo));
        }
    });
    show(0);
}
