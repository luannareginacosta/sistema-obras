<?php

namespace App\Models;

use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Obra extends Model
{
    use HasFactory;

    protected $table = 'obras';
    use MultiTenant; // Adicione esta linha

    protected $fillable = [
        'objeto',
        'VProjeto',
        'secretaria_id',
        'tipo_obra_id',
        'fonte_recurso_id',
        'convenio_id',
        'licitacao_id',
        'descricaorecurso',
        'situacao',
        'valor_estimado',
        'valor_contrato',
        'data_inicio',
        'data_fim',
        'observacao',
    ];

    /**
     * Eventos do Model
     * Sempre que uma obra for salva ou alterada, ela dispara o recálculo
     * nos registros "Pai" (Convênio e Licitação).
     */
    protected static function booted()
    {
        static::saved(function ($obra) {
            $obra->atualizarVinculosFinanceiros();
        });

        // REGRA DE EXCLUSÃO EM CASCATA
        static::deleting(function ($obra) {
            // 1. Apagar Endereços
            $obra->enderecos()->delete();

            // 2. Apagar Medições (e pagamentos de medições se houver relação)
            $obra->medicoes->each(function ($medicao) {
                // Se a medição tiver pagamentos, apague-os aqui ou no Model da Medição
                $medicao->delete();
            });

            // 3. Apagar Contratos vinculados diretamente à obra
            $obra->contratos()->delete();

            // 4. Apagar Arquivos (Banco e Disco Rígido)
            $obra->arquivos->each(function ($arquivo) {
                if (\Storage::disk('public')->exists($arquivo->caminho)) {
                    \Storage::disk('public')->delete($arquivo->caminho);
                }
                $arquivo->delete();
            });

            // 5. Apagar Demandas
            \App\Models\Demanda::where('vinculo_id', $obra->id)
                ->where('vinculo_tipo', 'obra')
                ->delete();

            // 6. Apagar Lances de Participantes
            $obra->lances()->delete();
        });

        static::deleted(function ($obra) {
            $obra->atualizarVinculosFinanceiros();
        });
    }
    protected $casts = [
        'data_inicio' => 'date', // ou 'datetime' se tiver hora
        'data_fim'    => 'date',
    ];
    /**
     * Lógica de Atualização Financeira
     * Soma o valor_estimado de todas as obras ligadas ao mesmo convênio/licitação
     */
    // No Model Obra.php
    public function atualizarVinculosFinanceiros(): void
    {
        // REMOVIDO: Bloco que atualizava o convenio_id

        // 2. Mantém apenas a Licitação (se você quiser que a licitação ainda some as obras)
        if ($this->licitacao_id) {
            $totalLicitacao = (float) self::where('licitacao_id', $this->licitacao_id)->sum('valor_estimado');
            $licitacao = $this->licitacao;
            if ($licitacao) {
                $licitacao->valor_estimado = $totalLicitacao;
                $licitacao->save();
            }
        }
    }
    // --- Relacionamentos ---
    public function ordensServico() {
        return $this->hasMany(OrdemServico::class);
    }
    public function secretaria()
    {
        return $this->belongsTo(Secretaria::class);
    }

    public function tipoObra()
    {
        return $this->belongsTo(TipoObra::class, 'tipo_obra_id');
    }


    public function fonteRecurso()
    {
        return $this->belongsTo(FonteRecurso::class);
    }

    public function demandas()
    {
        return $this->hasMany(\App\Models\Demanda::class, 'vinculo_id')
            ->where('vinculo_tipo', 'obra');
    }

    public function convenio()
    {
        return $this->belongsTo(Convenio::class);
    }

    public function licitacao()
    {
        return $this->belongsTo(Licitacao::class);
    }

    public function enderecos()
    {
        return $this->hasMany(Endereco::class);
    }

    public function enderecoPrincipal()
    {
        return $this->hasOne(Endereco::class)->where('principal', 1);
    }

    public function medicoes()
    {
        return $this->hasMany(Medicao::class);
    }

    public function contratos()
    {
        // Uma obra pode ter vários aditivos ou contratos ao longo do tempo
        return $this->hasMany(Contrato::class, 'obra_id')->orderBy('data_fim', 'desc');
    }

    public function lances()
    {
        return $this->hasMany(LanceParticipante::class, 'obra_id')->orderBy('classificacao');
    }

    public function vencedor()
    {
        // Atalho para pegar o primeiro colocado habilitado da obra
        return $this->hasOne(LanceParticipante::class, 'obra_id')
            ->where('habilitada', 1)
            ->where('classificacao', 1);
    }

    public function arquivos()
    {
        // Vincula usando o ID da obra e a tag 'Obra'
        return $this->hasMany(ArquivoProjeto::class, 'vinculo_id', 'id')
            ->where('tag', 'Obra');
    }

// No Model App\Models\Obra.php

    public function getStatusVisualAttribute()
    {
        return match ($this->situacao) {

            'Planejamento' => [
                'color' => '#6c757d', // cinza moderno
                'bg'    => '#f1f3f5',
                'icon'  => 'ti-helmet',
                'label' => 'Planejamento'
            ],

            'Licitando' => [
                'color' => '#0dcaf0', // azul suave moderno
                'bg'    => '#e7f8fc',
                'icon'  => 'ti-file-search',
                'label' => 'Licitação'
            ],

            'Em Execução' => [
                'color' => '#3b82f6', // azul moderno (tipo Tailwind)
                'bg'    => '#eaf2ff',
                'icon'  => 'ti-helmet',
                'label' => 'Em Execução'
            ],

            'Paralisada' => [
                'color' => '#ef4444', // vermelho elegante
                'bg'    => '#fdecec',
                'icon'  => 'ti-alert-triangle',
                'label' => 'Paralisada'
            ],

            'Concluída' => [
                'color' => '#22c55e', // verde moderno
                'bg'    => '#e9f9ef',
                'icon'  => 'ti-circle-check',
                'label' => 'Concluída'
            ],

            default => [
                'color' => '#495057',
                'bg'    => '#f8f9fa',
                'icon'  => 'ti-helmet',
                'label' => $this->situacao
            ],
        };
    }

    public function getStatusBadgeAttribute()
    {
        $s = $this->status_visual;

        return "
        <span style='
            display:inline-flex;
            align-items:center;
            gap:6px;
            padding:4px 10px;
            border-radius:20px;
            font-size:12px;
            font-weight:500;
            background:{$s['bg']};
            color:{$s['color']};
        '>
            <i class='{$s['icon']}' style='font-size:14px;'></i>
            {$s['label']}
        </span>
    ";
    }



}
