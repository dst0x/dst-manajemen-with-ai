// Dropdown kombinasi Cari Langsung + Berkelompok.
// Kolom cari di atas menyaring daftar; kelompok yang kosong disembunyikan,
// judul kelompok menampilkan jumlah yang masih cocok.
document.querySelectorAll('[data-combo]').forEach((combo) => {
    const input = combo.querySelector('[data-combo-input]');
    const hidden = combo.querySelector('[data-combo-value]');
    const panel = combo.querySelector('[data-combo-panel]');
    const empty = combo.querySelector('[data-combo-empty]');
    const groups = [...combo.querySelectorAll('[data-combo-group]')];
    const items = [...combo.querySelectorAll('[data-combo-item]')];
    let cursor = -1;

    const visibleItems = () => items.filter((item) => !item.hidden);

    function filter() {
        const query = input.value.trim().toLowerCase();
        // Mengetik ulang membatalkan pilihan lama sampai item dipilih lagi.
        if (hidden.value && input.value !== combo.dataset.selectedLabel) hidden.value = '';
        let anyVisible = false;
        groups.forEach((group) => {
            let count = 0;
            group.querySelectorAll('[data-combo-item]').forEach((item) => {
                const match = !query || item.dataset.search.includes(query);
                item.hidden = !match;
                if (match) count += 1;
            });
            group.hidden = count === 0;
            const badge = group.querySelector('[data-combo-count]');
            if (badge) badge.textContent = count;
            if (count > 0) anyVisible = true;
        });
        if (empty) empty.hidden = anyVisible;
        cursor = -1;
        items.forEach((item) => item.classList.remove('is-cursor'));
    }

    function open() {
        panel.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        filter();
    }

    function close() {
        panel.hidden = true;
        input.setAttribute('aria-expanded', 'false');
    }

    function select(item) {
        hidden.value = item.dataset.value;
        input.value = item.dataset.label;
        combo.dataset.selectedLabel = item.dataset.label;
        items.forEach((other) => {
            const selected = other === item && item.dataset.value !== '';
            other.classList.toggle('is-selected', selected);
            other.setAttribute('aria-selected', selected ? 'true' : 'false');
        });
        close();
        input.focus();
    }

    input.addEventListener('focus', open);
    input.addEventListener('click', open);
    input.addEventListener('input', () => { panel.hidden = false; filter(); });
    input.addEventListener('keydown', (event) => {
        const visible = visibleItems();
        if (event.key === 'Escape') { close(); return; }
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            if (panel.hidden) open();
            cursor = event.key === 'ArrowDown'
                ? Math.min(cursor + 1, visible.length - 1)
                : Math.max(cursor - 1, 0);
            items.forEach((item) => item.classList.remove('is-cursor'));
            if (visible[cursor]) {
                visible[cursor].classList.add('is-cursor');
                visible[cursor].scrollIntoView({ block: 'nearest' });
            }
        }
        if (event.key === 'Enter' && !panel.hidden && visible[cursor]) {
            event.preventDefault();
            select(visible[cursor]);
        }
    });
    items.forEach((item) => item.addEventListener('click', () => select(item)));
    document.addEventListener('click', (event) => {
        if (!combo.contains(event.target)) close();
    });
});

// Pencarian katalog sensor: menyaring baris dan menyembunyikan kelompok kosong.
document.querySelectorAll('[data-catalog-search]').forEach((input) => {
    const groups = [...document.querySelectorAll('[data-catalog-group]')];
    const empty = document.querySelector('[data-catalog-empty]');
    input.addEventListener('input', () => {
        const query = input.value.trim().toLowerCase();
        let anyVisible = false;
        groups.forEach((group) => {
            let count = 0;
            group.querySelectorAll('[data-catalog-item]').forEach((item) => {
                const match = !query || item.dataset.search.includes(query);
                item.hidden = !match;
                if (match) count += 1;
            });
            group.hidden = count === 0;
            const badge = group.querySelector('[data-catalog-count]');
            if (badge) badge.textContent = count;
            if (count > 0) anyVisible = true;
        });
        if (empty) empty.hidden = anyVisible;
    });
});
