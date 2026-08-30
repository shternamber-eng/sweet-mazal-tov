(function () {
  const STORAGE_KEY = 'chalavitaEventRequest';

  function loadState() {
    try {
      const raw = JSON.parse(localStorage.getItem(STORAGE_KEY));
      return raw && typeof raw === 'object' ? { guests: raw.guests || null, items: Array.isArray(raw.items) ? raw.items : [] } : { guests: null, items: [] };
    } catch (e) {
      return { guests: null, items: [] };
    }
  }

  function saveState(state) {
    try { localStorage.setItem(STORAGE_KEY, JSON.stringify(state)); } catch (e) { /* storage unavailable, state still works for this page view */ }
  }

  let state = loadState();

  function money(value) {
    const n = Number(value) || 0;
    return '$' + (Number.isInteger(n) ? n : n.toFixed(2));
  }

  function syncAddButtons() {
    document.querySelectorAll('[data-dish-id]').forEach((card) => {
      const button = card.querySelector('[data-chalavita-add]');
      if (!button) { return; }
      const selected = state.items.some((item) => item.id === card.dataset.dishId);
      button.textContent = selected ? 'Added' : 'Add';
      button.classList.toggle('added', selected);
    });
  }

  function renderGuests() {
    document.querySelectorAll('[data-guest-count]').forEach((button) => {
      button.classList.toggle('selected', String(state.guests) === button.dataset.guestCount);
    });
    const display = document.querySelector('[data-guest-display]');
    if (display) { display.textContent = state.guests ? state.guests : '—'; }
    const guestsInput = document.querySelector('[data-guests-input]');
    if (guestsInput && state.guests) { guestsInput.value = state.guests; }
  }

  function renderDrawer() {
    const list = document.querySelector('[data-selected-list]');
    const emptyMessage = document.querySelector('[data-empty-message]');
    if (list) {
      list.querySelectorAll('.chalavita-drawer-item').forEach((node) => node.remove());
      state.items.forEach((item) => {
        const row = document.createElement('div');
        row.className = 'chalavita-drawer-item';
        row.innerHTML = '<div><strong></strong><br><span></span></div><button type="button" class="chalavita-drawer-remove" aria-label="Remove">×</button>';
        row.querySelector('strong').textContent = item.name;
        row.querySelector('span').textContent = item.priceLabel;
        row.querySelector('button').addEventListener('click', () => removeItem(item.id));
        list.appendChild(row);
      });
      if (emptyMessage) { emptyMessage.style.display = state.items.length ? 'none' : 'block'; }
    }

    const count = document.querySelector('[data-selected-count]');
    if (count) { count.textContent = String(state.items.length); }

    const total = state.items.reduce((sum, item) => sum + (Number(item.price) || 0), 0);
    const totalEl = document.querySelector('[data-starting-total]');
    if (totalEl) { totalEl.textContent = money(total); }

    const dishesInput = document.querySelector('[data-dishes-input]');
    if (dishesInput) {
      dishesInput.value = state.items.map((item) => `${item.name} (${item.priceLabel})`).join('\n');
    }

    syncAddButtons();
    renderGuests();
  }

  function addItem(card) {
    const id = card.dataset.dishId;
    if (state.items.some((item) => item.id === id)) { return; }
    state.items.push({
      id,
      name: card.dataset.dishName,
      price: parseFloat(card.dataset.dishPrice) || 0,
      priceLabel: card.dataset.dishPriceLabel || '',
    });
    saveState(state);
    renderDrawer();
  }

  function removeItem(id) {
    state.items = state.items.filter((item) => item.id !== id);
    saveState(state);
    renderDrawer();
  }

  document.addEventListener('click', (event) => {
    const addButton = event.target.closest('[data-chalavita-add]');
    if (addButton) { addItem(addButton.closest('[data-dish-id]')); }

    const guestButton = event.target.closest('[data-guest-count]');
    if (guestButton) {
      state.guests = guestButton.dataset.guestCount;
      saveState(state);
      renderDrawer();
    }
  });

  renderDrawer();
})();
