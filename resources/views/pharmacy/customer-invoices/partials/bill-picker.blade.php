@php
    /**
     * One dropdown per bill type, laid out like the legacy list: "number - name - date"
     * rows, then "Search More..." and "Start typing...". Bills without a customer name
     * show just "number - date".
     */
    $pickerId = $pickerId ?? 'bill-picker';
    $pickerCaption = $caption ?? 'Select Bill';
    $pickerRows = $rows ?? [];
    $pickerChunk = 8;
@endphp

<div class="cci-bill-picker" id="{{ $pickerId }}" role="combobox" aria-expanded="false" aria-haspopup="listbox">
    <input type="hidden" id="{{ $pickerId }}-value" value="">

    <button
        type="button"
        class="cci-bill-picker-trigger"
        id="{{ $pickerId }}-trigger"
        aria-controls="{{ $pickerId }}-list"
        aria-expanded="false"
    >
        <span class="cci-bill-picker-caption">{{ $pickerCaption }}</span>
        <span class="cci-bill-picker-caret" aria-hidden="true"></span>
    </button>

    <div class="cci-bill-picker-panel" id="{{ $pickerId }}-panel" hidden>
        <ul class="cci-bill-picker-list" id="{{ $pickerId }}-list" role="listbox" aria-label="{{ $pickerCaption }}">
            @foreach ($pickerRows as $pickerRow)
                <li
                    class="cci-bill-picker-option"
                    role="option"
                    data-url="{{ $pickerRow['url'] }}"
                    data-number="{{ $pickerRow['number'] }}"
                    data-label="{{ $pickerRow['label'] }}"
                >{{ $pickerRow['label'] }}</li>
            @endforeach
        </ul>
        <div class="cci-bill-picker-footer">
            <div class="cci-bill-picker-empty" id="{{ $pickerId }}-empty" hidden>No matching bill</div>
            <div class="cci-bill-picker-more" id="{{ $pickerId }}-more" role="button">Search More...</div>
            <div class="cci-bill-picker-hint" id="{{ $pickerId }}-hint" aria-hidden="true">Start typing...</div>
        </div>
    </div>

    <span class="cci-bill-picker-config" hidden
        data-chunk="{{ $pickerChunk }}"
        data-caption="{{ $pickerCaption }}"></span>
</div>
