<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class BookingController extends Controller
{
    protected $bookingService;
    
    public function __construct(BookingService $bookingService)
    {
        $this->bookingService = $bookingService;
    }
    
    public function getCalendarData(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'service_id' => 'required|exists:services,id',
            'date' => 'nullable|date_format:Y-m-d',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $service = Service::findOrFail($request->service_id);
        
        $date = $request->date ?? Carbon::today()->format('Y-m-d');
        
        $slots = $this->bookingService->getAvailableSlots($service, $date);
        
        return response()->json([
            'success' => true,
            'data' => [
                'service' => [
                    'id' => $service->id,
                    'name' => $service->name,
                    'duration_minutes' => $service->duration_minutes,
                    'max_clients_per_slot' => $service->max_clients_per_slot,
                    'booking_window_days' => $service->booking_window_days,
                ],
				'current_time' => Carbon::now()->format('Y-m-d H:i:s'),
                'date' => $date,
                'available_slots' => $slots,
                'total_slots' => count($slots),
            ]
        ]);
    }
    
    public function createBooking(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'service_id' => 'required|exists:services,id',
            'start_time' => 'required|date_format:Y-m-d H:i:s',
            'clients' => 'required|array|min:1',
            'clients.*.first_name' => 'required|string|max:255',
            'clients.*.last_name' => 'required|string|max:255',
            'clients.*.email' => 'required|email|max:255',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $service = Service::findOrFail($request->service_id);
        $startTime = Carbon::parse($request->start_time);
        $clients = $request->clients;
        
        $validationErrors = $this->bookingService->validateBookingSlot(
            $service, 
            $startTime, 
            count($clients)
        );
        
        if (!empty($validationErrors)) {
            return response()->json([
                'success' => false,
                'errors' => $validationErrors
            ], 422);
        }
        
        $booking = Booking::create([
            'service_id' => $service->id,
            'start_time' => $startTime,
            'end_time' => $startTime->copy()->addMinutes($service->duration_minutes),
        ]);
        
        foreach ($clients as $clientData) {
            $booking->clients()->create([
                'first_name' => $clientData['first_name'],
                'last_name' => $clientData['last_name'],
                'email' => $clientData['email'],
            ]);
        }
        
        return response()->json([
            'success' => true,
            'data' => [
                'booking' => $booking->load('clients'),
                'message' => 'Booking created successfully',
            ]
        ], 201);
    }
}