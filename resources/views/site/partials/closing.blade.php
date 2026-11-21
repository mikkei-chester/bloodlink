{{-- Crimson closing card that ends every public page and overlaps the footer.
     $title, $text, $steps (list of [href, title, note]; may be empty), $primary and $secondary ([href, label]); $secondary may be null.
     Copy on the left, the two actions on the right; steps, when given, run along the bottom. --}}
<section class="closing-section" aria-labelledby="closing-title">
  <div class="container-xl">
    <div class="closing-card js-reveal">
      <x-brand-mark size="360" class="closing-mark" />

      <div class="closing-main">
        <div class="closing-copy">
          <h2 id="closing-title">{{ $title }}</h2>
          <p>{{ $text }}</p>
        </div>
        <div class="closing-actions">
          <a class="closing-btn closing-btn-primary" href="{{ $primary[0] }}">{{ $primary[1] }}</a>
          @if (! empty($secondary))
            <a class="closing-btn closing-btn-secondary" href="{{ $secondary[0] }}">{{ $secondary[1] }} <span class="arrow" aria-hidden="true">→</span></a>
          @endif
        </div>
      </div>

      @if (! empty($steps))
        <ol class="closing-steps" aria-label="Next steps">
          @foreach ($steps as $i => [$href, $stepTitle, $note])
            <li><a class="closing-step" href="{{ $href }}"><span class="closing-step-number" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span><strong>{{ $stepTitle }}</strong><small>{{ $note }}</small></a></li>
          @endforeach
        </ol>
      @endif
    </div>
  </div>
</section>
