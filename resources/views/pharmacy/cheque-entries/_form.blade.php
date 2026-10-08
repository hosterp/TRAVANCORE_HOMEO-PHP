@php($cheque = $cheque ?? null)
@if ($errors->any())
    <ul class="errors">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
<label>Cheque No <input type="text" name="cheque_no" value="{{ old('cheque_no', optional($cheque)->cheque_no) }}" required></label>
<label>Customer
    <select name="pharmacy_customer_id" required>
        <option value="">Select</option>
        @foreach ($customers as $c)
            <option value="{{ $c->id }}" @selected(old('pharmacy_customer_id', optional($cheque)->pharmacy_customer_id) == $c->id)>{{ $c->name }}</option>
        @endforeach
    </select>
</label>
<label>Amount <input type="number" step="0.01" name="cheque_amount" value="{{ old('cheque_amount', optional($cheque)->cheque_amount) }}" required></label>
<label>Cheque Date <input type="date" name="cheque_date" value="{{ old('cheque_date', optional($cheque)->cheque_date?->toDateString()) }}"></label>
<label>Deposit / Clearance Date <input type="date" name="deposit_date" value="{{ old('deposit_date', optional($cheque)->deposit_date?->toDateString()) }}"></label>
<label>Bank
    <select name="bank_detail_id">
        <option value="">—</option>
        @foreach ($banks as $b)
            <option value="{{ $b->id }}" @selected(old('bank_detail_id', optional($cheque)->bank_detail_id) == $b->id)>{{ $b->bank_name }}</option>
        @endforeach
    </select>
</label>
<label>Branch <input type="text" name="branch" value="{{ old('branch', optional($cheque)->branch) }}"></label>
<label>IFSC <input type="text" name="ifsc" value="{{ old('ifsc', optional($cheque)->ifsc) }}"></label>
