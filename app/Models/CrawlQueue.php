<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrawlQueue extends Model
{
    use HasFactory;

    protected $table = 'crawl_queue';

    protected $fillable = [
        'word',
        'priority',
        'status',
        'attempts',
        'last_error',
        'source_target',
        'scheduled_at',
        'completed_at',
    ];

    protected $casts = [
        'priority' => 'integer',
        'attempts' => 'integer',
        'scheduled_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public static function enqueue($word, $priority = 0, $sourceTarget = 'all')
    {
        return static::firstOrCreate(
            ['word' => trim($word)],
            [
                'priority' => $priority,
                'status' => 'pending',
                'source_target' => $sourceTarget,
                'scheduled_at' => now(),
            ]
        );
    }
}
