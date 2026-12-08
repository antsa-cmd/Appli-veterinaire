const logoutDialog = document.querySelector('#logout-confirm-dialog');

if (logoutDialog instanceof HTMLDialogElement) {
    let logoutForm = null;

    document.querySelectorAll('form[data-confirm-logout]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.logoutConfirmed === 'true') {
                delete form.dataset.logoutConfirmed;
                return;
            }

            event.preventDefault();
            logoutForm = form;

            if (!logoutDialog.open) {
                logoutDialog.showModal();
            }
        });
    });

    logoutDialog.addEventListener('close', () => {
        if (logoutDialog.returnValue !== 'confirm' || logoutForm === null) {
            logoutForm = null;
            return;
        }

        logoutForm.dataset.logoutConfirmed = 'true';
        logoutForm.requestSubmit();
        logoutForm = null;
    });
}
