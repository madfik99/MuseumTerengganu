@extends('layout')

@section('title')
  <title>{{ $floor->name }} — Map</title>
@endsection

@section('content')
<section class="container py-4">

  @if(app()->environment('local'))
    <a class="btn btn-warning btn-sm mb-3" href="{{ route('map.coords', $floor->slug) }}">
      Trace hotspots on {{ $floor->name }}
    </a>
  @endif

  <ul class="nav nav-pills mb-3">
    @foreach($floors as $f)
      <li class="nav-item">
        <a class="nav-link {{ $f->id === $floor->id ? 'active' : '' }}" href="{{ route('map.show', $f->slug) }}">
          {{ $f->name }}
        </a>
      </li>
    @endforeach
  </ul>

  @if(session('status'))
    <div class="alert alert-info mb-3">{{ session('status') }}</div>
  @endif

  <div class="card shadow-sm">
    <div class="card-body">
      <div class="w-100" style="max-width: 1100px; margin: 0 auto;">
        <div class="ratio" style="--bs-aspect-ratio: calc({{ $floor->height }} / {{ $floor->width }} * 100%);">
          <svg xmlns="http://www.w3.org/2000/svg"
               viewBox="0 0 {{ $floor->width }} {{ $floor->height }}"
               class="w-100 h-100" role="img" aria-label="{{ $floor->name }}">

            <image href="{{ asset($floor->image_path) }}"
                   x="0" y="0" width="{{ $floor->width }}" height="{{ $floor->height }}"
                   preserveAspectRatio="xMidYMid meet" />

            <g class="hotspots">
              @foreach($areas as $a)
                @php $href = $a->href ?: '#'; @endphp
                <a href="{{ $href }}" aria-label="{{ $a->name }}">
                  @switch($a->shape)
                    @case('rect')
                      <rect class="hotspot" x="{{ $a->x }}" y="{{ $a->y }}" width="{{ $a->width }}" height="{{ $a->height }}" />
                      @break
                    @case('path')
                      <path class="hotspot" d="{{ $a->d }}" />
                      @break
                    @default
                      <polygon class="hotspot" points="{{ $a->points }}" />
                  @endswitch
                  <title>{{ $a->name }}</title>
                </a>
              @endforeach
            </g>

            {{-- Route polyline + markers --}}
            <g class="route-layer">
              @if(!empty($segmentsByFloor[$floor->id]))
                @php
                  $pointsArr = [];
                  foreach ($segmentsByFloor[$floor->id] as $pair) {
                      $parts = explode(' ', trim($pair));
                      foreach ($parts as $pt) if ($pt !== '') $pointsArr[] = $pt;
                  }
                  $clean = []; $last=null;
                  foreach ($pointsArr as $pt){ if ($pt !== $last) $clean[] = $pt; $last = $pt; }
                  $pointsStr = implode(' ', $clean);
                @endphp
                @if($pointsStr !== '')
                  <polyline class="route" points="{{ $pointsStr }}" />
                @endif
              @endif

              {{-- CURRENT (pulsing) --}}
              @if($currentDot && $currentCp && $currentCp->floor_id === $floor->id)
                <g>
                  <circle class="current blink" cx="{{ $currentDot['x'] }}" cy="{{ $currentDot['y'] }}" r="9" />
                  <text x="{{ $currentDot['x'] }}"
                        y="{{ $currentDot['y'] + 18 }}"
                        text-anchor="middle"
                        font-size="12"
                        fill="#212529">
                    You are here
                  </text>
                </g>

              @endif

              {{-- DESTINATION --}}
              @if($destDot && $destCp && $destCp->floor_id === $floor->id)
                <g>
                  <circle class="dest" cx="{{ $destDot['x'] }}" cy="{{ $destDot['y'] }}" r="8" />
                  <text x="{{ $destDot['x'] + 14 }}" y="{{ $destDot['y'] - 12 }}" font-size="12" fill="#212529">{{ $destCp->name }}</text>
                </g>
              @endif
            </g>
          </svg>
        </div>
      </div>

      {{-- Status/actions --}}
      <div class="d-flex flex-wrap gap-2 align-items-center mt-3">
        @if($currentCp)
          <span class="badge text-bg-secondary">Current: {{ $currentCp->name }}</span>
        @endif
        @if($destCp)
          <span class="badge text-bg-primary">Destination: {{ $destCp->name }}</span>
        @endif

        @if(!empty($nextInstruction))
          <span class="ms-2 small text-muted">Next: {{ $nextInstruction }}</span>
        @endif

        <div class="ms-auto d-flex flex-wrap gap-2">
          {{-- "I'm here" manual setter (no QR needed) --}}
          <form method="POST" action="{{ route('nav.set') }}" class="d-flex gap-2">
            @csrf
            <select name="slug" class="form-select form-select-sm">
              <option value="">I’m here…</option>
              @foreach($floorCheckpoints as $cp)
                <option value="{{ $cp->slug }}">{{ $cp->name }}</option>
              @endforeach
            </select>
            <button class="btn btn-sm btn-outline-success" type="submit">Set</button>
          </form>

          {{-- Floor jump buttons --}}
          @php
            $currentFloorSlug = $currentCp ? ($floors->firstWhere('id', $currentCp->floor_id)->slug ?? null) : null;
            $destFloorSlug    = $destCp ? ($floors->firstWhere('id', $destCp->floor_id)->slug ?? null) : null;
          @endphp
          @if($currentFloorSlug && $currentFloorSlug !== $floor->slug)
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('map.show', $currentFloorSlug) }}">Go to Current Floor</a>
          @endif
          @if($destFloorSlug && $destFloorSlug !== $floor->slug)
            <a class="btn btn-sm btn-outline-primary" href="{{ route('map.show', $destFloorSlug) }}">Go to Destination Floor</a>
          @endif
          <a href="{{ route('nav.clear') }}" class="btn btn-sm btn-outline-danger">Clear navigation</a>
        </div>
      </div>

      @if($areas->isEmpty())
        <div class="alert alert-info mt-3 mb-0">
          No hotspots yet for <strong>{{ $floor->name }}</strong>. Add rows to <code>areas</code>.
        </div>
      @endif

      <div class="d-flex gap-2 mt-3">
        <a href="{{ url('/home') }}" class="btn btn-outline-secondary">Back to Menu</a>
      </div>
    </div>
  </div>
</section>

<style>
  .hotspots .hotspot {
    fill: rgba(0,0,0,0);
    stroke: rgba(0,0,0,0.28);
    stroke-width: 2;
    cursor: pointer;
    transition: fill .15s ease, stroke .15s ease;
  }
  .hotspots a:hover .hotspot,
  .hotspots a:focus .hotspot {
    fill: rgba(13,110,253,.18);
    stroke: rgba(13,110,253,.85);
  }
  .route-layer .route {
    fill: none;
    stroke: #198754;           /* green */
    stroke-width: 6;
    stroke-linecap: round;     /* round ends so dashes look like dots */
    stroke-linejoin: round;
    pointer-events: none;
    stroke-dasharray: 1 14;    /* dot gap → tweak 1/14 to taste */
  }

  .route-layer .current, .route-layer .dest {
    stroke:#fff; stroke-width:2; pointer-events:none;
  }
  .route-layer .current { fill:#dc3545; }
  .route-layer .dest    { fill:#0d6efd; }

  /* blinking “You are here” */
  .blink {
    animation: blink 1s steps(2, start) infinite;
  }
  @keyframes blink {
    to { opacity: 0; } /* toggles between 1 and 0 */
  }

  /* respect reduced motion settings */
  @media (prefers-reduced-motion: reduce) {
    .blink { animation: none; }
  }

</style>
@endsection
