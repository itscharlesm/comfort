<style>
    .pd-section {
        font-size: .75rem;
        font-weight: 600;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: #6c757d;
        margin: 1rem 0 .5rem;
    }

    .pd-section:first-child {
        margin-top: 0;
    }

    .pd-item {
        display: flex;
        gap: .75rem;
        align-items: flex-start;
        padding: .6rem .75rem;
        border: 1px solid rgba(0, 0, 0, .08);
        border-radius: .75rem;
        height: 100%;
    }

    .pd-item>i {
        font-size: 1.1rem;
        color: var(--bs-primary, #0d6efd);
        line-height: 1.5;
    }

    .pd-item small {
        display: block;
        color: #6c757d;
        font-size: .72rem;
        line-height: 1.2;
    }

    .pd-item div>div {
        font-weight: 500;
        word-break: break-word;
    }

    .pd-avatar {
        width: 88px;
        height: 88px;
        object-fit: cover;
        border: 3px solid #fff;
        box-shadow: 0 4px 14px rgba(0, 0, 0, .2);
    }

    /* Override .kx-modal's narrow width on desktop; mobile stays full-width */
    @media (min-width: 992px) {
        #personalDetailsModal .modal-dialog {
            max-width: 900px;
            width: 90%;
        }
    }
</style>

<div class="modal fade kx-modal" id="personalDetailsModal" tabindex="-1" aria-labelledby="personalDetailsLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="login-top">
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
                <img class="rounded-circle pd-avatar mb-2" src="{{ asset(getAvatar(session('usr_id'))) }}" alt="">
                <h5 class="modal-title" id="personalDetailsLabel" data-pd="full_name">Personal Details</h5>
                <p class="mb-0">Member since <span data-pd="usr_date_created">-</span></p>
            </div>

            <div class="modal-body">
                <div id="pdLoading" class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                    <div class="small text-muted mt-2">Loading...</div>
                </div>
                <div id="pdError" class="alert alert-danger d-none mb-0"></div>

                <div id="pdContent" class="d-none">
                    <div class="pd-section">Contact</div>
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <div class="pd-item"><i class="bi bi-envelope"></i>
                                <div><small>E-Mail</small>
                                    <div data-pd="usr_email"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="pd-item"><i class="bi bi-phone"></i>
                                <div><small>Mobile Number</small>
                                    <div data-pd="usr_mobile"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pd-section">Personal</div>
                    <div class="row g-2">
                        <div class="col-sm-3">
                            <div class="pd-item"><i class="bi bi-calendar-heart"></i>
                                <div><small>Gender</small>
                                    <div data-pd="usr_gender"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="pd-item"><i class="bi bi-calendar-heart"></i>
                                <div><small>Birthdate</small>
                                    <div data-pd="usr_birth_date"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="pd-item"><i class="bi bi-hourglass-split"></i>
                                <div><small>Age</small>
                                    <div data-pd="age"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="pd-item"><i class="bi bi-people"></i>
                                <div><small>Civil Status</small>
                                    <div data-pd="usr_civil_status"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pd-section">Work</div>
                    <div class="row g-2">
                        <div class="col-sm-4">
                            <div class="pd-item"><i class="bi bi-building"></i>
                                <div><small>Industry Sector</small>
                                    <div data-pd="usr_industry_sector"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="pd-item"><i class="bi bi-briefcase"></i>
                                <div><small>Employment Status</small>
                                    <div data-pd="usr_employment_status"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="pd-item"><i class="bi bi-person-workspace"></i>
                                <div><small>Job Title</small>
                                    <div data-pd="usr_job_title"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pd-section">Address</div>
                    <div class="row g-2">
                        <div class="col-sm-4">
                            <div class="pd-item"><i class="bi bi-tag"></i>
                                <div><small>Label</small>
                                    <div data-pd="address_label"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-8">
                            <div class="pd-item"><i class="bi bi-geo-alt"></i>
                                <div><small>Complete Address</small>
                                    <div data-pd="address"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('personalDetailsModal');
        const loading = document.getElementById('pdLoading');
        const errorEl = document.getElementById('pdError');
        const content = document.getElementById('pdContent');

        // Data is fetched only when the modal opens
        modalEl.addEventListener('show.bs.modal', async function () {
            loading.classList.remove('d-none');
            errorEl.classList.add('d-none');
            content.classList.add('d-none');

            try {
                const res = await fetch("{{ url('account/personal-details') }}", {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const d = await res.json();

                // textContent (not innerHTML) so user-typed text can't inject HTML
                modalEl.querySelectorAll('[data-pd]').forEach(function (el) {
                    const v = d[el.dataset.pd];
                    el.textContent = (v === null || v === undefined || v === '') ? '-' : v;
                });

                loading.classList.add('d-none');
                content.classList.remove('d-none');
            } catch (e) {
                loading.classList.add('d-none');
                errorEl.textContent = 'Unable to load your details. Please log in again.';
                errorEl.classList.remove('d-none');
            }
        });
    });
</script>