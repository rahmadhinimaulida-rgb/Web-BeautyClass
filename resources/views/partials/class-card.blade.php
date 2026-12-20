<article class="class-card">
    <a class="class-image" href="{{ route('classes.show', $class) }}">
        <img src="{{ $class->image_url ?: 'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=900&q=85' }}" alt="{{ $class->title }}" loading="lazy">
        <span class="image-tag">{{ $class->category?->name ?? 'Beauty class' }}</span>
    </a>
    <div class="class-card-body">
        <div class="class-card-meta"><span>{{ $class->duration }} jam belajar</span><span>{{ $class->level }}</span></div>
        <h3><a href="{{ route('classes.show', $class) }}">{{ $class->title }}</a></h3>
        <p class="instructor-line">{{ $class->instructor?->user?->name ?? 'BeautyClass Studio' }}</p>
        <div class="class-card-foot"><strong>{{ $class->price > 0 ? 'Rp '.number_format($class->price, 0, ',', '.') : 'Gratis' }}</strong><a class="text-link" href="{{ route('classes.show', $class) }}">Lihat kelas <span>↗</span></a></div>
    </div>
</article>