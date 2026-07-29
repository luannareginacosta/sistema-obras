<div class="modal fade" id="modalNovoConvenio" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Novo Convênio</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Número do Convênio *</label>
                    <input type="text" id="m_conv_numero" class="form-control" placeholder="Ex: 123/2026">
                </div>
                <div class="mb-3">
                    <label class="form-label">Objeto do Convênio *</label>
                    <input type="text" id="m_conv_objeto" class="form-control" placeholder="Descreva o objeto...">
                </div>
                <div class="mb-3">
                    <label class="form-label">Contrapartida (R$)</label>
                    <input type="number" id="m_conv_contrapartida" class="form-control" step="0.01" value="0.00">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" onclick="salvarConvenioRapido()">Salvar e Vincular</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalNovaLicitacao" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nova Licitação</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nº do Processo / Licitação *</label>
                    <input type="text" id="m_lic_numero" class="form-control" placeholder="Ex: 2026.001-PE">
                </div>
                <div class="mb-3">
                    <label class="form-label">Objeto da Licitação *</label>
                    <input type="text" id="m_lic_objeto" class="form-control" placeholder="Descreva o objeto da licitação...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" onclick="salvarLicitacaoRapida()">Salvar e Vincular</button>
            </div>
        </div>
    </div>
</div>
