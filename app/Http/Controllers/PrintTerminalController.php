<?php

namespace App\Http\Controllers;

use App\Models\PrintTerminal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrintTerminalController extends Controller
{
    public function current(Request $request): JsonResponse
    {
        $data = $request->validate([
            'terminal_id' => ['required', 'string', 'max:64'],
        ]);

        $terminal = PrintTerminal::currentFor($data['terminal_id']);
        session(['print_terminal_id' => $terminal->terminal_id]);

        $terminal->forceFill([
            'last_seen_at' => now(),
        ])->save();

        return response()->json([
            'success' => true,
            'data' => $this->payload($terminal),
        ]);
    }

    public function save(Request $request): JsonResponse
    {
        $data = $request->validate([
            'terminal_id' => ['required', 'string', 'max:64'],
            'agent_url' => ['required', 'string', 'max:255'],
            'agent_key' => ['required', 'string', 'max:255'],
            'printer_name' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $terminal = PrintTerminal::currentFor($data['terminal_id']);
        $printerName = filled($data['printer_name'] ?? null) ? trim((string) $data['printer_name']) : null;

        $terminal->fill([
            'agent_url' => $data['agent_url'],
            'agent_key' => $data['agent_key'],
            'printer_name' => $printerName,
            'is_active' => $request->boolean('is_active', true),
            'last_seen_at' => now(),
        ])->save();
        session(['print_terminal_id' => $terminal->terminal_id]);

        return response()->json([
            'success' => true,
            'message' => 'Konfigurasi terminal tersimpan.',
            'data' => $this->payload($terminal),
        ]);
    }

    protected function payload(PrintTerminal $terminal): array
    {
        return [
            'terminal_id' => $terminal->terminal_id,
            'nama_terminal' => $terminal->nama_terminal,
            'agent_url' => $terminal->agent_url,
            'agent_key' => $terminal->agent_key,
            'printer_name' => $terminal->printer_name,
            'is_active' => $terminal->is_active,
            'last_seen_at' => $terminal->last_seen_at?->toIso8601String(),
        ];
    }
}
