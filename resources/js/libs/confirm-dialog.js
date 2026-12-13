/**
 * Rückfrage im eigenen <dialog> statt window.confirm(). Formulare oder Knöpfe mit data-confirm="Text"
 * fragen vor dem Absenden nach; der Bestätigen-Knopf übernimmt die Beschriftung des Knopfs.
 */
export function confirmDialog(text, { confirmLabel = 'OK', danger = false } = {}) {
    const dialog = document.createElement('dialog');
    dialog.dataset.confirmDialog = '';
    dialog.className = 'm-auto w-[min(28rem,calc(100vw-2rem))] rounded-lg border-1 border-gray-200 bg-white p-0 text-gray-900 shadow-xl backdrop:bg-black/50 dark:border-gray-700 dark:bg-gray-800 dark:text-white';
    dialog.innerHTML = `
        <form method="dialog" class="grid gap-5 p-5">
            <p class="text-base"></p>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button value="cancel" class="rounded-lg border-1 border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-800 dark:text-white dark:hover:bg-gray-700">Abbrechen</button>
                <button value="confirm" class="rounded-lg px-4 py-2 text-sm font-medium text-white"></button>
            </div>
        </form>`;
    dialog.querySelector('p').textContent = text;
    const confirmButton = dialog.querySelector('[value="confirm"]');
    confirmButton.textContent = confirmLabel;
    confirmButton.classList.add(...(danger ? ['bg-red-700', 'hover:bg-red-800'] : ['bg-blue-700', 'hover:bg-blue-800']));
    document.body.append(dialog);

    return new Promise((resolve) => {
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close('cancel');
            }
        });
        dialog.addEventListener('close', () => {
            resolve(dialog.returnValue === 'confirm');
            dialog.remove();
        });
        dialog.showModal();
        dialog.querySelector('[value="cancel"]').focus();
    });
}

document.addEventListener('submit', async (event) => {
    const form = event.target;
    const submitter = event.submitter;
    const text = submitter?.dataset.confirm ?? form.dataset?.confirm;
    if (!text) {
        return;
    }
    if (form.dataset.confirmed) {
        delete form.dataset.confirmed;

        return;
    }
    event.preventDefault();
    const label = submitter?.dataset.confirmLabel ?? submitter?.textContent.trim() ?? 'OK';
    if (await confirmDialog(text, { confirmLabel: label, danger: 'danger' in (submitter?.dataset ?? {}) })) {
        form.dataset.confirmed = '1';
        form.requestSubmit(submitter?.form === form ? submitter : undefined);
    }
});
