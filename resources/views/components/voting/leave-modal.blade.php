<dialog class="leave-modal dialog" data-js="leave-modal" aria-labelledby="leave-modal-title">
    <h2 class="section-title" id="leave-modal-title">WARNING</h2>
    <p class="leave-modal__text">
        You have unsaved/unsent votes. If you leave the page without submitting them, they will be lost.
        If you leave now and lose your votes then complain to us, your mother will die in her sleep.
    </p>
    <div class="leave-modal__options button-row">
        {{-- voting.ts stores the link being followed in the dialog's data-href; Leave goes there --}}
        <button type="button" class="primary-button" data-js="leave-continue">Leave</button>
        <button type="button" data-js="leave-cancel">Cancel</button>
    </div>
</dialog>
