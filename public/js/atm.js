const el = (id) => document.getElementById(id);

const describeNotes = (notes) => Object.entries(notes)
    .sort(([a], [b]) => b - a)
    .map(([value, count]) => `${count} x $${value}`)
    .join(' + ');

function render(state) {
    el('setup').hidden = state.initialised;
    el('machine').hidden = !state.initialised;
    el('history-section').hidden = state.history.length === 0;
    el('total').textContent = state.total;

    el('inventory').replaceChildren(...Object.entries(state.notes ?? {})
        .sort(([a], [b]) => b - a)
        .map(([value, count]) => {
            const row = document.createElement('tr');
            for (const text of [`$${value}`, count]) {
                const cell = document.createElement('td');
                cell.textContent = text;
                row.append(cell);
            }
            return row;
        }));

    el('history').replaceChildren(...state.history.map((entry) => {
        const item = document.createElement('li');
        item.textContent = entry.success
            ? `$${entry.amount}: dispensed ${describeNotes(entry.notes)}`
            : `$${entry.amount}: failed (${entry.message})`;
        item.className = entry.success ? 'text-green-700' : 'text-red-700';
        return item;
    }));
}

async function post(url, payload) {
    const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
    });
    const json = await response.json();

    if (json.data) {
        render(json.data);
    }

    el('outcome').textContent = json.messages.join(' ');
    el('outcome').className = json.success ? 'font-semibold text-green-700' : 'font-semibold text-red-700';
}

el('initialise-form').addEventListener('submit', (event) => {
    event.preventDefault();

    const notes = {};
    for (const input of document.querySelectorAll('[data-note]')) {
        notes[input.dataset.note] = Number(input.value);
    }

    post('/api/initialise', { notes });
});

el('withdraw-form').addEventListener('submit', (event) => {
    event.preventDefault();

    post('/api/withdraw', { amount: Number(el('amount').value) });
});
