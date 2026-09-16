const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

async function reveal(button) {
    const response = await fetch(button.dataset.revealUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
    });

    if (!response.ok) throw new Error('Unable to retrieve password');
    return (await response.json()).password;
}

document.querySelectorAll('.reveal-btn').forEach((button) => {
    button.addEventListener('click', async () => {
        const mask = button.previousElementSibling;
        if (button.textContent === 'Hide') {
            mask.textContent = '••••••••';
            button.textContent = 'Show';
            return;
        }

        button.disabled = true;
        try {
            mask.textContent = await reveal(button);
            button.textContent = 'Hide';
        } catch {
            button.textContent = 'Error';
        } finally {
            button.disabled = false;
        }
    });
});

document.querySelectorAll('.copy-btn').forEach((button) => {
    button.addEventListener('click', async () => {
        button.disabled = true;
        try {
            await navigator.clipboard.writeText(await reveal(button));
            button.textContent = 'Copied';
            setTimeout(() => { button.textContent = 'Copy'; }, 2000);
        } catch {
            button.textContent = 'Error';
        } finally {
            button.disabled = false;
        }
    });
});
