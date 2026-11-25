<div class="pay-modal si-bill-view-modal" id="si-bill-view-modal" hidden aria-hidden="true">
    <div class="pay-modal-backdrop js-close-bill-view"></div>
    <div class="pay-modal-dialog si-bill-view-dialog" role="dialog" aria-modal="true" aria-labelledby="si-bill-view-title">
        <div class="pay-modal-header">
            <h2 id="si-bill-view-title">Supplier Invoice</h2>
            <div class="si-bill-view-header-actions">
                <a class="btn-secondary btn-sm" id="si-bill-view-edit" href="#" target="_blank" rel="noopener">Open Full Page</a>
                <a class="btn-ghost btn-sm" id="si-bill-view-print" href="#" target="_blank" rel="noopener">Print</a>
                <button type="button" class="pay-modal-close js-close-bill-view" aria-label="Close">&times;</button>
            </div>
        </div>
        <div class="pay-modal-body si-bill-view-body" id="si-bill-view-body">
            <iframe
                id="si-bill-view-frame"
                class="si-bill-view-frame"
                title="Supplier invoice form"
                src="about:blank"
            ></iframe>
        </div>
    </div>
</div>
