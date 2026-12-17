@extends('homepage.layouts.master')

@section('title', 'Registration')
@section('page_title', 'Registration')
@section('page_sub', 'Fill up the form below. Your account will be activated once approved by the admin.')

@push('styles')
    <style>
        .reg-card { max-width: 920px; margin: 0 auto; }
        .req { color: #dc3545; font-weight: 700; }
        .caps, .caps::placeholder { text-transform: uppercase; }
        .caps::placeholder { text-transform: none; }
        .photo-box { border: 2px dashed #ced4da; border-radius: .75rem; padding: 1rem; text-align: center; height: 100%; }
        .photo-box .preview { width: 100%; max-height: 190px; object-fit: contain; border-radius: .5rem; background: #f8f9fa; display: none; }
        .photo-box .preview.show { display: inline-block; }
        .photo-box .placeholder-icon { font-size: 3rem; color: #adb5bd; }
        .photo-box.is-invalid-box { border-color: #dc3545; }
        .selfie-preview { width: 140px; height: 140px; border-radius: 50%; object-fit: cover; }
        #cameraVideo { width: 100%; border-radius: .5rem; background: #000; }
    </style>
@endpush

@section('content')
    <section class="py-5">
        <div class="container">
            <div class="card shadow-sm reg-card">
                <div class="card-body p-4">

                    {{-- Flash / validation messages --}}
                    @if (session('successMessage'))
                        <div class="alert alert-success d-flex align-items-start gap-2" role="alert">
                            <i class="bi bi-check-circle-fill mt-1"></i>
                            <div>
                                {{ session('successMessage') }}
                                <div class="small">Please wait for the admin's approval before you can log in.</div>
                            </div>
                        </div>
                    @endif

                    @if (session('errorMessage'))
                        <div class="alert alert-danger" role="alert">{{ session('errorMessage') }}</div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <strong>Please fix the following:</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <p class="text-muted small mb-4">Fields marked with <span class="req">*</span> are required.</p>

                    <form method="POST" action="{{ url('client/registration/save') }}" enctype="multipart/form-data"
                        id="registrationForm" autocomplete="off">
                        @csrf

                        {{-- PERSONAL INFORMATION --}}
                        <h5 class="mb-3"><i class="bi bi-person-vcard me-2"></i>Personal Information</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="form-label">First Name <span class="req">*</span></label>
                                <input type="text" name="usr_first_name" class="form-control caps"
                                    value="{{ old('usr_first_name') }}" maxlength="100" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Middle Name</label>
                                <input type="text" name="usr_middle_name" class="form-control caps"
                                    value="{{ old('usr_middle_name') }}" maxlength="100">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Last Name <span class="req">*</span></label>
                                <input type="text" name="usr_last_name" class="form-control caps"
                                    value="{{ old('usr_last_name') }}" maxlength="100" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Birthdate <span class="req">*</span></label>
                                <input type="date" name="usr_birth_date" class="form-control"
                                    value="{{ old('usr_birth_date') }}" max="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Gender <span class="req">*</span></label>
                                <select name="usr_gender" class="form-select caps" required>
                                    <option value="">-- SELECT --</option>
                                    @foreach (['MALE', 'FEMALE'] as $opt)
                                        <option value="{{ $opt }}" {{ old('usr_gender') === $opt ? 'selected' : '' }}>
                                            {{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Civil Status <span class="req">*</span></label>
                                <select name="usr_civil_status" class="form-select caps" required>
                                    <option value="">-- SELECT --</option>
                                    @foreach (['SINGLE', 'MARRIED', 'DIVORCED', 'SEPARATED', 'WIDOWED'] as $opt)
                                        <option value="{{ $opt }}" {{ old('usr_civil_status') === $opt ? 'selected' : '' }}>
                                            {{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- EMPLOYMENT --}}
                        <h5 class="mb-3"><i class="bi bi-briefcase me-2"></i>Employment</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="form-label">Industry Sector <span class="req">*</span></label>
                                <select name="usr_industry_sector" class="form-select caps" required>
                                    <option value="">-- SELECT --</option>
                                    @foreach (['GOVERNMENT', 'PRIVATE'] as $opt)
                                        <option value="{{ $opt }}"
                                            {{ old('usr_industry_sector') === $opt ? 'selected' : '' }}>{{ $opt }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Employment Status <span class="req">*</span></label>
                                <select name="usr_employment_status" class="form-select caps" required>
                                    <option value="">-- SELECT --</option>
                                    @foreach (['UNEMPLOYED', 'EMPLOYED', 'RETIRED'] as $opt)
                                        <option value="{{ $opt }}"
                                            {{ old('usr_employment_status') === $opt ? 'selected' : '' }}>{{ $opt }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Job Title</label>
                                <input type="text" name="usr_job_title" class="form-control caps"
                                    value="{{ old('usr_job_title') }}" maxlength="150" placeholder="Leave blank if none">
                            </div>
                        </div>

                        {{-- ACCOUNT --}}
                        <h5 class="mb-3"><i class="bi bi-person-lock me-2"></i>Account</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">E-Mail <span class="req">*</span></label>
                                <input type="email" name="usr_email" class="form-control"
                                    value="{{ old('usr_email') }}" maxlength="150" autocomplete="off" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Mobile Number <span class="req">*</span></label>
                                <input type="tel" name="usr_mobile" class="form-control"
                                    value="{{ old('usr_mobile') }}" maxlength="10" inputmode="numeric"
                                    pattern="9[0-9]{9}" placeholder="9XXXXXXXXX"
                                    title="10-digit mobile number starting with 9" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Password <span class="req">*</span></label>
                                <div class="input-group">
                                    <input type="password" name="usr_password" id="usr_password" class="form-control"
                                        minlength="8" autocomplete="new-password" required>
                                    <button class="btn btn-outline-secondary" type="button"
                                        data-toggle-password="#usr_password" aria-label="Show password" tabindex="-1">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <div class="form-text">At least 8 characters.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirm Password <span class="req">*</span></label>
                                <input type="password" name="usr_password_confirmation" class="form-control"
                                    minlength="8" autocomplete="new-password" required>
                            </div>
                        </div>

                        {{-- ADDRESS --}}
                        <h5 class="mb-3"><i class="bi bi-geo-alt me-2"></i>Address</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="form-label">Address Label <span class="req">*</span></label>
                                <select name="add_id" class="form-select caps" required>
                                    <option value="">-- SELECT --</option>
                                    @foreach ($address_labels as $al)
                                        <option value="{{ $al->add_id }}"
                                            {{ old('add_id') == $al->add_id ? 'selected' : '' }}>{{ $al->add_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">Street / House No.</label>
                                <input type="text" name="street" class="form-control caps"
                                    value="{{ old('street') }}" maxlength="255" placeholder="e.g. 123 Rizal Street">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Region <span class="req">*</span></label>
                                <select id="reg_region" class="form-select" required>
                                    <option value="">-- SELECT REGION --</option>
                                    @foreach ($regions as $r)
                                        <option value="{{ $r->reg_id }}" data-name="{{ $r->reg_name }}">
                                            {{ $r->reg_name }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="region" id="reg_hidden_region" value="{{ old('region') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Province <span class="req">*</span></label>
                                <select id="reg_province" class="form-select" disabled required>
                                    <option value="">-- SELECT PROVINCE --</option>
                                </select>
                                <input type="hidden" name="province" id="reg_hidden_province" value="{{ old('province') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Municipality / City <span class="req">*</span></label>
                                <select id="reg_municipality" class="form-select" disabled required>
                                    <option value="">-- SELECT MUNICIPALITY --</option>
                                </select>
                                <input type="hidden" name="municipality" id="reg_hidden_municipality"
                                    value="{{ old('municipality') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Barangay <span class="req">*</span></label>
                                <select id="reg_barangay" class="form-select" disabled required>
                                    <option value="">-- SELECT BARANGAY --</option>
                                </select>
                                <input type="hidden" name="barangay" id="reg_hidden_barangay" value="{{ old('barangay') }}">
                            </div>
                        </div>

                        {{-- PHOTOS --}}
                        <h5 class="mb-3"><i class="bi bi-camera me-2"></i>Photos</h5>
                        <div class="row g-3 mb-4">
                            @php
                                $photos = [
                                    ['name' => 'usr_image_path', 'label' => 'Profile Picture', 'facing' => 'user', 'icon' => 'bi-person-circle', 'selfie' => true],
                                    ['name' => 'usr_front_valid_id', 'label' => 'Valid ID (Front)', 'facing' => 'environment', 'icon' => 'bi-person-vcard', 'selfie' => false],
                                    ['name' => 'usr_back_valid_id', 'label' => 'Valid ID (Back)', 'facing' => 'environment', 'icon' => 'bi-person-vcard-fill', 'selfie' => false],
                                ];
                            @endphp

                            @foreach ($photos as $p)
                                <div class="col-md-4">
                                    <div class="photo-box" data-photo-box>
                                        <label class="form-label fw-semibold d-block">{{ $p['label'] }} <span
                                                class="req">*</span></label>

                                        <i class="bi {{ $p['icon'] }} placeholder-icon" data-placeholder></i>
                                        <img class="preview {{ $p['selfie'] ? 'selfie-preview' : '' }}" data-preview alt="Preview">

                                        <input type="file" name="{{ $p['name'] }}" class="d-none" data-file
                                            accept="image/jpeg,image/png,image/webp" required>

                                        <div class="d-grid gap-2 mt-3">
                                            <button type="button" class="btn btn-outline-secondary btn-sm" data-upload>
                                                <i class="bi bi-upload me-1"></i> Upload Photo
                                            </button>
                                            <button type="button" class="btn btn-outline-success btn-sm" data-camera
                                                data-facing="{{ $p['facing'] }}">
                                                <i class="bi bi-camera me-1"></i>
                                                {{ $p['selfie'] ? 'Take a Selfie' : 'Take a Picture' }}
                                            </button>
                                        </div>
                                        <div class="small text-muted mt-2" data-filename>No file chosen</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-kx btn-lg" id="regSubmit">
                                <i class="bi bi-check2-circle me-1"></i> SUBMIT REGISTRATION
                            </button>
                        </div>
                    </form>

                    <hr class="my-4">
                    <div class="text-center">
                        <a href="{{ url('/') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-1"></i> Back to Home
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Camera modal --}}
    <div class="modal fade" id="cameraModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-camera me-2"></i>Camera</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <video id="cameraVideo" autoplay playsinline muted></video>
                    <canvas id="cameraCanvas" class="d-none"></canvas>
                    <div id="cameraError" class="alert alert-danger mt-2 d-none mb-0"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" id="captureBtn">
                        <i class="bi bi-camera-fill me-1"></i> Capture
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // ---- ALL CAPS on text inputs ----
            document.querySelectorAll('#registrationForm input.caps[type="text"]').forEach(el => {
                el.addEventListener('input', function() {
                    const s = this.selectionStart,
                        e = this.selectionEnd;
                    this.value = this.value.toUpperCase();
                    this.setSelectionRange(s, e);
                });
            });

            // ---- MOBILE: digits only, must start with 9, max 10 ----
            const mobile = document.querySelector('input[name="usr_mobile"]');
            mobile.addEventListener('input', function() {
                let v = this.value.replace(/\D/g, '');
                v = v.replace(/^0+/, ''); // drop leading 0 (e.g. pasted 09...)
                if (v.length && v[0] !== '9') v = ''; // first digit must be 9
                this.value = v.slice(0, 10);
            });

            // ---- LOCATION DROPDOWNS ----
            const baseUrl = window.location.origin;
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const rReg = document.getElementById('reg_region');
            const rProv = document.getElementById('reg_province');
            const rMuni = document.getElementById('reg_municipality');
            const rBrgy = document.getElementById('reg_barangay');
            const hR = document.getElementById('reg_hidden_region');
            const hP = document.getElementById('reg_hidden_province');
            const hM = document.getElementById('reg_hidden_municipality');
            const hB = document.getElementById('reg_hidden_barangay');

            function resetSelect(el, placeholder) {
                el.innerHTML = `<option value="">${placeholder}</option>`;
                el.disabled = true;
            }

            async function loadOptions(el, endpoint, textKey, valueKey, placeholder) {
                el.innerHTML = '<option value="">Loading...</option>';
                try {
                    const res = await fetch(`${baseUrl}${endpoint}`, {
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    if (!res.ok) throw new Error(`HTTP ${res.status}`);
                    const data = await res.json();
                    el.innerHTML = `<option value="">${placeholder}</option>`;
                    if (data && data.length > 0) {
                        data.forEach(item => {
                            const opt = document.createElement('option');
                            opt.value = item[valueKey];
                            opt.dataset.name = item[textKey];
                            opt.textContent = item[textKey];
                            el.appendChild(opt);
                        });
                        el.disabled = false;
                    } else {
                        el.innerHTML = '<option value="">No options available</option>';
                    }
                } catch (e) {
                    el.innerHTML = '<option value="">Error loading</option>';
                }
            }

            const nameOf = sel => sel.options[sel.selectedIndex]?.getAttribute('data-name') || '';

            rReg.addEventListener('change', function() {
                hR.value = nameOf(this);
                resetSelect(rProv, '-- SELECT PROVINCE --');
                resetSelect(rMuni, '-- SELECT MUNICIPALITY --');
                resetSelect(rBrgy, '-- SELECT BARANGAY --');
                hP.value = hM.value = hB.value = '';
                if (this.value) loadOptions(rProv, `/locations/${this.value}/provinces`, 'prov_name', 'prov_id',
                    '-- SELECT PROVINCE --');
            });
            rProv.addEventListener('change', function() {
                hP.value = nameOf(this);
                resetSelect(rMuni, '-- SELECT MUNICIPALITY --');
                resetSelect(rBrgy, '-- SELECT BARANGAY --');
                hM.value = hB.value = '';
                if (this.value) loadOptions(rMuni, `/locations/${this.value}/municipalities`, 'mun_name',
                    'mun_id', '-- SELECT MUNICIPALITY --');
            });
            rMuni.addEventListener('change', function() {
                hM.value = nameOf(this);
                resetSelect(rBrgy, '-- SELECT BARANGAY --');
                hB.value = '';
                if (this.value) loadOptions(rBrgy, `/locations/${this.value}/barangays`, 'brg_name', 'brg_id',
                    '-- SELECT BARANGAY --');
            });
            rBrgy.addEventListener('change', function() {
                hB.value = nameOf(this);
            });

            // ---- PHOTO BOXES ----
            const cameraModalEl = document.getElementById('cameraModal');
            const cameraModal = new bootstrap.Modal(cameraModalEl);
            const video = document.getElementById('cameraVideo');
            const canvas = document.getElementById('cameraCanvas');
            const camError = document.getElementById('cameraError');
            let stream = null;
            let activeBox = null;
            let activeFacing = 'user';

            function setFile(box, file) {
                const input = box.querySelector('[data-file]');
                const dt = new DataTransfer();
                dt.items.add(file);
                input.files = dt.files;
                showPreview(box, file);
            }

            function showPreview(box, file) {
                const img = box.querySelector('[data-preview]');
                img.src = URL.createObjectURL(file);
                img.classList.add('show');
                box.querySelector('[data-placeholder]').style.display = 'none';
                box.querySelector('[data-filename]').textContent = file.name;
                box.classList.remove('is-invalid-box');
            }

            function stopStream() {
                if (stream) {
                    stream.getTracks().forEach(t => t.stop());
                    stream = null;
                }
                video.srcObject = null;
            }

            document.querySelectorAll('[data-photo-box]').forEach(box => {
                const input = box.querySelector('[data-file]');

                box.querySelector('[data-upload]').addEventListener('click', () => input.click());

                input.addEventListener('change', function() {
                    if (this.files[0]) showPreview(box, this.files[0]);
                });

                box.querySelector('[data-camera]').addEventListener('click', async function() {
                    activeBox = box;
                    activeFacing = this.dataset.facing;
                    camError.classList.add('d-none');
                    cameraModal.show();

                    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                        camError.textContent =
                            'Camera is not supported on this browser (HTTPS is required). Please use Upload Photo instead.';
                        camError.classList.remove('d-none');
                        return;
                    }
                    try {
                        stream = await navigator.mediaDevices.getUserMedia({
                            video: {
                                facingMode: activeFacing
                            },
                            audio: false
                        });
                        video.srcObject = stream;
                    } catch (err) {
                        camError.textContent =
                            'Unable to access the camera. Please allow camera permission or use Upload Photo instead.';
                        camError.classList.remove('d-none');
                    }
                });
            });

            document.getElementById('captureBtn').addEventListener('click', function() {
                if (!stream || !activeBox || !video.videoWidth) return;
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.getContext('2d').drawImage(video, 0, 0);
                canvas.toBlob(blob => {
                    if (!blob) return;
                    const name = 'capture_' + Date.now() + '.jpg';
                    setFile(activeBox, new File([blob], name, {
                        type: 'image/jpeg'
                    }));
                    cameraModal.hide();
                }, 'image/jpeg', 0.9);
            });

            cameraModalEl.addEventListener('hidden.bs.modal', stopStream);

            // ---- Highlight missing photos + prevent double submit ----
            document.getElementById('registrationForm').addEventListener('submit', function(e) {
                let missing = false;
                document.querySelectorAll('[data-photo-box]').forEach(box => {
                    if (!box.querySelector('[data-file]').files.length) {
                        box.classList.add('is-invalid-box');
                        missing = true;
                    }
                });
                if (missing) {
                    e.preventDefault();
                    alert('Please provide your profile picture and both sides of your valid ID.');
                    return;
                }
                const btn = document.getElementById('regSubmit');
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Submitting...';
            });
        });
    </script>
@endpush