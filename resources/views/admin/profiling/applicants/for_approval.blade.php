@extends('admin.layouts.themes.main')

@section('content')
    {{-- Content Header --}}
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h3 class="mb-0">For Approval Applicants</h3>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item">
                            <a href="{{ url('admin/home') }}">Home</a>
                        </li>
                        <li class="breadcrumb-item">Profiling</li>
                        <li class="breadcrumb-item">Applicants</li>
                        <li class="breadcrumb-item active">For Approval</li>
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
                $canApprove =
                    session('SUPERADMIN') == '1' ||
                    session('ADMIN') == '1' ||
                    session('STAFF') == '1';
                $canDelete = session('SUPERADMIN') == '1' || session('ADMIN') == '1';
            @endphp

            <div class="card">
                <div class="card-body overflow-auto">
                    <div class="row">
                        <div class="col-md-12">
                            <form method="GET" action="{{ url('admin/profiling/applicants/for-approval') }}" class="mb-3">
                                <div class="input-group">
                                    <input type="text" name="search" id="searchInput" class="form-control"
                                        placeholder="Search applicants..." value="{{ request('search') }}">
                                    <button type="submit" class="btn btn-primary">
                                        <span class="fa fa-search"></span> Search
                                    </button>
                                </div>
                            </form>

                            <table id="applicantsTable" class="table table-hover table-bordered table-sm">
                                <thead>
                                    <tr>
                                        <th class="align-middle text-center">Full Name</th>
                                        <th class="align-middle text-center">Email</th>
                                        <th class="align-middle text-center">Mobile Number</th>
                                        <th class="align-middle text-center">Date Registered</th>
                                        <th class="align-middle text-center" width="140px">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($applicants as $a)
                                        @php
                                            $fullName = trim(
                                                $a->usr_first_name .
                                                ' ' .
                                                (!empty($a->usr_middle_name) ? $a->usr_middle_name . ' ' : '') .
                                                $a->usr_last_name,
                                            );
                                            $registered = !empty($a->usr_date_created)
                                                ? \Carbon\Carbon::parse($a->usr_date_created)
                                                : null;
                                        @endphp
                                        <tr>
                                            <td class="align-middle text-start">{{ $fullName }}</td>
                                            <td class="align-middle text-center">{{ $a->usr_email }}</td>
                                            <td class="align-middle text-center">{{ $a->usr_mobile ?: '-' }}</td>
                                            <td class="align-middle text-center"
                                                data-order="{{ $registered ? $registered->format('Y-m-d H:i:s') : '' }}">
                                                {{ $registered ? $registered->format('m/d/Y h:i A') : '-' }}
                                            </td>
                                            <td class="align-middle text-center">
                                                {{-- View: data is loaded only when clicked --}}
                                                <button type="button" class="btn btn-primary btn-sm mb-1 js-view"
                                                    data-id="{{ $a->usr_id }}" title="View">
                                                    <span class="fa fa-eye"></span>
                                                </button>
                                                @if ($canApprove)
                                                    <button type="button" class="btn btn-success btn-sm mb-1 js-approve"
                                                        data-id="{{ $a->usr_id }}" data-name="{{ $fullName }}" title="Approve">
                                                        <span class="fa fa-check"></span>
                                                    </button>
                                                @endif
                                                @if ($canDelete)
                                                    <button type="button" class="btn btn-danger btn-sm mb-1 js-delete"
                                                        data-id="{{ $a->usr_id }}" data-name="{{ $fullName }}" title="Delete">
                                                        <span class="fa fa-trash"></span>
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            @if ($applicants->isEmpty())
                                <p class="text-center text-muted my-3">No applicants waiting for approval.</p>
                            @endif

                            {{ $applicants->appends(['search' => $search])->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- View Modal (filled via AJAX when opened) --}}
    <div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title text-white" id="viewModalLabel">
                        <span class="fa fa-eye"></span> Applicant Details
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div id="viewLoading" class="text-center py-5">
                        <div class="spinner-border text-primary" role="status"></div>
                        <div class="mt-2 text-muted">Loading...</div>
                    </div>
                    <div id="viewError" class="alert alert-danger d-none mb-0"></div>

                    <div id="viewContent" class="d-none">
                        <div class="row">
                            {{-- Photos --}}
                            <div class="col-lg-4 mb-3">
                                <div class="text-center mb-3">
                                    <label class="fw-bold d-block mb-1">Profile Picture</label>
                                    <a href="#" target="_blank" data-img-link="usr_image_path">
                                        <img data-img="usr_image_path" class="rounded-circle shadow"
                                            style="width:140px;height:140px;object-fit:cover;" alt="Profile">
                                    </a>
                                </div>
                                <div class="text-center mb-3">
                                    <label class="fw-bold d-block mb-1">Valid ID (Front)</label>
                                    <a href="#" target="_blank" data-img-link="usr_front_valid_id">
                                        <img data-img="usr_front_valid_id" class="img-fluid border rounded"
                                            style="max-height:170px;object-fit:contain;" alt="ID Front">
                                    </a>
                                </div>
                                <div class="text-center">
                                    <label class="fw-bold d-block mb-1">Valid ID (Back)</label>
                                    <a href="#" target="_blank" data-img-link="usr_back_valid_id">
                                        <img data-img="usr_back_valid_id" class="img-fluid border rounded"
                                            style="max-height:170px;object-fit:contain;" alt="ID Back">
                                    </a>
                                </div>
                            </div>

                            {{-- Details --}}
                            <div class="col-lg-8">
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="fw-bold">First Name</label>
                                        <div data-field="usr_first_name"></div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="fw-bold">Middle Name</label>
                                        <div data-field="usr_middle_name"></div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="fw-bold">Last Name</label>
                                        <div data-field="usr_last_name"></div>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="fw-bold">E-Mail</label>
                                        <div data-field="usr_email"></div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="fw-bold">Mobile Number</label>
                                        <div data-field="usr_mobile"></div>
                                    </div>

                                    <div class="col-md-3 mb-3">
                                        <label class="fw-bold">Gender</label>
                                        <div data-field="usr_gender"></div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="fw-bold">Birthdate</label>
                                        <div data-field="usr_birth_date"></div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="fw-bold">Age</label>
                                        <div data-field="age"></div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="fw-bold">Civil Status</label>
                                        <div data-field="usr_civil_status"></div>
                                    </div>

                                    <div class="col-md-4 mb-3">
                                        <label class="fw-bold">Industry Sector</label>
                                        <div data-field="usr_industry_sector"></div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="fw-bold">Employment Status</label>
                                        <div data-field="usr_employment_status"></div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="fw-bold">Job Title</label>
                                        <div data-field="usr_job_title"></div>
                                    </div>

                                    <div class="col-md-4 mb-3">
                                        <label class="fw-bold">Address Label</label>
                                        <div data-field="address_label"></div>
                                    </div>
                                    <div class="col-md-8 mb-3">
                                        <label class="fw-bold">Address</label>
                                        <div data-field="address"></div>
                                    </div>

                                    <div class="col-md-12 mb-3">
                                        <label class="fw-bold">Date Registered</label>
                                        <div data-field="usr_date_created"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <span class="fa fa-close"></span> Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Approve Modal (shared) --}}
    <div class="modal fade" id="approveModal" tabindex="-1" aria-labelledby="approveModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="approveForm" action="">
                    @csrf
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title text-white" id="approveModalLabel">Please Confirm</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>Are you sure you want to <strong>APPROVE</strong> <strong id="approveName"></strong>?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <span class="fa fa-close"></span> Close
                        </button>
                        <button type="submit" class="btn btn-success">
                            <span class="fa fa-check"></span> Confirm Approve
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Delete Modal (shared) --}}
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="deleteForm" action="">
                    @csrf
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title text-white" id="deleteModalLabel">Please Confirm</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>Are you sure you want to <strong>DELETE</strong> <strong id="deleteName"></strong>?</p>
                        <small class="text-muted">The applicant will be rejected and will need to register again.</small>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <span class="fa fa-close"></span> Close
                        </button>
                        <button type="submit" class="btn btn-danger">
                            <span class="fa fa-trash"></span> Confirm Delete
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('page_scripts')
    {{-- Dynamic search while typing --}}
    <script>
        document.getElementById("searchInput").addEventListener("keyup", function () {
            const value = this.value.toLowerCase();
            document.querySelectorAll('table[id*="Table"] tbody tr').forEach(function (row) {
                row.style.display = row.innerText.toLowerCase().includes(value) ? "" : "none";
            });
        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const viewBase = "{{ url('admin/profiling/applicants/view') }}";
            const approveBase = "{{ url('admin/profiling/applicants/for-approval/approve') }}";
            const deleteBase = "{{ url('admin/profiling/applicants/delete') }}";

            const viewModal = new bootstrap.Modal(document.getElementById('viewModal'));
            const approveModal = new bootstrap.Modal(document.getElementById('approveModal'));
            const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));

            const loadingEl = document.getElementById('viewLoading');
            const errorEl = document.getElementById('viewError');
            const contentEl = document.getElementById('viewContent');

            // ---- VIEW: fetch the data only when the button is clicked ----
            document.querySelectorAll('.js-view').forEach(btn => {
                btn.addEventListener('click', async function () {
                    loadingEl.classList.remove('d-none');
                    errorEl.classList.add('d-none');
                    contentEl.classList.add('d-none');
                    viewModal.show();

                    try {
                        const res = await fetch(`${viewBase}/${this.dataset.id}`, {
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });
                        if (!res.ok) throw new Error(`HTTP ${res.status}`);
                        const d = await res.json();

                        // textContent (not innerHTML) so registrant-typed text can't inject HTML
                        document.querySelectorAll('[data-field]').forEach(el => {
                            const v = d[el.dataset.field];
                            el.textContent = (v === null || v === undefined || v === '') ? '-' : v;
                        });

                        document.querySelectorAll('[data-img]').forEach(img => {
                            const url = d[img.dataset.img];
                            const link = document.querySelector(
                                `[data-img-link="${img.dataset.img}"]`);
                            if (url) {
                                img.src = url;
                                link.href = url;
                            } else {
                                img.removeAttribute('src');
                                link.removeAttribute('href');
                            }
                        });

                        loadingEl.classList.add('d-none');
                        contentEl.classList.remove('d-none');
                    } catch (e) {
                        loadingEl.classList.add('d-none');
                        errorEl.textContent =
                            'Unable to load the applicant. It may already have been approved or deleted.';
                        errorEl.classList.remove('d-none');
                    }
                });
            });

            // ---- APPROVE ----
            document.querySelectorAll('.js-approve').forEach(btn => {
                btn.addEventListener('click', function () {
                    document.getElementById('approveName').textContent = this.dataset.name;
                    document.getElementById('approveForm').action = `${approveBase}/${this.dataset.id}`;
                    approveModal.show();
                });
            });

            // ---- DELETE ----
            document.querySelectorAll('.js-delete').forEach(btn => {
                btn.addEventListener('click', function () {
                    document.getElementById('deleteName').textContent = this.dataset.name;
                    document.getElementById('deleteForm').action = `${deleteBase}/${this.dataset.id}`;
                    deleteModal.show();
                });
            });
        });
    </script>
@endsection