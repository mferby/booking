<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Service;
use App\Models\ServiceSchedule;
use App\Models\ServiceBreak;
use App\Models\Holiday;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {

        $holidays = [];
        
        $holidayDate1 = Carbon::today()->addDays(3);
        $holidays[] = Holiday::create([
            'name' => 'Public Holiday - Day 3',
            'date' => $holidayDate1,
            'all_day' => true,
        ]);
        
        $holidayDate2 = Carbon::today()->addDays(5);

        if ($holidayDate2->dayOfWeek === 0) {
            $holidayDate2->addDay();
        }

        $holidays[] = Holiday::create([
            'name' => 'Public Holiday - Day 5',
            'date' => $holidayDate2,
            'all_day' => true,
        ]);
        
        $holidayDate3 = Carbon::tomorrow();
        if ($holidayDate3->dayOfWeek !== 0) {
            $holidays[] = Holiday::create([
                'name' => 'Tomorrow Holiday',
                'date' => $holidayDate3,
                'all_day' => true,
            ]);
        }
        
        $menHaircut = Service::create([
            'name' => 'Men Haircut',
            'duration_minutes' => 10,
            'cleanup_break_minutes' => 5,
            'max_clients_per_slot' => 3,
            'booking_window_days' => 7,
            'is_active' => true,
        ]);
        
        $menDays = [
            ['day' => 1, 'start' => '08:00', 'end' => '20:00'], // Monday
            ['day' => 2, 'start' => '08:00', 'end' => '20:00'], // Tuesday
            ['day' => 3, 'start' => '08:00', 'end' => '20:00'], // Wednesday
            ['day' => 4, 'start' => '08:00', 'end' => '20:00'], // Thursday
            ['day' => 5, 'start' => '08:00', 'end' => '20:00'], // Friday
            ['day' => 6, 'start' => '10:00', 'end' => '22:00'], // Saturday
        ];
        
        foreach ($menDays as $day) {
            ServiceSchedule::create([
                'service_id' => $menHaircut->id,
                'day_of_week' => $day['day'],
                'start_time' => $day['start'],
                'end_time' => $day['end'],
            ]);
        }
        
        ServiceBreak::create([
            'service_id' => $menHaircut->id,
            'name' => 'Lunch Break',
            'start_time' => '12:00',
            'end_time' => '13:00',
        ]);
        
        ServiceBreak::create([
            'service_id' => $menHaircut->id,
            'name' => 'Cleaning Break',
            'start_time' => '15:00',
            'end_time' => '16:00',
        ]);
        
        $womenHaircut = Service::create([
            'name' => 'Women Haircut',
            'duration_minutes' => 50,
            'cleanup_break_minutes' => 10,
            'max_clients_per_slot' => 3,
            'booking_window_days' => 7,
            'is_active' => true,
        ]);
        
        foreach ($menDays as $day) {
            ServiceSchedule::create([
                'service_id' => $womenHaircut->id,
                'day_of_week' => $day['day'],
                'start_time' => $day['start'],
                'end_time' => $day['end'],
            ]);
        }
        
        ServiceBreak::create([
            'service_id' => $womenHaircut->id,
            'name' => 'Lunch Break',
            'start_time' => '12:00',
            'end_time' => '13:00',
        ]);
        
        ServiceBreak::create([
            'service_id' => $womenHaircut->id,
            'name' => 'Cleaning Break',
            'start_time' => '15:00',
            'end_time' => '16:00',
        ]);
        
        foreach ($holidays as $holiday) {
            $menHaircut->holidays()->attach($holiday);
            $womenHaircut->holidays()->attach($holiday);
        }
        
        $this->command->info('Database seeded successfully!');
        $this->command->info('Holidays created:');
        foreach ($holidays as $holiday) {
            $this->command->info("  - {$holiday->name}: {$holiday->date} (Day of week: {$holiday->date->dayOfWeek})");
        }
    }
}