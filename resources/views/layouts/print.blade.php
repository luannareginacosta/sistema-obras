<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Impressão - SG-Obras</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        /* --- ESTILOS GERAIS (TELA) --- */
        body {
            background-color: #f8f9fa !important;
            color: #333;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            -webkit-print-color-adjust: exact;
        }

        .document-wrapper {
            background: #fff;
            max-width: 1000px;
            margin: 30px auto;
            padding: 40px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            border-radius: 8px;
        }

        /* --- ESTILOS ESPECÍFICOS DA TABELA CLEAN --- */
        .table-clean { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .table-clean th {
            background: #f1f1f1 !important;
            padding: 10px;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            border-bottom: 2px solid #333;
        }
        .table-clean td {
            padding: 10px;
            border-bottom: 1px solid #eee;
            font-size: 12px;
            vertical-align: top;
        }

        /* --- CONFIGURAÇÕES DE IMPRESSÃO --- */
        @media print {
            /* 1. Esconde absolutamente tudo que não for o conteúdo principal */
            nav, .sidebar, .header, .footer, .no-print, .btn, .breadcrumb {
                display: none !important;
            }

            /* 2. Reseta o corpo da página para ocupar 100% da folha */
            body {
                background-color: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .container-fluid {
                padding: 0 !important;
                margin: 0 !important;
            }

            /* 3. Remove sombras e centralização forçada do wrapper */
            .document-wrapper {
                box-shadow: none !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                padding: 0 !important;
            }

            /* 4. Configuração de margem da folha A4 */
            @page {
                size: portrait;
                margin: 1.5cm;
            }

            /* Evita quebras de linha estranhas no meio de uma obra */
            tr { page-break-inside: avoid; }
            thead { display: table-header-group; }
        }
    </style>
</head>
<body>



<div class="container-fluid">
    <div class="document-wrapper">
        @yield('content')
    </div>
</div>

</body>
</html>
