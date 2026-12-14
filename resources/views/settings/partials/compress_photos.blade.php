<div class="tab-pane fade" id="pills-photo-compress" role="tabpanel" aria-labelledby="pills-photo-compress-tab">
    <div class="card border-0 shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-0 fw-bold">
                    <i class="ti ti-photo-check text-primary me-1"></i>{{ __('Compress All Photos') }}
                </h5>
                <small class="text-muted">{{ __('Optimisez automatiquement toutes les images de la plateforme pour un chargement plus rapide tout en conservant une haute qualité visuelle.') }}</small>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnRescanPhotos" onclick="scanPlatformPhotos()">
                <i class="ti ti-refresh me-1"></i>{{ __('Analyser les photos') }}
            </button>
        </div>

        <div class="card-body">
            <!-- Stats row -->
            <div class="row g-3 mb-4">
                <div class="col-md-3 col-6">
                    <div class="p-3 rounded-3 border bg-light h-100">
                        <div class="text-muted small fw-semibold">{{ __('Photos détectées') }}</div>
                        <div class="fs-4 fw-bold text-dark mt-1" id="pcTotalFiles">—</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="p-3 rounded-3 border bg-light h-100">
                        <div class="text-muted small fw-semibold">{{ __('Taille totale actuelle') }}</div>
                        <div class="fs-4 fw-bold text-primary mt-1" id="pcTotalSize">—</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="p-3 rounded-3 border bg-light h-100">
                        <div class="text-muted small fw-semibold">{{ __('Photos lourdes (> 150 KB)') }}</div>
                        <div class="fs-4 fw-bold text-warning mt-1" id="pcHeavyFiles">—</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="p-3 rounded-3 border bg-success-subtle border-success-subtle h-100">
                        <div class="text-success small fw-semibold">{{ __('Espace économisé') }}</div>
                        <div class="fs-4 fw-bold text-success mt-1" id="pcSavedSize">0,00 MB</div>
                    </div>
                </div>
            </div>

            <!-- Options & Action -->
            <div class="row g-3 align-items-end mb-3">
                <div class="col-md-5">
                    <label class="form-label fw-semibold">{{ __('Qualité de compression') }}</label>
                    <select class="form-select" id="pcQualityPreset">
                        <option value="82|1920" selected>{{ __('Haute Qualité — Recommandé (82%, max 1920px, sans perte visible)') }}</option>
                        <option value="88|2400">{{ __('Ultra Net (88%, max 2400px, détails maximaux)') }}</option>
                        <option value="78|1600">{{ __('Équilibré Web Rapide (78%, max 1600px, chargement maximal)') }}</option>
                    </select>
                </div>
                <div class="col-md-7 d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-primary fw-bold px-4 py-2" id="btnCompressAllPhotos" onclick="startCompressAllPhotos()"
                            style="background: linear-gradient(135deg, #ff7300 0%, #f59e0b 100%); border: none;">
                        <i class="ti ti-sparkles me-1"></i>{{ __('Compress All Photos') }}
                    </button>
                </div>
            </div>

            <div class="alert alert-info border-0 small mb-3">
                <i class="ti ti-shield-check me-1 fw-bold"></i>
                {{ __('Sécurité qualité : les formats et noms de fichiers sont conservés (aucun lien cassé), la transparence PNG est préservée, et un fichier n\'est remplacé que si sa taille diminue réellement.') }}
            </div>

            <!-- Live Progress -->
            <div id="pcProgressWrap" class="d-none mt-3 p-3 rounded-3 border bg-light">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-dark" id="pcProgressLabel">{{ __('Compression en cours...') }}</span>
                    <span class="badge bg-primary" id="pcProgressPct">0%</span>
                </div>
                <div class="progress" style="height: 12px; border-radius: 999px;">
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-warning" id="pcProgressBar" style="width: 0%;"></div>
                </div>
                <div class="small text-muted mt-2" id="pcProgressMeta"></div>
            </div>

            <!-- Result Banner -->
            <div id="pcResultBox" class="d-none mt-3"></div>
        </div>
    </div>
</div>

@push('script-page')
<script>
(function() {
    if (window.__photoCompressInitialized) return;
    window.__photoCompressInitialized = true;

    const SCAN_URL = "{{ route('settings.compress-photos.scan') }}";
    const RUN_URL  = "{{ route('settings.compress-photos.run') }}";
    const CSRF_TOK = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let pcTotalCount = 0;
    let pcRunning = false;

    function fmtMB(bytes) {
        return (Number(bytes || 0) / (1024 * 1024)).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MB';
    }

    window.scanPlatformPhotos = function() {
        const btn = document.getElementById('btnRescanPhotos');
        if (btn) btn.disabled = true;

        fetch(SCAN_URL, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(data => {
                if (btn) btn.disabled = false;
                if (!data.success) return;
                pcTotalCount = data.total_files || 0;
                const elTotal = document.getElementById('pcTotalFiles');
                const elSize  = document.getElementById('pcTotalSize');
                const elHeavy = document.getElementById('pcHeavyFiles');
                if (elTotal) elTotal.textContent = pcTotalCount.toLocaleString('fr-FR');
                if (elSize)  elSize.textContent  = fmtMB(data.total_bytes);
                if (elHeavy) elHeavy.textContent = (data.heavy_files || 0).toLocaleString('fr-FR');
            })
            .catch(() => { if (btn) btn.disabled = false; });
    };

    window.startCompressAllPhotos = async function() {
        if (pcRunning) return;
        pcRunning = true;

        const btn      = document.getElementById('btnCompressAllPhotos');
        const progWrap = document.getElementById('pcProgressWrap');
        const progBar  = document.getElementById('pcProgressBar');
        const progLbl  = document.getElementById('pcProgressLabel');
        const progPct  = document.getElementById('pcProgressPct');
        const progMeta = document.getElementById('pcProgressMeta');
        const resBox   = document.getElementById('pcResultBox');
        const savedEl  = document.getElementById('pcSavedSize');

        const [qualityStr, maxDimStr] = (document.getElementById('pcQualityPreset')?.value || '82|1920').split('|');
        const quality = parseInt(qualityStr, 10) || 82;
        const maxDim  = parseInt(maxDimStr, 10) || 1920;

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>{{ __("Compression en cours...") }}';
        progWrap.classList.remove('d-none');
        resBox.classList.add('d-none');
        progBar.style.width = '3%';
        progPct.textContent = '0%';

        let offset = 0;
        let totalCompressed = 0;
        let totalSkipped = 0;
        let totalSavedBytes = 0;
        let totalBeforeBytes = 0;
        let grandTotal = pcTotalCount;

        try {
            while (true) {
                const resp = await fetch(RUN_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOK,
                    },
                    body: JSON.stringify({
                        offset: offset,
                        limit: 12,
                        quality: quality,
                        max_dim: maxDim,
                    }),
                });
                const data = await resp.json();
                if (!resp.ok || !data.success) {
                    throw new Error(data.message || 'Erreur de compression');
                }

                grandTotal = data.total || grandTotal || 1;
                offset = data.next_offset;
                totalCompressed += (data.compressed || 0);
                totalSkipped    += (data.skipped || 0);
                totalSavedBytes += (data.bytes_saved || 0);
                totalBeforeBytes += (data.bytes_before || 0);

                const pct = Math.min(100, Math.round((offset / Math.max(1, grandTotal)) * 100));
                progBar.style.width = pct + '%';
                progPct.textContent = pct + '%';
                progLbl.textContent = `{{ __('Traitement') }} : ${Math.min(offset, grandTotal)} / ${grandTotal} {{ __('photos') }}`;
                progMeta.textContent = `Optimisées : ${totalCompressed} • Déjà optimales : ${totalSkipped} • Économisé : ${fmtMB(totalSavedBytes)}`;
                if (savedEl) savedEl.textContent = fmtMB(totalSavedBytes);

                if (data.done || offset >= grandTotal) {
                    break;
                }
            }

            progBar.classList.remove('progress-bar-animated', 'bg-warning');
            progBar.classList.add('bg-success');
            const pctSaved = totalBeforeBytes > 0 ? Math.round((totalSavedBytes / totalBeforeBytes) * 100) : 0;

            resBox.className = 'alert alert-success mt-3 mb-0 border-0 shadow-sm';
            resBox.innerHTML = `<i class="ti ti-circle-check me-1 fw-bold"></i>
                <strong>{{ __('Compression terminée !') }}</strong>
                ${totalCompressed} {{ __('photo(s) compressée(s)') }}, ${totalSkipped} {{ __('déjà optimisée(s)') }} —
                <strong>${fmtMB(totalSavedBytes)}</strong> {{ __('économisés') }} (${pctSaved}%).`;
            resBox.classList.remove('d-none');

            if (typeof show_toastr === 'function') {
                show_toastr('Success', `${totalCompressed} photos optimisées (${fmtMB(totalSavedBytes)} économisés)`, 'success');
            }
            window.scanPlatformPhotos();
        } catch (err) {
            resBox.className = 'alert alert-danger mt-3 mb-0';
            resBox.textContent = err.message || 'Erreur lors de la compression.';
            resBox.classList.remove('d-none');
        } finally {
            pcRunning = false;
            btn.disabled = false;
            btn.innerHTML = '<i class="ti ti-sparkles me-1"></i>{{ __("Compress All Photos") }}';
        }
    };

    // Auto-scan when the user opens the Compress Photos tab
    document.querySelectorAll('a[href="#pills-photo-compress"]').forEach(tabEl => {
        tabEl.addEventListener('shown.bs.tab', () => window.scanPlatformPhotos());
    });
})();
</script>
@endpush
