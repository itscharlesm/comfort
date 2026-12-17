@extends('admin.layouts.themes.main')
 
@section('content')
    {{-- Content Header --}}
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h3 class="mb-0">Carousel</h3>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item">
                            <a href="{{ url('admin/home') }}">Home</a>
                        </li>
                        <li class="breadcrumb-item">Homepage</li>
                        <li class="breadcrumb-item active">Carousel</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
 
    {{-- Main Content --}}
    <div class="app-content">
        @include('admin.layouts.partials.onclick')
        @include('admin.layouts.partials.alerts')
        @include('admin.layouts.partials.modal_style')
        <div class="container-fluid">
 
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
 
            @php
                $isActive = $carousel->where('crsl_active', 1)->count() > 0;
            @endphp
 
            <div class="card">
                <div class="card-body">
 
                    {{-- Toolbar: status + activate/deactivate all --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                        <div>
                            <h5 class="mb-1">Homepage Carousel</h5>
                            <span class="badge {{ $isActive ? 'bg-success' : 'bg-secondary' }}">
                                {{ $isActive ? 'Active' : 'Inactive' }}
                            </span>
                            <small class="text-muted ms-2">{{ $carousel->count() }} slides &middot; click a slide's edit
                                button to replace its image</small>
                        </div>
 
                        <div>
                            @if ($isActive)
                                <button type="button" class="btn btn-danger" data-bs-toggle="modal"
                                    data-bs-target="#deactivateCarouselModal">
                                    <span class="fa fa-eye-slash"></span> Deactivate Carousel
                                </button>
                            @else
                                <button type="button" class="btn btn-success" data-bs-toggle="modal"
                                    data-bs-target="#activateCarouselModal">
                                    <span class="fa fa-eye"></span> Activate Carousel
                                </button>
                            @endif
                        </div>
                    </div>
 
                    {{-- Slides grid: 7 slides => 4 + 3 on wide screens --}}
                    <div class="row">
                        @forelse ($carousel as $i => $slide)
                            <div class="col-12 col-md-6 col-xl-3 mb-4">
                                <div class="card h-100 shadow-sm {{ $slide->crsl_active == 1 ? '' : 'bg-light' }}">
                                    <div class="position-relative">
                                        <img src="{{ asset('images/carousel/' . $slide->crsl_image) }}"
                                            alt="Slide {{ $i + 1 }}" loading="lazy" class="card-img-top"
                                            style="width:100%; aspect-ratio:16/9; object-fit:cover; {{ $slide->crsl_active == 1 ? '' : 'opacity:.4; filter:grayscale(1);' }}">
                                        <span class="badge bg-dark position-absolute top-0 start-0 m-2">
                                            Slide {{ $i + 1 }}
                                        </span>
                                    </div>
 
                                    <div class="card-body p-2 d-flex align-items-center justify-content-between">
                                        <small class="text-muted">
                                            @if ($slide->crsl_date_modified)
                                                Updated {{ \Carbon\Carbon::parse($slide->crsl_date_modified)->format('M d, Y h:i A') }}
                                            @else
                                                Not yet modified
                                            @endif
                                        </small>
 
                                        <a class="btn btn-warning btn-sm" href="javascript:void(0)" data-bs-toggle="modal"
                                            data-bs-target="#updateCarouselModal-{{ $slide->crsl_id }}">
                                            <span class="fa fa-edit"></span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <p class="text-muted">No carousel slides found.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
 
    {{-- Deactivate Carousel Modal --}}
    <div class="modal fade" id="deactivateCarouselModal" tabindex="-1" aria-labelledby="deactivateCarouselModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ url('admin/homepage/carousel/deactivate') }}" method="POST">
                    @csrf
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title text-white" id="deactivateCarouselModalLabel">
                            <span class="fa fa-eye-slash text-white"></span> Deactivate Carousel
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-0">Are you sure you want to <strong>deactivate</strong> the carousel? All
                            <strong>{{ $carousel->count() }} slides</strong> will be <strong>hidden from the homepage</strong>.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <span class="fa fa-close"></span> Close
                        </button>
                        <button type="submit" class="btn btn-danger">
                            <span class="fa fa-eye-slash"></span> Deactivate
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
 
    {{-- Activate Carousel Modal --}}
    <div class="modal fade" id="activateCarouselModal" tabindex="-1" aria-labelledby="activateCarouselModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ url('admin/homepage/carousel/activate') }}" method="POST">
                    @csrf
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title text-white" id="activateCarouselModalLabel">
                            <span class="fa fa-eye text-white"></span> Activate Carousel
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-0">Are you sure you want to activate the carousel? All
                            {{ $carousel->count() }} slides will be shown on the homepage.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <span class="fa fa-close"></span> Close
                        </button>
                        <button type="submit" class="btn btn-success">
                            <span class="fa fa-eye"></span> Activate
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
 
    {{-- Edit Modals --}}
    @foreach ($carousel as $i => $slide)
        <div class="modal fade" id="updateCarouselModal-{{ $slide->crsl_id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="{{ url('admin/homepage/carousel/update/' . $slide->crsl_id) }}" method="POST"
                        enctype="multipart/form-data">
                        @csrf
                        <div class="modal-header bg-warning">
                            <h5 class="modal-title">Update Slide {{ $i + 1 }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3 text-center">
                                <img src="{{ asset('images/carousel/' . $slide->crsl_image) }}" alt="Slide {{ $i + 1 }}"
                                    id="carouselPreview-{{ $slide->crsl_id }}"
                                    style="width:100%; aspect-ratio:16/9; object-fit:cover;" class="rounded border">
                            </div>
                            <div class="mb-3">
                                <label for="crsl_image-{{ $slide->crsl_id }}">
                                    New Image <span class="text-danger">*</span>
                                    <small class="text-muted">(JPG, PNG or WEBP, max 8MB)</small>
                                </label>
                                <input type="file" class="form-control" id="crsl_image-{{ $slide->crsl_id }}"
                                    name="crsl_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                    required
                                    onchange="document.getElementById('carouselPreview-{{ $slide->crsl_id }}').src = window.URL.createObjectURL(this.files[0]);">
                                <small class="text-muted">The current image will be replaced and deleted.</small>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <span class="fa fa-close"></span> Close
                            </button>
                            <button type="submit" class="btn btn-warning">
                                <span class="fa fa-save"></span> Update
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
@endsection