// Блокировка запрещённых символов в полях названия черепахи.
// Проверка TurtleRequest на сервере остаётся обязательной.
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

        // Сохраняем позицию курсора при вставке в середину названия.
        const selectionStart = input.selectionStart ?? previousValue.length;
        const selectionEnd = input.selectionEnd ?? previousValue.length;

        input.value = cleanValue;
        input.setSelectionRange(
            sanitize(previousValue.slice(0, selectionStart)).length,
            sanitize(previousValue.slice(0, selectionEnd)).length
        );
    };

    input.addEventListener('beforeinput', event => {
        if (!event.isComposing
            && event.inputType === 'insertText'
            && event.data
            && invalidCharacter.test(event.data)) {
            event.preventDefault();
        }
    });

    input.addEventListener('keydown', event => {
        if (!event.isComposing && !event.ctrlKey && !event.metaKey && !event.altKey
            && event.key.length === 1 && invalidCharacter.test(event.key)) {
            event.preventDefault();
        }
    });

    // Вставка из буфера, перетаскивание и автозаполнение.
    input.addEventListener('input', event => {
        if (!event.isComposing) {
            cleanInput();
        }
    });

    input.addEventListener('compositionend', cleanInput);
});
