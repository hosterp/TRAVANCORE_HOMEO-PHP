@php
    /** @var \Illuminate\Support\Collection<int, object>|iterable $options */
    $options = collect($options ?? []);
    $selectedId = $selectedId ?? null;
    $selectedLabel = $selectedLabel
        ?? (string) (optional($options->firstWhere('id', $selectedId))->name ?? '');
    $fieldName = $fieldName ?? 'id';
    $optionsType = $optionsType ?? null;
    $createRoute = $createRoute ?? null;
    $editRoute = $editRoute ?? null;
    $listAllOnFocus = $listAllOnFocus ?? true;
    $ariaLabel = $ariaLabel ?? 'Master';
@endphp
<div
    class="invoice-master-combobox"
    @if ($listAllOnFocus) data-list-all-on-focus="1" @endif
    @if ($optionsType) data-options-url="{{ route('masters.options', ['type' => $optionsType]) }}" @endif
    @if ($createRoute) data-create-url="{{ $createRoute }}" @endif
    @if ($editRoute) data-edit-url="{{ $editRoute }}" @endif
>
    <select name="{{ $fieldName }}" class="invoice-master-select-sr" tabindex="-1" aria-hidden="true">
        <option value="">—</option>
        @foreach ($options as $opt)
            <option value="{{ $opt->id }}" @selected((string) $selectedId === (string) $opt->id)>{{ $opt->name }}</option>
        @endforeach
    </select>
    <input
        type="text"
        class="js-master-combobox-search odoo-input"
        value="{{ $selectedLabel }}"
        placeholder=""
        autocomplete="off"
        aria-label="{{ $ariaLabel }}"
        aria-autocomplete="list"
        aria-expanded="false"
    >
    <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
</div>
