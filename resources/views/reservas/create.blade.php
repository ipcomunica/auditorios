@extends('laravel-usp-theme::master')

@section('title', 'Nova Reserva de Auditório — ' . config('app.name'))

@section('content')
@php
    $horariosOld = old('horarios', [['data' => '', 'hora_inicio' => '09:00', 'hora_fim' => '12:00']]);
    $alertasConfirmacao = session('alertas_confirmacao', []);
    $auditorioSelecionadoId = (int) old('auditorio_id', 0);
@endphp

<div class="container py-3" style="max-width: 920px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0"><i class="fas fa-plus-circle text-primary"></i> Nova Solicitação de Reserva de Auditório</h1>
        <a href="{{ route('reservas.index') }}" class="btn btn-sm btn-outline-secondary">Minhas Reservas</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Corrija os pontos abaixo antes de continuar:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('reservas.store') }}" enctype="multipart/form-data" id="form-reserva">
        @csrf

        @if (!empty($alertasConfirmacao))
            <div class="alert alert-warning border-danger shadow-sm">
                <h2 class="h5 text-danger mb-2">
                    <i class="fas fa-exclamation-triangle"></i>
                    Atenção: requisitos não atendidos (Recusa Automática)
                </h2>
                <p class="mb-2">
                    Sua solicitação não cumpre um ou mais requisitos das normas vigentes e, caso enviada,
                    será registrada como <strong>Recusada Automaticamente</strong> (dependendo de autorização excepcional do setor):
                </p>
                <ul class="mb-3">
                    @foreach ($alertasConfirmacao as $alerta)
                        <li><strong>{{ $alerta }}</strong></li>
                    @endforeach
                </ul>

                <div class="form-group">
                    <label for="justificativa_excecao" class="font-weight-bold">
                        Justificativa / informação de autorização prévia (opcional):
                    </label>
                    <textarea name="justificativa_excecao" id="justificativa_excecao" rows="2" class="form-control"
                        placeholder="Ex.: Já alinhado com a Direção / coordenação do setor...">{{ old('justificativa_excecao') }}</textarea>
                </div>

                <div class="custom-control custom-checkbox mb-3">
                    <input type="checkbox" class="custom-control-input" id="confirmar_envio_com_recusa"
                           name="confirmar_envio_com_recusa" value="1" checked>
                    <label class="custom-control-label font-weight-bold text-danger" for="confirmar_envio_com_recusa">
                        Estou ciente de que esta solicitação será registrada como Recusada Automaticamente e desejo enviar assim mesmo.
                    </label>
                </div>

                <p class="small text-muted mb-2">
                    <i class="fas fa-info-circle"></i> Se você havia selecionado arquivos (programação ou thumbnail), anexe-os novamente antes de clicar em enviar.
                </p>

                <button type="submit" class="btn btn-danger btn-submit-reserva">
                    <i class="fas fa-paper-plane"></i> Enviar assim mesmo (Recusa Automática)
                </button>
            </div>
        @endif

        {{-- SEÇÃO 1: NORMAS E RESPONSÁVEL --}}
        <div class="card shadow-sm mb-3">
            <div class="card-header font-weight-bold bg-light">1. Normas e Dados do Responsável</div>
            <div class="card-body">
                <div class="alert alert-info small">
                    <strong>Resumo das normas:</strong>
                    antecedência mínima de <strong>10 dias</strong>; horário regular de segunda a sexta-feira, das
                    <strong>{{ $horaAbertura }}</strong> às <strong>{{ $horaFechamento }}</strong> (exceto feriados e recessos);
                    cancelamentos devem ser comunicados com pelo menos 24 horas de antecedência;
                    para transmissão/gravação, o solicitante é responsável pela coleta dos Termos de Cessão de Imagem.
                    <div class="mt-2">
                        <a href="https://www.ip.usp.br/site/auditorios/" target="_blank" rel="noopener" class="font-weight-bold">
                            <i class="fas fa-external-link-alt"></i> Consultar normas completas e Portaria vigente no site do IPUSP
                        </a>
                    </div>
                </div>

                <div class="custom-control custom-checkbox mb-3">
                    <input type="checkbox" class="custom-control-input" id="aceite_normas" name="aceite_normas" value="1" @checked(old('aceite_normas')) required>
                    <label class="custom-control-label font-weight-bold" for="aceite_normas">
                        Declaro que li e estou de acordo com as normas de uso dos auditórios do IPUSP. *
                    </label>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="responsavel_nome">Nome completo do responsável pela reserva *</label>
                        <input type="text" name="responsavel_nome" id="responsavel_nome" class="form-control"
                               value="{{ old('responsavel_nome', Auth::user()->name) }}" required>
                        <small class="form-text text-muted">Se estiver reservando em nome de um docente/chefia, informe o nome do responsável.</small>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="responsavel_nusp">Número USP *</label>
                        <input type="text" name="responsavel_nusp" id="responsavel_nusp" class="form-control"
                               value="{{ old('responsavel_nusp', Auth::user()->codpes) }}" required>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="telefone">Telefone / WhatsApp *</label>
                        <input type="text" name="telefone" id="telefone" class="form-control"
                               value="{{ old('telefone') }}" placeholder="(11) 99999-9999" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="email_contato">E-mail de contato (receberá confirmações e termos) *</label>
                        <input type="email" name="email_contato" id="email_contato" class="form-control"
                               value="{{ old('email_contato', Auth::user()->email) }}" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="departamento">Departamento / Setor *</label>
                        <select name="departamento" id="departamento" class="form-control" required>
                            <option value="">Selecione...</option>
                            @foreach ($departamentos as $chave => $rotulo)
                                <option value="{{ $chave }}" @selected(old('departamento') === $chave)>{{ $rotulo }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group d-none mb-0" id="grupo-departamento-outro">
                    <label for="departamento_outro">Especifique o departamento / coletivo / órgão *</label>
                    <input type="text" name="departamento_outro" id="departamento_outro" class="form-control"
                           value="{{ old('departamento_outro') }}">
                </div>
            </div>
        </div>

        {{-- SEÇÃO 2: ESCOLHA DO AUDITÓRIO E DATAS/HORÁRIOS --}}
        <div class="card shadow-sm mb-3">
            <div class="card-header font-weight-bold bg-light">2. Auditório, Datas e Horários</div>
            <div class="card-body">
                <div class="form-group mb-0">
                    <label for="auditorio_id" class="font-weight-bold">Selecione o Auditório *</label>
                    <select name="auditorio_id" id="auditorio_id" class="form-control" required>
                        <option value="">Selecione o auditório para continuar...</option>
                        @foreach ($auditorios as $auditorio)
                            <option value="{{ $auditorio->id }}"
                                    data-nome="{{ $auditorio->nome }}"
                                    data-capacidade="{{ $auditorio->capacidade }}"
                                    data-tem-vao-livre="{{ $auditorio->tem_vao_livre ? '1' : '0' }}"
                                    data-tem-copa="{{ $auditorio->tem_copa ? '1' : '0' }}"
                                    @selected($auditorioSelecionadoId === $auditorio->id)>
                                {{ $auditorio->nome }} — {{ $auditorio->bloco }} (Lotação: {{ $auditorio->capacidade }} lugares)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="aviso-selecione-auditorio" class="alert alert-light border text-muted small mt-3 mb-0 {{ $auditorioSelecionadoId > 0 ? 'd-none' : '' }}">
                    <i class="fas fa-arrow-up text-primary"></i>
                    Escolha um auditório acima para liberar os campos de datas, horários, recursos disponíveis e transmissão.
                </div>

                <div id="bloco-horarios" class="mt-3 pt-3 border-top {{ $auditorioSelecionadoId > 0 ? '' : 'd-none' }}">
                    <label class="font-weight-bold">Datas e horários do evento *</label>
                    <div id="lista-horarios">
                        @foreach ($horariosOld as $idx => $h)
                            <div class="form-row align-items-end mb-2 linha-horario">
                                <div class="col-md-4 mb-2 mb-md-0">
                                    <label class="small mb-0">Data</label>
                                    <input type="date" name="horarios[{{ $idx }}][data]" class="form-control form-control-sm"
                                           value="{{ $h['data'] ?? '' }}" required>
                                </div>
                                <div class="col-md-3 mb-2 mb-md-0">
                                    <label class="small mb-0">Início</label>
                                    <input type="time" name="horarios[{{ $idx }}][hora_inicio]" class="form-control form-control-sm"
                                           value="{{ $h['hora_inicio'] ?? '09:00' }}" required>
                                </div>
                                <div class="col-md-3 mb-2 mb-md-0">
                                    <label class="small mb-0">Término</label>
                                    <input type="time" name="horarios[{{ $idx }}][hora_fim]" class="form-control form-control-sm"
                                           value="{{ $h['hora_fim'] ?? '12:00' }}" required>
                                </div>
                                <div class="col-md-2">
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-block btn-remover-horario" title="Remover esta data">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex flex-wrap align-items-center mt-2 mb-3">
                        <button type="button" id="btn-add-horario" class="btn btn-sm btn-outline-success mr-2 mb-1">
                            <i class="fas fa-plus"></i> Adicionar outra data/horário
                        </button>
                        <button type="button" id="btn-toggle-gerador" class="btn btn-sm btn-link text-primary p-0 mb-1"
                                aria-expanded="false" aria-controls="collapse-gerador-dias">
                            <i class="fas fa-calendar-week"></i> Deseja gerar vários dias seguidos? (Ex.: Semana de Psicologia)
                        </button>
                    </div>

                    {{-- Atalho recolhido por padrão --}}
                    <div id="collapse-gerador-dias" class="d-none border rounded p-3 mb-3 bg-light">
                        <div class="small font-weight-bold mb-2">
                            <i class="fas fa-magic text-primary"></i> Gerar dias úteis em sequência (pula sábados e domingos automaticamente)
                        </div>
                        <div class="form-row align-items-end">
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="small mb-0">Data inicial</label>
                                <input type="date" id="gen-inicio" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="small mb-0">Data final</label>
                                <input type="date" id="gen-fim" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-2 mb-2 mb-md-0">
                                <label class="small mb-0">Início</label>
                                <input type="time" id="gen-hi" class="form-control form-control-sm" value="08:00">
                            </div>
                            <div class="col-md-2 mb-2 mb-md-0">
                                <label class="small mb-0">Término</label>
                                <input type="time" id="gen-hf" class="form-control form-control-sm" value="18:00">
                            </div>
                            <div class="col-md-2">
                                <button type="button" id="btn-gerar-periodo" class="btn btn-sm btn-primary btn-block">
                                    Gerar dias
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="observacoes_horario">Intervalos (almoço, montagem) ou observações de horário</label>
                        <textarea name="observacoes_horario" id="observacoes_horario" rows="2" class="form-control"
                                  placeholder="Ex.: Intervalo de almoço das 12h às 13h30...">{{ old('observacoes_horario') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- BLOCOS CONDICIONAIS: EXIBIDOS SOMENTE APÓS SELECIONAR O AUDITÓRIO --}}
        <div id="bloco-pos-auditorio" class="{{ $auditorioSelecionadoId > 0 ? '' : 'd-none' }}">

            {{-- SEÇÃO 3: DETALHES DO EVENTO E RECURSOS --}}
            <div class="card shadow-sm mb-3">
                <div class="card-header font-weight-bold bg-light">3. Detalhes do Evento e Recursos</div>
                <div class="card-body">
                    {{-- 3.1 Identificação --}}
                    <div class="form-group">
                        <label for="titulo" class="font-weight-bold">Título do evento *</label>
                        <input type="text" name="titulo" id="titulo" class="form-control" value="{{ old('titulo') }}" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-8">
                            <label for="finalidade">Finalidade *</label>
                            <select name="finalidade" id="finalidade" class="form-control" required>
                                <option value="">Selecione...</option>
                                @foreach ($finalidades as $fin)
                                    <option value="{{ $fin }}" @selected(old('finalidade') === $fin)>{{ $fin }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="publico_estimado">Público estimado (nº de pessoas) *</label>
                            <input type="number" name="publico_estimado" id="publico_estimado" min="1" max="2000"
                                   class="form-control" value="{{ old('publico_estimado') }}" required>
                            <small id="helper-lotacao" class="form-text text-muted"></small>
                        </div>
                    </div>

                    <div class="form-group d-none" id="grupo-finalidade-outro">
                        <label for="finalidade_outro">Especifique a finalidade *</label>
                        <input type="text" name="finalidade_outro" id="finalidade_outro" class="form-control" value="{{ old('finalidade_outro') }}">
                    </div>

                    <hr class="my-3">

                    {{-- 3.2 Parceria e Inscrições (blocos próprios, sem espremer) --}}
                    <div class="form-group">
                        <label class="font-weight-bold d-block mb-1">O evento está vinculado a outra instituição ou sociedade parceira?</label>
                        <div class="custom-control custom-radio custom-control-inline">
                            <input type="radio" id="outra_inst_nao" name="outra_instituicao" value="0" class="custom-control-input" @checked(!old('outra_instituicao'))>
                            <label class="custom-control-label" for="outra_inst_nao">Não</label>
                        </div>
                        <div class="custom-control custom-radio custom-control-inline">
                            <input type="radio" id="outra_inst_sim" name="outra_instituicao" value="1" class="custom-control-input" @checked(old('outra_instituicao'))>
                            <label class="custom-control-label" for="outra_inst_sim">Sim</label>
                        </div>
                    </div>

                    <div class="form-group d-none" id="grupo-outra-instituicao">
                        <label for="outra_instituicao_nome">Nome da instituição / sociedade parceira *</label>
                        <input type="text" name="outra_instituicao_nome" id="outra_instituicao_nome" class="form-control" value="{{ old('outra_instituicao_nome') }}">
                    </div>

                    <div class="form-group">
                        <label for="inscricao_tipo" class="font-weight-bold">Inscrições *</label>
                        <select name="inscricao_tipo" id="inscricao_tipo" class="form-control" style="max-width: 420px;" required>
                            <option value="gratuita" @selected(old('inscricao_tipo', 'gratuita') === 'gratuita')>Gratuita</option>
                            <option value="sem_inscricao" @selected(old('inscricao_tipo') === 'sem_inscricao')>Não haverá inscrições</option>
                            <option value="paga" @selected(old('inscricao_tipo') === 'paga')>Paga (sujeita à aprovação do CTA)</option>
                        </select>
                    </div>

                    <div class="form-group d-none" id="grupo-pago-detalhes">
                        <label for="pago_detalhes">Detalhes da cobrança (valor e responsável pelo recebimento) *</label>
                        <textarea name="pago_detalhes" id="pago_detalhes" rows="2" class="form-control"
                                  placeholder="Informe o valor e se o recebimento será pelo IPUSP ou pela instituição parceira...">{{ old('pago_detalhes') }}</textarea>
                    </div>

                    <hr class="my-3">

                    {{-- 3.3 Espaços de Apoio (dinâmicos conforme auditório) e Divulgação --}}
                    <div class="form-group">
                        <label class="font-weight-bold d-block mb-2">Espaços de apoio e divulgação</label>

                        <div class="custom-control custom-checkbox mb-2 d-none" id="opcao-vao-livre">
                            <input type="checkbox" class="custom-control-input" id="uso_vao_livre" name="uso_vao_livre" value="1" @checked(old('uso_vao_livre'))>
                            <label class="custom-control-label" for="uso_vao_livre">
                                <strong>Uso do Vão Livre (Bloco G)</strong> — espaço externo em frente ao auditório Carolina Bori
                            </label>
                        </div>

                        <div class="custom-control custom-checkbox mb-2 d-none" id="opcao-coffee-break">
                            <input type="checkbox" class="custom-control-input" id="coffee_break" name="coffee_break" value="1" @checked(old('coffee_break'))>
                            <label class="custom-control-label" for="coffee_break">
                                <strong>Coffee-break / Copa e Mesas</strong> — apoio de copa disponível no auditório selecionado
                            </label>
                        </div>

                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="deseja_divulgacao" name="deseja_divulgacao" value="1" @checked(old('deseja_divulgacao'))>
                            <label class="custom-control-label" for="deseja_divulgacao">
                                <strong>Está prevista a divulgação deste evento pelo IPComunica</strong>
                            </label>
                        </div>
                    </div>

                    <hr class="my-3">

                    {{-- 3.4 Recursos Técnicos --}}
                    <div class="form-group">
                        <label class="font-weight-bold d-block mb-2">Recursos solicitados</label>
                        @php($recursosOld = (array) old('recursos', []))
                        <div class="row">
                            @foreach ($recursos as $idx => $rec)
                                <div class="col-md-6 mb-1">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="rec_{{ $idx }}"
                                               name="recursos[]" value="{{ $rec }}" @checked(in_array($rec, $recursosOld, true))>
                                        <label class="custom-control-label" for="rec_{{ $idx }}">{{ $rec }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="recursos_outros">Outros recursos (opcional)</label>
                        <input type="text" name="recursos_outros" id="recursos_outros" class="form-control"
                               value="{{ old('recursos_outros') }}" placeholder="Ex.: notebook do auditório, passador de slides, mesa extra...">
                    </div>

                    {{-- 3.5 Anexo de Programação em bloco próprio --}}
                    <div class="border rounded p-3 bg-light">
                        <label for="programacao" class="font-weight-bold mb-1 d-block">
                            <i class="fas fa-file-upload text-primary"></i> Programação do evento (opcional)
                        </label>
                        <p class="small text-muted mb-2">
                            Se já possuir a programação completa ou parcial, anexe o arquivo para agilizar a análise (PDF, DOC ou DOCX — máx. 10 MB).
                        </p>
                        <input type="file" name="programacao" id="programacao" class="form-control-file" accept=".pdf,.doc,.docx">
                    </div>
                </div>
            </div>

            {{-- SEÇÃO 4: AUDIOVISUAL / YOUTUBE --}}
            <div class="card shadow-sm mb-4">
                <div class="card-header font-weight-bold bg-light">4. Transmissão ao Vivo e/ou Gravação (YouTube IPUSP)</div>
                <div class="card-body">
                    <p class="small text-muted">
                        Use esta seção apenas para transmissão ao vivo e/ou gravação pela equipe audiovisual no canal do YouTube do IPUSP.
                        Se precisar apenas de videoconferência interna (Google Meet / Zoom), marque a opção correspondente em <strong>Recursos solicitados</strong> acima.
                    </p>

                    <div class="custom-control custom-checkbox mb-3">
                        <input type="checkbox" class="custom-control-input" id="possui_audiovisual" name="possui_audiovisual" value="1" @checked(old('possui_audiovisual'))>
                        <label class="custom-control-label font-weight-bold" for="possui_audiovisual">
                            Desejo solicitar transmissão ao vivo e/ou gravação pela equipe audiovisual
                        </label>
                    </div>

                    <div id="secao-audiovisual" class="d-none border-top pt-3">
                        <div class="form-group">
                            <label for="tipo_audiovisual">Modalidade *</label>
                            <select name="tipo_audiovisual" id="tipo_audiovisual" class="form-control">
                                <option value="">Selecione...</option>
                                @foreach ($tiposAudiovisual as $chave => $rotulo)
                                    <option value="{{ $chave }}" @selected(old('tipo_audiovisual') === $chave)>{{ $rotulo }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="justificativa_transmissao">Justificativa para transmissão / gravação *</label>
                            <textarea name="justificativa_transmissao" id="justificativa_transmissao" rows="3" class="form-control">{{ old('justificativa_transmissao') }}</textarea>
                        </div>

                        <div class="form-group">
                            <label for="descricao_youtube">Descrição do evento para o YouTube</label>
                            <textarea name="descricao_youtube" id="descricao_youtube" rows="3" class="form-control">{{ old('descricao_youtube') }}</textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="thumbnail">Arte / Thumbnail para o YouTube (JPG/PNG/WEBP, máx. 10MB)</label>
                                <input type="file" name="thumbnail" id="thumbnail" class="form-control-file" accept=".jpg,.jpeg,.png,.webp">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="outras_infos_youtube">Outras informações para o canal (opcional)</label>
                                <input type="text" name="outras_infos_youtube" id="outras_infos_youtube" class="form-control" value="{{ old('outras_infos_youtube') }}">
                            </div>
                        </div>

                        <div class="alert alert-secondary small">
                            <i class="fas fa-file-word"></i>
                            Os palestrantes devem assinar o
                            <a href="{{ url('/documentos/termo-cessao-imagem-ipusp.docx') }}" target="_blank" class="font-weight-bold">
                                Termo de Autorização e Cessão de Direito de Imagem (baixar modelo .docx)
                            </a>.
                        </div>

                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="aceite_termos_imagem" name="aceite_termos_imagem" value="1" @checked(old('aceite_termos_imagem'))>
                            <label class="custom-control-label font-weight-bold" for="aceite_termos_imagem">
                                Assumo a responsabilidade pela coleta dos Termos de Cessão de Direito de Imagem dos participantes. *
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- BOTÕES ALINHADOS VERTICALMENTE + PROTEÇÃO CONTRA DUPLO CLIQUE --}}
            <div class="d-flex justify-content-between align-items-center mb-4">
                <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-lg d-inline-flex align-items-center">
                    Cancelar
                </a>
                <button type="submit" id="btn-enviar-reserva" class="btn btn-primary btn-lg d-inline-flex align-items-center btn-submit-reserva">
                    <i class="fas fa-paper-plane mr-2"></i>
                    <span>Enviar Solicitação</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@section('javascripts_bottom')
@parent
<script>
(function () {
    function toggleEl(el, show) {
        if (!el) return;
        el.classList.toggle('d-none', !show);
    }

    const audSelect = document.getElementById('auditorio_id');
    const avisoAud = document.getElementById('aviso-selecione-auditorio');
    const blocoHorarios = document.getElementById('bloco-horarios');
    const blocoPosAud = document.getElementById('bloco-pos-auditorio');
    const opcaoVaoLivre = document.getElementById('opcao-vao-livre');
    const chkVaoLivre = document.getElementById('uso_vao_livre');
    const opcaoCoffee = document.getElementById('opcao-coffee-break');
    const chkCoffee = document.getElementById('coffee_break');
    const helperLotacao = document.getElementById('helper-lotacao');

    const dep = document.getElementById('departamento');
    const depOutro = document.getElementById('grupo-departamento-outro');
    const fin = document.getElementById('finalidade');
    const finOutro = document.getElementById('grupo-finalidade-outro');
    const insc = document.getElementById('inscricao_tipo');
    const pagoBox = document.getElementById('grupo-pago-detalhes');
    const outraSim = document.getElementById('outra_inst_sim');
    const outraNao = document.getElementById('outra_inst_nao');
    const outraBox = document.getElementById('grupo-outra-instituicao');
    const avCheck = document.getElementById('possui_audiovisual');
    const avBox = document.getElementById('secao-audiovisual');

    function syncAuditorio() {
        const opt = audSelect && audSelect.options[audSelect.selectedIndex];
        const escolhido = Boolean(audSelect && audSelect.value);

        toggleEl(avisoAud, !escolhido);
        toggleEl(blocoHorarios, escolhido);
        toggleEl(blocoPosAud, escolhido);

        if (!escolhido || !opt) {
            return;
        }

        const temVao = opt.dataset.temVaoLivre === '1';
        const temCopa = opt.dataset.temCopa === '1';
        const cap = opt.dataset.capacidade || '';
        const nome = opt.dataset.nome || '';

        toggleEl(opcaoVaoLivre, temVao);
        if (!temVao && chkVaoLivre) {
            chkVaoLivre.checked = false;
        }

        toggleEl(opcaoCoffee, temCopa);
        if (!temCopa && chkCoffee) {
            chkCoffee.checked = false;
        }

        if (helperLotacao && cap) {
            helperLotacao.textContent = 'Lotação máxima de ' + nome + ': ' + cap + ' lugares.';
        }
    }

    function syncVisibility() {
        toggleEl(depOutro, dep && dep.value === 'Outro');
        toggleEl(finOutro, fin && fin.value === 'Outro');
        toggleEl(pagoBox, insc && insc.value === 'paga');
        toggleEl(outraBox, outraSim && outraSim.checked);
        toggleEl(avBox, avCheck && avCheck.checked);
    }

    if (audSelect) {
        audSelect.addEventListener('change', syncAuditorio);
    }
    [dep, fin, insc, outraSim, outraNao, avCheck].forEach(el => {
        if (el) el.addEventListener('change', syncVisibility);
    });
    syncAuditorio();
    syncVisibility();

    // Collapse do gerador de dias seguidos
    const btnToggleGerador = document.getElementById('btn-toggle-gerador');
    const boxGerador = document.getElementById('collapse-gerador-dias');
    if (btnToggleGerador && boxGerador) {
        btnToggleGerador.addEventListener('click', function () {
            const aberto = boxGerador.classList.contains('d-none');
            boxGerador.classList.toggle('d-none', !aberto);
            btnToggleGerador.setAttribute('aria-expanded', aberto ? 'true' : 'false');
        });
    }

    // Lista dinâmica de datas/horários
    const lista = document.getElementById('lista-horarios');
    let nextIdx = lista.querySelectorAll('.linha-horario').length;

    function addRow(dataVal, hiVal, hfVal) {
        const div = document.createElement('div');
        div.className = 'form-row align-items-end mb-2 linha-horario';
        div.innerHTML =
            '<div class="col-md-4 mb-2 mb-md-0"><label class="small mb-0">Data</label>' +
            '<input type="date" name="horarios[' + nextIdx + '][data]" class="form-control form-control-sm" value="' + (dataVal || '') + '" required></div>' +
            '<div class="col-md-3 mb-2 mb-md-0"><label class="small mb-0">Início</label>' +
            '<input type="time" name="horarios[' + nextIdx + '][hora_inicio]" class="form-control form-control-sm" value="' + (hiVal || '09:00') + '" required></div>' +
            '<div class="col-md-3 mb-2 mb-md-0"><label class="small mb-0">Término</label>' +
            '<input type="time" name="horarios[' + nextIdx + '][hora_fim]" class="form-control form-control-sm" value="' + (hfVal || '12:00') + '" required></div>' +
            '<div class="col-md-2"><button type="button" class="btn btn-sm btn-outline-danger btn-block btn-remover-horario" title="Remover esta data"><i class="fas fa-trash"></i></button></div>';
        nextIdx++;
        lista.appendChild(div);
    }

    document.getElementById('btn-add-horario').addEventListener('click', function () {
        addRow('', '09:00', '12:00');
    });

    lista.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-remover-horario');
        if (!btn) return;
        if (lista.querySelectorAll('.linha-horario').length <= 1) {
            alert('É necessário manter pelo menos uma data e horário.');
            return;
        }
        btn.closest('.linha-horario').remove();
    });

    document.getElementById('btn-gerar-periodo').addEventListener('click', function () {
        const ini = document.getElementById('gen-inicio').value;
        const fim = document.getElementById('gen-fim').value;
        const hi = document.getElementById('gen-hi').value || '08:00';
        const hf = document.getElementById('gen-hf').value || '18:00';
        if (!ini || !fim || fim < ini) {
            alert('Informe uma data inicial e final válidas para gerar o período.');
            return;
        }
        const cur = new Date(ini + 'T12:00:00');
        const end = new Date(fim + 'T12:00:00');
        const geradas = [];
        while (cur <= end && geradas.length < 30) {
            const dow = cur.getDay();
            if (dow !== 0 && dow !== 6) {
                geradas.push(cur.toISOString().slice(0, 10));
            }
            cur.setDate(cur.getDate() + 1);
        }
        if (geradas.length === 0) {
            alert('Nenhum dia útil encontrado nesse intervalo.');
            return;
        }
        const existing = lista.querySelectorAll('.linha-horario');
        if (existing.length === 1 && !existing[0].querySelector('input[type="date"]').value) {
            existing[0].remove();
        }
        geradas.forEach(d => addRow(d, hi, hf));
    });

    // Proteção contra duplo clique no envio
    const form = document.getElementById('form-reserva');
    let enviando = false;
    if (form) {
        form.addEventListener('submit', function (e) {
            if (enviando) {
                e.preventDefault();
                return;
            }
            enviando = true;
            document.querySelectorAll('.btn-submit-reserva').forEach(function (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i><span>Enviando...</span>';
            });
        });
    }
})();
</script>
@endsection
