@php($payment = $payment ?? null)
@if ($errors->any())
    <ul class="errors">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
<label>Date <input type="date" name="date" value="{{ old('date', optional($payment)->date?->toDateString() ?? now()->toDateString()) }}" required></label>
<label>Customer
    <select name="pharmacy_customer_id" required>
        <option value="">Select</option>
        @foreach ($customers as $c)
            <option value="{{ $c->id }}" @selected(old('pharmacy_customer_id', optional($payment)->pharmacy_customer_id) == $c->id)>{{ $c->name }}</option>
        @endforeach
    </select>
</label>
<label>Responsible
    <select name="responsible_person_id">
        <option value="">—</option>
        @foreach ($responsibles as $r)
            <option value="{{ $r->id }}" @selected(old('responsible_person_id', optional($payment)->responsible_person_id) == $r->id)>{{ $r->name }}</option>
        @endforeach
    </select>
</label>
<label>Mode
    <select name="payment_mode" required>
        @foreach (['cash','upi','card','cheque'] as $mode)
            <option value="{{ $mode }}" @selected(old('payment_mode', optional($payment)->payment_mode ?? 'cash') === $mode)>{{ ucfirst($mode) }}</option>
        @endforeach
    </select>
</label>
<label>Received Amount <input type="number" step="0.01" name="received_amount" value="{{ old('received_amount', optional($payment)->received_amount) }}" required></label>
<label>Remarks <textarea name="remarks">{{ old('remarks', optional($payment)->remarks) }}</textarea></label>
<label>Cheque No <input type="text" name="cheque_no" value="{{ old('cheque_no', optional($payment)->cheque_no) }}"></label>
<label>Cheque Date <input type="date" name="cheque_date" value="{{ old('cheque_date', optional($payment)->cheque_date?->toDateString()) }}"></label>
<label>Deposit / Clearance Date <input type="date" name="deposit_date" value="{{ old('deposit_date', optional($payment)->deposit_date?->toDateString()) }}"></label>
<label>Bank
    <select name="bank_detail_id">
        <option value="">—</option>
        @foreach ($banks as $b)
            <option value="{{ $b->id }}" @selected(old('bank_detail_id', optional($payment)->bank_detail_id) == $b->id)>{{ $b->bank_name }}</option>
        @endforeach
    </select>
</label>
