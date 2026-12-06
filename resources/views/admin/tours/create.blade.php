@extends('admin.layout')

@section('title', 'Add New Tour Package')
@section('page_title', 'Add New Tour Package')

@section('content')
    @include('admin.tours._form', [
        'tour' => null,
        'action' => route('admin.tours.store'),
        'method' => 'POST',
        'submitLabel' => 'Publish Tour Package',
    ])
@endsection
