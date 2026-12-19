<?php

namespace App\Http\Controllers;

use App\Models\Reserva;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArquivoReservaController extends Controller
{
    public function download(Reserva $reserva, string $campo): StreamedResponse
    {
        $this->authorize('downloadArquivo', $reserva);

        $mapa = [
            'programacao' => $reserva->programacao_path,
            'thumbnail' => $reserva->thumbnail_path,
        ];

        abort_unless(array_key_exists($campo, $mapa), 404);

        $caminho = $mapa[$campo];
        abort_unless(filled($caminho) && Storage::disk('local')->exists($caminho), 404);

        return Storage::disk('local')->download($caminho);
    }
}
