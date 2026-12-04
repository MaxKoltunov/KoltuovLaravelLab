import { Modal } from 'bootstrap';

// window.confirm() использует название вкладки («Code») как заголовок,
// поэтому для одинаковых русских заголовков используем Bootstrap Modal.
const modalElement = document.getElementById('confirmationModal');

if (modalElement) {
    const modal = Modal.getOrCreateInstance(modalElement);
    const messageElement = modalElement.querySelector('#confirmationModalMessage');
    const confirmButton = modalElement.querySelector('[data-confirm-accept]');

    let pending = null;
    const confirmedForms = new WeakSet();

    // Обрабатываем стандартные отправки форм, сохраняя значение нажатой кнопки
    // (name="action" у кнопок массового управления корзиной).
    document.addEventListener('submit', event => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        if (confirmedForms.has(form)) {
            confirmedForms.delete(form);
            return;
        }

        // Например, выбранных записей нет и другая проверка уже остановила форму.
        if (event.defaultPrevented) {
            return;
        }

        const submitter = event.submitter ?? null;
        const message = submitter?.dataset.confirm || form.dataset.confirm;
        if (!message) {
            return;
        }

        event.preventDefault();

        pending = { form, submitter };
        messageElement.textContent = message;
        modal.show();
    });

    confirmButton.addEventListener('click', () => {
        if (!pending) {
            return;
        }

        const { form, submitter } = pending;
        pending = null;

        modalElement.addEventListener('hidden.bs.modal', () => {
            // Отправляем форму после закрытия окна; иначе возврат фокуса
            // и переход на новую страницу могут конфликтовать с анимацией.
            confirmedForms.add(form);
            if (submitter) {
                form.requestSubmit(submitter);
            } else {
                form.requestSubmit();
            }
        }, { once: true });

        modal.hide();
    });

    modalElement.addEventListener('hidden.bs.modal', () => {
        // Отмена, Esc или крестик не должны запоминать старое действие.
        pending = null;
    });
}
