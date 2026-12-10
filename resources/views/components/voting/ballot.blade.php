<section {{ $attributes->class('ballot panel') }} data-js="ballot-section">
    <h2 class="section-title" data-js="ballot-title">Your Votes</h2>

    {{-- Must stay empty (no whitespace) so the :empty placeholder letter shows. --}}
    <div class="nominee-grid nominee-grid--ballot" data-js="ballot"></div>

    <div class="ballot__actions button-row">
        <button type="button" data-js="vote-reset">Reset Votes</button>
        <button type="button" class="primary-button" data-js="vote-submit">Submit Votes</button>
        {{-- Shown in place of Submit while the ballot matches the submitted votes (data-locked) --}}
        <p class="ballot__saved" data-js="votes-saved" role="status" hidden>
            <i class="fa-solid fa-check" aria-hidden="true"></i> Votes saved
        </p>
    </div>
</section>
