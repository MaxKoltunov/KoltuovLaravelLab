// Панель массового управления корзиной администратора.
document.querySelectorAll('form[data-trash-management]').forEach(form => {
    const selectAll = form.querySelector('[data-trash-select-all]');
    const items = [...form.querySelectorAll('[data-trash-item]')];
    const countLabel = form.querySelector('[data-trash-selection-count]');
    const selectedButtons = [...form.querySelectorAll('[data-requires-selection]')];

    const updateSelection = () => {
        const selectedCount = items.filter(input => input.checked).length;
        const total = items.length;

        if (selectAll) {
            selectAll.checked = total > 0 && selectedCount === total;
            selectAll.indeterminate = selectedCount > 0 && selectedCount < total;
        }

        if (countLabel) {
            countLabel.textContent = `Выбрано: ${selectedCount} из ${total}`;
        }

        selectedButtons.forEach(button => {
            button.disabled = selectedCount === 0;
        });
    };

    selectAll?.addEventListener('change', () => {
        items.forEach(item => {
            item.checked = selectAll.checked;
        });
        updateSelection();
    });

    items.forEach(item => item.addEventListener('change', updateSelection));

    form.addEventListener('submit', event => {
        const action = event.submitter?.value;
        const selectedCount = items.filter(input => input.checked).length;

        if (['restore_selected', 'delete_selected'].includes(action) && !selectedCount) {
            event.preventDefault();
            return;
        }

        // Подтверждение удаления и массового восстановления.
        if (['delete_selected', 'delete_all', 'restore_all'].includes(action)
            && !window.confirm('Вы уверены?')) {
            event.preventDefault();
        }
    });

    updateSelection();
});
