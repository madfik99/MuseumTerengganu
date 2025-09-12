@extends('layout')

@section('title')
  <title>Home Menu</title>
@endsection

@section('content')
<section class="d-flex flex-column justify-content-center align-items-center text-center" style="min-height:100vh;">
    
    <h1 class="mb-4">Please Select Your Block</h1>

    <!-- Block buttons -->
    <div class="d-flex flex-wrap justify-content-center gap-3 mb-4">
        <a href="{{ route('block.gallery', ['block' => 'a']) }}" class="btn btn-outline-primary btn-lg">Block A</a>
        <a href="{{ route('block.gallery', ['block' => 'b']) }}" class="btn btn-outline-primary btn-lg">Block B</a>
        <a href="{{ route('block.gallery', ['block' => 'c']) }}" class="btn btn-outline-primary btn-lg">Block C</a>
       {{-- <a href="{{ route('block.gallery', ['block' => 'd']) }}" class="btn btn-outline-primary btn-lg">Block D</a> --}}

    </div>

    {{-- Floor Maps --}}
    <h2 class="h4 mt-5 mb-3">Floor Maps</h2>
    <div class="d-flex flex-wrap justify-content-center gap-3">
      <a href="{{ route('map.show', 'groundfloor') }}" class="btn btn-primary">Open Ground Floor Map</a>
      <a href="{{ route('map.show', 'floor1') }}" class="btn btn-primary">Open Floor 1 Map</a>
      <a href="{{ route('map.show', 'floor2') }}" class="btn btn-primary">Open Floor 2 Map</a>
      <a href="{{ route('map.show', 'floor3') }}" class="btn btn-primary">Open Floor 3 Map</a>
    </div>

    {{-- Admin-only: tracing helpers --}}
    @if(app()->environment('local'))
      <h3 class="h6 text-muted mt-4 mb-3">Tracing helpers (admin)</h3>
      <div class="d-flex flex-wrap justify-content-center gap-2">
        <a href="{{ route('map.coords', 'groundfloor') }}" class="btn btn-outline-warning btn-sm">Trace Ground Floor</a>
        <a href="{{ route('map.coords', 'floor1') }}" class="btn btn-outline-warning btn-sm">Trace Floor 1</a>
        <a href="{{ route('map.coords', 'floor2') }}" class="btn btn-outline-warning btn-sm">Trace Floor 2</a>
        <a href="{{ route('map.coords', 'floor3') }}" class="btn btn-outline-warning btn-sm">Trace Floor 3</a>
      </div>
    @endif


    <!-- Back button -->
    <a href="{{ url('/') }}" class="btn btn-primary btn-lg mt-5">
      Home
    </a>
    <a href="{{ route('admin.qrs') }}" class="btn btn-danger btn-lg mt-5">
      QR PAGE
    </a>

</section>
@endsection
