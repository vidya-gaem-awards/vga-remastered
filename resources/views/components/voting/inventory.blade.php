<section {{ $attributes->class('inventory panel') }}>
    <h2 class="section-title">Your Inventory</h2>

    <div class="inventory__grid" data-js="inventory-grid">
        <x-voting.item-card class="item-card--shekels" data-js="shekel-count" :image="asset('img/dosh.png')" name="-1 shekels" hidden />
    </div>

    <template data-js="inventory-item-template">
        <x-voting.item-card data-js="inventory-item" :actions="true" />
    </template>

    <div class="inventory__actions button-row">
        <button type="button" data-js="buy-lootbox">Buy lootbox (<span data-js="lootbox-cost"></span> shekels)</button>
        <button type="button" data-js="unequip-all">Unequip all items</button>
        <button type="button" data-js="restore-drops" disabled>Restore drops</button>
        <button type="button" data-js="mute-music" hidden>Mute music</button>
    </div>
</section>
