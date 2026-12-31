<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventTable;
use App\Models\SeatingPlan;
use App\Support\ServiceException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SeatingPlanService
{
    public function storeImage(Event $event, UploadedFile $file, ?string $name = null): SeatingPlan
    {
        $path = $file->store('seating-plans', 'public');
        $size = @getimagesize(Storage::disk('public')->path($path)) ?: [null, null];

        return DB::transaction(function () use ($event, $path, $size, $name) {
            $event->seatingPlans()->update(['is_active' => false]);

            return $event->seatingPlans()->create([
                'name' => $name ?: 'Main Hall', 'image_path' => $path,
                'image_width' => $size[0], 'image_height' => $size[1], 'is_active' => true,
            ]);
        });
    }

    public function createTable(Event $event, array $data): EventTable
    {
        $plan = $event->activeSeatingPlan;
        if (! $plan) {
            throw new ServiceException('Upload a seating plan image before adding tables.', 422);
        }

        return $event->tables()->create($this->clamp($data) + ['seating_plan_id' => $plan->id]);
    }

    public function updateTable(EventTable $table, array $data): EventTable
    {
        $table->update($this->clamp($data));

        return $table;
    }

    public function deleteTable(EventTable $table): void
    {
        if ($table->bookings()->exists()) {
            throw new ServiceException('This table has booking history and cannot be deleted. Disable it instead.', 409);
        }
        $table->delete();
    }

    /** @param array<int, array{id:int,x_percent:float,y_percent:float}> $positions */
    public function saveLayout(Event $event, array $positions): int
    {
        return DB::transaction(function () use ($event, $positions) {
            $n = 0;
            foreach ($positions as $p) {
                $n += $event->tables()->whereKey($p['id'])->update($this->clamp([
                    'x_percent' => $p['x_percent'], 'y_percent' => $p['y_percent'],
                ]));
            }

            return $n;
        });
    }

    /** Keeps markers fully inside the plan: x/y are the top-left corner as % of image size. */
    private function clamp(array $d): array
    {
        foreach (['x_percent', 'y_percent'] as $k) {
            if (isset($d[$k])) {
                $d[$k] = round(min(max((float) $d[$k], 0), 98), 4);
            }
        }
        foreach (['width_percent', 'height_percent'] as $k) {
            if (isset($d[$k])) {
                $d[$k] = round(min(max((float) $d[$k], 2), 40), 4);
            }
        }

        return $d;
    }
}
