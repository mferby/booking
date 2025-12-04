<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking System Test</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 20px; background-color: #f8f9fa; }
        .slot { cursor: pointer; transition: all 0.3s; }
        .slot:hover { background-color: #e9ecef; }
        .slot.selected { background-color: #0d6efd; color: white; }
        .client-row { margin-bottom: 10px; padding: 10px; border: 1px solid #dee2e6; border-radius: 5px; }
        .hidden { display: none; }
        .test-case-btn { margin-bottom: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="mb-4">Booking System Test</h1>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Step 1: Select Service & Date</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Select Service:</label>
                            <select id="serviceSelect" class="form-select">
                                <option value="">-- Select Service --</option>
                                @foreach($services as $service)
                                    <option value="{{ $service->id }}">
                                        {{ $service->name }} ({{ $service->duration_minutes }} min)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Select Date:</label>
                            <input type="date" id="dateSelect" class="form-control" 
                                   min="{{ $today->format('Y-m-d') }}" 
                                   max="{{ $maxDate->format('Y-m-d') }}"
                                   value="{{ $today->format('Y-m-d') }}">
                        </div>
                        
                        <button id="loadSlotsBtn" class="btn btn-primary" disabled>
                            Load Available Slots
                        </button>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5 class="mb-0">Step 2: Available Time Slots</h5>
                    </div>
                    <div class="card-body">
                        <div id="slotsContainer">
                            <p class="text-muted">Select a service and date first</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Step 3: Client Information</h5>
                    </div>
                    <div class="card-body">
                        <div id="selectedSlotInfo" class="alert alert-info hidden">
                            <strong>Selected Slot:</strong>
                            <span id="slotTime"></span>
                            <br>
                            <small>Available Capacity: <span id="slotCapacity"></span></small>
                        </div>
                        
                        <div id="clientsContainer">
                            <div class="client-row">
                                <h6>Client 1</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <input type="text" class="form-control mb-2 client-first-name" 
                                               placeholder="First Name" required>
                                    </div>
                                    <div class="col-md-6">
                                        <input type="text" class="form-control mb-2 client-last-name" 
                                               placeholder="Last Name">
                                    </div>
                                    <div class="col-md-12">
                                        <input type="email" class="form-control mb-2 client-email" 
                                               placeholder="Email" value="test1@example.com">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <button id="addClientBtn" class="btn btn-sm btn-outline-secondary mb-3">
							+ Add Another Client (Max: <span id="maxClients">1</span>)
						</button>
                        
                        <button id="bookBtn" class="btn btn-success w-100" disabled>
                            Book Appointment
                        </button>
                        
                        <div id="bookingResult" class="mt-3"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script>
    let selectedSlot = null;
    let clientCount = 1;
    
    // Enable/disable load slots button
    $('#serviceSelect, #dateSelect').on('change', function() {
        const serviceSelected = $('#serviceSelect').val() !== '';
        const dateSelected = $('#dateSelect').val() !== '';
        $('#loadSlotsBtn').prop('disabled', !(serviceSelected && dateSelected));
    });
    
    // Load available slots from API
    $('#loadSlotsBtn').on('click', function() {
        const serviceId = $('#serviceSelect').val();
        const date = $('#dateSelect').val();
        
        $('#slotsContainer').html('<div class="text-center"><div class="spinner-border"></div> Loading slots...</div>');
        
        // Используем API endpoint напрямую
        $.get(`/api/calendar?service_id=${serviceId}&date=${date}`, function(response) {
            if (response.success) {
                const slots = response.data.available_slots;
                
                if (slots.length === 0) {
                    $('#slotsContainer').html(`
                        <div class="alert alert-warning">
                            No available slots for this date.
                            <br><small>Possible reasons: Day off, holiday, or all slots booked.</small>
                        </div>
                    `);
                } else {
                    let html = `
                        <div class="alert alert-success mb-3">
                            Found ${slots.length} available slot(s)
                        </div>
                        <div class="row">
                    `;
                    slots.forEach(slot => {
                        const startTime = new Date(slot.start_time);
                        const timeStr = startTime.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
                        const capacityColor = slot.available_capacity > 2 ? 'success' : 
                                             slot.available_capacity > 0 ? 'warning' : 'danger';
                        
                        html += `
                            <div class="col-6 col-md-4 mb-2">
                                <div class="slot p-2 border rounded text-center" 
                                     data-slot='${JSON.stringify(slot)}'>
                                    <strong>${timeStr}</strong><br>
                                    <small class="text-${capacityColor}">
                                        Capacity: ${slot.available_capacity}
                                    </small>
                                </div>
                            </div>
                        `;
                    });
                    html += '</div>';
                    $('#slotsContainer').html(html);
                }
            } else {
                $('#slotsContainer').html(`
                    <div class="alert alert-danger">
                        Error: ${JSON.stringify(response.errors)}
                    </div>
                `);
            }
        }).fail(function(xhr) {
            $('#slotsContainer').html(`
                <div class="alert alert-danger">
                    Failed to load slots. Status: ${xhr.status}<br>
                    ${xhr.responseJSON ? JSON.stringify(xhr.responseJSON) : ''}
                </div>
            `);
        });
    });
    
    // Select slot
    $(document).on('click', '.slot', function() {
        $('.slot').removeClass('selected');
        $(this).addClass('selected');
        
        selectedSlot = $(this).data('slot');
        
        // Update selected slot info
        const startTime = new Date(selectedSlot.start_time);
        const timeStr = startTime.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
        
        $('#slotTime').text(`${startTime.toLocaleDateString()} ${timeStr}`);
        $('#slotCapacity').text(selectedSlot.available_capacity);
        $('#selectedSlotInfo').removeClass('hidden');
        
        // Enable book button
        $('#bookBtn').prop('disabled', false);
		
		$('#maxClients').text(selectedSlot.available_capacity);
        
        // НЕ добавляем автоматически клиентов! Только один клиент по умолчанию
        // Если нужно больше - пользователь нажимает "Add Another Client"
        resetClientsToDefault();
        
        // Обновляем информацию о доступной вместимости
        updateCapacityInfo();
    });
	
	// Обновление информации о вместимости
	function updateCapacityInfo() {
		if (selectedSlot) {
			const capacityText = selectedSlot.available_capacity > 1 
				? `You can book up to ${selectedSlot.available_capacity} clients for this slot.`
				: 'Only 1 client can be booked for this slot.';
			
			$('#selectedSlotInfo').append(`<small class="d-block mt-1">${capacityText}</small>`);
			
			// Также обновляем отображение максимального количества клиентов
			$('#maxClients').text(selectedSlot.available_capacity);
		}
	}
    
    // Функция сброса клиентов к одному по умолчанию
    function resetClientsToDefault() {
        // Удаляем всех клиентов кроме первого
        $('.client-row:not(:first)').remove();
        clientCount = 1;
        
        // Сбрасываем данные первого клиента
        $('#client-1 .client-first-name').val('John');
        $('#client-1 .client-last-name').val('Doe');
        $('#client-1 .client-email').val('john@example.com');
        
        // Обновляем заголовок
        $('#client-1 h6').text('Client 1');
        
        // Показываем/скрываем кнопку удаления для первого клиента
        if ($('#client-1 .remove-client-btn').length === 0) {
            $('#client-1').prepend(`
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="mb-0">Client 1</h6>
                    <button type="button" class="btn btn-sm btn-outline-danger remove-client-btn" 
                            data-client="1" disabled>×</button>
                </div>
            `);
        } else {
            $('#client-1 .remove-client-btn').prop('disabled', true);
        }
    }
    
    // Обновление информации о вместимости
    function updateCapacityInfo() {
        if (selectedSlot) {
            const capacityText = selectedSlot.available_capacity > 1 
                ? `You can book up to ${selectedSlot.available_capacity} clients for this slot.`
                : 'Only 1 client can be booked for this slot.';
            
            $('#selectedSlotInfo').append(`<small class="d-block mt-1">${capacityText}</small>`);
        }
    }
    
    // Add client row - только когда пользователь явно нажимает кнопку
    $('#addClientBtn').on('click', function() {
        if (!selectedSlot) {
            alert('Please select a time slot first');
            return;
        }
        
        
        clientCount++;
        const clientHtml = `
            <div class="client-row" id="client-${clientCount}">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="mb-0">Client ${clientCount}</h6>
                    <button type="button" class="btn btn-sm btn-outline-danger remove-client-btn" 
                            data-client="${clientCount}">×</button>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <input type="text" class="form-control mb-2 client-first-name" 
                               placeholder="First Name" required value="Client${clientCount}">
                    </div>
                    <div class="col-md-6">
                        <input type="text" class="form-control mb-2 client-last-name" 
                               placeholder="Last Name" value="Test">
                    </div>
                    <div class="col-md-12">
                        <input type="email" class="form-control mb-2 client-email" 
                               placeholder="Email" value="client${clientCount}@example.com">
                    </div>
                </div>
            </div>
        `;
        
        $('#clientsContainer').append(clientHtml);
        
        // Разблокируем кнопку удаления у первого клиента если клиентов > 1
        if (clientCount > 1) {
            $('#client-1 .remove-client-btn').prop('disabled', false);
        }
        
        // Прокручиваем к новому клиенту
        $(`#client-${clientCount}`)[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
    
    // Remove client row
    $(document).on('click', '.remove-client-btn', function() {
        const clientId = $(this).data('client');
        
        // Нельзя удалить последнего клиента
        if (clientCount === 1) {
            alert('At least one client is required');
            return;
        }
        
        // Удаляем выбранного клиента
        $(`#client-${clientId}`).remove();
        clientCount--;
        
        // Перенумеровываем оставшихся клиентов
        renumberClients();
        
        // Блокируем кнопку удаления у первого клиента если остался только один
        if (clientCount === 1) {
            $('#client-1 .remove-client-btn').prop('disabled', true);
        }
    });
    
    // Перенумеровать клиентов после удаления
    function renumberClients() {
        $('.client-row').each(function(index) {
            const newId = index + 1;
            $(this).attr('id', `client-${newId}`);
            $(this).find('h6').text(`Client ${newId}`);
            $(this).find('.remove-client-btn').data('client', newId);
            
            // Обновляем email если он стандартный
            const currentEmail = $(this).find('.client-email').val();
            if (currentEmail.includes('client') && currentEmail.includes('@example.com')) {
                $(this).find('.client-email').val(`client${newId}@example.com`);
            }
        });
    }
    
    // Book appointment using API
    $('#bookBtn').on('click', function() {
        if (!selectedSlot) {
            alert('Please select a time slot first');
            return;
        }
        
        // Collect client data
        const clients = [];
        let valid = true;
        
        $('.client-row').each(function(index) {
            const firstName = $(this).find('.client-first-name').val().trim();
            const lastName = $(this).find('.client-last-name').val().trim();
            const email = $(this).find('.client-email').val().trim();
            
            if (firstName === '') {
                valid = false;
                $(this).find('.client-first-name').addClass('is-invalid');
            } else {
                $(this).find('.client-first-name').removeClass('is-invalid');
                clients.push({
                    first_name: firstName,
                    last_name: lastName || 'Client',
                    email: email || `client${index + 1}@example.com`
                });
            }
        });
        
        if (!valid) {
            alert('Please fill in at least first name for all clients');
            return;
        }
        
        // Prepare request data
        const requestData = {
            service_id: $('#serviceSelect').val(),
            start_time: selectedSlot.start_time,
            clients: clients
        };
        
        $('#bookingResult').html('<div class="text-center"><div class="spinner-border"></div> Creating booking...</div>');
        $('#bookBtn').prop('disabled', true);
        
        // Send booking request to API endpoint
        $.ajax({
            url: '/api/bookings',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(requestData),
            success: function(response) {
                if (response.success) {
                    const booking = response.data.booking;
                    const html = `
                        <div class="alert alert-success">
                            <h5>✅ Booking Successful!</h5>
                            <p><strong>Reference:</strong> ${booking.booking_reference}</p>
                            <p><strong>Time:</strong> ${new Date(booking.start_time).toLocaleString()}</p>
                            <p><strong>Service:</strong> ${$('#serviceSelect option:selected').text()}</p>
                            <p><strong>Clients:</strong> ${booking.clients.length} person(s)</p>
                        </div>
                    `;
                    $('#bookingResult').html(html);
                    
                    // Reload slots to update availability
                    setTimeout(() => $('#loadSlotsBtn').click(), 1000);
                } else {
                    let errorHtml = '<div class="alert alert-danger"><h5>❌ Booking Failed</h5><ul>';
                    if (response.errors) {
                        if (Array.isArray(response.errors)) {
                            response.errors.forEach(error => {
                                errorHtml += `<li>${error}</li>`;
                            });
                        } else {
                            for (const [key, errors] of Object.entries(response.errors)) {
                                if (Array.isArray(errors)) {
                                    errors.forEach(error => {
                                        errorHtml += `<li>${key}: ${error}</li>`;
                                    });
                                } else {
                                    errorHtml += `<li>${key}: ${errors}</li>`;
                                }
                            }
                        }
                    }
                    errorHtml += '</ul></div>';
                    $('#bookingResult').html(errorHtml);
                }
                $('#bookBtn').prop('disabled', false);
            },
            error: function(xhr) {
                let errorHtml = '<div class="alert alert-danger"><h5>❌ Error</h5>';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    errorHtml += '<ul>';
                    if (Array.isArray(xhr.responseJSON.errors)) {
                        xhr.responseJSON.errors.forEach(error => {
                            errorHtml += `<li>${error}</li>`;
                        });
                    } else {
                        for (const [key, errors] of Object.entries(xhr.responseJSON.errors)) {
                            if (Array.isArray(errors)) {
                                errors.forEach(error => {
                                    errorHtml += `<li>${key}: ${error}</li>`;
                                });
                            } else {
                                errorHtml += `<li>${key}: ${errors}</li>`;
                            }
                        }
                    }
                    errorHtml += '</ul>';
                } else {
                    errorHtml += '<p>An unexpected error occurred. Check console for details.</p>';
                    console.error('Booking error:', xhr);
                }
                errorHtml += '</div>';
                $('#bookingResult').html(errorHtml);
                $('#bookBtn').prop('disabled', false);
            }
        });
    });
    
    // Test cases - обновленная версия
    $('.test-case-btn').on('click', function() {
        const serviceType = $(this).data('service');
        const testTime = $(this).data('time');
        const today = new Date();
        const testDate = new Date(today.getTime() + 24 * 60 * 60 * 1000); // Tomorrow
        
        // Find service ID
        let serviceId = null;
        if (serviceType === 'men') {
            serviceId = $('option:contains("Men Haircut")').val();
        } else if (serviceType === 'women') {
            serviceId = $('option:contains("Women Haircut")').val();
        }
        
        if (!serviceId) {
            alert('Service not found. Please run seeder first (php artisan db:seed).');
            return;
        }
        
        // Clear previous results
        $('#bookingResult').empty();
        $('#selectedSlotInfo').addClass('hidden');
        
        // Set form values
        $('#serviceSelect').val(serviceId);
        $('#dateSelect').val(testDate.toISOString().split('T')[0]);
        
        // Reset to one client
        resetClientsToDefault();
        
        // Trigger change and load slots
        $('#serviceSelect, #dateSelect').trigger('change');
        $('#loadSlotsBtn').prop('disabled', false);
        
        // Show loading
        $('#slotsContainer').html('<div class="text-center"><div class="spinner-border"></div> Loading slots for test...</div>');
        
        // Load slots first
        setTimeout(() => {
            $('#loadSlotsBtn').click();
            
            // After loading slots, try to book at specific time
            setTimeout(() => {
                const [hours, minutes] = testTime.split(':');
                testDate.setHours(hours, minutes, 0, 0);
                
                // Try to find and select the slot
                let slotFound = false;
                $('.slot').each(function() {
                    const slot = $(this).data('slot');
                    const slotTime = new Date(slot.start_time);
                    if (slotTime.getHours() === parseInt(hours) && 
                        slotTime.getMinutes() === parseInt(minutes)) {
                        $(this).click();
                        slotFound = true;
                        
                        // Fill test client data (только для одного клиента)
                        $('#client-1 .client-first-name').val('Test');
                        $('#client-1 .client-last-name').val('User');
                        $('#client-1 .client-email').val('test@example.com');
                        
                        // Try to book
                        setTimeout(() => $('#bookBtn').click(), 500);
                    }
                });
                
                if (!slotFound) {
                    $('#bookingResult').html(`
                        <div class="alert alert-warning">
                            No slot available at ${testTime} for testing.
                            <br>Either slot is not available or falls in a break.
                        </div>
                    `);
                }
            }, 1500);
        }, 100);
    });
    
    // Copy reference button
    $(document).on('click', '.copy-ref', function() {
        const ref = $(this).data('ref');
        navigator.clipboard.writeText(ref).then(() => {
            alert('Reference copied to clipboard!');
        });
    });
    
    // Initialize with today's date
    $(document).ready(function() {
        // Устанавливаем значения по умолчанию для первого клиента
        resetClientsToDefault();
        $('#dateSelect').trigger('change');
    });
</script>

</body>
</html>