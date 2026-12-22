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
