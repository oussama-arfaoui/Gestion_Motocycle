{{-- ══════════════════════════════════════════════════════════════════════
     MOTO DETAILS 5-STEP WIZARD MODAL (Marque → Modèle → Famille)
     ══════════════════════════════════════════════════════════════════════ --}}
<style>
.mdw-stepper {
    display: flex;
    gap: 6px;
    background: #f8fafc;
    padding: 10px 14px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    overflow-x: auto;
}
.mdw-step-btn {
    flex: 1;
    min-width: 130px;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    border-radius: 9px;
    border: 1.5px solid transparent;
    background: transparent;
    color: #64748b;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    transition: all .18s ease;
    text-align: left;
}
.mdw-step-btn:hover {
    background: #fff;
    color: #0f172a;
    border-color: #cbd5e1;
}
.mdw-step-btn.active {
    background: #111827;
    color: #fff;
    border-color: #111827;
    box-shadow: 0 4px 12px rgba(17, 24, 39, .18);
}
.mdw-step-btn .mdw-step-num {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 700;
    background: #e2e8f0;
    color: #334155;
    flex-shrink: 0;
}
.mdw-step-btn.active .mdw-step-num {
    background: #ff5a00;
    color: #fff;
}
.mdw-step-btn.done .mdw-step-num {
    background: #10b981;
    color: #fff;
}
.mdw-progress-track {
    height: 4px;
    background: #e2e8f0;
    border-radius: 999px;
    overflow: hidden;
    margin-top: 10px;
}
.mdw-progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #ff5a00, #ff8c00);
    transition: width .25s ease;
}
.mdw-pane { display: none; }
.mdw-pane.active { display: block; }
.mdw-upload-box {
    border: 2px dashed #cbd5e1;
    border-radius: 12px;
    padding: 16px;
    background: #f8fafc;
    transition: border-color .2s, background .2s;
}
.mdw-upload-box:hover {
    border-color: #ff5a00;
    background: #fff7ed;
}
.mdw-thumb-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 10px;
}
.mdw-thumb-item {
    position: relative;
    width: 96px;
    height: 72px;
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid #cbd5e1;
    background: #fff;
}
.mdw-thumb-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.mdw-thumb-remove {
    position: absolute;
    top: 3px;
    right: 3px;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    border: none;
    background: rgba(220, 38, 38, .92);
    color: #fff;
    font-size: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    padding: 0;
}
.mdw-detail-card {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 14px;
    background: #fff;
    margin-bottom: 12px;
}
.mdw-spec-tabs .nav-link {
    font-size: 12.5px;
    font-weight: 600;
    padding: 6px 14px;
    border-radius: 8px;
    color: #475569;
}
.mdw-spec-tabs .nav-link.active {
    background: #111827;
    color: #fff;
}
</style>

<div class="modal fade" id="motoDetailsModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-dark text-white py-3 px-4">
                <div>
                    <h5 class="modal-title text-white mb-0 d-flex align-items-center gap-2">
                        <i class="ti ti-motorbike" style="color: #ff5a00; font-size: 1.4rem;"></i>
                        <span>{{ __('Détails Moto (Vitrine)') }} — <span id="mdwVariantName"></span></span>
                    </h5>
                    <small class="text-white-50" id="mdwVariantCrumb"></small>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="badge px-3 py-2" style="background: #ff5a00; font-size: 12px;" id="mdwStepCounterBadge">1 / 5</span>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <div class="modal-body p-4">
                <div id="mdwLoading" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="text-muted mt-2 mb-0">{{ __('Chargement des détails de la moto...') }}</p>
                </div>

                <form id="motoDetailsForm" enctype="multipart/form-data" style="display: none;">
                    <input type="hidden" id="mdwVariantId" value="">

                    {{-- 5-Step Progress Navigation --}}
                    <div class="mb-4">
                        <div class="mdw-stepper" id="mdwStepper">
                            <button type="button" class="mdw-step-btn active" data-step="1">
                                <span class="mdw-step-num">1</span>
                                <span>{{ __('Présentation') }}</span>
                            </button>
                            <button type="button" class="mdw-step-btn" data-step="2">
                                <span class="mdw-step-num">2</span>
                                <span>{{ __('Financement') }}</span>
                            </button>
                            <button type="button" class="mdw-step-btn" data-step="3">
                                <span class="mdw-step-num">3</span>
                                <span>{{ __('Médias & PDF') }}</span>
                            </button>
                            <button type="button" class="mdw-step-btn" data-step="4">
                                <span class="mdw-step-num">4</span>
                                <span>{{ __('Dans le détail') }}</span>
                            </button>
                            <button type="button" class="mdw-step-btn" data-step="5">
                                <span class="mdw-step-num">5</span>
                                <span>{{ __('Caractéristiques') }}</span>
                            </button>
                        </div>
                        <div class="mdw-progress-track">
                            <div class="mdw-progress-fill" id="mdwProgressFill" style="width: 20%;"></div>
                        </div>
                    </div>

                    {{-- ════════════ STEP 1/5: PRÉSENTATION & POINTS CLÉS ════════════ --}}
                    <div class="mdw-pane active" data-pane="1">
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">{{ __('Prix affiché (Vitrine)') }}</label>
                                <input type="text" class="form-control" id="mdwDisplayPrice" placeholder="ex: 13 000 MAD">
                                <small class="text-muted">{{ __('Laissez vide pour utiliser le prix de la famille') }}</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">{{ __('Badge / Tag') }}</label>
                                <input type="text" class="form-control" id="mdwBadgeLabel" placeholder="ex: NOUVEAU, BEST-SELLER, 50cc">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">{{ __('Permis / Catégorie') }}</label>
                                <input type="text" class="form-control" id="mdwPermitLabel" placeholder="ex: Permis A2, Sans permis">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('Titre / Accroche (Présentation)') }}</label>
                            <input type="text" class="form-control" id="mdwTagline" placeholder="ex: Facilité et technologies pour la moto sportive...">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('Description complète (Présentation)') }}</label>
                            <textarea class="form-control" id="mdwPresentationText" rows="4" placeholder="Décrivez la moto, son ADN, sa conduite et ses atouts..."></textarea>
                        </div>

                        <div class="p-3 rounded mb-3" style="background: #0f172a; color: #fff;">
                            <div class="small text-uppercase fw-bold mb-2" style="color: #ff5a00; letter-spacing: .5px;">
                                <i class="ti ti-gauge me-1"></i>{{ __('4 Chiffres clés (Bandeau noir principal)') }}
                            </div>
                            <div class="row g-2">
                                <div class="col-md-3">
                                    <label class="form-label small text-white-50 mb-1">{{ __('Cylindrée') }}</label>
                                    <input type="text" class="form-control form-control-sm" id="mdwCylindree" placeholder="ex: 421 cm³">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small text-white-50 mb-1">{{ __('Puissance') }}</label>
                                    <input type="text" class="form-control form-control-sm" id="mdwPuissance" placeholder="ex: 77,5 ch à 14 000 tr/min">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small text-white-50 mb-1">{{ __('Couple') }}</label>
                                    <input type="text" class="form-control form-control-sm" id="mdwCouple" placeholder="ex: 39 Nm à 13 000 tr/min">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small text-white-50 mb-1">{{ __('Poids') }}</label>
                                    <input type="text" class="form-control form-control-sm" id="mdwPoids" placeholder="ex: 185 kg tous pleins faits">
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label fw-semibold mb-0">{{ __('Points forts (Liste Présentation)') }}</label>
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="mdwAddHighlightBtn">
                                        <i class="ti ti-plus me-1"></i>{{ __('Ajouter') }}
                                    </button>
                                </div>
                                <div id="mdwHighlightsList"></div>
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label fw-semibold mb-0">{{ __('Coloris disponibles (Pastilles)') }}</label>
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="mdwAddColorBtn">
                                        <i class="ti ti-plus me-1"></i>{{ __('Ajouter couleur') }}
                                    </button>
                                </div>
                                <div id="mdwColorsList"></div>
                            </div>
                        </div>
                    </div>

                    {{-- ════════════ STEP 2/5: FINANCEMENT / LOA ════════════ --}}
                    <div class="mdw-pane" data-pane="2">
                        <div class="form-check form-switch mb-3 p-3 rounded border bg-light d-flex align-items-center justify-content-between">
                            <div>
                                <label class="form-check-label fw-bold mb-0" for="mdwEnableFinancing">
                                    {{ __('Afficher la section Financement / LOA sur la page moto') }}
                                </label>
                                <div class="small text-muted">{{ __('Affiche une mensualité estimée et un simulateur de financement pour le client.') }}</div>
                            </div>
                            <input class="form-check-input ms-3" type="checkbox" id="mdwEnableFinancing" style="width: 3rem; height: 1.5rem;">
                        </div>

                        <div id="mdwFinancingFields">
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">{{ __('Titre Financement') }}</label>
                                    <input type="text" class="form-control" id="mdwFinancingTitle" placeholder="ex: Roulez en cette moto en LOA / Crédit">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">{{ __('Mensualité affichée') }}</label>
                                    <input type="text" class="form-control" id="mdwFinancingMonthly" placeholder="ex: 499 MAD/mois ou 140.35 € TTC/mois">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">{{ __('Durée / Conditions résumées') }}</label>
                                <input type="text" class="form-control" id="mdwFinancingDuration" placeholder="ex: en LOA, pendant 37 mois, hors assurance facultative">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">{{ __('Description') }}</label>
                                <textarea class="form-control" id="mdwFinancingSubtitle" rows="2" placeholder="Location avec option d'achat (LOA) : calculez votre mensualité selon votre apport."></textarea>
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-semibold">{{ __('Mention légale') }}</label>
                                <input type="text" class="form-control" id="mdwFinancingNote" placeholder="Attention ! Un crédit coûte de l'argent et doit être remboursé.">
                            </div>
                        </div>
                    </div>

                    {{-- ════════════ STEP 3/5: MÉDIAS (IMAGES, GALERIE, FILM, PDF) ════════════ --}}
                    <div class="mdw-pane" data-pane="3">
                        <div class="row g-3">
                            {{-- Hero Image --}}
                            <div class="col-md-6">
                                <div class="mdw-upload-box h-100">
                                    <label class="form-label fw-bold d-block">
                                        <i class="ti ti-photo me-1 text-primary"></i>{{ __('Image principale (Hero Studio)') }}
                                    </label>
                                    <input type="file" class="form-control form-control-sm" id="mdwHeroImageInput" accept="image/jpeg,image/png,image/webp">
                                    <small class="text-muted d-block mt-1">{{ __('JPG, PNG ou WEBP (max 6 Mo). Fond blanc ou studio recommandé.') }}</small>
                                    <div id="mdwHeroPreviewWrap" class="mt-2" style="display:none;">
                                        <div class="mdw-thumb-item" style="width: 180px; height: 115px;">
                                            <img id="mdwHeroPreviewImg" src="" alt="Hero">
                                            <button type="button" class="mdw-thumb-remove" id="mdwRemoveHeroBtn" title="{{ __('Supprimer') }}">&times;</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Manual PDF --}}
                            <div class="col-md-6">
                                <div class="mdw-upload-box h-100">
                                    <label class="form-label fw-bold d-block">
                                        <i class="ti ti-file-type-pdf me-1 text-danger"></i>{{ __('Manuel utilisateur / Brochure (PDF)') }}
                                    </label>
                                    <input type="file" class="form-control form-control-sm" id="mdwManualPdfInput" accept="application/pdf">
                                    <small class="text-muted d-block mt-1">{{ __('Fichier PDF téléchargeable dans la Fiche technique (max 20 Mo).') }}</small>
                                    <div id="mdwPdfPreviewWrap" class="mt-3 p-2 bg-white border rounded d-flex align-items-center justify-content-between" style="display:none !important;">
                                        <a id="mdwPdfPreviewLink" href="#" target="_blank" class="text-danger fw-semibold small text-truncate">
                                            <i class="ti ti-file-text me-1"></i><span id="mdwPdfFileName"></span>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" id="mdwRemovePdfBtn">&times;</button>
                                    </div>
                                </div>
                            </div>

                            {{-- Gallery Images --}}
                            <div class="col-12">
                                <div class="mdw-upload-box">
                                    <label class="form-label fw-bold d-block">
                                        <i class="ti ti-library-photo me-1 text-success"></i>{{ __('Galerie photos (plusieurs images)') }}
                                    </label>
                                    <input type="file" class="form-control form-control-sm" id="mdwGalleryInput" accept="image/jpeg,image/png,image/webp" multiple>
                                    <small class="text-muted d-block mt-1">{{ __('Ajoutez plusieurs angles / photos de détail de la moto.') }}</small>
                                    <div class="mdw-thumb-grid" id="mdwGalleryPreviewGrid"></div>
                                </div>
                            </div>

                            {{-- Film / Video --}}
                            <div class="col-12">
                                <div class="mdw-upload-box">
                                    <label class="form-label fw-bold d-block">
                                        <i class="ti ti-video me-1 text-warning"></i>{{ __('Film / Vidéo de présentation') }}
                                    </label>
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <label class="form-label small text-muted mb-1">{{ __('Lien YouTube ou Vimeo') }}</label>
                                            <input type="url" class="form-control form-control-sm" id="mdwVideoUrl" placeholder="https://www.youtube.com/watch?v=...">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small text-muted mb-1">{{ __('Ou importer un fichier vidéo (MP4/WebM, max 50 Mo)') }}</label>
                                            <input type="file" class="form-control form-control-sm" id="mdwVideoFileInput" accept="video/mp4,video/webm,video/ogg">
                                        </div>
                                    </div>
                                    <div id="mdwVideoFilePreviewWrap" class="mt-2 p-2 bg-white border rounded d-flex align-items-center justify-content-between" style="display:none !important;">
                                        <a id="mdwVideoFileLink" href="#" target="_blank" class="text-primary fw-semibold small">
                                            <i class="ti ti-player-play me-1"></i><span id="mdwVideoFileName"></span>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" id="mdwRemoveVideoFileBtn">&times;</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ════════════ STEP 4/5: DANS LE DÉTAIL (01/06 .. 06/06) ════════════ --}}
                    <div class="mdw-pane" data-pane="4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h6 class="mb-0 fw-bold">{{ __('Sections "Dans le détail"') }}</h6>
                                <small class="text-muted">{{ __('Motorisation, Tableau de bord, Design, Châssis, Freinage, Ergonomie — avec photo optionnelle pour chaque bloc.') }}</small>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="mdwAddDetailSectionBtn">
                                <i class="ti ti-plus me-1"></i>{{ __('Ajouter une section') }}
                            </button>
                        </div>
                        <div id="mdwDetailSectionsList"></div>
                    </div>

                    {{-- ════════════ STEP 5/5: FICHE TECHNIQUE (CARACTÉRISTIQUES) ════════════ --}}
                    <div class="mdw-pane" data-pane="5">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <ul class="nav nav-pills mdw-spec-tabs gap-1" id="mdwSpecTabs" role="tablist">
                                <li class="nav-item"><button type="button" class="nav-link active" data-spec-cat="moteur">{{ __('Moteur') }}</button></li>
                                <li class="nav-item"><button type="button" class="nav-link" data-spec-cat="partie_cycle">{{ __('Partie-cycle') }}</button></li>
                                <li class="nav-item"><button type="button" class="nav-link" data-spec-cat="dimensions">{{ __('Dimensions') }}</button></li>
                                <li class="nav-item"><button type="button" class="nav-link" data-spec-cat="equipements">{{ __('Équipements') }}</button></li>
                            </ul>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="mdwAddSpecRowBtn">
                                <i class="ti ti-plus me-1"></i>{{ __('Ajouter caractéristique') }}
                            </button>
                        </div>
                        <div id="mdwSpecsContainer"></div>
                    </div>
                </form>
            </div>

            <div class="modal-footer bg-light d-flex justify-content-between align-items-center py-3 px-4">
                <button type="button" class="btn btn-outline-secondary" id="mdwPrevBtn" disabled>
                    <i class="ti ti-arrow-left me-1"></i>{{ __('Précédent') }}
                </button>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Fermer') }}</button>
                    <button type="button" class="btn btn-dark" id="mdwNextBtn">
                        {{ __('Suivant') }}<i class="ti ti-arrow-right ms-1"></i>
                    </button>
                    <button type="button" class="btn btn-primary" id="mdwSaveBtn" style="background: #ff5a00; border-color: #ff5a00;">
                        <i class="ti ti-device-floppy me-1"></i>{{ __('Enregistrer') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('script-page')
<script>
(function() {
    let mdwStep = 1;
    const mdwTotalSteps = 5;
    let mdwMediaBase = '';
    let mdwExistingHero = null;
    let mdwRemoveHero = false;
    let mdwExistingGallery = [];
    let mdwExistingVideoFile = null;
    let mdwRemoveVideoFile = false;
    let mdwExistingPdf = null;
    let mdwRemovePdf = false;
    let mdwDetailSections = [];
    let mdwSpecs = { moteur: [], partie_cycle: [], dimensions: [], equipements: [] };
    let mdwActiveSpecCat = 'moteur';

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function setStep(step) {
        mdwStep = Math.max(1, Math.min(mdwTotalSteps, step));
        document.querySelectorAll('#mdwStepper .mdw-step-btn').forEach(btn => {
            const s = parseInt(btn.dataset.step, 10);
            btn.classList.toggle('active', s === mdwStep);
            btn.classList.toggle('done', s < mdwStep);
        });
        document.querySelectorAll('#motoDetailsForm .mdw-pane').forEach(p => {
            p.classList.toggle('active', parseInt(p.dataset.pane, 10) === mdwStep);
        });
        document.getElementById('mdwStepCounterBadge').textContent = `${mdwStep} / ${mdwTotalSteps}`;
        document.getElementById('mdwProgressFill').style.width = `${(mdwStep / mdwTotalSteps) * 100}%`;
        document.getElementById('mdwPrevBtn').disabled = mdwStep === 1;
        document.getElementById('mdwNextBtn').style.display = mdwStep < mdwTotalSteps ? '' : 'none';
    }

    function renderHighlights(items) {
        const list = document.getElementById('mdwHighlightsList');
        list.innerHTML = '';
        (items && items.length ? items : ['']).forEach(val => appendHighlightRow(val));
    }

    function appendHighlightRow(val = '') {
        const list = document.getElementById('mdwHighlightsList');
        const div = document.createElement('div');
        div.className = 'input-group input-group-sm mb-2';
        div.innerHTML = `
            <span class="input-group-text bg-white"><i class="ti ti-check text-success"></i></span>
            <input type="text" class="form-control mdw-highlight-input" value="${esc(val)}" placeholder="ex: Écran TFT 7'' connecté, Feux LED...">
            <button type="button" class="btn btn-outline-danger" onclick="this.parentElement.remove()"><i class="ti ti-x"></i></button>
        `;
        list.appendChild(div);
    }

    function renderColors(items) {
        const list = document.getElementById('mdwColorsList');
        list.innerHTML = '';
        (items && items.length ? items : []).forEach(c => appendColorRow(c.name || '', c.hex || '#111111'));
    }

    function appendColorRow(name = '', hex = '#111111') {
        const list = document.getElementById('mdwColorsList');
        const div = document.createElement('div');
        div.className = 'input-group input-group-sm mb-2 mdw-color-row';
        div.innerHTML = `
            <input type="color" class="form-control form-control-color mdw-color-hex" value="${esc(hex || '#111111')}" style="max-width: 44px;">
            <input type="text" class="form-control mdw-color-name" value="${esc(name)}" placeholder="ex: Noir Brillant, Gris Nardo">
            <button type="button" class="btn btn-outline-danger" onclick="this.parentElement.remove()"><i class="ti ti-x"></i></button>
        `;
        list.appendChild(div);
    }

    function renderGalleryGrid() {
        const grid = document.getElementById('mdwGalleryPreviewGrid');
        grid.innerHTML = '';
        mdwExistingGallery.forEach((fname, idx) => {
            const div = document.createElement('div');
            div.className = 'mdw-thumb-item';
            div.innerHTML = `
                <img src="${mdwMediaBase}${encodeURIComponent(fname)}" alt="Gallery">
                <button type="button" class="mdw-thumb-remove" title="{{ __('Supprimer') }}">&times;</button>
            `;
            div.querySelector('.mdw-thumb-remove').addEventListener('click', () => {
                mdwExistingGallery.splice(idx, 1);
                renderGalleryGrid();
            });
            grid.appendChild(div);
        });
    }

    function renderDetailSections() {
        const wrap = document.getElementById('mdwDetailSectionsList');
        wrap.innerHTML = '';
        mdwDetailSections.forEach((sec, idx) => {
            const num = String(idx + 1).padStart(2, '0');
            const total = String(mdwDetailSections.length).padStart(2, '0');
            const imgHtml = sec.image ? `
                <div class="mdw-thumb-item mt-2" style="width: 130px; height: 82px;">
                    <img src="${mdwMediaBase}${encodeURIComponent(sec.image)}" alt="Detail">
                    <button type="button" class="mdw-thumb-remove mdw-sec-remove-img" data-idx="${idx}">&times;</button>
                </div>` : '';
            const card = document.createElement('div');
            card.className = 'mdw-detail-card';
            card.dataset.idx = idx;
            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge bg-dark">${num} / ${total}</span>
                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 mdw-remove-sec-btn" data-idx="${idx}">
                        <i class="ti ti-trash"></i>
                    </button>
                </div>
                <div class="row g-2">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold mb-1">{{ __('Titre du bloc') }}</label>
                        <input type="text" class="form-control form-control-sm mdw-sec-title" value="${esc(sec.title)}">
                        <label class="form-label small fw-semibold mt-2 mb-1">{{ __('Photo illustrant ce détail') }}</label>
                        <input type="file" class="form-control form-control-sm mdw-sec-file" data-idx="${idx}" accept="image/jpeg,image/png,image/webp">
                        ${imgHtml}
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold mb-1">{{ __('Texte détaillé') }}</label>
                        <textarea class="form-control form-control-sm mdw-sec-desc" rows="5" placeholder="Décrivez cette partie en détail...">${esc(sec.description)}</textarea>
                    </div>
                </div>
            `;
            wrap.appendChild(card);
        });

        wrap.querySelectorAll('.mdw-remove-sec-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                syncDetailSectionsFromDom();
                mdwDetailSections.splice(parseInt(this.dataset.idx, 10), 1);
                renderDetailSections();
            });
        });
        wrap.querySelectorAll('.mdw-sec-remove-img').forEach(btn => {
            btn.addEventListener('click', function() {
                syncDetailSectionsFromDom();
                const i = parseInt(this.dataset.idx, 10);
                mdwDetailSections[i].image = null;
                mdwDetailSections[i].remove_image = true;
                renderDetailSections();
            });
        });
    }

    function syncDetailSectionsFromDom() {
        document.querySelectorAll('#mdwDetailSectionsList .mdw-detail-card').forEach((card, idx) => {
            if (!mdwDetailSections[idx]) return;
            mdwDetailSections[idx].title = card.querySelector('.mdw-sec-title')?.value || '';
            mdwDetailSections[idx].description = card.querySelector('.mdw-sec-desc')?.value || '';
        });
    }

    function syncActiveSpecsFromDom() {
        const rows = [];
        document.querySelectorAll('#mdwSpecsContainer .mdw-spec-row').forEach(tr => {
            const label = tr.querySelector('.mdw-spec-label')?.value?.trim() || '';
            const value = tr.querySelector('.mdw-spec-value')?.value?.trim() || '';
            if (label || value) rows.push({ label, value });
        });
        mdwSpecs[mdwActiveSpecCat] = rows;
    }

    function renderSpecsCategory(cat) {
        mdwActiveSpecCat = cat;
        document.querySelectorAll('#mdwSpecTabs .nav-link').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.specCat === cat);
        });
        const list = mdwSpecs[cat] || [];
        const container = document.getElementById('mdwSpecsContainer');
        container.innerHTML = '';
        list.forEach((row) => appendSpecRow(row.label || '', row.value || ''));
        if (list.length === 0) appendSpecRow('', '');
    }

    function appendSpecRow(label = '', value = '') {
        const container = document.getElementById('mdwSpecsContainer');
        const div = document.createElement('div');
        div.className = 'row g-2 align-items-center mb-2 mdw-spec-row';
        div.innerHTML = `
            <div class="col-md-5">
                <input type="text" class="form-control form-control-sm mdw-spec-label" value="${esc(label)}" placeholder="ex: Cylindrée, Frein avant...">
            </div>
            <div class="col-md-6">
                <input type="text" class="form-control form-control-sm mdw-spec-value" value="${esc(value)}" placeholder="ex: 421 cm³, Double disque Ø 300 mm">
            </div>
            <div class="col-md-1 text-end">
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.mdw-spec-row').remove()"><i class="ti ti-x"></i></button>
            </div>
        `;
        container.appendChild(div);
    }

    window.openMotoDetailsModal = function(variantId, variantName) {
        const modalEl = document.getElementById('motoDetailsModal');
        if (!modalEl) return;
        if (modalEl.parentNode !== document.body) {
            document.body.appendChild(modalEl);
        }

        document.getElementById('mdwVariantId').value = variantId;
        document.getElementById('mdwVariantName').textContent = variantName || '';
        document.getElementById('mdwVariantCrumb').textContent = '';
        const loadingEl = document.getElementById('mdwLoading');
        loadingEl.innerHTML = `<div class="spinner-border text-primary" role="status"></div><p class="text-muted mt-2 mb-0">{{ __('Chargement des détails de la moto...') }}</p>`;
        loadingEl.style.display = 'block';
        document.getElementById('motoDetailsForm').style.display = 'none';
        setStep(1);

        // Reset file inputs
        ['mdwHeroImageInput', 'mdwGalleryInput', 'mdwVideoFileInput', 'mdwManualPdfInput'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });

        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();

        fetch(`/families/${variantId}/moto-details`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(async r => {
            const txt = await r.text();
            let parsed;
            try { parsed = JSON.parse(txt); } catch (e) { throw new Error('HTTP ' + r.status); }
            if (!r.ok) throw new Error(parsed.message || ('HTTP ' + r.status));
            return parsed;
        })
        .then(data => {
            if (!data.success) {
                alert(data.message || 'Erreur');
                return;
            }
            mdwMediaBase = data.media_base || '/storage/uploads/moto_details/';
            const v = data.variant || {};
            const d = data.detail || {};
            const defaults = data.defaults || {};

            document.getElementById('mdwVariantName').textContent = v.name || variantName || '';
            document.getElementById('mdwVariantCrumb').textContent = [v.brand_name, v.model_name, v.name].filter(Boolean).join(' → ');

            // Step 1
            document.getElementById('mdwDisplayPrice').value = d.display_price || (v.price ? `${v.price} MAD` : '');
            document.getElementById('mdwBadgeLabel').value = d.badge_label || '';
            document.getElementById('mdwPermitLabel').value = d.permit_label || '';
            document.getElementById('mdwTagline').value = d.tagline || '';
            document.getElementById('mdwPresentationText').value = d.presentation_text || '';
            document.getElementById('mdwCylindree').value = d.cylindree || '';
            document.getElementById('mdwPuissance').value = d.puissance || '';
            document.getElementById('mdwCouple').value = d.couple || '';
            document.getElementById('mdwPoids').value = d.poids || '';
            renderHighlights(d.highlights || []);
            renderColors(d.colors || []);

            // Step 2
            document.getElementById('mdwEnableFinancing').checked = !!d.enable_financing;
            document.getElementById('mdwFinancingTitle').value = d.financing_title || (v.name ? `Roulez en ${v.name} en LOA` : '');
            document.getElementById('mdwFinancingMonthly').value = d.financing_monthly_price || '';
            document.getElementById('mdwFinancingDuration').value = d.financing_duration || 'en LOA, pendant 37 mois, hors assurance facultative';
            document.getElementById('mdwFinancingSubtitle').value = d.financing_subtitle || '';
            document.getElementById('mdwFinancingNote').value = d.financing_note || "Attention ! Un crédit coûte de l'argent et doit être remboursé.";

            // Step 3
            mdwExistingHero = d.hero_image || null;
            mdwRemoveHero = false;
            const heroWrap = document.getElementById('mdwHeroPreviewWrap');
            if (mdwExistingHero) {
                document.getElementById('mdwHeroPreviewImg').src = mdwMediaBase + encodeURIComponent(mdwExistingHero);
                heroWrap.style.display = 'block';
            } else {
                heroWrap.style.display = 'none';
            }

            mdwExistingGallery = Array.isArray(d.gallery_images) ? [...d.gallery_images] : [];
            renderGalleryGrid();

            document.getElementById('mdwVideoUrl').value = d.video_url || '';
            mdwExistingVideoFile = d.video_file || null;
            mdwRemoveVideoFile = false;
            const vidWrap = document.getElementById('mdwVideoFilePreviewWrap');
            if (mdwExistingVideoFile) {
                document.getElementById('mdwVideoFileLink').href = mdwMediaBase + encodeURIComponent(mdwExistingVideoFile);
                document.getElementById('mdwVideoFileName').textContent = mdwExistingVideoFile;
                vidWrap.style.setProperty('display', 'flex', 'important');
            } else {
                vidWrap.style.setProperty('display', 'none', 'important');
            }

            mdwExistingPdf = d.manual_pdf || null;
            mdwRemovePdf = false;
            const pdfWrap = document.getElementById('mdwPdfPreviewWrap');
            if (mdwExistingPdf) {
                document.getElementById('mdwPdfPreviewLink').href = mdwMediaBase + encodeURIComponent(mdwExistingPdf);
                document.getElementById('mdwPdfFileName').textContent = mdwExistingPdf;
                pdfWrap.style.setProperty('display', 'flex', 'important');
            } else {
                pdfWrap.style.setProperty('display', 'none', 'important');
            }

            // Step 4
            mdwDetailSections = (Array.isArray(d.detail_sections) && d.detail_sections.length)
                ? d.detail_sections.map(s => ({ ...s }))
                : (defaults.detail_sections || []).map(s => ({ ...s }));
            renderDetailSections();

            // Step 5
            const defSpecs = defaults.specs || { moteur: [], partie_cycle: [], dimensions: [], equipements: [] };
            const savedSpecs = (d.specs && typeof d.specs === 'object') ? d.specs : {};
            mdwSpecs = {
                moteur: (savedSpecs.moteur && savedSpecs.moteur.length) ? savedSpecs.moteur : defSpecs.moteur.map(x => ({ ...x })),
                partie_cycle: (savedSpecs.partie_cycle && savedSpecs.partie_cycle.length) ? savedSpecs.partie_cycle : defSpecs.partie_cycle.map(x => ({ ...x })),
                dimensions: (savedSpecs.dimensions && savedSpecs.dimensions.length) ? savedSpecs.dimensions : defSpecs.dimensions.map(x => ({ ...x })),
                equipements: (savedSpecs.equipements && savedSpecs.equipements.length) ? savedSpecs.equipements : defSpecs.equipements.map(x => ({ ...x })),
            };
            renderSpecsCategory('moteur');

            document.getElementById('mdwLoading').style.display = 'none';
            document.getElementById('motoDetailsForm').style.display = 'block';
        })
        .catch(err => {
            console.error(err);
            document.getElementById('mdwLoading').innerHTML = `<div class="text-danger">{{ __('Erreur lors du chargement') }}</div>`;
        });
    };

    // Event wiring
    document.querySelectorAll('#mdwStepper .mdw-step-btn').forEach(btn => {
        btn.addEventListener('click', () => setStep(parseInt(btn.dataset.step, 10)));
    });
    document.getElementById('mdwPrevBtn')?.addEventListener('click', () => setStep(mdwStep - 1));
    document.getElementById('mdwNextBtn')?.addEventListener('click', () => setStep(mdwStep + 1));
    document.getElementById('mdwAddHighlightBtn')?.addEventListener('click', () => appendHighlightRow(''));
    document.getElementById('mdwAddColorBtn')?.addEventListener('click', () => appendColorRow('', '#111111'));
    document.getElementById('mdwAddDetailSectionBtn')?.addEventListener('click', () => {
        syncDetailSectionsFromDom();
        mdwDetailSections.push({ title: '', description: '', image: null });
        renderDetailSections();
    });
    document.getElementById('mdwAddSpecRowBtn')?.addEventListener('click', () => appendSpecRow('', ''));
    document.querySelectorAll('#mdwSpecTabs .nav-link').forEach(btn => {
        btn.addEventListener('click', function() {
            syncActiveSpecsFromDom();
            renderSpecsCategory(this.dataset.specCat);
        });
    });

    document.getElementById('mdwRemoveHeroBtn')?.addEventListener('click', () => {
        mdwExistingHero = null;
        mdwRemoveHero = true;
        document.getElementById('mdwHeroImageInput').value = '';
        document.getElementById('mdwHeroPreviewWrap').style.display = 'none';
    });
    document.getElementById('mdwHeroImageInput')?.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            mdwRemoveHero = false;
            document.getElementById('mdwHeroPreviewImg').src = URL.createObjectURL(this.files[0]);
            document.getElementById('mdwHeroPreviewWrap').style.display = 'block';
        }
    });
    document.getElementById('mdwRemovePdfBtn')?.addEventListener('click', () => {
        mdwExistingPdf = null;
        mdwRemovePdf = true;
        document.getElementById('mdwManualPdfInput').value = '';
        document.getElementById('mdwPdfPreviewWrap').style.setProperty('display', 'none', 'important');
    });
    document.getElementById('mdwRemoveVideoFileBtn')?.addEventListener('click', () => {
        mdwExistingVideoFile = null;
        mdwRemoveVideoFile = true;
        document.getElementById('mdwVideoFileInput').value = '';
        document.getElementById('mdwVideoFilePreviewWrap').style.setProperty('display', 'none', 'important');
    });

    // Save all 5 steps
    document.getElementById('mdwSaveBtn')?.addEventListener('click', function() {
        const variantId = document.getElementById('mdwVariantId').value;
        if (!variantId) return;

        syncDetailSectionsFromDom();
        syncActiveSpecsFromDom();

        const fd = new FormData();
        // Step 1
        fd.append('display_price', document.getElementById('mdwDisplayPrice').value);
        fd.append('badge_label', document.getElementById('mdwBadgeLabel').value);
        fd.append('permit_label', document.getElementById('mdwPermitLabel').value);
        fd.append('tagline', document.getElementById('mdwTagline').value);
        fd.append('presentation_text', document.getElementById('mdwPresentationText').value);
        fd.append('cylindree', document.getElementById('mdwCylindree').value);
        fd.append('puissance', document.getElementById('mdwPuissance').value);
        fd.append('couple', document.getElementById('mdwCouple').value);
        fd.append('poids', document.getElementById('mdwPoids').value);

        const highlights = Array.from(document.querySelectorAll('.mdw-highlight-input'))
            .map(i => i.value.trim()).filter(Boolean);
        fd.append('highlights_json', JSON.stringify(highlights));

        const colors = Array.from(document.querySelectorAll('.mdw-color-row')).map(row => ({
            hex: row.querySelector('.mdw-color-hex')?.value || '#111111',
            name: row.querySelector('.mdw-color-name')?.value?.trim() || ''
        })).filter(c => c.name || c.hex);
        fd.append('colors_json', JSON.stringify(colors));

        // Step 2
        fd.append('enable_financing', document.getElementById('mdwEnableFinancing').checked ? '1' : '0');
        fd.append('financing_title', document.getElementById('mdwFinancingTitle').value);
        fd.append('financing_monthly_price', document.getElementById('mdwFinancingMonthly').value);
        fd.append('financing_duration', document.getElementById('mdwFinancingDuration').value);
        fd.append('financing_subtitle', document.getElementById('mdwFinancingSubtitle').value);
        fd.append('financing_note', document.getElementById('mdwFinancingNote').value);

        // Step 3
        fd.append('remove_hero_image', mdwRemoveHero ? '1' : '0');
        const heroFile = document.getElementById('mdwHeroImageInput').files[0];
        if (heroFile) fd.append('hero_image_file', heroFile);

        fd.append('existing_gallery_json', JSON.stringify(mdwExistingGallery));
        const galleryFiles = document.getElementById('mdwGalleryInput').files;
        for (let i = 0; i < galleryFiles.length; i++) {
            fd.append('gallery_files[]', galleryFiles[i]);
        }

        fd.append('video_url', document.getElementById('mdwVideoUrl').value);
        fd.append('remove_video_file', mdwRemoveVideoFile ? '1' : '0');
        const vidFile = document.getElementById('mdwVideoFileInput').files[0];
        if (vidFile) fd.append('video_file_upload', vidFile);

        fd.append('remove_manual_pdf', mdwRemovePdf ? '1' : '0');
        const pdfFile = document.getElementById('mdwManualPdfInput').files[0];
        if (pdfFile) fd.append('manual_pdf_file', pdfFile);

        // Step 4
        fd.append('detail_sections_json', JSON.stringify(mdwDetailSections));
        document.querySelectorAll('#mdwDetailSectionsList .mdw-sec-file').forEach(input => {
            const idx = input.dataset.idx;
            if (input.files && input.files[0]) {
                fd.append(`detail_images[${idx}]`, input.files[0]);
            }
        });

        // Step 5
        fd.append('specs_json', JSON.stringify(mdwSpecs));

        const saveBtn = this;
        const origHtml = saveBtn.innerHTML;
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>{{ __("Enregistrement...") }}';

        fetch(`/families/${variantId}/moto-details`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            },
            body: fd
        })
        .then(r => r.json())
        .then(data => {
            saveBtn.disabled = false;
            saveBtn.innerHTML = origHtml;
            if (data.success) {
                bootstrap.Modal.getInstance(document.getElementById('motoDetailsModal')).hide();
                if (typeof showNotification === 'function') {
                    showNotification(data.message, 'success');
                } else if (typeof show_toastr === 'function') {
                    show_toastr('Success', data.message, 'success');
                }
                if (typeof loadFamilies === 'function' && typeof currentModelId !== 'undefined' && currentModelId) {
                    loadFamilies(currentModelId);
                }
            } else {
                alert(data.message || '{{ __("Erreur lors de l\'enregistrement") }}');
            }
        })
        .catch(err => {
            saveBtn.disabled = false;
            saveBtn.innerHTML = origHtml;
            console.error(err);
            alert('{{ __("Erreur réseau lors de l\'enregistrement") }}');
        });
    });
})();
</script>
@endpush
