@php
    $selected = $selected ?? null;
    $label = $label ?? '';
    $createUrl = $createUrl ?? null;
    $ariaLabel = $ariaLabel ?? 'Master';
    $selectClass = $selectClass ?? '';
    if ($label === '' && filled($selected)) {
        $match = collect($options ?? [])->firstWhere('id', (int) $selected);
        $label = $match?->name ?? '';
    }
@endphp
<div
    class="invoice-master-combobox"
    @if ($createUrl) data-create-url="{{ $createUrl }}" @endif
    data-list-all-on-focus="1"
>
    <select name="{{ $name }}" class="invoice-master-select-sr {{ $selectClass }}" tabindex="-1" aria-hidden="true">
        <option value="">—</option>
        @foreach ($options as $opt)
            <option value="{{ $opt->id }}" @selected((string) $selected === (string) $opt->id)>{{ $opt->name }}</option>
        @endforeach
    </select>
    <input
        type="text"
        class="js-master-combobox-search"
        value="{{ $label }}"
        placeholder="Type to filter or create…"
        autocomplete="off"
        aria-label="{{ $ariaLabel }}"
        aria-autocomplete="list"
        aria-expanded="false"
    >
    <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
</div>
