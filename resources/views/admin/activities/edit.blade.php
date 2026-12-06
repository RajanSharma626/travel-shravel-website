@extends('admin.layout')

@section('title', 'Edit Activity')
@section('page_title', 'Edit Activity')

@section('content')
    @include('admin.activities._form', [
        'activity' => $activity,
        'action' => route('admin.activities.update', $activity->id),
        'method' => 'PUT',
    ])
@endsection
