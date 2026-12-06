@extends('admin.layout')

@section('title', 'Add New Activity')
@section('page_title', 'Add New Activity')

@section('content')
    @include('admin.activities._form', [
        'activity' => null,
        'action' => route('admin.activities.store'),
        'method' => 'POST',
    ])
@endsection
