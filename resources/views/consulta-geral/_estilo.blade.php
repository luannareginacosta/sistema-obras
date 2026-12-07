<style>
    .cg-tipo { display: block; text-decoration: none; transition: transform .15s, box-shadow .15s; }
    .cg-tipo:hover { transform: translateY(-2px); box-shadow: 0 8px 18px rgba(15, 23, 42, .08) !important; }
    .cg-tipo.ativo { border-color: var(--bs-primary) !important; box-shadow: 0 0 0 2px rgba(13, 110, 253, .15) !important; }
    .cg-tipo .cg-icone { width: 46px; height: 46px; flex: 0 0 46px; }
    .cg-linha { cursor: pointer; }
    .cg-linha:hover td { background: #f8fafc; }
    .cg-ponto { display: inline-block; width: 8px; height: 8px; border-radius: 99px; margin-right: 6px; vertical-align: middle; }
    .cg-etapas { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 8px; }
    .cg-etapas div { display: flex; flex-direction: column; gap: 6px; font-size: 12px; line-height: 1.25; color: #94a3b8; }
    .cg-etapas span.b { height: 6px; border-radius: 99px; background: #e9eef5; }
    .cg-etapas .feita { color: #1e293b; }
    .cg-etapas .feita span.b { background: var(--bs-primary); }
    .cg-etapas .atual { color: #1e293b; font-weight: 700; }
    .cg-etapas .atual span.b { background: #f4be4b; }
    .cg-vinculo { display: grid; grid-template-columns: 240px minmax(0, 1fr); gap: 16px; padding: 16px 0; }
    .cg-vinculo + .cg-vinculo { border-top: 1px solid #f1f5f9; }
    .cg-vinculo-pergunta { font-size: 13px; font-weight: 700; text-transform: uppercase; color: #64748b; padding-top: 2px; }
    .cg-vinculo-itens { display: flex; flex-direction: column; gap: 8px; min-width: 0; }
    .cg-item { display: flex; justify-content: space-between; align-items: baseline; gap: 16px; }
    .cg-vinculo a:hover { text-decoration: underline !important; }
    @media (max-width: 760px) { .cg-etapas { grid-template-columns: repeat(3, minmax(0, 1fr)); } .cg-vinculo { grid-template-columns: 1fr; gap: 6px; } }
</style>
