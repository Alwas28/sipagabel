import './home';

document.addEventListener('click', async (event) => {
    const copyButton = event.target.closest('[data-copy]');

    if (copyButton) {
        const field = document.querySelector(copyButton.dataset.copy);
        const label = copyButton.textContent;
        field.select();

        try {
            await navigator.clipboard.writeText(field.value);
        } catch {
            // The clipboard API needs HTTPS or localhost.
            document.execCommand('copy');
        }

        copyButton.textContent = 'Tersalin';
        setTimeout(() => (copyButton.textContent = label), 2000);
    }

    if (event.target.closest('[data-print]')) {
        window.print();
    }
});
