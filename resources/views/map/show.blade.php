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

  {{-- Floor tabs --}}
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

            {{-- Arrowhead for the animated first leg --}}
            <defs>
              <marker id="arrow-next"
                      markerWidth="4" markerHeight="4"
                      refX="4" refY="2"
                      orient="auto"
                      markerUnits="strokeWidth">
                <path d="M0,0 L4,2 L0,4 Z" fill="#198754" />
              </marker>
            </defs>

            {{-- Background plan --}}
            <image href="{{ asset($floor->image_path) }}"
                   x="0" y="0" width="{{ $floor->width }}" height="{{ $floor->height }}"
                   preserveAspectRatio="xMidYMid meet" />

            {{-- Hotspots (areas) --}}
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

            {{-- Faint markers for ALL checkpoints on this floor (context) --}}
            <g class="floor-cp">
              @foreach($floorCheckpoints as $cp)
                <g transform="translate({{ $cp->x }}, {{ $cp->y }})">
                  <circle r="4" class="cp-faint" />
                </g>
              @endforeach
            </g>

            {{-- ROUTE: static dotted baseline for this floor --}}
            <g class="route-layer">
              @if(!empty($segmentsByFloor[$floor->id]))
                @php
                  $pointsArr = [];
                  foreach ($segmentsByFloor[$floor->id] as $pair) {
                    $pair = trim($pair);
                    if ($pair==='') continue;
                    foreach (explode(' ', $pair) as $pt) if ($pt!=='') $pointsArr[] = $pt;
                  }
                  $clean = []; $last=null;
                  foreach ($pointsArr as $pt){ if ($pt !== $last) $clean[] = $pt; $last = $pt; }
                  $pointsStr = implode(' ', $clean);
                @endphp
                @if($pointsStr !== '')
                  <polyline class="route dotted" points="{{ $pointsStr }}" />
                @endif
              @endif

              {{-- HIGHLIGHTED FIRST LEG: animated dotted with ARROWHEAD (current -> next) --}}
              @if(!empty($blinkSegmentPointsByFloor[$floor->id]))
                <polyline class="route march-line"
                          points="{{ $blinkSegmentPointsByFloor[$floor->id] }}"
                          marker-end="url(#arrow-next)" />
              @endif

              {{-- Numbered markers on route checkpoints for this floor (global numbering) --}}
              @if(!empty($routeCpsByFloor[$floor->id]))
                @foreach($routeCpsByFloor[$floor->id] as $rcp)
                  <g transform="translate({{ $rcp->x }}, {{ $rcp->y }})" class="route-cp">
                    <circle r="8" class="route-cp-dot" />
                    <text y="4" text-anchor="middle" class="route-cp-num">
                      {{ $routeStepIndex[$rcp->id] ?? '' }}
                    </text>
                  </g>
                @endforeach
              @endif

              {{-- CURRENT (blinking) + label BELOW --}}
              @if($currentDot && $currentCp && $currentCp->floor_id === $floor->id)
                <g>
                  <circle class="current blink" cx="{{ $currentDot['x'] }}" cy="{{ $currentDot['y'] }}" r="9" />
                  <text x="{{ $currentDot['x'] }}" y="{{ $currentDot['y'] + 18 }}"
                        text-anchor="middle" font-size="12" fill="#212529">You are here</text>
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

      {{-- Status & actions --}}
      <div class="d-flex flex-wrap gap-2 align-items-center mt-3">
        @if($currentCp)<span class="badge text-bg-secondary">Current: {{ $currentCp->name }}</span>@endif
        @if($destCp)<span class="badge text-bg-primary">Destination: {{ $destCp->name }}</span>@endif
        @if(!empty($nextInstruction)) <span class="ms-2 small text-muted">Next: {{ $nextInstruction }}</span> @endif

        <div class="ms-auto d-flex flex-wrap gap-2 align-items-center">
          {{-- Voice controls --}}
          <div class="form-check form-switch me-2">
            <input class="form-check-input" type="checkbox" id="voiceToggle">
            <label class="form-check-label" for="voiceToggle">Enable voice</label>
          </div>
          <button id="voiceReplay" class="btn btn-sm btn-outline-primary" type="button">Replay</button>

          {{-- Manual "I'm here" setter (for testing without QR) --}}
          <form method="POST" action="{{ route('nav.set') }}" class="d-flex gap-2 ms-3">
            @csrf
            <select name="slug" class="form-select form-select-sm">
              <option value="">I’m here…</option>
              @foreach($floorCheckpoints as $cp)
                <option value="{{ $cp->slug }}">{{ $cp->name }}</option>
              @endforeach
            </select>
            <button class="btn btn-sm btn-outline-success" type="submit">Set</button>
          </form>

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

      <div class="d-flex gap-2 mt-3">
        <a href="{{ url('/home') }}" class="btn btn-outline-secondary">Back to Menu</a>
      </div>
    </div>
  </div>
</section>

{{-- VOICE (Web Speech API) --}}
<script>
(function() {
  const steps = @json($ttsSteps ?? []);
  const lang  = @json($ttsLang ?? 'en-US');

  const toggle = document.getElementById('voiceToggle');
  const replay = document.getElementById('voiceReplay');

  // persist user choice
  const key = 'map_voice_enabled';
  const saved = localStorage.getItem(key);
  toggle.checked = saved === '1';

  function speak(text) {
    if (!('speechSynthesis' in window)) {
      console.warn('SpeechSynthesis not supported');
      return;
    }
    window.speechSynthesis.cancel();
    const u = new SpeechSynthesisUtterance(text);
    u.lang = lang;
    u.rate = 1;     // speed
    u.pitch = 1;    // tone
    u.volume = 1;

    // try to pick a matching voice (optional)
    const pickVoice = () => {
      const voices = window.speechSynthesis.getVoices() || [];
      let v = voices.find(v => v.lang === lang) ||
              voices.find(v => v.lang && v.lang.startsWith(lang.split('-')[0])) ||
              voices.find(v => /en-/i.test(v.lang)) ||
              voices[0];
      if (v) u.voice = v;
      window.speechSynthesis.speak(u);
    };
    if (window.speechSynthesis.getVoices().length === 0) {
      window.speechSynthesis.onvoiceschanged = pickVoice;
    } else {
      pickVoice();
    }
  }

  // Speak first step on user request (toggle or replay)
  toggle.addEventListener('change', () => {
    localStorage.setItem(key, toggle.checked ? '1' : '0');
    if (toggle.checked && steps.length > 0) {
      speak(steps[0]);
    } else {
      window.speechSynthesis.cancel();
    }
  });

  replay.addEventListener('click', () => {
    if (toggle.checked && steps.length > 0) speak(steps[0]);
  });

  // Tip: browsers require user interaction before TTS; so we do not auto-play on load.
  // Once user enables the switch, we speak the next step immediately.

})();
</script>

<style>
  /* hotspots */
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

  /* faint floor checkpoints for context */
  .cp-faint { fill:#6c757d; opacity:.35; }

  /* static dotted route (entire path on this floor) */
  .route-layer .route.dotted {
    fill: none;
    stroke: #198754;            /* green */
    stroke-width: 6;
    stroke-linecap: round;
    stroke-linejoin: round;
    pointer-events: none;
    stroke-dasharray: 1 14;     /* dot gap */
    opacity: 0.5;               /* make base path a bit fainter */
  }

  /* animated first leg (current -> next) with arrowhead */
  .route-layer .march-line {
    fill: none;
    stroke: #198754;
    stroke-width: 6;
    stroke-linecap: round;
    stroke-linejoin: round;
    pointer-events: none;
    stroke-dasharray: 1 14;        /* same dot pattern */
    animation: march 0.9s linear infinite;
  }

  /* numbered route checkpoints (global numbering) */
  .route-cp .route-cp-dot { fill:#ffffff; stroke:#198754; stroke-width:3; }
  .route-cp .route-cp-num { font-size:11px; fill:#198754; font-weight:700; text-shadow: 0 1px 0 #fff; }

  /* markers */
  .route-layer .current, .route-layer .dest {
    stroke:#fff; stroke-width:2; pointer-events:none;
  }
  .route-layer .current { fill:#dc3545; }   /* red */
  .route-layer .dest    { fill:#0d6efd; }   /* blue */

  /* blink for current marker */
  .blink { animation: blink 1s steps(2, start) infinite; }

  /* animations */
  @keyframes march { to { stroke-dashoffset: -15; } } /* moves dots toward next checkpoint */
  @keyframes blink { to { opacity: 0; } }

  @media (prefers-reduced-motion: reduce) {
    .blink, .route-layer .march-line { animation: none; }
  }
</style>
@endsection
