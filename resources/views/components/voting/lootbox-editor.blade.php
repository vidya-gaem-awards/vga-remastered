@props(['item'])

{{-- CSS editor shown to admins previewing a lootbox item (?lootbox=ID). Dragged by its header. --}}
<div class="lootbox-editor" data-js="lootbox-editor">
    @if($item->css)
        <form enctype="multipart/form-data" data-js="lootbox-editor-form">
            @csrf
            <input type="hidden" name="id" value="{{ $item->id }}">

            <div class="lootbox-editor__header" data-js="lootbox-editor-handle">
                <div class="lootbox-editor__name">Editing <em>{{ $item->name }}</em></div>
            </div>

            <div class="lootbox-editor__body">
                <div class="lootbox-editor__row">
                    <span>CSS</span>
                    <label class="lootbox-editor__status" data-js="lootbox-css-status">
                        <input type="checkbox" data-js="lootbox-css-toggle">
                        <span data-js="lootbox-css-status-label">Inactive</span>
                    </label>
                </div>
                <div class="lootbox-editor__code" data-js="lootbox-css-editor"></div>
                <textarea name="cssContents" data-js="lootbox-css-input" hidden>{!! $item->css_contents !!}</textarea>

                <details class="lootbox-editor__details">
                    <summary class="lootbox-editor__summary">Help and settings</summary>

                    <p class="lootbox-editor__hint">When this reward is equipped, the class <code>reward-{{ $item->slug }}</code> will be added to the root HTML element.</p>

                    <div class="lootbox-editor__group">
                        <div>Keyboard shortcuts</div>
                        <div class="lootbox-editor__shortcuts">
                            <kbd>Esc</kbd> - unfocus input field<br>
                            <kbd>Ctrl+E</kbd> - toggle [<strong>E</strong>]ditor<br>
                            <kbd>Ctrl+C</kbd> - toggle [<strong>C</strong>]SS<br>
                            <kbd>Ctrl+R</kbd> - [<strong>R</strong>]eset all
                        </div>
                        <p class="lootbox-editor__hint">Shortcuts can be used without Ctrl when outside an input field.</p>
                    </div>

                    <div class="lootbox-editor__group">
                        <label for="lootbox-editor-opacity">Editor opacity</label>
                        <input type="range" class="lootbox-editor__range" id="lootbox-editor-opacity" data-js="lootbox-editor-opacity" min="0.3" max="1" step="0.1" value="1">
                        <div class="lootbox-editor__hint lootbox-editor__range-labels">
                            <span>30%</span>
                            <span>100%</span>
                        </div>
                    </div>
                </details>
            </div>

            <div class="lootbox-editor__footer">
                <i class="fa-solid fa-check lootbox-editor__saved" data-js="lootbox-editor-saved" hidden></i>
                <button class="primary-button" type="submit">Save</button>
            </div>
        </form>
    @else
        <div class="lootbox-editor__body">Previewing <em>{{ $item->name }}</em></div>
    @endif
</div>
