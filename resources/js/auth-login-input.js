// На форме входа не допускаем кириллицу в e-mail и пароле.
// Это удобство интерфейса, а не замена проверки данных на сервере.
document.querySelectorAll('input[data-block-cyrillic]').forEach(input => {
    const cyrillic = /\p{Script=Cyrillic}/u;
    const cyrillicAll = /\p{Script=Cyrillic}/gu;

    const removeCyrillic = value => value.replace(cyrillicAll, '');

    const cleanInput = () => {
        const original = input.value;
        const cleaned = removeCyrillic(original);

        if (original === cleaned) {
            return;
        }

        const start = input.selectionStart ?? original.length;
        const end = input.selectionEnd ?? original.length;

        input.value = cleaned;
        input.setSelectionRange(
            removeCyrillic(original.slice(0, start)).length,
            removeCyrillic(original.slice(0, end)).length
        );
    };

    // Не допускаем ввод русских букв, включая экранную клавиатуру.
    input.addEventListener('beforeinput', event => {
        if (!event.isComposing && event.data && cyrillic.test(event.data)) {
            event.preventDefault();
        }
    });

    input.addEventListener('keydown', event => {
        if (!event.isComposing
            && !event.ctrlKey && !event.metaKey && !event.altKey
            && event.key.length === 1 && cyrillic.test(event.key)) {
            event.preventDefault();
        }
    });

    // Удаляем русские буквы после вставки, автозаполнения или ввода через IME.
    input.addEventListener('input', event => {
        if (!event.isComposing) {
            cleanInput();
        }
    });

    input.addEventListener('compositionend', cleanInput);
});
