{{-- Общее диалоговое окно подтверждения действий вместо нативного confirm(). --}}
<div class="modal fade" id="confirmationModal" tabindex="-1"
     aria-labelledby="confirmationModalTitle" aria-describedby="confirmationModalMessage"
     aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="confirmationModalTitle">Предупреждение</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body" id="confirmationModalMessage">Вы уверены?</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    Отмена
                </button>
                <button type="button" class="btn btn-primary" data-confirm-accept>
                    Подтвердить
                </button>
            </div>
        </div>
    </div>
</div>
