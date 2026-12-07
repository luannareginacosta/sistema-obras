<style>
    .cg { max-width: 1100px; margin: 0 auto; padding: 28px 8px 48px; color: #172033; }
    .cg a { text-decoration: none; }
    .cg-topo { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 12px; margin-bottom: 28px; }
    .cg-topo h1 { margin: 0; font-size: 26px; font-weight: 600; color: #172033; }
    .cg-topo p { margin: 6px 0 0; font-size: 15px; color: #7a8497; }
    .cg-botao { display: inline-flex; align-items: center; gap: 6px; height: 40px; padding: 0 14px; border-radius: 8px; border: 1px solid #e6e9ef; background: #fff; color: #3b4558 !important; font-weight: 500; font-size: 14px; cursor: pointer; }
    .cg-botao:hover { border-color: #1f66e5; color: #1f66e5 !important; }
    .cg-barra { display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-end; justify-content: space-between; border-bottom: 1px solid #eceff4; margin-bottom: 8px; }
    .cg-abas { display: flex; flex-wrap: wrap; gap: 24px; }
    .cg-abas a { height: 42px; display: inline-flex; align-items: center; font-size: 15px; font-weight: 500; color: #8b95a8; border-bottom: 2px solid transparent; margin-bottom: -1px; }
    .cg-abas a:hover { color: #172033; }
    .cg-abas a.ativa { color: #172033; font-weight: 600; border-bottom-color: #1f66e5; }
    .cg-busca { flex: 0 1 320px; display: flex; align-items: center; gap: 8px; background: #f6f7f9; border-radius: 8px; padding: 0 12px; height: 38px; margin-bottom: 8px; }
    .cg-busca i { color: #9aa3b2; }
    .cg-busca input { border: 0; outline: 0; flex: 1; background: transparent; font-size: 14px; color: #172033; }
    .cg-tabela { width: 100%; border-collapse: collapse; font-size: 15px; }
    .cg-tabela th { padding: 12px 12px 10px; text-align: left; color: #9aa3b2; font-size: 12px; font-weight: 500; text-transform: uppercase; letter-spacing: .04em; }
    .cg-tabela th:first-child, .cg-tabela td:first-child { padding-left: 0; }
    .cg-tabela td { padding: 16px 12px; border-top: 1px solid #f0f2f5; vertical-align: middle; }
    .cg-tabela tr.cg-linha { cursor: pointer; }
    .cg-tabela tr.cg-linha:hover td { background: #fafbfc; }
    .cg-tabela tr.cg-linha:hover .cg-seta { color: #1f66e5; }
    .cg-nome { font-weight: 500; color: #172033 !important; }
    .cg-cinza { color: #8b95a8; }
    .cg-valor { text-align: right; font-variant-numeric: tabular-nums; color: #3b4558; white-space: nowrap; }
    .cg-seta { text-align: right; color: #c2c8d3; font-size: 18px; width: 24px; }
    .cg-ponto { display: inline-block; width: 7px; height: 7px; border-radius: 99px; margin-right: 8px; vertical-align: middle; }
    .cg-vazio { padding: 40px 0; text-align: center; color: #8b95a8; }
    .cg-paginas { margin-top: 20px; }
    .cg-voltar { display: inline-flex; align-items: center; gap: 6px; font-size: 14px; font-weight: 500; color: #7a8497 !important; }
    .cg-voltar:hover { color: #1f66e5 !important; }
    .cg-ficha-topo { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 24px; }
    .cg-cabeca { display: flex; flex-direction: column; gap: 28px; padding-bottom: 28px; border-bottom: 1px solid #eceff4; }
    .cg-cabeca small { font-size: 13px; font-weight: 600; color: #1f66e5; }
    .cg-cabeca h2 { margin: 4px 0; font-size: 26px; font-weight: 600; color: #172033; }
    .cg-cabeca p { margin: 0; font-size: 15px; color: #7a8497; }
    .cg-etapas { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 6px; }
    .cg-etapas div { display: flex; flex-direction: column; gap: 6px; font-size: 12px; line-height: 1.25; color: #8b95a8; }
    .cg-etapas span.b { height: 4px; border-radius: 99px; background: #e6ebf2; }
    .cg-etapas .feita { color: #172033; }
    .cg-etapas .feita span.b { background: #1f66e5; }
    .cg-etapas .atual { color: #172033; font-weight: 700; }
    .cg-etapas .atual span.b { background: #f4be4b; }
    .cg-numeros { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
    .cg-numeros span { display: block; font-size: 13px; color: #9aa3b2; }
    .cg-numeros strong { font-size: 22px; font-weight: 600; color: #172033; }
    .cg-historia > div { display: grid; grid-template-columns: minmax(160px, 260px) 1fr; gap: 16px; padding: 16px 0; border-bottom: 1px solid #f0f2f5; }
    .cg-historia > div:last-child { border-bottom: 0; }
    .cg-historia .pergunta { font-size: 14px; color: #9aa3b2; }
    .cg-historia .respostas { display: flex; flex-direction: column; gap: 6px; font-size: 15px; }
    .cg-historia .respostas a { font-weight: 500; color: #1f66e5; }
    .cg-historia .respostas a:hover { text-decoration: underline; }
    .cg-historia .falta { color: #9aa3b2; }
    @media (max-width: 760px) {
        .cg-historia > div { grid-template-columns: 1fr; gap: 4px; }
        .cg-numeros { grid-template-columns: 1fr; }
        .cg-etapas { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .cg-tabela .cg-esconde { display: none; }
    }
</style>
