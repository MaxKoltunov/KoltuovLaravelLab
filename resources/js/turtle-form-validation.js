// Проверка полей форм создания и редактирования при потере фокуса.
// Дополнительная проверка не заменяет правила TurtleRequest на сервере.
document.querySelectorAll('form[data-turtle-form]').forEach(form => {
    const names = [
        'name', 'scientific_name', 'category', 'catalogued_at',
        'short_description', 'intro_description', 'full_description', 'image',
    ];
    const fields = names.map(name => form.elements.namedItem(name)).filter(Boolean);
    // Счётчик символов для каждого описания (лимит задан в maxlength).
    form.querySelectorAll('textarea[data-description-start]').forEach(field => {
        const counter = form.querySelector('[data-description-counter="' + field.name + '"]');

        if (!counter) {
            return;
        }

        const updateCounter = () => {
            const count = field.value.length;
            counter.textContent = 'Символов: ' + count.toLocaleString('ru-RU')
                + ' / ' + field.maxLength.toLocaleString('ru-RU');
            counter.classList.toggle('text-danger', count > field.maxLength);
        };

        // Обновление работает и при печати, и при вставке текста.
        field.addEventListener('input', updateCounter);
        updateCounter(); // Заполненные значения при редактировании или после ошибки.
    });

    const touched = new Set();
    let uniquenessVersion = 0;
    let submitting = false;

    // Если JS доступен, выводим ошибки возле полей вместо стандартных подсказок браузера.
    form.noValidate = true;

    const feedbackFor = field => {
        let feedback = field.parentElement.querySelector('[data-live-feedback]');
        if (!feedback) {
            feedback = document.createElement('div');
            feedback.dataset.liveFeedback = field.name;
            feedback.id = field.id + '-live-feedback';
            field.insertAdjacentElement('afterend', feedback);
        }

        return feedback;
    };

    const showResult = (field, message = '', kind = 'neutral') => {
        // После новой проверки старое сообщение Laravel уже не актуально.
        field.parentElement
            .querySelectorAll('.invalid-feedback:not([data-live-feedback])')
            .forEach(element => element.remove());

        const feedback = feedbackFor(field);
        feedback.textContent = message;
        feedback.className = kind === 'warning' ? 'form-text text-warning' : 'invalid-feedback';
        feedback.style.display = message ? 'block' : 'none';

        const invalid = kind === 'error';
        field.classList.toggle('is-invalid', invalid);
        field.classList.toggle('turtle-is-valid', kind === 'valid' && !!field.value.trim());
        field.setCustomValidity(invalid ? message : '');

        if (invalid) {
            field.setAttribute('aria-invalid', 'true');
            field.setAttribute('aria-describedby', feedback.id);
        } else {
            field.removeAttribute('aria-invalid');
            field.removeAttribute('aria-describedby');
        }
    };

    const checkLocal = field => {
        // Сбрасываем ошибку предыдущей проверки перед чтением HTML5 ValidityState.
        field.setCustomValidity('');
        const value = field.value;

        if (field.validity.badInput) {
            return 'Введите корректную дату.';
        }
        if (field.required && !value.trim()) {
            return 'Это поле обязательно для заполнения.';
        }
        if (field.validity.typeMismatch || field.validity.patternMismatch) {
            return field.name === 'name'
                ? 'Только русские буквы и пробелы.'
                : field.name === 'scientific_name'
                    ? 'Только латинские буквы и пробелы.'
                    : 'Проверьте формат значения.';
        }
        if (field.validity.tooLong) {
            return 'Превышена допустимая длина текста.';
        }

        if (field.name === 'catalogued_at' && value) {
            if (field.validity.rangeOverflow || (field.max && value > field.max)) {
                return 'Дата добавления не может быть позже сегодняшнего дня.';
            }
            if (field.validity.rangeUnderflow) {
                return 'Проверьте дату добавления.';
            }
        }

        if (field.dataset.descriptionStart && value.trimStart()
            && !/^[\p{L}\p{N}]/u.test(value.trimStart())) {
            return 'Описание должно начинаться с буквы или цифры.';
        }

        if (field.name === 'image' && field.files.length) {
            const file = field.files[0];
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                return 'Допустимы только JPG, PNG и WebP.';
            }
            if (file.size > 5 * 1024 * 1024) {
                return 'Размер изображения не должен превышать 5 МБ.';
            }
        }

        return '';
    };

    const checkScientificName = async field => {
        const version = ++uniquenessVersion;
        const currentValue = field.value;

        try {
            const url = new URL(field.dataset.checkUrl, window.location.href);
            url.searchParams.set('scientific_name', currentValue);

            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                throw new Error('Проверка уникальности недоступна');
            }

            const result = await response.json();

            // Пользователь успел изменить поле: игнорируем устаревший ответ.
            if (version !== uniquenessVersion || field.value !== currentValue) {
                return false;
            }

            if (result.available !== true) {
                showResult(field, 'Черепаха с таким латинским названием уже существует.', 'error');
                return false;
            }

            showResult(field, '', 'valid');
            return true;
        } catch {
            if (version !== uniquenessVersion || field.value !== currentValue) {
                return false;
            }

            // При сбое сети сервер всё равно проверит уникальность во время сохранения.
            showResult(field, 'Не удалось проверить уникальность. Проверим при сохранении.', 'warning');
            return true;
        }
    };

    const validate = async (field, checkUnique = true) => {
        const error = checkLocal(field);
        if (error) {
            if (field.name === 'scientific_name') {
                uniquenessVersion++;
            }
            showResult(field, error, 'error');
            return false;
        }

        if (field.name === 'scientific_name' && checkUnique && field.value) {
            return checkScientificName(field);
        }

        showResult(field, '', field.value ? 'valid' : 'neutral');
        return true;
    };

    fields.forEach(field => {
        field.addEventListener('blur', () => {
            touched.add(field);
            void validate(field);
        });

        const onChanged = () => {
            if (field.name === 'scientific_name') {
                uniquenessVersion++;
            }

            if (touched.has(field)) {
                // На вводе проверяем формат, а запрос уникальности отправляем на blur.
                void validate(field, false);
            } else if (field.classList.contains('is-invalid')) {
                showResult(field);
            }
        };

        field.addEventListener('input', onChanged);
        field.addEventListener('change', onChanged);
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();

        if (submitting) {
            return;
        }

        submitting = true;

        try {
            let firstInvalid = null;
            // Проверяем также поля, которые пользователь ещё не открывал.
            for (const field of fields) {
                touched.add(field);
                if (!await validate(field, false) && !firstInvalid) {
                    firstInvalid = field;
                }
            }

            if (firstInvalid) {
                firstInvalid.focus();
                return;
            }

            const scientific = form.elements.namedItem('scientific_name');
            if (scientific && !await validate(scientific, true)) {
                scientific.focus();
                return;
            }

            HTMLFormElement.prototype.submit.call(form);
        } finally {
            submitting = false;
        }
    });
});
