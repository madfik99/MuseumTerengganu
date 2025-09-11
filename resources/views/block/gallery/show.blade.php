{{-- resources/views/block/gallery/show.blade.php --}}
@extends('layout')

@section('title')
  <title>{{ $title }} — Block {{ $blockName }}</title>
@endsection

@section('content')
<section class="container min-vh-100 py-5">
  <div class="d-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0">{{ $title }} <small class="text-muted">— Block {{ $blockName }}</small></h1>
    <a href="{{ route('block.gallery', ['block' => strtolower($blockName)]) }}"
       class="btn btn-outline-secondary">Back to Block {{ $blockName }}</a>
  </div>

  <div class="ratio ratio-16x9 mb-3">
    <img src="{{ $image }}" alt="{{ $title }}" class="object-fit-cover w-100 h-100">
  </div>

  <p class="text-muted mb-0">Slug: <code>{{ $slug }}</code></p>
</section>
@endsection
