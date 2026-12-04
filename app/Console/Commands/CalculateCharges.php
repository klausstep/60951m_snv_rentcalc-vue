<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Flat;
use App\Models\Period;
use App\Models\Service;
use App\Models\Resource;
use App\Models\Value;
use App\Models\Charge;

class CalculateCharges extends Command
{
    protected $signature = 'billing:calculate';
    protected $description = 'Расчёт начислений за услуги и ресурсы по всем квартирам';

    public function handle()
    {
        $this->info('Начало расчёта начислений...');

        // Очищаем старые начисления (пересчитываем заново)
        Charge::truncate();

        $flats = Flat::all();
        $periods = Period::all();
        $services = Service::all();
        $resources = Resource::all();

        $total = 0;

        foreach ($flats as $flat) {
            // Подключённые услуги
            $connectedServices = $flat->services()
                ->wherePivot('is_active', true)
                ->get();

            foreach ($periods as $period) {
                // 1. Начисления по постоянным услугам
                foreach ($connectedServices as $service) {
                    Charge::create([
                        'id_flat' => $flat->id,
                        'id_period' => $period->id,
                        'id_service' => $service->id,
                        'id_resource' => null,
                        'amount' => $service->price,
                    ]);
                    $total++;
                }

                // 2. Начисления по счётчикам
                foreach ($flat->counters as $counter) {
                    $value = Value::where('id_counter', $counter->id)
                        ->where('id_period', $period->id)
                        ->first();

                    if ($value) {
                        $resource = $counter->resource;
                        Charge::create([
                            'id_flat' => $flat->id,
                            'id_period' => $period->id,
                            'id_service' => null,
                            'id_resource' => $resource->id,
                            'amount' => $value->value * $resource->rate_res,
                        ]);
                        $total++;
                    }
                }
            }
        }

        $this->info("Расчёт завершён. Создано начислений: {$total}");
    }
}