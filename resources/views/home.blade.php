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
        <a href="{{ route('block.gallery', ['block' => 'd']) }}" class="btn btn-outline-primary btn-lg">Block D</a>

    </div>

    <!-- Back button -->
    <a href="{{ url('/') }}" class="btn btn-primary btn-lg">
      Home
    </a>

</section>
@endsection
