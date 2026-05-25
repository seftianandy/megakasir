<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PrintTerminal extends Model
{
    use HasFactory;

    protected $table = 'print_terminals';

    protected $fillable = [
        'terminal_id',
        'nama_terminal',
        'agent_url',
        'agent_key',
        'printer_name',
        'is_active',
        'last_seen_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_seen_at' => 'datetime',
        'agent_key' => 'encrypted',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $terminal) {
            if (blank($terminal->terminal_id)) {
                $terminal->terminal_id = (string) Str::uuid();
            }

            if (blank($terminal->nama_terminal)) {
                $terminal->nama_terminal = 'Terminal ' . Str::upper(Str::random(6));
            }
        });
    }

    public static function currentFor(string $terminalId): self
    {
        return static::firstOrCreate(
            ['terminal_id' => $terminalId],
            [
                'nama_terminal' => 'Terminal ' . Str::upper(Str::random(6)),
                'agent_url' => null,
                'agent_key' => null,
                'printer_name' => null,
                'is_active' => true,
            ]
        );
    }

}
