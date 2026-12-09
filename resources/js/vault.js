const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

// How long a revealed or copied password stays visible / on the clipboard.
const REVEAL_TIMEOUT_MS = 15_000;
const CLIPBOARD_TIMEOUT_MS = 20_000;
const MASK = '••••••••';

async function reveal(button) {
    const response = await fetch(button.dataset.revealUrl, {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
    });

    if (!response.ok) throw new Error('Unable to retrieve password');
    return (await response.json()).password;
}

function hide(button) {
    clearTimeout(button.hideTimer);
    button.previousElementSibling.textContent = MASK;
    button.textContent = 'Show';
}

document.querySelectorAll('.reveal-btn').forEach((button) => {
    button.addEventListener('click', async () => {
        if (button.textContent.trim() === 'Hide') {
            hide(button);
            return;
        }

        button.disabled = true;
        try {
            button.previousElementSibling.textContent = await reveal(button);
            button.textContent = 'Hide';
            button.hideTimer = setTimeout(() => hide(button), REVEAL_TIMEOUT_MS);
        } catch {
            button.textContent = 'Error';
        } finally {
            button.disabled = false;
        }
    });
});

let clipboardTimer;

document.querySelectorAll('.copy-btn').forEach((button) => {
    button.addEventListener('click', async () => {
        button.disabled = true;
        try {
            const secret = await reveal(button);
            await navigator.clipboard.writeText(secret);
            button.textContent = 'Copied';
            setTimeout(() => { button.textContent = 'Copy'; }, 2000);

            // Clear the clipboard afterwards, but only if it still holds this password.
            clearTimeout(clipboardTimer);
            clipboardTimer = setTimeout(async () => {
                try {
                    if (await navigator.clipboard.readText() === secret) {
                        await navigator.clipboard.writeText('');
                    }
                } catch {
                    // Reading the clipboard needs focus/permission; fall back to clearing it.
                    navigator.clipboard.writeText('').catch(() => {});
                }
            }, CLIPBOARD_TIMEOUT_MS);
        } catch {
            button.textContent = 'Error';
        } finally {
            button.disabled = false;
        }
    });
});

// Inline onsubmit handlers are blocked by the Content-Security-Policy, so confirm here.
document.querySelectorAll('.delete-form').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm('Delete this password? This cannot be undone.')) {
            event.preventDefault();
        }
    });
});

// Don't leave revealed passwords on screen when the tab is hidden.
document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
        document.querySelectorAll('.reveal-btn').forEach(hide);
    }
});

// Filter the saved-passwords table by site name or username as the user types.
const searchInput = document.getElementById('password-search');

if (searchInput) {
    const rows = document.querySelectorAll('#passwords-table .password-row');
    const noResultsRow = document.getElementById('no-results-row');

    searchInput.addEventListener('input', () => {
        const query = searchInput.value.trim().toLowerCase();
        let visible = 0;

        rows.forEach((row) => {
            const siteName = row.cells[0].textContent.toLowerCase();
            const username = row.cells[1].textContent.toLowerCase();
            const matches = query === '' || siteName.includes(query) || username.includes(query);

            row.classList.toggle('d-none', !matches);
            if (matches) visible++;
        });

        noResultsRow.classList.toggle('d-none', visible > 0 || rows.length === 0);
    });
}
