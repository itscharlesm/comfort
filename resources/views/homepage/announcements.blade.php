@extends('homepage.layouts.master')

@section('title', 'Announcements')
@section('crumb', 'Announcements')
@section('page_title', 'Announcements')
@section('page_sub', 'Latest updates for our members')

@section('content')
    <section class="section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9 col-xl-8">

                    {{-- Search + category filter --}}
                    <div class="ann-toolbar mb-3">
                        <div class="ann-search">
                            <i class="bi bi-search"></i>
                            <input type="search" id="annSearch" class="form-control"
                                placeholder="Search announcements (title, content, category...)" autocomplete="off">
                        </div>

                        <div class="ann-filters" id="annFilters" role="group" aria-label="Filter by category">
                            @foreach (['ALL', 'GENERAL', 'GOVERNMENT', 'KAHSEI'] as $cat)
                                <button type="button" class="ann-filter {{ $loop->first ? 'active' : '' }}"
                                    data-filter="{{ $cat }}">{{ $cat }}</button>
                            @endforeach
                        </div>
                    </div>

                    <p class="text-muted small"><span id="annCount">{{ $announcements->count() }}</span> announcement(s)
                    </p>

                    @forelse ($announcements as $a)
                        @php
                            $poster = trim($a->usr_first_name . ' ' . $a->usr_last_name);
                            $hasImage = !empty($a->ann_image);
                            $category = strtoupper(trim($a->ann_category ?? '')) ?: 'GENERAL';
                            $dateLabel = \Carbon\Carbon::parse($a->ann_date_created)->format('F j, Y - g:i A');
                            $searchText = mb_strtolower(
                                $a->ann_title . ' ' . strip_tags($a->ann_content) . ' ' . $category . ' ' . $poster . ' ' . $dateLabel,
                                'UTF-8',
                            );
                        @endphp

                        <article class="ann-card reveal" data-category="{{ $category }}"
                            data-search="{{ $searchText }}">
                            @if ($hasImage)
                                <div class="ann-image">
                                    <img src="{{ asset('images/announcements/' . $a->ann_image) }}"
                                        alt="{{ $a->ann_title }}" loading="lazy">
                                </div>
                            @endif

                            <div class="ann-body">
                                <small class="text-muted d-flex flex-wrap align-items-center gap-3 mb-2">
                                    <span class="ann-tag ann-tag-{{ strtolower($category) }}">{{ $category }}</span>
                                    <span><i class="bi bi-calendar3"></i> {{ $dateLabel }}</span>
                                    @if ($poster !== '')
                                        <span><i class="bi bi-person-fill"></i> {{ $poster }}</span>
                                    @endif
                                </small>

                                <h3 class="ann-title">{{ $a->ann_title }}</h3>

                                <div class="ann-content">
                                    {!! strip_tags($a->ann_content, '<p><br><b><strong><i><em><u><ul><ol><li><a>') !!}
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="qa-empty text-center text-muted">
                            <i class="bi bi-megaphone"></i>
                            <p class="mb-0">No announcements yet.</p>
                        </div>
                    @endforelse

                    {{-- Shown when search/filter matches nothing --}}
                    <div class="qa-empty text-center text-muted d-none" id="annNoMatch">
                        <i class="bi bi-search"></i>
                        <p class="mb-0">No announcements match your search.</p>
                    </div>

                </div>
            </div>
        </div>
    </section>

    @include('homepage.partials.announcement_styles')

    <script>
        (function() {
            const cards = Array.from(document.querySelectorAll('.ann-card[data-category]'));
            if (!cards.length) return;

            const input = document.getElementById('annSearch');
            const pills = Array.from(document.querySelectorAll('#annFilters .ann-filter'));
            const countEl = document.getElementById('annCount');
            const noMatch = document.getElementById('annNoMatch');
            let activeFilter = 'ALL';

            function apply() {
                // every typed word must match somewhere (partial words work: "govern" -> GOVERNMENT)
                const terms = input.value.toLowerCase().split(/\s+/).filter(Boolean);
                let visible = 0;

                cards.forEach(function(card) {
                    const catOk = activeFilter === 'ALL' || card.dataset.category === activeFilter;
                    const textOk = terms.every(function(t) {
                        return card.dataset.search.includes(t);
                    });
                    const show = catOk && textOk;
                    card.classList.toggle('d-none', !show);
                    if (show) visible++;
                });

                countEl.textContent = visible;
                noMatch.classList.toggle('d-none', visible !== 0);
            }

            pills.forEach(function(pill) {
                pill.addEventListener('click', function() {
                    pills.forEach(function(p) {
                        p.classList.remove('active');
                    });
                    pill.classList.add('active');
                    activeFilter = pill.dataset.filter;
                    apply();
                });
            });

            input.addEventListener('input', apply);
        })();
    </script>
@endsection