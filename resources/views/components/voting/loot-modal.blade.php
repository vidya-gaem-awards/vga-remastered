<dialog class="loot-modal dialog" data-js="loot-modal" aria-labelledby="loot-modal-title">
    <h2 class="section-title" id="loot-modal-title">Your Rewards</h2>

    <div class="loot-modal__slots">
        @for($i = 0; $i < 3; $i++)
            <div class="loot-slot" data-js="loot-slot">
                <img class="loot-slot__sprite" data-js="loot-sprite" alt="">
                <x-voting.item-card class="item-card--loot" data-js="loot-item" hidden />
            </div>
        @endfor
    </div>

    <div class="loot-modal__actions button-row">
        <button type="button" class="primary-button" data-js="unbox">Open lootbox</button>
        <form method="dialog" class="loot-modal__done" data-js="loot-collect" hidden>
            <button type="button" data-js="never-show-again">Don't show this again</button>
            <button type="submit" class="primary-button">Collect</button>
        </form>
    </div>
</dialog>
