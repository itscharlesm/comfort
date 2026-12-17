{{-- Active partner logos shown in the header, below the brand pillars --}}
@php
    $headerPartners = \Illuminate\Support\Facades\DB::table('homepage_partners')
        ->where('prt_active', 1)
        ->orderBy('prt_title', 'asc')
        ->get();
@endphp

@if ($headerPartners->count() > 0)
    <style>
        /* scoped to the header partner logos only */
        .hdr-partners {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 14px 22px;
            margin: 18px auto 0;
            padding: 0;
            list-style: none;
        }

        .hdr-partners li { display: flex; }

        .hdr-partners a,
        .hdr-partners span {
            display: flex;
            align-items: center;
            justify-content: center;
            border: 0;
            background: none;
            padding: 0;
        }

        .hdr-partners img {
            height: 44px;           /* fixed small logo size */
            width: auto;
            max-width: 110px;
            object-fit: contain;
            border: 0;
            background: none;
            box-shadow: none;
        }

        @media (max-width: 575.98px) {
            .hdr-partners { gap: 10px 16px; }
            .hdr-partners img { height: 34px; max-width: 80px; }
        }
    </style>

    <ul class="hdr-partners">
        @foreach ($headerPartners as $partner)
            <li>
                @if (!empty($partner->prt_link))
                    <a href="{{ $partner->prt_link }}" target="_blank" rel="noopener noreferrer"
                        title="{{ $partner->prt_title }}">
                        <img src="{{ asset('images/partners/' . $partner->prt_image) }}"
                            alt="{{ $partner->prt_title }}">
                    </a>
                @else
                    <span title="{{ $partner->prt_title }}">
                        <img src="{{ asset('images/partners/' . $partner->prt_image) }}"
                            alt="{{ $partner->prt_title }}">
                    </span>
                @endif
            </li>
        @endforeach
    </ul>
@endif