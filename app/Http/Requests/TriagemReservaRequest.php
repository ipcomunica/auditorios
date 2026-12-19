<?php

namespace App\Http\Requests;

use App\Models\Reserva;
use App\Services\ValidacaoReservaService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TriagemReservaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $reserva = $this->route('reserva');

        return $this->user() !== null && $this->user()->can('triar', $reserva);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'acao' => ['required', Rule::in(['confirmar', 'pendente', 'recusar', 'cancelar'])],
            'observacao_equipe' => ['nullable', 'string', 'max:3000'],
            'motivo_recusa' => ['nullable', 'required_if:acao,recusar', 'string', 'max:2000'],
            'links_transmissao' => ['nullable', 'string', 'max:2000'],
            'horarios_links' => ['nullable', 'array'],
            'horarios_links.*' => ['nullable', 'url', 'max:255'],
            'transmissao_link_excecao' => ['nullable', 'boolean'],
            'transmissao_excecao_motivo' => ['nullable', 'required_if:transmissao_link_excecao,1', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo_recusa.required_if' => 'Informe o motivo da recusa para enviar ao solicitante.',
            'transmissao_excecao_motivo.required_if' => 'Informe o motivo da exceção ao dispensar o link prévio do YouTube.',
            'horarios_links.*.url' => 'Informe uma URL válida (iniciando com https://) para o link da transmissão.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->input('acao') !== 'confirmar') {
                return;
            }

            /** @var Reserva $reserva */
            $reserva = $this->route('reserva');
            $reserva->loadMissing('horarios');

            /** @var ValidacaoReservaService $validacao */
            $validacao = app(ValidacaoReservaService::class);

            // 1. Trava obrigatória do link do YouTube para reservas com transmissão
            if ($reserva->exigeLinkYoutube()) {
                $linksHorarios = $this->input('horarios_links', []);
                $temYoutube = $validacao->contemUrlYoutube(
                    $this->input('links_transmissao'),
                    is_array($linksHorarios) ? $linksHorarios : []
                );

                if (!$temYoutube && !$this->boolean('transmissao_link_excecao')) {
                    $validator->errors()->add(
                        'links_transmissao',
                        'Esta reserva solicita transmissão ao vivo: informe ao menos um link válido do YouTube antes de confirmar (ou marque a exceção justificada para canal externo / link gerado no dia).'
                    );
                }
            }

            // 2. Checagem de conflito com outra reserva já confirmada no mesmo auditório
            $slots = $reserva->horarios->map(fn ($h) => [
                'data' => $h->data->toDateString(),
                'hora_inicio' => $h->hora_inicio,
                'hora_fim' => $h->hora_fim,
            ])->all();

            $conflitos = $validacao->conflitosConfirmados($reserva->auditorio_id, $slots, $reserva->id);
            if ($conflitos->isNotEmpty()) {
                $resumo = $conflitos->map(
                    fn ($h) => $h->resumoFormatado() . ' (' . $h->reserva->protocolo . ')'
                )->implode(', ');

                $validator->errors()->add(
                    'acao',
                    "Não é possível confirmar: já existe outra reserva CONFIRMADA neste auditório e horário ({$resumo})."
                );
            }
        });
    }
}
