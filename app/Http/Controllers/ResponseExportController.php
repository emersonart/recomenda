<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Response as NpsResponse;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResponseExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var Organization $organization */
        $organization = $user->organization;

        $period = in_array($request->query('period'), ['7', '30', '90'], true)
            ? (string) $request->query('period')
            : '30';

        $to = now();
        $from = now()->subDays((int) $period - 1);

        $requestedCollector = $request->integer('collector');
        $collectorId = $requestedCollector > 0
            ? $organization->collectors()->whereKey($requestedCollector)->value('id')
            : null;

        $collectorId = $collectorId !== null ? (int) $collectorId : null;
        $detractorsOnly = $request->boolean('detractors_only');
        $attendantId = $user->isAttendant() ? $user->id : null;

        $query = NpsResponse::query()
            ->with(['collector:id,name', 'attendant:id,name,code'])
            ->whereHas('collector', fn ($q) => $q->where('organization_id', $organization->id))
            ->whereBetween('created_at', [
                $from->copy()->startOfDay(),
                $to->copy()->endOfDay(),
            ])
            ->when($collectorId !== null, fn ($q) => $q->where('collector_id', $collectorId))
            ->when($attendantId !== null, fn ($q) => $q->where('attendant_id', $attendantId))
            ->when($detractorsOnly, fn ($q) => $q->where('score', '<=', 6))
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $filename = sprintf('recomenda-respostas-%s.csv', now()->format('Y-m-d'));

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para abrir com acentuação correta no Excel.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Data',
                'Nota',
                'Classificação',
                'Coletor',
                'Atendente',
                'Código',
                'Origem',
                'Comentário',
            ], ';');

            foreach ($query->lazy(500) as $row) {
                /** @var NpsResponse $row */
                fputcsv($handle, [
                    $row->created_at?->format('Y-m-d H:i:s') ?? '',
                    (string) $row->score,
                    $this->classification($row->score),
                    $this->sanitizeCell($row->collector?->name),
                    $this->sanitizeCell($row->attendant?->name),
                    $this->sanitizeCell($row->attendant?->code),
                    $this->sanitizeCell($row->source),
                    $this->sanitizeCell($row->comment),
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function classification(int $score): string
    {
        if ($score >= 9) {
            return 'Promotor';
        }

        if ($score >= 7) {
            return 'Neutro';
        }

        return 'Detrator';
    }

    private function sanitizeCell(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        $trimmed = ltrim($value);

        if ($trimmed !== '' && str_starts_with($trimmed, '=') || str_starts_with($trimmed, '+') || str_starts_with($trimmed, '-') || str_starts_with($trimmed, '@') || str_starts_with($value, "\t") || str_starts_with($value, "\r")) {
            return "'".$value;
        }

        return $value;
    }
}
