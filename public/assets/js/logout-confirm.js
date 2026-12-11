const bindConfirmationDialog = (dialogSelector, formSelector, confirmationFlag) => {
    const dialog = document.querySelector(dialogSelector);

    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    let pendingForm = null;

    document.querySelectorAll(formSelector).forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset[confirmationFlag] === 'true') {
                delete form.dataset[confirmationFlag];
                return;
            }

            event.preventDefault();
            pendingForm = form;

            if (!dialog.open) {
                dialog.showModal();
            }
        });
    });

    dialog.addEventListener('close', () => {
        const form = pendingForm;
        pendingForm = null;

        if (dialog.returnValue !== 'confirm' || form === null) {
            return;
        }

        form.dataset[confirmationFlag] = 'true';
        form.requestSubmit();
    });
};

bindConfirmationDialog(
    '#logout-confirm-dialog',
    'form[data-confirm-logout]',
    'logoutConfirmed'
);
bindConfirmationDialog(
    '#appointment-cancel-confirm-dialog',
    'form[data-confirm-appointment-cancel]',
    'appointmentCancelConfirmed'
);
bindConfirmationDialog(
    '#cart-payment-confirm-dialog',
    'form[data-confirm-cart-payment]',
    'cartPaymentConfirmed'
);
