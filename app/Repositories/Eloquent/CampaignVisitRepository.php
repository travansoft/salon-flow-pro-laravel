<?php

namespace App\Repositories\Eloquent;

use App\Models\CampaignVisit;
use App\Repositories\Contracts\CampaignVisitRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

class CampaignVisitRepository implements CampaignVisitRepositoryInterface
{
    public function __construct(private CampaignVisit $model) {}

    /** @param array{utm_source: string, utm_medium: string, utm_campaign: string, utm_content: string} $tags */
    public function record(string $date, array $tags, int $newTagLimit, int $rowLimit): void
    {
        $row = ['visit_date' => $date, ...$tags];

        if ($this->model->newQuery()->where($row)->increment('visits') > 0) {
            return;
        }

        if ($this->model->newQuery()->where('visit_date', $date)->count() >= $rowLimit) {
            return;
        }

        $isNew = ! $this->model->newQuery()->where($tags)->exists();

        if ($isNew && $this->model->newQuery()->where('visit_date', $date)->where('is_new', true)->count() >= $newTagLimit) {
            return;
        }

        // Another visit may have created the row meanwhile, so it is never inserted with a count.
        $this->model->newQuery()->insertOrIgnore([...$row, 'visits' => 0, 'is_new' => $isNew]);
        $this->model->newQuery()->where($row)->increment('visits');
    }

    /** @return array<int, array{date: string, source: string, campaign: string, content: string, visits: int}> */
    public function dailyTotals(?string $from, ?string $to): array
    {
        return $this->model->newQuery()
            ->when($from, fn (Builder $query, string $from) => $query->where('visit_date', '>=', $from))
            ->when($to, fn (Builder $query, string $to) => $query->where('visit_date', '<=', $to))
            ->select(['visit_date', 'utm_source', 'utm_campaign', 'utm_content'])
            ->selectRaw('SUM(visits) AS total')
            ->groupBy('visit_date', 'utm_source', 'utm_campaign', 'utm_content')
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                'date' => substr((string) $row->visit_date, 0, 10),
                'source' => $row->utm_source,
                'campaign' => $row->utm_campaign,
                'content' => $row->utm_content,
                'visits' => (int) $row->total,
            ])
            ->all();
    }
}
