<?php

namespace App\Models;

use Database\Factories\CampaignVisitFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** A platform-wide total, not tenant data: visitors have no salon yet. */
class CampaignVisit extends Model
{
    /** @use HasFactory<CampaignVisitFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'visit_date',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'visits',
        'is_new',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'visits' => 'integer',
            'is_new' => 'boolean',
        ];
    }
}
