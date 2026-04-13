<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Project extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'original_archive_name',
        'storage_path',
        'processed_storage_path',
        'status'
    ];

    protected $casts = [
        'status' => \App\Enums\ProjectStatus::class,
    ];

    #фильтрации по периодам времени (today, week, month, year)
    public function scopeInPeriod($query, ?string $period)
    {
        return $query->when(
            in_array($period, ['today', 'week', 'month', 'year']),
            fn($q) => $q->where('created_at', '>=', match ($period) {
                'today' => now()->startOfDay(),
                'week'  => now()->subWeek(),
                'month' => now()->subMonth(),
                'year'  => now()->startOfYear(),
            })
        );
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
