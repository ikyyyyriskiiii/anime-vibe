{{-- Skeleton loading beranda (spec A-6): hero + grid kartu Musim Ini --}}
<div class="home-skeleton" aria-hidden="true">
    <section class="hero-skeleton">
        <div class="hero-content">
            <span class="skeleton sk-badge"></span>
            <span class="skeleton sk-title"></span>
            <span class="skeleton sk-line sk-w-30"></span>
            <span class="skeleton sk-btn"></span>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <h2 class="section-title">Musim Ini</h2>
            </div>
            <div class="cards-grid cards-grid-6">
                @for ($i = 0; $i < 6; $i++)
                    <div class="skeleton-card">
                        <span class="skeleton sk-poster"></span>
                        <span class="skeleton sk-line sk-w-85"></span>
                        <span class="skeleton sk-line sk-w-45"></span>
                    </div>
                @endfor
            </div>
        </div>
    </section>
</div>
