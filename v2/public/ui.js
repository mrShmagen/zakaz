'use strict';

// Only explicitly marked navigation/filter GET forms are submitted on change.
// Calculating, saving and sending orders always require their own explicit action.
for (const form of document.querySelectorAll('form[data-auto-filter]')) {
    if (form.method.toLowerCase() !== 'get') continue;
    const selects = form.querySelectorAll('select[data-auto-submit]');
    if (!selects.length || typeof form.requestSubmit !== 'function') continue;
    for (const select of selects) {
        select.addEventListener('change', () => form.requestSubmit());
    }
    // Leave the normal submit button available if JavaScript cannot run.
    form.querySelector('[data-filter-fallback]')?.remove();
}


// Editable order lines: keep excluded quantities at zero in the submitted form.
function initOrderEditors(root = document) {
for (const form of root.querySelectorAll('form[data-order-editor]')) {
    const body = form.querySelector('[data-order-rows]');
    if (!body) continue;
    const ranks = new Map();
    const previous = new WeakMap();
    let nextRank = 0;
    function register(row) {
        ranks.set(row, nextRank++);
        const button = row.querySelector('[data-toggle-row]');
        if (button) button.hidden = false;
    }
    function exclude(row) {
        const input = row.querySelector('[data-order-qty]');
        const button = row.querySelector('[data-toggle-row]');
        if (!input || !button || row.classList.contains('order-excluded')) return;
        previous.set(row, Number(input.value) > 0 ? input.value : row.dataset.restoreQty);
        input.value = '0';
        input.readOnly = true;
        input.setCustomValidity('');
        row.classList.add('order-excluded');
        button.textContent = '↶';
        button.title = 'Вернуть товар в заявку';
        button.setAttribute('aria-label', button.title);
        body.append(row);
    }
    function restore(row) {
        const input = row.querySelector('[data-order-qty]');
        const button = row.querySelector('[data-toggle-row]');
        row.classList.remove('order-excluded');
        input.readOnly = false;
        input.value = previous.get(row) || row.dataset.restoreQty || '1';
        button.textContent = '×';
        button.title = 'Исключить товар';
        button.setAttribute('aria-label', button.title);
        const next = Array.from(body.rows).find(other => other !== row &&
            (other.classList.contains('order-excluded') || ranks.get(other) > ranks.get(row)));
        body.insertBefore(row, next || null);
    }
    function validateQty(input) {
        const pack = Number(input.dataset.pack), value = Number(input.value);
        const invalid = value > 0 && (pack <= 0 || Math.abs(value / pack - Math.round(value / pack)) > 0.00001);
        input.setCustomValidity(invalid ? 'Количество должно быть кратно ' + pack : '');
    }
    for (const row of Array.from(body.querySelectorAll('[data-order-row]'))) {
        register(row);
        if (row.hasAttribute('data-initial-excluded')) exclude(row);
    }
    body.addEventListener('click', event => {
        const button = event.target.closest('[data-toggle-row]');
        if (!button) return;
        const row = button.closest('[data-order-row]');
        if (row.classList.contains('order-excluded')) restore(row);
        else exclude(row);
        button.focus({preventScroll: true});
    });
    body.addEventListener('input', event => {
        if (event.target.matches('[data-order-qty]')) validateQty(event.target);
    });
    form.addEventListener('submit', event => {
        for (const input of body.querySelectorAll('[data-order-qty]')) validateQty(input);
        if (!form.checkValidity()) { event.preventDefault(); form.reportValidity(); }
    });
    const panel = form.querySelector('[data-order-add]');
    if (!panel) continue;
    panel.hidden = false;
    const search = panel.querySelector('[data-product-search]');
    const products = panel.querySelector('[data-product-select]');
    const shops = panel.querySelector('[data-shop-select]');
    const message = panel.querySelector('[data-add-message]');
    const options = Array.from(products.options).slice(1);
    search.addEventListener('input', () => {
        const query = search.value.toLocaleLowerCase().trim();
        const selected = products.value;
        products.replaceChildren(new Option('Выберите товар', ''));
        for (const option of options) {
            if (option.textContent.toLocaleLowerCase().includes(query)) products.append(option);
        }
        if (Array.from(products.options).some(option => option.value === selected)) products.value = selected;
        else if (products.options.length === 2) products.selectedIndex = 1;
    });
    // Search is not a form submit command.
    search.addEventListener('keydown', event => { if (event.key === 'Enter') event.preventDefault(); });
    panel.querySelector('[data-add-row]').addEventListener('click', () => {
        const item = products.selectedOptions[0];
        const shop = shops.selectedOptions[0];
        if (!item || !item.value || !shop || !shop.value) {
            message.textContent = 'Выберите товар и магазин.';
            return;
        }
        const existing = Array.from(body.rows).find(row =>
            row.dataset.shop === shop.value && row.dataset.product === item.value);
        if (existing) {
            if (existing.classList.contains('order-excluded')) {
                restore(existing);
                message.textContent = 'Товар возвращён в заявку.';
            } else message.textContent = 'Товар уже есть в заявке. Измените количество в строке.';
            const input = existing.querySelector('[data-order-qty]');
            input.focus(); input.select();
            return;
        }
        const row = document.createElement('tr');
        row.dataset.orderRow = '';
        row.dataset.shop = shop.value;
        row.dataset.product = item.value;
        row.dataset.restoreQty = item.dataset.pack;
        const title = document.createElement('strong');
        title.textContent = item.dataset.name;
        const tag = document.createElement('span');
        tag.className = 'tag';
        tag.textContent = shop.textContent + ' · ' + item.dataset.unit + ' · кратность ' + item.dataset.pack;
        row.insertCell().append(title, tag);
        for (const value of ['-', '-', '0']) {
            const cell = row.insertCell(); cell.className = 'number'; cell.textContent = value;
        }
        const input = document.createElement('input');
        input.type = 'number'; input.min = '0'; input.max = '10000000'; input.step = '0.001';
        input.required = true; input.name = 'manual[' + shop.value + '][' + item.value + ']';
        input.value = item.dataset.pack; input.dataset.orderQty = ''; input.dataset.pack = item.dataset.pack;
        input.setAttribute('aria-label', 'Количество: ' + item.dataset.name);
        const amount = row.insertCell(); amount.className = 'number'; amount.append(input);
        row.insertCell().textContent = 'Добавлено вручную';
        const action = row.insertCell(); action.className = 'order-action';
        const button = document.createElement('button');
        button.type = 'button'; button.className = 'order-row-action'; button.dataset.toggleRow = '';
        button.textContent = '×'; button.title = 'Исключить товар'; button.setAttribute('aria-label', button.title);
        action.append(button);
        body.insertBefore(row, body.querySelector('.order-excluded'));
        register(row);
        const count = form.querySelector('[name="manual_count"]');
        count.value = String(body.querySelectorAll('input[name^="manual["]').length);
        form.querySelector('[data-order-empty]')?.remove();
        message.textContent = 'Товар добавлен.';
        search.value = ''; search.dispatchEvent(new Event('input')); products.value = '';
        input.focus(); input.select();
    });
}

}
initOrderEditors();

function initPreviewCoverage(root = document) {
    const form = root.querySelector('[data-preview-coverage]');
    if (!form) return;
    const field = form.querySelector('[name="coverage_days"]');
    const feedback = form.querySelector('[data-coverage-feedback]');
    const editor = root.querySelector('[data-order-editor]');
    const committed = field.value;
    let timer = null, busy = false;
    form.querySelector('[data-coverage-fallback]')?.remove();
    const saveButtons = Array.from(editor?.querySelectorAll('button[type="submit"],button:not([type])') || []);
    function pending(value) {
        for (const button of saveButtons) button.disabled = value;
    }
    function edited() {
        return Array.from(editor?.querySelectorAll('[data-order-qty]') || []).some(input =>
            input.name.startsWith('manual[') || input.value !== input.defaultValue ||
            input.closest('[data-order-row]')?.classList.contains('order-excluded'));
    }
    function schedule(allowEmpty) {
        clearTimeout(timer);
        if (busy) return;
        if (field.value === committed && field.validity.valid) {
            pending(false); feedback.textContent = ''; return;
        }
        pending(true);
        if (!field.validity.valid) {
            feedback.textContent = 'Укажите целое число от 1 до 366.'; return;
        }
        if (field.value === '' && !allowEmpty) {
            feedback.textContent = 'Укажите дни запаса или вернитесь к графику.'; return;
        }
        feedback.textContent = 'Пересчёт…';
        timer = setTimeout(() => form.requestSubmit(), 500);
    }
    editor?.addEventListener('submit', event => {
        if (busy || field.value !== committed) {
            event.preventDefault();
            feedback.textContent = 'Дождитесь обновления расчёта.';
        }
    });
    field.addEventListener('input', () => schedule(false));
    field.addEventListener('change', () => schedule(true));
    field.addEventListener('keydown', event => {
        if(event.key==='Enter'){event.preventDefault();schedule(true);}
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        clearTimeout(timer);
        if (busy) return;
        const reset = event.submitter?.name === 'reset_coverage';
        if (!reset && !field.validity.valid) { field.reportValidity(); return; }
        if (edited() && !window.confirm('При пересчёте ручные изменения количества, исключения и добавленные позиции будут сброшены. Продолжить?')) {
            field.value = committed; pending(false); feedback.textContent = ''; return;
        }
        const payload = new FormData(form);
        if (reset) payload.set('reset_coverage', '1');
        const main = form.closest('main');
        const controls = Array.from(main.querySelectorAll('button,input,select,textarea')).filter(control => !control.disabled);
        busy = true; pending(true);
        controls.forEach(control => { control.disabled = true; });
        main.setAttribute('aria-busy', 'true');
        feedback.textContent = 'Пересчитываем заявку…';
        try {
            // A hidden input named action shadows HTMLFormElement.action. Post to this preview URL explicitly.
            const response = await fetch(window.location.href, {method: 'POST', body: payload, credentials: 'same-origin'});
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextMain = doc.querySelector('main');
            if (!response.redirected || !response.ok) {
                const error = doc.querySelector('.flash.error');
                throw new Error(error?.textContent || (!response.ok ? 'Ошибка пересчёта: HTTP ' + response.status + '.' : 'Сервер не вернул новый расчёт (HTTP ' + response.status + '). Откройте расчёт заново.'));
            }
            if (!nextMain || !nextMain.querySelector('[data-preview-coverage]')) {
                window.location.assign(response.url); return;
            }
            const replacement = document.importNode(nextMain, true);
            history.replaceState(null, '', response.url);
            main.replaceWith(replacement);
            initOrderEditors(replacement);
            initPreviewCoverage(replacement);
            const nextField = replacement.querySelector('[name="coverage_days"]');
            nextField.focus({preventScroll: true});
            replacement.querySelector('[data-coverage-feedback]').textContent = 'Заявка обновлена.';
        } catch (error) {
            feedback.textContent = error.message || 'Ошибка соединения. Откройте расчёт заново.';
            field.value = committed;
        } finally {
            busy = false;
            controls.forEach(control => { control.disabled = false; });
            pending(false);
            main.removeAttribute('aria-busy');
        }
    });
}
initPreviewCoverage();
