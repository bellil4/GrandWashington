/* Estimation indicative du prix des activités; le serveur reste la source de vérité. */
(function () {
    'use strict';
    const form = document.querySelector('[data-activity-booking]');
    if (!form) return;
    const participants = form.querySelector('[data-participants]');
    const total = form.querySelector('[data-activity-total]');
    const price = Number.parseFloat(form.dataset.price || '0');
    const format = (amount) => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(amount) + ' DT';
    const update = () => {
        const count = Math.max(1, Number.parseInt(participants.value || '1', 10));
        total.textContent = format(price * count);
    };
    participants.addEventListener('input', update);
    participants.addEventListener('change', update);
    update();
})();
