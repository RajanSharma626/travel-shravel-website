@extends('admin.layout')

@section('title', 'Add New Car')
@section('page_title', 'Add New Car')

@section('content')
    @include('admin.cars._form', [
        'action' => route('admin.cars.store'),
        'method' => 'POST',
    ])
@endsection
