@props(['votingOpen'])

{{-- Local development only: opens the voting page's hidden elements so they can be styled. --}}
<aside class="test-panel" aria-label="Test elements">
    <button type="button" data-js="test-open" data-test="loot">Loot modal</button>
    <button type="button" data-js="test-open" data-test="leave">Leave modal</button>
    <button type="button" data-js="test-open" data-test="cheat">Cheat code</button>
    <button type="button" data-js="test-open" data-test="buddie">Buddie</button>
    <button type="button" data-js="test-open" data-test="mute">Mute button</button>
</aside>
