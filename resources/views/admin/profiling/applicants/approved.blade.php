@extends('admin.layouts.themes.main')

@section('content')
    {{-- Content Header --}}
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h3 class="mb-0">Members</h3>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item">
                            <a href="{{ url('admin/home') }}">Home</a>
                        </li>
                        <li class="breadcrumb-item">Profiling</li>
                        <li class="breadcrumb-item active">Members</li>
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
                $canReset =
                    session('SUPERADMIN') == '1' ||
                    session('ADMIN') == '1' ||
                    session('STAFF') == '1';
                $canDelete = session('SUPERADMIN') == '1' || session('ADMIN') == '1';
            @endphp

            <div class="card">
                <div class="card-body overflow-auto">
                    <div class="row">
                        <div class="col-md-12">
                            <form method="GET" action="{{ url('admin/profiling/applicants/approved') }}" class="mb-3">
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
                                                @if ($canReset)
                                                    <button type="button" class="btn btn-info btn-sm mb-1 js-reset"
                                                        data-id="{{ $a->usr_id }}" data-name="{{ $fullName }}"
                                                        title="Reset Password">
                                                        <span class="fa fa-key"></span>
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
                                <p class="text-center text-muted my-3">No approved applicants.</p>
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
                                    <a href="#" id="viewIdLink" class="d-block mt-2">
                                        <span class="fa fa-id-card"></span> View ID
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

    {{-- Member ID Modal (built from the already-loaded applicant data, no extra request) --}}
    <style>
        /* Header / footer band (self-contained: the admin layout does not load the public .login-top styles) */
        #applicantIdModal { --kid-band: linear-gradient(135deg, #03432a 0%, #0f7a45 100%); }
        #applicantIdModal .login-top {
            position: relative; padding: 1.25rem 1rem 1rem; text-align: center; color: #fff;
            background: var(--kid-band);
        }
        #applicantIdModal .login-top .btn-close { position: absolute; top: .9rem; right: .9rem; }
        #applicantIdModal .login-logo {
            display: inline-flex; align-items: center; justify-content: center;
            width: 76px; height: 76px; margin-bottom: .6rem;
            background: #fff; border-radius: 50%; padding: 5px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .25);
        }
        #applicantIdModal .login-logo img { width: 100%; height: 100%; object-fit: contain; }
        #applicantIdModal .login-top .modal-title { margin: 0; font-weight: 600; color: #fff; letter-spacing: .04em; }
        #applicantIdModal .login-top p { margin: .25rem 0 0; font-size: .78rem; opacity: .9; }

        #applicantIdModal .kid-body { padding: 1.5rem 1.25rem 0; text-align: center; }
        #applicantIdModal .kid-photo {
            width: 132px; height: 156px; object-fit: cover; border-radius: 14px;
            background: #f1f3f5; box-shadow: 0 0 0 4px #fff, 0 0 0 5px rgba(0, 0, 0, .12), 0 8px 20px rgba(0, 0, 0, .15);
        }
        #applicantIdModal .kid-name { font-size: 1.3rem; font-weight: 600; line-height: 1.2; margin: 1.1rem 0 .5rem; word-break: break-word; }
        #applicantIdModal .kid-no {
            display: inline-block; padding: .2rem .8rem; border-radius: 999px;
            font-size: .75rem; font-weight: 600; letter-spacing: .12em;
            color: var(--bs-primary, #0d6efd);
            background: color-mix(in srgb, var(--bs-primary, #0d6efd) 12%, transparent);
        }
        #applicantIdModal .kid-grid {
            display: grid; grid-template-columns: repeat(6, 1fr); gap: .75rem 1rem;
            margin: 1.25rem 0 0; padding: 1rem 0; text-align: left;
            border-top: 1px dashed rgba(0, 0, 0, .18);
        }
        #applicantIdModal .kid-grid > div { grid-column: span 3; }
        #applicantIdModal .kid-grid > div:nth-child(-n+3) { grid-column: span 2; }
        #applicantIdModal .kid-grid > div:nth-child(n+4) { text-align: center; }
        #applicantIdModal .kid-grid small { display: block; font-size: .62rem; letter-spacing: .12em; text-transform: uppercase; color: #868e96; }
        #applicantIdModal .kid-grid div > div { font-weight: 500; word-break: break-word; }
        #applicantIdModal .kid-qr-wrap { padding: .25rem 0 1.25rem; }
        #applicantIdModal .kid-qr {
            width: 104px; height: 104px; padding: 5px; background: #fff;
            border: 1px solid rgba(0, 0, 0, .12); border-radius: 10px;
        }
        #applicantIdModal .kid-qr-wrap small { display: block; margin-top: .3rem; font-size: .62rem; letter-spacing: .12em; text-transform: uppercase; color: #868e96; }
        /* Footer strip reuses .login-top so it always matches the header */
        #applicantIdModal .kid-foot {
            height: 8px;
            min-height: 0;
            padding: 0;
            margin: 0;
            overflow: hidden;
        }
    </style>

    <div class="modal fade kx-modal" id="applicantIdModal" tabindex="-1" aria-labelledby="applicantIdLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content overflow-hidden">
                <div class="login-top">
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                    <span class="login-logo"><img src="{{ asset('images/logos/kahsei.png') }}" alt="KAHSEI"></span>
                    <h5 class="modal-title" id="applicantIdLabel">Member ID</h5>
                    <p>Kagalingan Advocates for Health, Sanitation, and Environment Inc.</p>
                </div>

                <div class="kid-body">
                    <img class="kid-photo" id="aidPhoto" alt="Profile picture">
                    <div class="kid-name" id="aidName"></div>
                    <span class="kid-no d-none" id="aidNo"></span>

                    <div class="kid-grid">
                        <div><small>Gender</small>
                            <div id="aidGender"></div>
                        </div>
                        <div><small>Age</small>
                            <div id="aidAge"></div>
                        </div>
                        <div><small>Member Since</small>
                            <div id="aidSince"></div>
                        </div>
                        <div><small>Industry Sector</small>
                            <div id="aidSector"></div>
                        </div>
                        <div><small>Job Title</small>
                            <div id="aidJob"></div>
                        </div>
                    </div>

                    <div class="kid-qr-wrap">
                        <img class="kid-qr" src="{{ asset('images/registration_qr.png') }}" alt="QR code">
                        <small>Scan QR</small>
                    </div>
                </div>

                <div class="kid-foot login-top"></div>
            </div>
        </div>
    </div>

    {{-- Reset Password Modal (shared) --}}
    <div class="modal fade" id="resetModal" tabindex="-1" aria-labelledby="resetModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="resetForm" action="">
                    @csrf
                    <div class="modal-header bg-info">
                        <h5 class="modal-title" id="resetModalLabel">Please Confirm</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>Are you sure you want to RESET the password of <strong id="resetName"></strong> to
                            <strong>123456</strong>?
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <span class="fa fa-close"></span> Close
                        </button>
                        <button type="submit" class="btn btn-info">
                            <span class="fa fa-refresh"></span> Confirm Reset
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
                        <small class="text-muted">The account will be deactivated and the member will no longer be able to
                            log in.</small>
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
            const resetBase = "{{ url('admin/profiling/applicants/approved/reset/password') }}";
            const deleteBase = "{{ url('admin/profiling/applicants/delete') }}";

            const viewModal = new bootstrap.Modal(document.getElementById('viewModal'));
            const resetModal = new bootstrap.Modal(document.getElementById('resetModal'));
            const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));

            const loadingEl = document.getElementById('viewLoading');
            const errorEl = document.getElementById('viewError');
            const contentEl = document.getElementById('viewContent');
            let currentApplicant = null; // last applicant loaded into the view modal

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
                        currentApplicant = d;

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
                            'Unable to load the applicant. It may have been deleted.';
                        errorEl.classList.remove('d-none');
                    }
                });
            });

            // ---- VIEW ID: show the Member ID card using the data already loaded ----
            const viewModalEl = document.getElementById('viewModal');
            const idModalEl = document.getElementById('applicantIdModal');
            const idModal = new bootstrap.Modal(idModalEl);

            const setId = (id, v, suffix) => {
                document.getElementById(id).textContent =
                    (v === null || v === undefined || v === '') ? '-' : v + (suffix || '');
            };

            document.getElementById('viewIdLink').addEventListener('click', function(e) {
                e.preventDefault();
                if (!currentApplicant) return;
                const d = currentApplicant;

                setId('aidName', [d.usr_first_name, d.usr_middle_name, d.usr_last_name].filter(Boolean).join(' '));
                setId('aidGender', d.usr_gender);
                setId('aidAge', d.age, ' yrs old');
                setId('aidSince', d.usr_date_created);
                setId('aidSector', d.usr_industry_sector);
                setId('aidJob', d.usr_job_title);

                const noEl = document.getElementById('aidNo');
                if (d.member_no) {
                    noEl.textContent = d.member_no;
                    noEl.classList.remove('d-none');
                } else {
                    noEl.classList.add('d-none');
                }

                const photo = document.getElementById('aidPhoto');
                if (d.usr_image_path) photo.src = d.usr_image_path;
                else photo.removeAttribute('src');

                // Swap modals: close the details, then open the ID once it is fully hidden
                viewModalEl.addEventListener('hidden.bs.modal', () => idModal.show(), { once: true });
                viewModal.hide();
            });

            // Closing the ID returns to the applicant details
            idModalEl.addEventListener('hidden.bs.modal', () => viewModal.show());

            // ---- RESET PASSWORD ----
            document.querySelectorAll('.js-reset').forEach(btn => {
                btn.addEventListener('click', function () {
                    document.getElementById('resetName').textContent = this.dataset.name;
                    document.getElementById('resetForm').action = `${resetBase}/${this.dataset.id}`;
                    resetModal.show();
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