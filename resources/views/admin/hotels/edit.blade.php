@extends('admin.layout')

@section('title', 'Edit Hotel')
@section('page_title', 'Edit Hotel')

@section('content')
    @include('admin.hotels._form', [
        'hotel' => $hotel,
        'action' => route('admin.hotels.update', $hotel->id),
        'method' => 'PUT',
    ])
@endsection
