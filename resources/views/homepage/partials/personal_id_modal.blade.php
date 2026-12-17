<style>
    #personalIdModal .kid-body { padding: 1.5rem 1.25rem 0; text-align: center; }

    #personalIdModal .kid-photo {
        width: 132px; height: 156px; object-fit: cover; border-radius: 14px;
        background: #f1f3f5; box-shadow: 0 0 0 4px #fff, 0 0 0 5px rgba(0, 0, 0, .12), 0 8px 20px rgba(0, 0, 0, .15);
    }
    #personalIdModal .kid-name { font-size: 1.3rem; font-weight: 600; line-height: 1.2; margin: 1.1rem 0 .5rem; word-break: break-word; }
    #personalIdModal .kid-no {
        display: inline-block; padding: .2rem .8rem; border-radius: 999px;
        font-size: .75rem; font-weight: 600; letter-spacing: .12em;
        color: var(--bs-primary, #0d6efd);
        background: color-mix(in srgb, var(--bs-primary, #0d6efd) 12%, transparent);
    }

    #personalIdModal .kid-grid {
        display: grid; grid-template-columns: repeat(6, 1fr); gap: .75rem 1rem;
        margin: 1.25rem 0 0; padding: 1rem 0; text-align: left;
        border-top: 1px dashed rgba(0, 0, 0, .18);
    }
    #personalIdModal .kid-grid > div { grid-column: span 3; }
    #personalIdModal .kid-grid > div:nth-child(-n+3) { grid-column: span 2; }
    #personalIdModal .kid-grid > div:nth-child(n+4) { text-align: center; }
    #personalIdModal .kid-grid small { display: block; font-size: .62rem; letter-spacing: .12em; text-transform: uppercase; color: #868e96; }
    #personalIdModal .kid-grid div > div { font-weight: 500; word-break: break-word; }

    #personalIdModal .kid-qr-wrap { padding: .25rem 0 1.25rem; }
    #personalIdModal .kid-qr {
        width: 104px; height: 104px; padding: 5px; background: #fff;
        border: 1px solid rgba(0, 0, 0, .12); border-radius: 10px;
    }
    #personalIdModal .kid-qr-wrap small { display: block; margin-top: .3rem; font-size: .62rem; letter-spacing: .12em; text-transform: uppercase; color: #868e96; }

    /* Footer strip reuses .login-top so it always matches the header */
    #personalIdModal .kid-foot {
        height: 8px;
        min-height: 0;
        padding: 0;
        margin: 0;
        overflow: hidden;
    }
</style>

<div class="modal fade kx-modal" id="personalIdModal" tabindex="-1" aria-labelledby="personalIdLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content overflow-hidden">
            <div class="login-top">
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
                <span class="login-logo"><img src="{{ asset('images/logos/kahsei.png') }}" alt="KAHSEI"></span>
                <h5 class="modal-title" id="personalIdLabel">Member ID</h5>
                <p>Kagalingan Advocates for Health, Sanitation, and Environment Inc.</p>
            </div>

            <div class="kid-body">
                <div id="idLoading" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <div class="small text-muted mt-2">Loading...</div>
                </div>
                <div id="idError" class="alert alert-danger d-none"></div>

                <div id="idCard" class="d-none">
                    <img class="kid-photo" id="idPhoto" alt="Profile picture">
                    <div class="kid-name" id="idName"></div>
                    <span class="kid-no" id="idNo"></span>

                    <div class="kid-grid">
                        <div><small>Gender</small>
                            <div id="idGender"></div>
                        </div>
                        <div><small>Age</small>
                            <div id="idAge"></div>
                        </div>
                        <div><small>Member Since</small>
                            <div id="idSince"></div>
                        </div>
                        <div><small>Industry Sector</small>
                            <div id="idSector"></div>
                        </div>
                        <div><small>Job Title</small>
                            <div id="idJob"></div>
                        </div>
                    </div>

                    <div class="kid-qr-wrap">
                        <img class="kid-qr" src="{{ asset('images/registration_qr.png') }}" alt="QR code">
                        <small>Scan QR</small>
                    </div>
                </div>
            </div>

            <div class="kid-foot login-top"></div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('personalIdModal');
        const loading = document.getElementById('idLoading');
        const errorEl = document.getElementById('idError');
        const card = document.getElementById('idCard');

        const show = (id, v, suffix) => {
            document.getElementById(id).textContent =
                (v === null || v === undefined || v === '') ? '-' : v + (suffix || '');
        };

        // Data is fetched only when the modal opens
        modalEl.addEventListener('show.bs.modal', async function () {
            loading.classList.remove('d-none');
            errorEl.classList.add('d-none');
            card.classList.add('d-none');

            try {
                const res = await fetch("{{ url('account/personal-id') }}", {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const d = await res.json();

                // textContent (not innerHTML) so user-typed text can't inject HTML
                show('idName', d.full_name);
                show('idNo', d.member_no);
                show('idGender', d.gender);
                show('idAge', d.age, ' yrs old');
                show('idSince', d.member_since);
                show('idSector', d.sector);
                show('idJob', d.job_title);
                document.getElementById('idPhoto').src = d.photo;

                loading.classList.add('d-none');
                card.classList.remove('d-none');
            } catch (e) {
                loading.classList.add('d-none');
                errorEl.textContent = 'Unable to load your ID. Please log in again.';
                errorEl.classList.remove('d-none');
            }
        });
    });
</script>