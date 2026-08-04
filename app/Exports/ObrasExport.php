<?php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ObrasExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithEvents
{
    protected $dados;
    protected $colunas;
    protected $titulo;

    public function __construct($dados, array $colunas, ?string $titulo = null)
    {
        $this->dados = $dados;
        $this->colunas = $colunas;
        $this->titulo = $titulo;
    }

    public function collection()
    {
        return $this->dados;
    }

    public function headings(): array
    {
        if ($this->titulo) {
            return [
                [$this->titulo],
                array_values($this->colunas),
            ];
        }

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
        if ($this->titulo) {
            return [
                1 => ['font' => ['bold' => true, 'size' => 14]],
                2 => ['font' => ['bold' => true]],
            ];
        }

        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    public function registerEvents(): array
    {
        if (!$this->titulo) {
            return [];
        }

        return [
            AfterSheet::class => function (AfterSheet $event) {
                $ultimaColuna = $event->sheet->getDelegate()->getHighestColumn();
                $event->sheet->mergeCells("A1:{$ultimaColuna}1");
                $event->sheet->getStyle('A1')->getAlignment()->setHorizontal('center');
                $event->sheet->freezePane('A3');
                $event->sheet->getDelegate()->setAutoFilter("A2:{$ultimaColuna}2");
            },
        ];
    }
}
