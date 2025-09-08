@extends('layout')

@section('title')
  <title>{{ $title }} — Block {{ $blockName }}</title>
@endsection

@section('content')
<section class="container py-5">

  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="{{ url('/home') }}">Home</a></li>
      <li class="breadcrumb-item">
        <a href="{{ route('block.gallery', ['block' => strtolower($blockName)]) }}">Block {{ $blockName }}</a>
      </li>
      <li class="breadcrumb-item active" aria-current="page">{{ $title }}</li>
    </ol>
  </nav>

  <!-- Header + Back buttons -->
  <div class="d-flex align-items-center justify-content-between mb-2">
    <h1 class="h3 mb-0">{{ $title }} — Block {{ $blockName }}</h1>
    <div class="d-flex gap-2">
      <a href="{{ route('block.gallery', ['block' => strtolower($blockName)]) }}" class="btn btn-outline-secondary">
        Back to Gallery
      </a>
      <a href="{{ url('/home') }}" class="btn btn-outline-secondary">Back to Menu</a>
    </div>
  </div>

  <div class="row g-4 mt-1">
    <!-- Image / Main content -->
    <div class="col-12 col-lg-8">
      <div class="card shadow-sm">
        <div class="ratio ratio-16x9">
          <a href="{{ $image }}" class="glightbox" data-gallery="gallery-item"
             data-title="{{ $title }} — Block {{ $blockName }}">
            <img src="{{ $image }}" class="w-100 h-100" alt="{{ $title }}" style="object-fit: contain;">
          </a>
        </div>
        <div class="card-body">
          <p class="text-muted mb-0">
            Detailed info / navigation instructions can go here (e.g., floor info, waypoint, QR guide).
          </p>
        </div>
      </div>
    </div>

    <!-- Actions / Meta -->
    <div class="col-12 col-lg-4">
      <div class="card shadow-sm h-100">
        <div class="card-body d-flex flex-column">
          <h6 class="text-uppercase text-muted mb-3">Details</h6>
          <ul class="list-unstyled small mb-4">
            <li><strong>Block:</strong> {{ $blockName }}</li>
            <li><strong>Item:</strong> {{ $title }}</li>
          </ul>

          <div class="d-grid gap-2 mt-auto">
            <a href="#" class="btn btn-primary btn-lg"
               data-block="{{ strtolower($blockName) }}"
               data-title="{{ $title }}">
              Start Navigation
            </a>
            <a href="{{ $image }}" download class="btn btn-outline-secondary">Download Image</a>
            <button type="button" onclick="window.print()" class="btn btn-outline-secondary">Print</button>
          </div>

          @isset($prevSlug)
            <hr class="my-4">
            <div class="d-flex justify-content-between">
              <a class="btn btn-sm btn-outline-primary"
                 href="{{ route('block.gallery.show', ['block' => strtolower($blockName), 'slug' => $prevSlug]) }}">
                ← Previous
              </a>
              @isset($nextSlug)
                <a class="btn btn-sm btn-outline-primary"
                   href="{{ route('block.gallery.show', ['block' => strtolower($blockName), 'slug' => $nextSlug]) }}">
                  Next →
                </a>
              @endisset
            </div>
          @endisset
        </div>
      </div>
    </div>
  </div>
</section>
@endsection
