<?php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ObrasExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $dados;
    protected $colunas;

    public function __construct($dados, array $colunas)
    {
        $this->dados = $dados;
        $this->colunas = $colunas;
    }

    public function collection()
    {
        return $this->dados;
    }

    public function headings(): array
    {
        // Pega os nomes amigáveis (Ex: 'Objeto', 'Valor Contratado')
        return array_values($this->colunas);
    }

    public function map($item): array
    {
        $linha = [];
        // Percorre as chaves que você definiu no Controller
        foreach (array_keys($this->colunas) as $chave) {
            $linha[] = $item->{$chave} ?? '';
        }
        return $linha;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Deixa o cabeçalho em negrito
            1 => ['font' => ['bold' => true]],
        ];
    }
}
