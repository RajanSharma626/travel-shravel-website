@extends('admin.layout')

@section('title', 'Edit Tour Package')
@section('page_title', 'Edit Tour Package')

@section('content')
    @include('admin.tours._form', [
        'tour' => $tour,
        'action' => route('admin.tours.update', $tour->id),
        'method' => 'PUT',
        'submitLabel' => 'Update & Publish',
    ])
@endsection
