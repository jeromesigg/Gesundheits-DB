/**
 * Filter und Sortierung für Listen ohne DataTables: Suchfeld und Filter-Chips blenden Einträge aus,
 * Klick auf einen Spaltenkopf sortiert (nochmals klicken kehrt die Richtung um).
 *
 * <div data-list data-sort-default="name asc">
 *   <input type="search" data-list-search>
 *   <div data-list-chips="status" data-default="open"><button data-value="all">…</button>…</div>
 *   <button data-list-sort="name">Name</button> <button data-list-sort="age" data-sort-type="number">Alter</button>
 *   <ul>
 *     <li data-list-item data-search="kleinbuchstaben" data-status="open" data-sort-name="Anna" data-sort-age="12">…</li>
 *   </ul>
 *   <p data-list-empty hidden>Keine Treffer</p>
 * </div>
 *
 * Ein Eintrag ist sichtbar, wenn jede Chip-Gruppe "all" oder seinen Wert (data-<gruppe>) hat und der Suchtext vorkommt.
 */
export function matches(item, state) {
    if (state.text && !item.search.includes(state.text)) {
        return false;
    }

    return Object.entries(state.chips).every(([group, value]) => value === 'all' || item[group] === value);
}

const collator = new Intl.Collator('de-CH', { numeric: true, sensitivity: 'base' });

/**
 * Vergleicht zwei Sortierwerte aufsteigend; leere Werte kommen immer ans Ende, egal in welche Richtung.
 */
export function compareValues(a, b, type = 'text', direction = 'asc') {
    const emptyA = a === undefined || a === '';
    const emptyB = b === undefined || b === '';
    if (emptyA || emptyB) {
        return emptyA === emptyB ? 0 : (emptyA ? 1 : -1);
    }
    const result = type === 'number' ? Number(a) - Number(b) : collator.compare(a, b);

    return direction === 'desc' ? -result : result;
}

function sortKey(key) {
    return 'sort' + key.charAt(0).toUpperCase() + key.slice(1);
}

export function initList(root) {
    const search = root.querySelector('[data-list-search]');
    const groups = [...root.querySelectorAll('[data-list-chips]')];
    const sortButtons = [...root.querySelectorAll('[data-list-sort]')];
    const items = [...root.querySelectorAll('[data-list-item]')];
    const empty = root.querySelector('[data-list-empty]');
    const [defaultKey, defaultDirection] = (root.dataset.sortDefault ?? '').split(' ');
    const state = {
        text: '',
        chips: Object.fromEntries(groups.map((group) => [group.dataset.listChips, group.dataset.default ?? 'all'])),
        sort: { key: defaultKey || null, direction: defaultDirection || 'asc' },
    };

    const sort = () => {
        sortButtons.forEach((button) => {
            const active = button.dataset.listSort === state.sort.key;
            button.dataset.direction = active ? state.sort.direction : '';
            button.setAttribute('aria-pressed', String(active));
        });
        const button = sortButtons.find((candidate) => candidate.dataset.listSort === state.sort.key);
        if (!button) {
            return;
        }
        const key = sortKey(state.sort.key);
        const type = button.dataset.sortType ?? 'text';
        [...items]
            .sort((a, b) => compareValues(a.dataset[key], b.dataset[key], type, state.sort.direction))
            .forEach((item) => item.parentElement.appendChild(item));
    };

    const apply = () => {
        let visible = 0;
        items.forEach((element) => {
            const show = matches({ ...element.dataset, search: element.dataset.search ?? '' }, state);
            element.hidden = !show;
            visible += show ? 1 : 0;
        });
        if (empty) {
            empty.hidden = visible > 0 || items.length === 0;
        }
        groups.forEach((group) => group.querySelectorAll('[data-value]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.value === state.chips[group.dataset.listChips]));
        }));
    };

    groups.forEach((group) => group.addEventListener('click', (event) => {
        const button = event.target.closest('[data-value]');
        if (button) {
            state.chips[group.dataset.listChips] = button.dataset.value;
            apply();
        }
    }));
    sortButtons.forEach((button) => button.addEventListener('click', () => {
        const key = button.dataset.listSort;
        state.sort = {
            key,
            direction: state.sort.key === key
                ? (state.sort.direction === 'asc' ? 'desc' : 'asc')
                : (button.dataset.sortFirst ?? 'asc'),
        };
        sort();
    }));
    search?.addEventListener('input', () => {
        state.text = search.value.trim().toLowerCase();
        apply();
    });
    sort();
    apply();
}

document.querySelectorAll('[data-list]').forEach(initList);
