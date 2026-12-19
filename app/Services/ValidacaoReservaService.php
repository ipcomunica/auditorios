<?php

namespace App\Services;

use App\Enums\StatusReserva;
use App\Models\Auditorio;
use App\Models\Configuracao;
use App\Models\Feriado;
use App\Models\ReservaHorario;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ValidacaoReservaService
{
    public static function normalizarHora(string $hora): string
    {
        $limpa = trim($hora);
        if (strlen($limpa) === 5) {
            return $limpa . ':00';
        }

        return substr($limpa, 0, 8);
    }

    /**
     * Normaliza lista de horários para [data => Y-m-d, hora_inicio => H:i:s, hora_fim => H:i:s].
     *
     * @param  array<int, array<string, mixed>>  $horarios
     * @return array<int, array{data: string, hora_inicio: string, hora_fim: string, link_transmissao: ?string}>
     */
    public function normalizarHorarios(array $horarios): array
    {
        $lista = [];
        foreach ($horarios as $h) {
            if (empty($h['data']) || empty($h['hora_inicio']) || empty($h['hora_fim'])) {
                continue;
            }
            $lista[] = [
                'data' => Carbon::parse($h['data'])->toDateString(),
                'hora_inicio' => self::normalizarHora((string) $h['hora_inicio']),
                'hora_fim' => self::normalizarHora((string) $h['hora_fim']),
                'link_transmissao' => isset($h['link_transmissao']) && trim((string) $h['link_transmissao']) !== ''
                    ? trim((string) $h['link_transmissao'])
                    : null,
            ];
        }

        usort($lista, fn (array $a, array $b) => [$a['data'], $a['hora_inicio']] <=> [$b['data'], $b['hora_inicio']]);

        return $lista;
    }

    /**
     * Retorna horários de reservas já CONFIRMADAS que sobrepõem os horários informados no mesmo auditório.
     *
     * @param  array<int, array{data: string, hora_inicio: string, hora_fim: string}>  $horarios
     * @return Collection<int, ReservaHorario>
     */
    public function conflitosConfirmados(int $auditorioId, array $horarios, ?int $ignorarReservaId = null, bool $bloquearParaUpdate = false): Collection
    {
        return $this->buscarConflitos(
            $auditorioId,
            $horarios,
            [StatusReserva::Confirmada->value],
            $ignorarReservaId,
            $bloquearParaUpdate
        );
    }

    /**
     * Retorna horários de outras PRÉ-RESERVAS / PENDENTES que sobrepõem os horários informados no mesmo auditório.
     *
     * @param  array<int, array{data: string, hora_inicio: string, hora_fim: string}>  $horarios
     * @return Collection<int, ReservaHorario>
     */
    public function conflitosPreReservas(int $auditorioId, array $horarios, ?int $ignorarReservaId = null): Collection
    {
        return $this->buscarConflitos(
            $auditorioId,
            $horarios,
            [StatusReserva::PreReserva->value, StatusReserva::Pendente->value],
            $ignorarReservaId,
            false
        );
    }

    /**
     * Avalia regras suaves (antecedência, fim de semana, feriado, horário 08h-18h, lotação).
     * Retorna lista de violações legíveis; se vazia, a reserva cumpre todas as normas.
     *
     * @param  array<int, array{data: string, hora_inicio: string, hora_fim: string}>  $horarios
     * @return list<string>
     */
    public function avaliarRegrasSuaves(
        Auditorio $auditorio,
        array $horarios,
        int $publicoEstimado,
        ?Carbon $agora = null
    ): array {
        $horarios = $this->normalizarHorarios($horarios);
        if ($horarios === []) {
            return [];
        }

        $hoje = ($agora ?? now())->copy()->startOfDay();
        $minDias = Configuracao::inteiro('antecedencia_minima_dias', 8);
        $maxDias = Configuracao::inteiro('antecedencia_maxima_dias', 365);
        $horaAbertura = self::normalizarHora(Configuracao::valor('hora_abertura', '08:00'));
        $horaFechamento = self::normalizarHora(Configuracao::valor('hora_fechamento', '18:00'));

        $datas = array_values(array_unique(array_column($horarios, 'data')));
        $feriados = Feriado::query()
            ->where(function ($q) use ($datas) {
                foreach ($datas as $d) {
                    $q->orWhereDate('data', $d);
                }
            })
            ->get()
            ->keyBy(fn (Feriado $f) => $f->data->toDateString());

        $alertas = [];
        $alertaMinimoRegistrado = false;
        $alertaMaximoRegistrado = false;

        foreach ($horarios as $slot) {
            $dataSlot = Carbon::parse($slot['data'])->startOfDay();
            $diffDias = (int) $hoje->diffInDays($dataSlot, false);
            $dataFmt = $dataSlot->format('d/m/Y');

            if (!$alertaMinimoRegistrado && $diffDias < $minDias) {
                $alertas[] = "Antecedência inferior ao mínimo de {$minDias} dias (data {$dataFmt}, faltam {$diffDias} dia(s)).";
                $alertaMinimoRegistrado = true;
            }

            if (!$alertaMaximoRegistrado && $diffDias > $maxDias) {
                $alertas[] = "Antecedência superior ao limite de {$maxDias} dias (data {$dataFmt}).";
                $alertaMaximoRegistrado = true;
            }

            if ($dataSlot->isWeekend()) {
                $diaSemana = $dataSlot->isSaturday() ? 'sábado' : 'domingo';
                $alertas[] = "A data {$dataFmt} cai em fim de semana ({$diaSemana}).";
            }

            if ($feriados->has($slot['data'])) {
                $descFeriado = $feriados->get($slot['data'])->descricao;
                $alertas[] = "A data {$dataFmt} é feriado/recesso cadastrado ({$descFeriado}).";
            }

            if ($slot['hora_inicio'] < $horaAbertura || $slot['hora_fim'] > $horaFechamento) {
                $ab = substr($horaAbertura, 0, 5);
                $fe = substr($horaFechamento, 0, 5);
                $ini = substr($slot['hora_inicio'], 0, 5);
                $fim = substr($slot['hora_fim'], 0, 5);
                $alertas[] = "Horário {$ini}–{$fim} em {$dataFmt} fora do expediente regular ({$ab} às {$fe}).";
            }
        }

        if ($publicoEstimado > $auditorio->capacidade) {
            $alertas[] = "Público estimado ({$publicoEstimado} pessoas) excede a lotação do auditório {$auditorio->nome} ({$auditorio->capacidade} lugares).";
        }

        return array_values(array_unique($alertas));
    }

    /**
     * Verifica se há ao menos uma URL válida do YouTube nos textos/links informados.
     *
     * @param  array<int|string, ?string>  $linksPorHorario
     */
    public function contemUrlYoutube(?string $linksGerais, array $linksPorHorario = []): bool
    {
        $padrao = '#https?://(?:www\.|m\.|studio\.)?(?:youtube\.com|youtu\.be)/\S+#i';

        if (filled($linksGerais) && preg_match($padrao, $linksGerais) === 1) {
            return true;
        }

        foreach ($linksPorHorario as $link) {
            if (filled($link) && preg_match($padrao, (string) $link) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{data: string, hora_inicio: string, hora_fim: string}>  $horarios
     * @param  list<string>  $statuses
     * @return Collection<int, ReservaHorario>
     */
    private function buscarConflitos(
        int $auditorioId,
        array $horarios,
        array $statuses,
        ?int $ignorarReservaId,
        bool $bloquearParaUpdate
    ): Collection {
        $horarios = $this->normalizarHorarios($horarios);
        if ($horarios === []) {
            return collect();
        }

        $query = ReservaHorario::query()
            ->with('reserva')
            ->whereHas('reserva', function ($q) use ($auditorioId, $statuses, $ignorarReservaId) {
                $q->where('auditorio_id', $auditorioId)
                    ->whereIn('status', $statuses);
                if ($ignorarReservaId !== null) {
                    $q->where('id', '!=', $ignorarReservaId);
                }
            })
            ->where(function ($q) use ($horarios) {
                foreach ($horarios as $slot) {
                    $q->orWhere(function ($sub) use ($slot) {
                        $sub->whereDate('data', $slot['data'])
                            ->where('hora_inicio', '<', $slot['hora_fim'])
                            ->where('hora_fim', '>', $slot['hora_inicio']);
                    });
                }
            })
            ->orderBy('data')
            ->orderBy('hora_inicio');

        if ($bloquearParaUpdate) {
            $query->lockForUpdate();
        }

        return $query->get();
    }
}
