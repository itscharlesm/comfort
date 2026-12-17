{{-- Renders nothing at all when the carousel is deactivated --}}
@if ($carousel->count() > 0)
    <style>
        /* scoped to the homepage carousel only */
        #homeCarousel .home-carousel-img {
            width: 100%;
            height: 520px;
            /* fixed landscape size (desktop) */
            object-fit: cover;
            /* portrait images are zoomed/cropped to fill */
            object-position: center;
            display: block;
        }

        @media (max-width: 991.98px) {
            #homeCarousel .home-carousel-img {
                height: 380px;
            }
        }

        @media (max-width: 575.98px) {
            #homeCarousel .home-carousel-img {
                height: 220px;
            }
        }
    </style>

    <section id="homeCarouselSection">
        <div id="homeCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="5000">

            @if ($carousel->count() > 1)
                <div class="carousel-indicators">
                    @foreach ($carousel as $i => $slide)
                        <button type="button" data-bs-target="#homeCarousel" data-bs-slide-to="{{ $i }}"
                            class="{{ $i === 0 ? 'active' : '' }}" @if ($i === 0) aria-current="true" @endif
                            aria-label="Slide {{ $i + 1 }}"></button>
                    @endforeach
                </div>
            @endif

            <div class="carousel-inner">
                @foreach ($carousel as $i => $slide)
                    <div class="carousel-item {{ $i === 0 ? 'active' : '' }}">
                        <img src="{{ asset('images/carousel/' . $slide->crsl_image) }}" class="home-carousel-img"
                            alt="Slide {{ $i + 1 }}" @if ($i > 0) loading="lazy" @endif>
                    </div>
                @endforeach
            </div>

            @if ($carousel->count() > 1)
                <button class="carousel-control-prev" type="button" data-bs-target="#homeCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Previous</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#homeCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Next</span>
                </button>
            @endif
        </div>
    </section>
@endif