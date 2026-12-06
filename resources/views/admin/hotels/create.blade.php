@extends('admin.layout')

@section('title', 'Add New Hotel')
@section('page_title', 'Add New Hotel')

@section('content')
    @include('admin.hotels._form', [
        'hotel' => null,
        'action' => route('admin.hotels.store'),
        'method' => 'POST',
    ])
@endsection
