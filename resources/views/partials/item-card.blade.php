{{-- one item as a flip card: its icon and headline figure on the front, what it is and where it comes from on the back --}}
<div class="icard {{ $rarity }}" id="{{ $hash }}" data-detail="{{ json_encode($detail) }}">
  <div class="icard-inner">
    <div class="icard-face front">
      <canvas class="icard-art" width="160" height="120" data-icon="{{ $icon }}" aria-hidden="true"></canvas>
      <h4>{{ $name }}@if ($rarity === 'legendary') <span class="star" aria-label="legendary">★</span>@endif</h4>
      <p class="icard-stat">{{ $stat }}</p>
      <button type="button" class="flip-btn">Turn over <span aria-hidden="true">↻</span></button>
    </div>
    <div class="icard-face back">
      <h4>{{ $name }}</h4>
      <div class="back-body">
        @foreach ($lines as $line)<p>{!! $line !!}</p>@endforeach
      </div>
      <div class="back-actions"><button type="button" class="primary open-btn">Details →</button><button type="button" class="flip-btn secondary">Back</button></div>
    </div>
  </div>
</div>
