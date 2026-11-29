<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrawlRawPayload extends Model
{
    use HasFactory;

    protected $table = 'crawl_raw_payloads';

    protected $fillable = [
        'word',
        'source',
        'payload',
    ];

    public static function storePayload($word, $source, $payload)
    {
        return static::create([
            'word' => trim($word),
            'source' => $source,
            'payload' => is_string($payload) ? $payload : json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
    }
}
