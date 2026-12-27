@props(['title' => null])

@extends('layouts.app')

@if ($title)
    @section('title', $title)
@endif

@section('content')
<div {{ $attributes->merge(['class' => 'min-h-[75vh] bg-gray-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8']) }}>
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-6 shadow-[0_20px_50px_rgba(0,0,0,0.05)] rounded-[32px] sm:px-10 border border-gray-100">
            {{ $slot }}
        </div>
    </div>
</div>
@endsection
