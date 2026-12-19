<?php

namespace App\Models;

use App\Enums\StatusReserva;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Reserva extends Model
{
    use HasFactory;

    public const DEPARTAMENTOS = [
        'PSA' => 'PSA — Psicologia da Aprendizagem, do Desenvolvimento e da Personalidade',
        'PSC' => 'PSC — Psicologia Clínica',
        'PSE' => 'PSE — Psicologia Experimental',
        'PST' => 'PST — Psicologia Social e do Trabalho',
        'Direção' => 'Direção',
        'ATAC' => 'ATAC — Assistência Técnica Acadêmica',
        'ATAD' => 'ATAD — Assistência Técnica Administrativa',
        'Serviço de Graduação / CG' => 'Serviço de Graduação / CG',
        'Serviço de Pós-Graduação / CPG' => 'Serviço de Pós-Graduação / CPG',
        'Biblioteca' => 'Biblioteca Dante Moreira Leite',
        'CCEx' => 'CCEx — Comissão de Cultura e Extensão',
        'CPqI' => 'CPqI — Comissão de Pesquisa e Inovação',
        'CCInt' => 'CCInt — Comissão de Cooperação Internacional',
        'CIP' => 'CIP — Centro de Informática / Comunicação',
        'Corpo Discente / CAII / Coletivos' => 'Corpo Discente / CAII / Coletivos',
        'Outro' => 'Outro (especificar)',
    ];

    public const FINALIDADES = [
        'Evento acadêmico (congressos, seminários, colóquios, palestras, etc.)',
        'Defesa (doutorado, mestrado, livre-docência, qualificação)',
        'Aula / Disciplina / Atividade de Graduação ou Pós-Graduação',
        'Reunião institucional / Congregação / CTA',
        'Evento cultural / Recepção / Atividade estudantil',
        'Outro',
    ];

    public const RECURSOS = [
        'Microfones',
        'Projetor',
        'Flipchart',
        'Exibição de filmes, música ou Prezi (atenção para direitos autorais)',
        'Videoconferência / Participação remota (Meet/Zoom)',
    ];

    public const TIPOS_AUDIOVISUAL = [
        'transmissao' => 'Transmissão ao vivo (YouTube IPUSP)',
        'gravacao' => 'Gravação (sem transmissão ao vivo)',
        'transmissao_gravacao' => 'Transmissão ao vivo e Gravação (YouTube IPUSP)',
    ];

    protected $table = 'reservas';

    protected $fillable = [
        'protocolo',
        'user_id',
        'auditorio_id',
        'status',
        'responsavel_nome',
        'responsavel_nusp',
        'departamento',
        'departamento_outro',
        'telefone',
        'email_contato',
        'titulo',
        'finalidade',
        'finalidade_outro',
        'outra_instituicao',
        'outra_instituicao_nome',
        'inscricao_tipo',
        'pago_detalhes',
        'publico_estimado',
        'uso_vao_livre',
        'coffee_break',
        'recursos',
        'recursos_outros',
        'observacoes_horario',
        'programacao_path',
        'deseja_divulgacao',
        'possui_audiovisual',
        'tipo_audiovisual',
        'justificativa_transmissao',
        'descricao_youtube',
        'thumbnail_path',
        'outras_infos_youtube',
        'aceite_normas',
        'aceite_termos_imagem',
        'aceite_termos_em',
        'alertas_regra',
        'justificativa_excecao',
        'links_transmissao',
        'transmissao_link_excecao',
        'transmissao_excecao_motivo',
        'motivo_recusa',
        'observacao_equipe',
        'decidido_por',
        'decidido_em',
    ];

    protected $casts = [
        'status' => StatusReserva::class,
        'outra_instituicao' => 'boolean',
        'publico_estimado' => 'integer',
        'uso_vao_livre' => 'boolean',
        'coffee_break' => 'boolean',
        'recursos' => 'array',
        'deseja_divulgacao' => 'boolean',
        'possui_audiovisual' => 'boolean',
        'aceite_normas' => 'boolean',
        'aceite_termos_imagem' => 'boolean',
        'aceite_termos_em' => 'datetime',
        'alertas_regra' => 'array',
        'transmissao_link_excecao' => 'boolean',
        'decidido_em' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditorio(): BelongsTo
    {
        return $this->belongsTo(Auditorio::class);
    }

    public function decisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decidido_por');
    }

    public function horarios(): HasMany
    {
        return $this->hasMany(ReservaHorario::class)->orderBy('data')->orderBy('hora_inicio');
    }

    public function historicos(): HasMany
    {
        return $this->hasMany(ReservaHistorico::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function exigeLinkYoutube(): bool
    {
        return $this->possui_audiovisual
            && in_array($this->tipo_audiovisual, ['transmissao', 'transmissao_gravacao'], true);
    }

    public function departamentoExibicao(): string
    {
        if ($this->departamento === 'Outro' && filled($this->departamento_outro)) {
            return $this->departamento_outro;
        }

        return $this->departamento;
    }

    public function finalidadeExibicao(): string
    {
        if ($this->finalidade === 'Outro' && filled($this->finalidade_outro)) {
            return $this->finalidade_outro;
        }

        return $this->finalidade;
    }

    public function tipoAudiovisualExibicao(): string
    {
        if (!$this->possui_audiovisual) {
            return 'Não solicitada';
        }

        return self::TIPOS_AUDIOVISUAL[$this->tipo_audiovisual] ?? (string) $this->tipo_audiovisual;
    }

    public function inscricaoExibicao(): string
    {
        return match ($this->inscricao_tipo) {
            'gratuita' => 'Gratuita',
            'paga' => 'Paga',
            'sem_inscricao' => 'Não haverá inscrições',
            default => (string) $this->inscricao_tipo,
        };
    }

    /**
     * Extrai todas as URLs de YouTube configuradas (gerais ou por horário).
     *
     * @return list<string>
     */
    public function todosLinksYoutube(): array
    {
        $links = [];

        if (filled($this->links_transmissao)) {
            preg_match_all('#https?://[^\s<>"\']+#i', $this->links_transmissao, $matches);
            foreach ($matches[0] ?? [] as $url) {
                $links[] = rtrim($url, '.,;');
            }
        }

        foreach ($this->horarios as $horario) {
            if (filled($horario->link_transmissao)) {
                $links[] = trim($horario->link_transmissao);
            }
        }

        return array_values(array_unique($links));
    }

    public static function gerarProtocolo(?int $ano = null): string
    {
        $ano = $ano ?? (int) now()->format('Y');
        $prefixo = "AUD-{$ano}-";

        for ($tentativa = 0; $tentativa < 10; $tentativa++) {
            $seq = static::query()->where('protocolo', 'like', $prefixo . '%')->count() + 1 + $tentativa;
            $candidato = sprintf('%s%04d', $prefixo, $seq);
            if (!static::query()->where('protocolo', $candidato)->exists()) {
                return $candidato;
            }
        }

        return $prefixo . strtoupper(Str::random(6));
    }
}
