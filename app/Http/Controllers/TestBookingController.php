<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\Request;
use Carbon\Carbon;

class TestBookingController extends Controller
{
    public function index()
    {
        $services = Service::where('is_active', true)->get();
        $today = Carbon::today();
        $maxDate = $today->copy()->addDays(30);
        
        return view('test-booking', compact('services', 'today', 'maxDate'));
    }
    
    public function getSlots(Request $request)
    {
        $request->validate([
            'service_id' => 'required|exists:services,id',
            'date' => 'required|date',
        ]);
        
        $service = Service::findOrFail($request->service_id);
        $date = $request->date;
        
        $response = app()->handle(
            Request::create('/api/calendar', 'GET', [
                'service_id' => $service->id,
                'date' => $date,
            ])
        );
        
        $data = json_decode($response->getContent(), true);
        
        return response()->json($data);
    }
    
    public function createBooking(Request $request)
    {
        $request->validate([
            'service_id' => 'required|exists:services,id',
            'start_time' => 'required|date',
            'clients' => 'required|array|min:1',
        ]);
        
        $clients = [];
        foreach ($request->clients as $client) {
            if (!empty($client['first_name'])) {
                $clients[] = [
                    'first_name' => $client['first_name'],
                    'last_name' => $client['last_name'] ?? '',
                    'email' => $client['email'] ?? 'test@example.com',
                ];
            }
        }
        
        $apiRequest = Request::create('/api/bookings', 'POST', [
            'service_id' => $request->service_id,
            'start_time' => Carbon::parse($request->start_time)->format('Y-m-d H:i:s'),
            'clients' => $clients,
        ]);
        
        $apiRequest->headers->set('Accept', 'application/json');
        $apiRequest->headers->set('Content-Type', 'application/json');
        
        $response = app()->handle($apiRequest);
        $data = json_decode($response->getContent(), true);
        
        return response()->json($data, $response->getStatusCode());
    }
}