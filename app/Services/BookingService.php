<?php

namespace App\Services;

use App\Models\Service;
use App\Models\Booking;
use Carbon\Carbon;

class BookingService
{
    public function getAvailableSlots(Service $service, string $date): array
    {
        $requestDate = Carbon::parse($date);
        $dayOfWeek = $requestDate->dayOfWeek;
        $now = Carbon::now();
        
        if ($requestDate->diffInDays(Carbon::today()) > $service->booking_window_days) {
            return [];
        }
        
        $schedule = $service->getScheduleForDay($dayOfWeek);
        if (!$schedule || $this->isHoliday($service, $requestDate)) {
            return [];
        }
        
        $slots = [];
        $scheduleStart = Carbon::parse($schedule->start_time);
        $scheduleEnd = Carbon::parse($schedule->end_time);
        
        $possibleStartTimes = $this->generatePossibleStartTimes(
            $service, 
            $requestDate, 
            $scheduleStart, 
            $scheduleEnd
        );
        
        foreach ($possibleStartTimes as $slotStart) {
            $slotEnd = $slotStart->copy()->addMinutes($service->duration_minutes);
            
            if ($requestDate->isToday() && $slotEnd->lte($now)) {
                continue;
            }
            
            if ($this->isDuringBreakWithCleanup($service, $slotStart, $slotEnd)) {
                continue;
            }
            
            $availableCapacity = $this->getAvailableCapacity($service, $slotStart);
            if ($availableCapacity > 0) {
                $slots[] = [
                    'start_time' => $slotStart->format('Y-m-d H:i:s'),
                    'end_time' => $slotEnd->format('Y-m-d H:i:s'),
                    'available_capacity' => $availableCapacity,
                ];
            }
        }
        
        return $slots;
    }
    
    private function generatePossibleStartTimes(
        Service $service, 
        Carbon $date, 
        Carbon $scheduleStart, 
        Carbon $scheduleEnd
    ): array {
        $times = [];
        
        $current = $date->copy()->setTime($scheduleStart->hour, $scheduleStart->minute);
        $endTime = $date->copy()->setTime($scheduleEnd->hour, $scheduleEnd->minute);
        
        $times[] = $current->copy();
        
        while (true) {

            $nextSlot = $current->copy()->addMinutes(
                $service->duration_minutes + $service->cleanup_break_minutes
            );
            
            $skipToBreakEnd = null;
            foreach ($service->breaks as $break) {
                $breakStart = $date->copy()->setTimeFromTimeString($break->start_time);
                $breakEnd = $date->copy()->setTimeFromTimeString($break->end_time);
                
                if ($breakEnd->lt($breakStart)) {
                    $breakEnd->addDay();
                }
                
                if ($nextSlot->between($breakStart, $breakEnd, false)) {
                    $skipToBreakEnd = $breakEnd->copy();
                    break;
                }
                
                $tempNext = $current->copy()->addMinutes($service->duration_minutes);
                if ($tempNext->between($breakStart, $breakEnd, false)) {
                    $skipToBreakEnd = $breakEnd->copy();
                    break;
                }
            }
            
            if ($skipToBreakEnd) {
                $nextSlot = $skipToBreakEnd;
            }
            
            if ($nextSlot->gte($endTime)) {
                break;
            }
            
            $times[] = $nextSlot->copy();
            $current = $nextSlot->copy();
        }
        
        return $times;
    }
    
    public function validateBookingSlot(Service $service, Carbon $startTime, int $numberOfClients): array
    {
        $errors = [];
        $now = Carbon::now();
        
        $slotEnd = $startTime->copy()->addMinutes($service->duration_minutes);
        if ($slotEnd->lte($now)) {
            $errors[] = 'Booking time has already passed.';
            return $errors;
        }
        
        if ($startTime->diffInDays(Carbon::today()) > $service->booking_window_days) {
            $errors[] = 'Booking is outside the allowed booking window.';
        }
        
        $schedule = $service->getScheduleForDay($startTime->dayOfWeek);
        if (!$schedule) {
            $errors[] = 'Service is not available on this day.';
            return $errors;
        }
        
        $workStart = Carbon::parse($schedule->start_time)->setDateFrom($startTime);
        $workEnd = Carbon::parse($schedule->end_time)->setDateFrom($startTime);
        
        if ($startTime->lt($workStart) || $slotEnd->gt($workEnd)) {
            $errors[] = 'Slot is outside working hours.';
        }
        
        if (!$this->isValidTimeSlot($service, $startTime, $schedule)) {
            $errors[] = 'Invalid time slot. Slot must start at a valid interval.';
        }
        
        if ($this->isDuringBreakWithCleanup($service, $startTime, $slotEnd)) {
            $errors[] = 'Slot falls during a break period.';
        }
        
        if ($this->isHoliday($service, $startTime)) {
            $errors[] = 'Service is closed due to holiday.';
        }
        
        $availableCapacity = $this->getAvailableCapacity($service, $startTime);
        if ($numberOfClients > $availableCapacity) {
            $errors[] = 'Not enough available capacity for this slot.';
        }
        
        return $errors;
    }
    
    private function isValidTimeSlot(Service $service, Carbon $startTime, $schedule): bool
    {
        $scheduleStart = Carbon::parse($schedule->start_time);
        $minutesFromStart = $startTime->diffInMinutes(
            $startTime->copy()->setTime($scheduleStart->hour, $scheduleStart->minute)
        );
        
        $slotInterval = $service->duration_minutes + $service->cleanup_break_minutes;
        
        $isAfterBreak = false;
        foreach ($service->breaks as $break) {
            $breakEnd = $startTime->copy()->setTimeFromTimeString($break->end_time);
            if ($startTime->eq($breakEnd)) {
                $isAfterBreak = true;
                break;
            }
        }
        
        if ($isAfterBreak) {
            return $startTime->minute === 0;
        }
        
        return $minutesFromStart % $slotInterval === 0;
    }
    
    private function isHoliday(Service $service, Carbon $date): bool
    {
        return $service->holidays()
            ->whereDate('date', $date->toDateString())
            ->exists();
    }
    
    private function isDuringBreakWithCleanup(Service $service, Carbon $slotStart, Carbon $slotEnd): bool
    {
        foreach ($service->breaks as $break) {
            $breakStart = $slotStart->copy()
                ->setTimeFromTimeString($break->start_time);
            $breakEnd = $slotStart->copy()
                ->setTimeFromTimeString($break->end_time);
            
            if ($breakEnd->lt($breakStart)) {
                $breakEnd->addDay();
            }
            
            if ($slotStart->gte($breakStart) && $slotEnd->lte($breakEnd)) {
                return true;
            }
            
            if ($slotStart->between($breakStart, $breakEnd, false)) {
                return true;
            }
            
            if ($slotEnd->between($breakStart, $breakEnd, false)) {

                $overlapMinutes = $slotEnd->diffInMinutes($breakStart, false);

                if ($overlapMinutes > $service->cleanup_break_minutes) {
                    return true;
                }

            }
            
            if ($slotStart->lt($breakStart) && $slotEnd->gt($breakEnd)) {
                return true;
            }
        }
        
        return false;
    }
    
	public function getAvailableCapacity(Service $service, Carbon $slotStart): int
	{
		$slotEnd = $slotStart->copy()->addMinutes($service->duration_minutes);
		
		$bookingsInSlot = Booking::where('service_id', $service->id)
			->where(function ($query) use ($slotStart, $slotEnd) {
				$query->whereBetween('start_time', [$slotStart, $slotEnd])
					->orWhereBetween('end_time', [$slotStart, $slotEnd])
					->orWhere(function ($q) use ($slotStart, $slotEnd) {
						$q->where('start_time', '<', $slotStart)
							->where('end_time', '>', $slotEnd);
					});
			})
			->withCount('clients')
			->get();
		
		$totalClientsBooked = $bookingsInSlot->sum('clients_count');
		
		return max(0, $service->max_clients_per_slot - $totalClientsBooked);
	}
}