@extends('layouts.pharmacy')

@section('title', 'Edit Cheque '.($cheque->name ?? $cheque->cheque_no))

@section('content')
@include('pharmacy.cheque-entries._form', ['cheque' => $cheque])
@endsection
