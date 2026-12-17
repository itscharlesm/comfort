@once
    <style>
        .ann-card {
            overflow: hidden;
            margin-bottom: 1.25rem;
            background: #fff;
            border: 1px solid rgba(0, 0, 0, .08);
            border-left: 4px solid var(--kx-primary, #1f3a5f);
            border-radius: 16px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, .05);
        }

        .ann-image {
            aspect-ratio: 16 / 9;
            background: #eef1f6;
        }

        .ann-image img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .ann-body {
            padding: 1.1rem 1.25rem 1.25rem;
        }

        .ann-title {
            margin: 0 0 .5rem;
            font-size: 1.15rem;
            font-weight: 700;
            line-height: 1.35;
        }

        .ann-content {
            overflow-wrap: anywhere;
        }

        .ann-content p:last-child {
            margin-bottom: 0;
        }

        /* Category tag */
        .ann-tag {
            display: inline-block;
            padding: .15rem .6rem;
            border-radius: 999px;
            font-size: .68rem;
            font-weight: 700;
            letter-spacing: .08em;
            line-height: 1.4;
            color: #fff;
            background: #6c757d;
        }

        .ann-tag-general {
            background: #6c757d;
        }

        .ann-tag-government {
            background: #1f5fa8;
        }

        .ann-tag-kahsei {
            background: #198754;
        }

        /* Search + filter toolbar */
        .ann-toolbar {
            display: flex;
            flex-direction: column;
            gap: .75rem;
        }

        .ann-search {
            position: relative;
        }

        .ann-search i {
            position: absolute;
            top: 50%;
            left: .9rem;
            transform: translateY(-50%);
            color: #868e96;
            pointer-events: none;
        }

        .ann-search .form-control {
            padding-left: 2.5rem;
            border-radius: 999px;
        }

        .ann-filters {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
        }

        .ann-filter {
            padding: .35rem 1rem;
            border: 1px solid rgba(0, 0, 0, .15);
            border-radius: 999px;
            background: #fff;
            font-size: .78rem;
            font-weight: 600;
            letter-spacing: .06em;
            color: #495057;
            cursor: pointer;
            transition: background .15s, color .15s, border-color .15s;
        }

        .ann-filter:hover {
            border-color: var(--kx-primary, #1f3a5f);
            color: var(--kx-primary, #1f3a5f);
        }

        .ann-filter.active {
            background: var(--kx-primary, #1f3a5f);
            border-color: var(--kx-primary, #1f3a5f);
            color: #fff;
        }
    </style>
@endonce