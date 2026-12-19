<?php

namespace App\Http\Requests;

use App\Models\Reserva;
use App\Services\ValidacaoReservaService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreReservaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'aceite_normas' => ['accepted'],
            'responsavel_nome' => ['required', 'string', 'max:180'],
            'responsavel_nusp' => ['required', 'string', 'max:30'],
            'departamento' => ['required', 'string', Rule::in(array_keys(Reserva::DEPARTAMENTOS))],
            'departamento_outro' => ['nullable', 'required_if:departamento,Outro', 'string', 'max:180'],
            'telefone' => ['required', 'string', 'max:50'],
            'email_contato' => ['required', 'email', 'max:180'],

            'auditorio_id' => ['required', 'integer', Rule::exists('auditorios', 'id')->where('ativo', true)],
            'horarios' => ['required', 'array', 'min:1', 'max:60'],
            'horarios.*.data' => ['required', 'date', 'after_or_equal:today'],
            'horarios.*.hora_inicio' => ['required', 'date_format:H:i'],
            'horarios.*.hora_fim' => ['required', 'date_format:H:i', 'after:horarios.*.hora_inicio'],
            'observacoes_horario' => ['nullable', 'string', 'max:2000'],

            'titulo' => ['required', 'string', 'max:255'],
            'finalidade' => ['required', 'string', Rule::in(Reserva::FINALIDADES)],
            'finalidade_outro' => ['nullable', 'required_if:finalidade,Outro', 'string', 'max:180'],
            'outra_instituicao' => ['nullable', 'boolean'],
            'outra_instituicao_nome' => ['nullable', 'required_if:outra_instituicao,1', 'string', 'max:255'],
            'inscricao_tipo' => ['required', Rule::in(['gratuita', 'paga', 'sem_inscricao'])],
            'pago_detalhes' => ['nullable', 'required_if:inscricao_tipo,paga', 'string', 'max:2000'],
            'publico_estimado' => ['required', 'integer', 'min:1', 'max:2000'],
            'uso_vao_livre' => ['nullable', 'boolean'],
            'coffee_break' => ['nullable', 'boolean'],
            'recursos' => ['nullable', 'array'],
            'recursos.*' => ['string', Rule::in(Reserva::RECURSOS)],
            'recursos_outros' => ['nullable', 'string', 'max:255'],
            'programacao' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'deseja_divulgacao' => ['nullable', 'boolean'],

            'possui_audiovisual' => ['nullable', 'boolean'],
            'tipo_audiovisual' => ['nullable', 'required_if:possui_audiovisual,1', Rule::in(array_keys(Reserva::TIPOS_AUDIOVISUAL))],
            'justificativa_transmissao' => ['nullable', 'required_if:possui_audiovisual,1', 'string', 'max:3000'],
            'descricao_youtube' => ['nullable', 'string', 'max:5000'],
            'thumbnail' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'outras_infos_youtube' => ['nullable', 'string', 'max:2000'],
            'aceite_termos_imagem' => ['accepted_if:possui_audiovisual,1'],

            'confirmar_envio_com_recusa' => ['nullable', 'boolean'],
            'justificativa_excecao' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'aceite_normas.accepted' => 'Você precisa declarar ciência das normas de uso dos auditórios.',
            'aceite_termos_imagem.accepted_if' => 'Para transmissão ou gravação, é obrigatório aceitar a responsabilidade pelos Termos de Cessão de Imagem.',
            'horarios.required' => 'Informe pelo menos uma data e horário para o evento.',
            'horarios.*.data.after_or_equal' => 'Não é permitido solicitar datas no passado.',
            'horarios.*.hora_fim.after' => 'O horário de término deve ser posterior ao horário de início.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var ValidacaoReservaService $validacao */
            $validacao = app(ValidacaoReservaService::class);
            $horarios = $validacao->normalizarHorarios($this->input('horarios', []));

            // 1. Checa sobreposição interna entre linhas da própria solicitação
            for ($i = 0; $i < count($horarios); $i++) {
                for ($j = $i + 1; $j < count($horarios); $j++) {
                    if (
                        $horarios[$i]['data'] === $horarios[$j]['data']
                        && $horarios[$i]['hora_inicio'] < $horarios[$j]['hora_fim']
                        && $horarios[$i]['hora_fim'] > $horarios[$j]['hora_inicio']
                    ) {
                        $validator->errors()->add(
                            'horarios',
                            'Há horários sobrepostos na própria solicitação em ' . date('d/m/Y', strtotime($horarios[$i]['data'])) . '.'
                        );

                        return;
                    }
                }
            }

            // 2. Bloqueio rígido de conflito com reservas já CONFIRMADAS
            $conflitos = $validacao->conflitosConfirmados((int) $this->input('auditorio_id'), $horarios);
            if ($conflitos->isNotEmpty()) {
                $resumo = $conflitos->map(
                    fn ($h) => $h->resumoFormatado() . ' (' . $h->reserva->protocolo . ')'
                )->implode(', ');

                $validator->errors()->add(
                    'horarios',
                    "Este auditório já possui reserva CONFIRMADA em horário coincidente: {$resumo}. Escolha outra data/horário ou auditório."
                );
            }
        });
    }
}
