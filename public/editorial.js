document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

document.querySelectorAll('input[type="password"]').forEach((input) => {
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'password-toggle';
    toggle.setAttribute('aria-controls', input.id);
    toggle.textContent = 'Afficher le mot de passe';
    toggle.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        toggle.textContent = visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe';
    });
    input.after(toggle);
});

document.querySelectorAll('[data-table-search]').forEach((input) => {
    input.closest('label').hidden = false;
    const rows = [...document.querySelectorAll('[data-search-row]')];
    const empty = document.querySelector('[data-table-empty]');
    const normalize = (value) => value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase('fr');
    input.addEventListener('input', () => {
        const query = normalize(input.value.trim());
        rows.forEach((row) => { row.hidden = !normalize(row.textContent).includes(query); });
        empty.hidden = rows.some((row) => !row.hidden);
    });
});
