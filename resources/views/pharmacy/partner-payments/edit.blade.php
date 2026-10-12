@extends('layouts.pharmacy')

@section('title', 'Edit Customer Payment')

@section('content')
@include('pharmacy.partner-payments._form', ['payment' => $payment])
@endsection
