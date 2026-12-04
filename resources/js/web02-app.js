import * as bootstrap from 'bootstrap';
import $ from 'jquery';

// Подсказки с определениями терминов на детальных страницах.
document.querySelectorAll('[data-bs-toggle="popover"]').forEach(
    element => new bootstrap.Popover(element)
);

// Сообщение о пока недоступном старом действии «Загрузить».
const uploadToast = document.getElementById('uploadToast');

if (uploadToast) {
    $('#uploadButton').on('click', () => {
        bootstrap.Toast.getOrCreateInstance(uploadToast).show();
    });
}

// Общая форма создания/редактирования: не даём вводить символы другого алфавита.
// Проверка в контроллере остаётся обязательной: JavaScript можно отключить или обойти.
document.querySelectorAll('input[data-allowed-alphabet]').forEach(input => {
    const invalidCharacter = input.dataset.allowedAlphabet === 'cyrillic'
        ? /[^А-Яа-яЁё ]/
        : /[^A-Za-z ]/;

    const invalidCharacters = new RegExp(invalidCharacter.source, 'g');

    const sanitize = value => value
        .replace(invalidCharacters, '')
        .replace(/ {2,}/g, ' ')
        .replace(/^ +/, '');

    const cleanInput = () => {
        const previousValue = input.value;
        const cleanValue = sanitize(previousValue);

        if (previousValue === cleanValue) {
            return;
        }

        // Сохраняем положение курсора, в том числе при вставке в середину строки.
        const selectionStart = input.selectionStart ?? previousValue.length;
        const selectionEnd = input.selectionEnd ?? previousValue.length;

        input.value = cleanValue;
        input.setSelectionRange(
            sanitize(previousValue.slice(0, selectionStart)).length,
            sanitize(previousValue.slice(0, selectionEnd)).length
        );
    };

    // Заблокировать недопустимые символы до появления в текстовом поле.
    input.addEventListener('beforeinput', event => {
        if (!event.isComposing
            && event.inputType === 'insertText'
            && event.data
            && invalidCharacter.test(event.data)) {
            event.preventDefault();
        }
    });

    // Страховка для старых браузеров и обычной физической клавиатуры.
    input.addEventListener('keydown', event => {
        if (!event.ctrlKey && !event.metaKey && !event.altKey
            && event.key.length === 1
            && invalidCharacter.test(event.key)) {
            event.preventDefault();
        }
    });

    // Вставка, перетаскивание и автозаполнение проходят через input.
    input.addEventListener('input', event => {
        if (!event.isComposing) {
            cleanInput();
        }
    });

    // Во время ввода через IME не мешаем композиции символов.
    input.addEventListener('compositionend', cleanInput);
});
