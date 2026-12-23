import Sortable from 'sortablejs';
import newOrderAlert from './new-order-alert';

// Livewire starts Alpine after this script, so the store and the component are known in time.
document.addEventListener('alpine:init', () => {
    window.Alpine.store('newOrders', { pending: 0 });
    window.Alpine.data('newOrderAlert', newOrderAlert);
});

// Chart.js is big, so only the page with the chart loads it.
const salesChart = document.querySelector('[data-sales-chart]');

if (salesChart) {
    import('./sales-chart').then(({ default: draw }) => draw(salesChart));
}

// Any <ul data-sortable> becomes drag-to-reorder. Each item needs data-id,
// and its drag handle needs data-handle. After a drop, the list sends a
// "sorted" event whose detail.ids is the new order of the ids.
document.querySelectorAll('[data-sortable]').forEach((list) => {
    Sortable.create(list, {
        handle: '[data-handle]',
        animation: 150,
        onEnd: () => {
            const ids = [...list.querySelectorAll('[data-id]')].map((item) => item.dataset.id);
            list.dispatchEvent(new CustomEvent('sorted', { detail: { ids }, bubbles: true }));
        },
    });
});
