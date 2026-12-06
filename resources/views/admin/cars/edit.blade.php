@extends('admin.layout')

@section('title', 'Edit Car')
@section('page_title', 'Edit Car')

@section('content')
    @include('admin.cars._form', [
        'car' => $car,
        'action' => route('admin.cars.update', $car->id),
        'method' => 'PUT',
    ])
@endsection
