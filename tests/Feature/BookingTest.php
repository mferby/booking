<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Service;
use App\Models\Holiday;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

class BookingTest extends TestCase
{
    use RefreshDatabase;
    
    protected Service $menHaircut;
    protected Service $womenHaircut;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // Запускаем сиды один раз
        $this->seed();
        
        // Кэшируем сервисы для использования в тестах
        $this->menHaircut = Service::where('name', 'Men Haircut')->first();
        $this->womenHaircut = Service::where('name', 'Women Haircut')->first();
    }
    
    protected function findAvailableDate(Service $service, Carbon $startDate = null): Carbon
    {
        $date = $startDate ?? Carbon::tomorrow();
        
        // Ищем дату в пределах окна бронирования
        for ($i = 0; $i < $service->booking_window_days; $i++) {
            $testDate = $date->copy()->addDays($i);
            
            // Проверяем, что не воскресенье и не праздник
            if ($testDate->dayOfWeek !== 0 && 
                !$service->holidays()->whereDate('date', $testDate)->exists()) {
                return $testDate;
            }
        }
        
        return $date; // fallback
    }
    
    public function test_get_calendar_data_success()
    {
        $date = $this->findAvailableDate($this->menHaircut);
        
        $response = $this->getJson("/api/calendar?service_id={$this->menHaircut->id}&date={$date->format('Y-m-d')}");
        
        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'service',
                    'date',
                    'available_slots' => [
                        '*' => ['start_time', 'end_time', 'available_capacity']
                    ]
                ]
            ]);
    }
    
    public function test_create_booking_success()
    {
        $date = $this->findAvailableDate($this->menHaircut);
        
        // Для мужской стрижки слоты каждые 35 минут (30 + 5)
        // Находим первое валидное время: 8:00, 8:35, 9:10 и т.д.
        $date->setTime(8, 0);
        
        // Если сегодня суббота, мужская стрижка начинается в 10:00
        if ($date->dayOfWeek === 6) { // 6 = Saturday
            $date->setTime(10, 0);
        }
        
        $response = $this->postJson('/api/bookings', [
            'service_id' => $this->menHaircut->id,
            'start_time' => $date->format('Y-m-d H:i:s'),
            'clients' => [
                [
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'email' => 'john@example.com'
                ]
            ]
        ]);
        
        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'booking' => [
                        'id',
                        'service_id',
                        'start_time',
                        'end_time',
                        'booking_reference'
                    ]
                ]
            ]);
    }
    
    public function test_booking_outside_working_hours()
    {
        $date = $this->findAvailableDate($this->menHaircut);
        
        // Пытаемся забронировать до открытия
        $date->setTime(7, 0);
        
        $response = $this->postJson('/api/bookings', [
            'service_id' => $this->menHaircut->id,
            'start_time' => $date->format('Y-m-d H:i:s'),
            'clients' => [
                [
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'email' => 'john@example.com'
                ]
            ]
        ]);
        
        $response->assertStatus(422)
            ->assertJsonFragment(['Slot is outside working hours.']);
    }
    
    public function test_booking_during_break()
    {
        $date = $this->findAvailableDate($this->menHaircut);
        
        // Обеденный перерыв: 12:00-13:00
        $date->setTime(12, 15);
        
        $response = $this->postJson('/api/bookings', [
            'service_id' => $this->menHaircut->id,
            'start_time' => $date->format('Y-m-d H:i:s'),
            'clients' => [
                [
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'email' => 'john@example.com'
                ]
            ]
        ]);
        
        $response->assertStatus(422)
            ->assertJsonFragment(['Slot falls during a break period.']);
    }
    
    public function test_booking_invalid_time_slot()
    {
        $date = $this->findAvailableDate($this->menHaircut);
        
        // Для мужской стрижки слоты начинаются в 8:00, 8:35, 9:10 и т.д.
        // 8:02 - невалидное время
        $date->setTime(8, 2);
        
        $response = $this->postJson('/api/bookings', [
            'service_id' => $this->menHaircut->id,
            'start_time' => $date->format('Y-m-d H:i:s'),
            'clients' => [
                [
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'email' => 'john@example.com'
                ]
            ]
        ]);
        
        $response->assertStatus(422)
            ->assertJsonFragment(['Invalid time slot. Slot must start at a valid interval.']);
    }
    
    public function test_booking_on_weekday_holiday()
    {
        // Находим праздник, который в будний день
        $weekdayHoliday = $this->menHaircut->holidays()
            ->whereRaw('DAYOFWEEK(date) != 1')
            ->first();
        
        if (!$weekdayHoliday) {
            $this->markTestSkipped('No weekday holiday found in test data');
        }
        
        $holidayDate = Carbon::parse($weekdayHoliday->date);
        $holidayDate->setTime(10, 0);
        
        $response = $this->postJson('/api/bookings', [
            'service_id' => $this->menHaircut->id,
            'start_time' => $holidayDate->format('Y-m-d H:i:s'),
            'clients' => [
                [
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'email' => 'john@example.com'
                ]
            ]
        ]);
        
        $response->assertStatus(422)
            ->assertJsonFragment(['Service is closed due to holiday.']);
    }
    
    public function test_booking_on_sunday()
    {
        // Находим ближайшее воскресенье
        $sunday = Carbon::today();
        while ($sunday->dayOfWeek !== 0) {
            $sunday->addDay();
        }
        
        // Проверяем, что воскресенье в пределах окна бронирования
        if ($sunday->diffInDays(Carbon::today()) > $this->menHaircut->booking_window_days) {
            $this->markTestSkipped('Sunday is outside booking window');
        }
        
        $sunday->setTime(10, 0);
        
        $response = $this->postJson('/api/bookings', [
            'service_id' => $this->menHaircut->id,
            'start_time' => $sunday->format('Y-m-d H:i:s'),
            'clients' => [
                [
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'email' => 'john@example.com'
                ]
            ]
        ]);
        
        $response->assertStatus(422)
            ->assertJsonFragment(['Service is not available on this day.']);
    }
    
    public function test_multiple_bookings_same_slot()
    {
        $date = $this->findAvailableDate($this->menHaircut);
        $date->setTime(8, 0);
        
        if ($date->dayOfWeek === 6) { // Saturday
            $date->setTime(10, 0);
        }
        
        // Первые три бронирования должны пройти успешно
        for ($i = 1; $i <= 3; $i++) {
            $response = $this->postJson('/api/bookings', [
                'service_id' => $this->menHaircut->id,
                'start_time' => $date->format('Y-m-d H:i:s'),
                'clients' => [
                    [
                        'first_name' => "Client $i",
                        'last_name' => 'Test',
                        'email' => "client$i@example.com"
                    ]
                ]
            ]);
            
            $this->assertEquals(201, $response->getStatusCode(), 
                "Booking $i should succeed (max {$this->menHaircut->max_clients_per_slot} per slot)");
        }
        
        // Четвертое бронирование должно провалиться
        $response = $this->postJson('/api/bookings', [
            'service_id' => $this->menHaircut->id,
            'start_time' => $date->format('Y-m-d H:i:s'),
            'clients' => [
                [
                    'first_name' => 'Client 4',
                    'last_name' => 'Test',
                    'email' => 'client4@example.com'
                ]
            ]
        ]);
        
        $response->assertStatus(422)
            ->assertJsonFragment(['Not enough available capacity for this slot.']);
    }
    
    public function test_booking_window_limit()
    {
        $tooFarDate = Carbon::today()->addDays($this->menHaircut->booking_window_days + 1);
        
        // Находим рабочий день
        while ($tooFarDate->dayOfWeek === 0) {
            $tooFarDate->addDay();
        }
        
        $tooFarDate->setTime(10, 0);
        
        $response = $this->postJson('/api/bookings', [
            'service_id' => $this->menHaircut->id,
            'start_time' => $tooFarDate->format('Y-m-d H:i:s'),
            'clients' => [
                [
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'email' => 'john@example.com'
                ]
            ]
        ]);
        
        $response->assertStatus(422)
            ->assertJsonFragment(['Booking is outside the allowed booking window.']);
    }
    
    public function test_different_services_have_different_slots()
    {
        $date = $this->findAvailableDate($this->menHaircut);
        
        // Получаем слоты для мужской стрижки
        $responseMen = $this->getJson("/api/calendar?service_id={$this->menHaircut->id}&date={$date->format('Y-m-d')}");
        $responseMen->assertStatus(200);
        $menSlots = $responseMen->json('data.available_slots');
        
        // Получаем слоты для женской стрижки
        $responseWomen = $this->getJson("/api/calendar?service_id={$this->womenHaircut->id}&date={$date->format('Y-m-d')}");
        $responseWomen->assertStatus(200);
        $womenSlots = $responseWomen->json('data.available_slots');
        
        $this->assertNotEmpty($menSlots);
        $this->assertNotEmpty($womenSlots);
        
        // Проверяем длительность слотов
        $firstMenSlot = $menSlots[0];
        $firstWomenSlot = $womenSlots[0];
        
        $menStart = Carbon::parse($firstMenSlot['start_time']);
        $menEnd = Carbon::parse($firstMenSlot['end_time']);
        $womenStart = Carbon::parse($firstWomenSlot['start_time']);
        $womenEnd = Carbon::parse($firstWomenSlot['end_time']);
        
        $this->assertEquals($this->menHaircut->duration_minutes, $menEnd->diffInMinutes($menStart));
        $this->assertEquals($this->womenHaircut->duration_minutes, $womenEnd->diffInMinutes($womenStart));
    }
}