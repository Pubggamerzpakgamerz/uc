let pickupLocationsData = {};
let dropoffLocationsData = {};
let carsData = {};
let agentsData = {};
let flightCompaniesData = {};
let tripCount = 0;
const HOTEL_TYPE_ID = 3;
const AIRPORT_TYPE_ID = 1;
const TRAIN_TYPE_ID = 2;

function htmlspecialchars(str) {
    var map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(str).replace(/[&<>"']/g, function(m) { return map[m]; });
}

function isNumberKey(evt) {
    var charCode = (evt.which) ? evt.which : event.keyCode;
    if (charCode != 46 && charCode > 31 && (charCode < 48 || charCode > 57)) {
        return false;
    }
    if (charCode == 46 && evt.target.value.indexOf('.') !== -1) {
        return false;
    }
    return true;
}

function initSelect2($element) {
    // Destroy existing Select2 instance if any
    if ($element.hasClass('select2-hidden-accessible')) {
        console.log(`Destroying existing Select2 for element: ${$element.attr('id')}`);
        $element.select2('destroy').removeClass('select2-hidden-accessible');
    }
    // Initialize Select2
    try {
        $element.select2({
            width: '100%',
            minimumResultsForSearch: 1,
            placeholder: $element.data('placeholder') || 'Please Choose',
            allowClear: true,
            dropdownParent: $('body'),
            dropdownAutoWidth: true
        }).on('select2:open', function() {
            console.log(`Select2 opened for ${$element.attr('id')}`);
            const $dropdown = $('.select2-dropdown');
            const cellRect = $element[0].getBoundingClientRect();
            const viewportHeight = window.innerHeight;
            const dropdownHeight = $dropdown.outerHeight() || 78;
            const spaceBelow = viewportHeight - cellRect.bottom;
            $dropdown.css({
                width: Math.min(cellRect.width, 300) + 'px',
                position: 'absolute',
                zIndex: 4000,
                left: cellRect.left + 'px'
            });
            if (spaceBelow >= dropdownHeight) {
                $dropdown.css({
                    top: (cellRect.bottom + 2) + 'px',
                    bottom: 'auto'
                });
            } else {
                $dropdown.css({
                    top: (cellRect.top - dropdownHeight - 2) + 'px',
                    bottom: 'auto'
                });
            }
            // Focus the search field
            setTimeout(() => {
                const $searchField = $('.select2-container--open .select2-search__field');
                if ($searchField.length) {
                    $searchField.focus();
                    console.log(`Focused on search field for ${$element.attr('id')}`);
                } else {
                    console.error(`Search field not found for ${$element.attr('id')}`);
                }
            }, 0);
        }).on('select2:close', function() {
            console.log(`Select2 closed for ${$element.attr('id')}`);
            $element.select2('destroy').removeClass('select2-hidden-accessible');
            // Reinitialize to ensure proper state
            setTimeout(() => {
                initSelect2($element);
            }, 0);
        });
    } catch (e) {
        console.error(`Select2 initialization failed for ${$element.attr('id')}:`, e);
        toastr.error(`Failed to initialize dropdown for ${$element.attr('id')}`);
    }
}

function initDateAndTimePickers(tripId = null) {
    let dateSelector = tripId === null ? '#pickupDate, #arrivalDepartureDate' : `#pickupDate_${tripId}, #arrivalDepartureDate_${tripId}`;
    let timeSelector = tripId === null ? '#pickupTime, #arrivalDepartureTime' : `#pickupTime_${tripId}, #arrivalDepartureTime_${tripId}`;
    flatpickr(dateSelector, {
        dateFormat: "d-M-Y",
        enableTime: false,
        altInput: true,
        altFormat: "d-F-Y",
        allowInput: true,
        clickOpens: true
    });
    flatpickr(timeSelector, {
        enableTime: true,
        noCalendar: true,
        dateFormat: "H:i",
        time_24hr: true,
        minuteIncrement: 1,
        allowInput: true,
        clickOpens: true,
        enableSeconds: false
    });
}

function loadFlightCompanies(tripId = null) {
    $.ajax({
        url: 'get-flight-companies.php',
        method: 'GET',
        dataType: 'json',
        beforeSend: function() { $('.loader1').show(); },
        success: function(response) {
            if (response.success) {
                let options = '<option value="">Please Choose</option>';
                flightCompaniesData = {};
                response.data.forEach(function(company) {
                    options += `<option value="${company.id}">${htmlspecialchars(company.name)}</option>`;
                    flightCompaniesData[company.id] = company;
                });
                let selector = tripId === null ? '#airlineName' : `#airlineName_${tripId}`;
                $(selector).html(options).trigger('change');
                initSelect2($(selector));
            }
        },
        error: function(xhr, status, error) {
            toastr.error('Failed to load flight companies.');
        },
        complete: function() { $('.loader1').hide(); }
    });
}

function loadPickupLocations(tripId = null) {
    $.ajax({
        url: 'get-pickup-locations.php',
        method: 'GET',
        dataType: 'json',
        beforeSend: function() { $('.loader1').show(); },
        success: function(response) {
            if (response.success) {
                let options = '<option value="">Select Pickup Location</option>';
                pickupLocationsData = {};
                response.data.forEach(function(location) {
                    options += `<option value="${location.id}" data-type="${location.type_id}">${htmlspecialchars(location.name)}</option>`;
                    pickupLocationsData[location.id] = location;
                });
                let selector = tripId === null ? '#pickupLocation' : `#pickupLocation_${tripId}`;
                $(selector).html(options).trigger('change');
                initSelect2($(selector));
            } else {
                toastr.error('No pickup locations available. Please add locations in the admin panel.');
            }
        },
        error: function(xhr, status, error) {
            toastr.error('Failed to load pickup locations.');
        },
        complete: function() { $('.loader1').hide(); }
    });
}

function loadDropoffLocations(pickupId, tripId = null) {
    let selector = tripId === null ? '#dropoffLocation' : `#dropoffLocation_${tripId}`;
    const $dropoffDropdown = $(selector);
    $dropoffDropdown.html('<option value="">Loading Dropoff...</option>').prop('disabled', true);
    dropoffLocationsData = {};
    let hotelSelector = tripId === null ? '#dropoffHotel' : `#dropoffHotel_${tripId}`;
    $(hotelSelector).html('<option value="">No Need To Select Hotel</option>').prop('disabled', true).val('');
    initSelect2($(hotelSelector));
    if (!pickupId) {
        $dropoffDropdown.html('<option value="">Select Pickup Location first</option>').prop('disabled', false);
        initSelect2($dropoffDropdown);
        return;
    }
    $.ajax({
        url: 'get-dropoffs.php',
        method: 'GET',
        dataType: 'json',
        data: { pickup_id: pickupId },
        beforeSend: function() { $('.loader1').show(); },
        success: function(response) {
            if (response && response.error) {
                $dropoffDropdown.html('<option value="">Error loading</option>').prop('disabled', false);
            } else if (response && Array.isArray(response) && response.length > 0) {
                let optionsHtml = '<option value="">Select Dropoff Location</option>';
                response.forEach(function(location) {
                    optionsHtml += `<option value="${location.id}" data-type="${location.type_id}">${htmlspecialchars(location.name)}</option>`;
                    dropoffLocationsData[location.id] = location;
                });
                $dropoffDropdown.html(optionsHtml).prop('disabled', false).trigger('change');
            } else {
                $dropoffDropdown.html('<option value="">No dropoff locations found</option>').prop('disabled', false);
            }
            initSelect2($dropoffDropdown);
        },
        error: function(xhr, status, error) {
            toastr.error('Failed to load dropoff locations.');
            $dropoffDropdown.html('<option value="">Error loading</option>').prop('disabled', false);
            initSelect2($dropoffDropdown);
        },
        complete: function() { $('.loader1').hide(); }
    });
}

function loadHotels(cityId, $hotelDropdown) {
    $hotelDropdown.html('<option value="">Loading Hotels...</option>').prop('disabled', true);
    if (!cityId) {
        $hotelDropdown.html('<option value="">No Need To Select Hotel</option>').prop('disabled', true);
        initSelect2($hotelDropdown);
        return;
    }
    $.ajax({
        url: 'get-hotels.php',
        method: 'GET',
        dataType: 'json',
        data: { city_id: cityId },
        beforeSend: function() { $('.loader1').show(); },
        success: function(response) {
            if (response.success && response.data.length > 0) {
                let optionsHtml = '<option value="">Select Hotel</option>';
                response.data.forEach(function(hotel) {
                    optionsHtml += `<option value="${hotel.id}">${htmlspecialchars(hotel.name)}</option>`;
                });
                $hotelDropdown.html(optionsHtml).prop('disabled', false);
            } else {
                $hotelDropdown.html('<option value="">No Hotels Found</option>').prop('disabled', true);
            }
            initSelect2($hotelDropdown);
        },
        error: function(xhr, status, error) {
            toastr.error('Failed to load hotels.');
            $hotelDropdown.html('<option value="">Error loading hotels</option>').prop('disabled', true);
            initSelect2($hotelDropdown);
        },
        complete: function() { $('.loader1').hide(); }
    });
}

function loadCars(tripId = null) {
    let selector = tripId === null ? '#carType_0_1' : `#carType_${tripId}_1`;
    $.ajax({
        url: 'get-cars.php',
        method: 'GET',
        dataType: 'json',
        beforeSend: function() { $('.loader1').show(); },
        success: function(response) {
            if (response.success) {
                let options = '<option value="">Select Car</option>';
                carsData = {};
                response.data.forEach(function(car) {
                    options += `<option value="${car.id}" data-capacity="${car.capacity}">${htmlspecialchars(car.name)}</option>`;
                    carsData[car.id] = car;
                });
                $(selector).html(options).trigger('change');
                initSelect2($(selector));
            }
        },
        error: function(xhr, status, error) {
            toastr.error('Failed to load vehicles.');
        },
        complete: function() { $('.loader1').hide(); }
    });
}

function loadAgents() {
    $.ajax({
        url: 'get-agents.php',
        method: 'GET',
        dataType: 'json',
        beforeSend: function() { $('.loader1').show(); },
        success: function(response) {
            if (response.success) {
                let options = '<option value="">Select Agent</option>';
                agentsData = {};
                response.data.forEach(function(agent) {
                    options += `<option value="${agent.id}">${htmlspecialchars(agent.name)}</option>`;
                    agentsData[agent.id] = { name: agent.name, category_id: agent.category_id };
                });
                $('#bookedBy').html(options).trigger('change');
                initSelect2($('#bookedBy'));
            }
        },
        error: function(xhr, status, error) {
            toastr.error('Failed to load agents.');
        },
        complete: function() { $('.loader1').hide(); }
    });
}

function loadVisaTypes() {
    $.ajax({
        url: 'get-visa-types.php',
        method: 'GET',
        dataType: 'json',
        beforeSend: function() { $('.loader1').show(); },
        success: function(response) {
            if (response.success) {
                let options = '<option value="">Select Visa Type</option>';
                response.data.forEach(function(visa) {
                    options += `<option value="${visa.id}">${htmlspecialchars(visa.type_name)}</option>`;
                });
                $('#visaType').html(options).trigger('change');
                initSelect2($('#visaType'));
            }
        },
        error: function(xhr, status, error) {
            toastr.error('Failed to load visa types.');
        },
        complete: function() { $('.loader1').hide(); }
    });
}

function manageFlightTrainFields(tripId = null) {
    let pickupSelector = tripId === null ? '#pickupLocation' : `#pickupLocation_${tripId}`;
    let dropoffSelector = tripId === null ? '#dropoffLocation' : `#dropoffLocation_${tripId}`;
    let flightFieldsSelector = tripId === null ? '.flight-train-field' : `.flight-train-field-second#flightTrainField_${tripId}`;
    let pickupId = $(pickupSelector).val();
    let dropoffId = $(dropoffSelector).val();
    let pickupLocationData = pickupLocationsData[pickupId];
    let dropoffLocationData = dropoffLocationsData[dropoffId];
    let pickupLocationType = pickupLocationData ? pickupLocationData.type_id : null;
    let dropoffLocationType = dropoffLocationData ? dropoffLocationData.type_id : null;
    const isAirport = (pickupLocationType == AIRPORT_TYPE_ID || dropoffLocationType == AIRPORT_TYPE_ID);
    const isTrain = (pickupLocationType == TRAIN_TYPE_ID || dropoffLocationType == TRAIN_TYPE_ID);
    let airlineSelector = tripId === null ? '#airlineName' : `#airlineName_${tripId}`;
    let flightDetailsSelector = tripId === null ? '#flightDetails' : `#flightDetails_${tripId}`;
    let flightNumberSelector = tripId === null ? '#flightNumber' : `#flightNumber_${tripId}`;
    let arrivalDateSelector = tripId === null ? '#arrivalDepartureDate' : `#arrivalDepartureDate_${tripId}`;
    let arrivalTimeSelector = tripId === null ? '#arrivalDepartureTime' : `#arrivalDepartureTime_${tripId}`;
    const $airlineName = $(airlineSelector);
    const $flightDetails = $(flightDetailsSelector);
    const $flightNumber = $(flightNumberSelector);
    const $arrivalDate = $(arrivalDateSelector);
    const $arrivalTime = $(arrivalTimeSelector);
    $(flightFieldsSelector).show();
    $airlineName.prop('disabled', !isAirport);
    $flightDetails.prop('disabled', !isAirport);
    $flightNumber.prop('disabled', !isAirport);
    $arrivalDate.prop('disabled', !(isAirport || isTrain));
    $arrivalTime.prop('disabled', !(isAirport || isTrain));
    if (isAirport) {
        $airlineName.prop('required', true);
        $flightDetails.prop('required', true);
        $flightNumber.prop('required', true);
        $arrivalDate.prop('required', true);
        $arrivalTime.prop('required', true);
    } else if (isTrain) {
        $airlineName.prop('required', false).val('');
        $flightDetails.prop('required', false).val('');
        $flightNumber.prop('required', false).val('');
        $arrivalDate.prop('required', true);
        $arrivalTime.prop('required', true);
    } else {
        $airlineName.prop('required', false).val('');
        $flightDetails.prop('required', false).val('');
        $flightNumber.prop('required', false).val('');
        $arrivalDate.prop('required', false).val('');
        $arrivalTime.prop('required', false).val('');
    }
    initSelect2($airlineName);
    initDateAndTimePickers(tripId);
}

function handleLocationChange(locationId, type, $locationDropdown, $hotelDropdown, tripId = null) {
    let locationData = (type === 'pickup') ? pickupLocationsData[locationId] : dropoffLocationsData[locationId];
    if (locationData && locationData.type_id == HOTEL_TYPE_ID) {
        $hotelDropdown.prop('disabled', false).prop('required', true);
        loadHotels(locationData.city_id, $hotelDropdown);
    } else {
        $hotelDropdown.html('<option value="">No Need To Select Hotel</option>').prop('disabled', true).val('');
        $hotelDropdown.prop('required', false);
        initSelect2($hotelDropdown);
    }
    manageFlightTrainFields(tripId);
}

function calculateTotalPassengers(tripId = null) {
    let adultsSelector = tripId === null ? '#noOfAdults' : `#noOfAdults_${tripId}`;
    let childsSelector = tripId === null ? '#noOfChilds' : `#noOfChilds_${tripId}`;
    let infantsSelector = tripId === null ? '#noOfInfants' : `#noOfInfants_${tripId}`;
    let totalSelector = tripId === null ? '#totalPassengers' : `#totalPassengers_${tripId}`;
    let adults = parseInt($(adultsSelector).val()) || 0;
    let childs = parseInt($(childsSelector).val()) || 0;
    let infants = parseInt($(infantsSelector).val()) || 0;
    let total = adults + childs;
    $(totalSelector).val(total);
    validateCarAndRoute(tripId);
}

function validateCarAndRoute(tripId = null) {
    let pickupSelector = tripId === null ? '#pickupLocation' : `#pickupLocation_${tripId}`;
    let dropoffSelector = tripId === null ? '#dropoffLocation' : `#dropoffLocation_${tripId}`;
    let totalSelector = tripId === null ? '#totalPassengers' : `#totalPassengers_${tripId}`;
    let errorSelector = tripId === null ? '#validationMessage' : `#errorMessage_${tripId}`;
    let carSelector = tripId === null ? '#carType_0_1' : `#carType_${tripId}_1`;
    let fareSelector = tripId === null ? '#vehicleFare_0_1' : `#vehicleFare_${tripId}_1`;
    let pickupLocationId = $(pickupSelector).val();
    let dropoffLocationId = $(dropoffSelector).val();
    let bookedByAgentId = $('#bookedBy').val();
    let totalPassengers = parseInt($(totalSelector).val()) || 0;
    let carTypeId = $(carSelector).val();
    const $validationMessage = $(errorSelector);
    $validationMessage.text('').hide();
    let agentCategory = null;
    if (bookedByAgentId && agentsData[bookedByAgentId]) {
        agentCategory = agentsData[bookedByAgentId].category_id;
    }
    if (!pickupLocationId || !dropoffLocationId || !carTypeId || totalPassengers === 0) {
        $validationMessage.text('Please select pickup, dropoff, car type, and ensure at least one passenger.').show();
        return false;
    }
    let carCapacity = carsData[carTypeId] ? parseInt(carsData[carTypeId].capacity) : 0;
    if (totalPassengers > carCapacity) {
        $validationMessage.text(`Car capacity (${carCapacity}) exceeded by ${totalPassengers - carCapacity} passengers.`).show();
        return false;
    }
    return true;
}

function addTrip() {
    tripCount++;
    let tripHtml = `
        <div class="card shadow mb-4 trip-container" id="trip_${tripCount}">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Additional Trip #${tripCount}</h6>
                <button type="button" class="btn btn-danger btn-sm float-end remove-trip" data-trip-id="${tripCount}">Remove</button>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 form-group mb-3">
                        <label for="paymentType_${tripCount}">Payment Type <span class="text-danger">*</span></label>
                        <select id="paymentType_${tripCount}" name="payment_type_second[]" class="form-control select2" required>
                            <option value="">Select Payment Type</option>
                            <option value="credit">Credit</option>
                            <option value="cash">Cash</option>
                        </select>
                        <div class="error_div"><span id="error_paymentType_${tripCount}"></span></div>
                    </div>
                    <div class="col-md-6 form-group mb-3" id="cashAmountField_${tripCount}" style="display:none;">
                        <label for="cashAmount_${tripCount}">Cash Received from Guest <span class="text-danger">*</span></label>
                        <input type="number" id="cashAmount_${tripCount}" name="cash_amount_second[]" class="form-control" placeholder="Enter Cash Amount" min="0" step="0.01">
                        <div class="error_div"><span id="error_cashAmount_${tripCount}"></span></div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group mb-3">
                        <label for="pickupLocation_${tripCount}">Pickup Location <span class="text-danger">*</span></label>
                        <select id="pickupLocation_${tripCount}" name="pickup_location_second[]" class="form-control select2" required>
                            <option value="">Select Pickup Location</option>
                        </select>
                        <div class="error_div"><span id="error_pickupLocation_${tripCount}"></span></div>
                    </div>
                    <div class="col-md-6 form-group mb-3">
                        <label for="dropoffLocation_${tripCount}">Dropoff Location <span class="text-danger">*</span></label>
                        <select id="dropoffLocation_${tripCount}" name="dropoff_location_second[]" class="form-control select2" required>
                            <option value="">Select Dropoff Location</option>
                        </select>
                        <div class="error_div"><span id="error_dropoffLocation_${tripCount}"></span></div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group mb-3">
                        <label for="pickupHotel_${tripCount}">Pickup Hotel</label>
                        <select id="pickupHotel_${tripCount}" name="pickup_hotel_second[]" class="form-control select2">
                            <option value="">No Need To Select Hotel</option>
                        </select>
                        <div class="error_div"><span id="error_pickupHotel_${tripCount}"></span></div>
                    </div>
                    <div class="col-md-6 form-group mb-3">
                        <label for="dropoffHotel_${tripCount}">Dropoff Hotel</label>
                        <select id="dropoffHotel_${tripCount}" name="dropoff_hotel_second[]" class="form-control select2">
                            <option value="">No Need To Select Hotel</option>
                        </select>
                        <div class="error_div"><span id="error_dropoffHotel_${tripCount}"></span></div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group mb-3">
                        <label for="pickupDate_${tripCount}">Pickup Date <span class="text-danger">*</span></label>
                        <input type="text" id="pickupDate_${tripCount}" name="pickup_date_second[]" class="form-control datepicker" placeholder="Choose Pickup Date" required readonly>
                        <div class="error_div"><span id="error_pickupDate_${tripCount}"></span></div>
                    </div>
                    <div class="col-md-6 form-group mb-3">
                        <label for="pickupTime_${tripCount}">Pickup Time <span class="text-danger">*</span></label>
                        <input type="text" id="pickupTime_${tripCount}" name="pickup_time_second[]" class="form-control timepicker" placeholder="Choose Pickup Time (HH:MM)" required>
                        <div class="error_div"><span id="error_pickupTime_${tripCount}"></span></div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group mb-3">
                        <label for="carType_${tripCount}_1">Car Type <span class="text-danger">*</span></label>
                        <select id="carType_${tripCount}_1" name="vehicle_second_${tripCount}[]" class="form-control select2" required>
                            <option value="">Select Car</option>
                        </select>
                        <input type="number" id="vehicleFare_${tripCount}_1" name="vehicle_fare_second_${tripCount}[]" class="form-control" value="0" style="display:none;">
                        <div class="error_div"><span id="error_carType_${tripCount}_1"></span></div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 form-group mb-3">
                        <label for="noOfAdults_${tripCount}">No Of Adults <span class="text-danger">*</span></label>
                        <input type="number" id="noOfAdults_${tripCount}" name="noOfAdults_second[]" class="form-control input-passenger-cls" value="0" min="0" required>
                        <div class="error_div"><span id="error_noOfAdults_${tripCount}"></span></div>
                    </div>
                    <div class="col-md-3 form-group mb-3">
                        <label for="noOfChilds_${tripCount}">No Of Childs</label>
                        <input type="number" id="noOfChilds_${tripCount}" name="no_of_childs_second[]" class="form-control input-passenger-cls" value="0" min="0">
                        <div class="error_div"><span id="error_noOfChilds_${tripCount}"></span></div>
                    </div>
                    <div class="col-md-3 form-group mb-3">
                        <label for="noOfInfants_${tripCount}">No Of Infants</label>
                        <input type="number" id="noOfInfants_${tripCount}" name="no_of_infants_second[]" class="form-control input-passenger-cls" value="0" min="0">
                        <div class="error_div"><span id="error_noOfInfants_${tripCount}"></span></div>
                    </div>
                    <div class="col-md-3 form-group mb-3">
                        <label for="totalPassengers_${tripCount}">Total No Of Passengers</label>
                        <input type="text" id="totalPassengers_${tripCount}" name="total_passengers_second[]" class="form-control" value="0" readonly>
                        <div class="error_div"><span id="error_totalPassengers_${tripCount}"></span></div>
                    </div>
                </div>
                <div id="errorMessage_${tripCount}" class="alert alert-danger" style="display:none;"></div>
                <div class="row flight-train-field-second" id="flightTrainField_${tripCount}">
                    <div class="col-md-6 form-group mb-3">
                        <label for="airlineName_${tripCount}">Airline Name</label>
                        <select id="airlineName_${tripCount}" name="airlineName_second[]" class="form-control select2">
                            <option value="">Please Choose</option>
                        </select>
                        <div class="error_div"><span id="error_airlineName_${tripCount}"></span></div>
                    </div>
                    <div class="col-md-6 form-group mb-3">
                        <label for="flightDetails_${tripCount}">Flight Details (e.g., JED/LHR)</label>
                        <input type="text" id="flightDetails_${tripCount}" name="flight_details_second[]" class="form-control" placeholder="Please enter flight details">
                        <div class="error_div"><span id="error_flightDetails_${tripCount}"></span></div>
                    </div>
                </div>
                <div class="row flight-train-field-second" id="flightTrainField_${tripCount}">
                    <div class="col-md-6 form-group mb-3">
                        <label for="flightNumber_${tripCount}">Flight Number</label>
                        <input type="text" id="flightNumber_${tripCount}" name="flight_number_second[]" class="form-control" placeholder="Please enter flight number">
                        <div class="error_div"><span id="error_flightNumber_${tripCount}"></span></div>
                    </div>
                    <div class="col-md-6 form-group mb-3">
                        <label for="arrivalDepartureDate_${tripCount}">Arrival/Departure Date</label>
                        <input type="text" id="arrivalDepartureDate_${tripCount}" name="arrival_departure_date_second[]" class="form-control datepicker" placeholder="Please choose exact date of arrival/departure date" readonly>
                        <div class="error_div"><span id="error_arrivalDepartureDate_${tripCount}"></span></div>
                    </div>
                </div>
                <div class="row flight-train-field-second" id="flightTrainField_${tripCount}">
                    <div class="col-md-6 form-group mb-3">
                        <label for="arrivalDepartureTime_${tripCount}">Arrival/Departure Time</label>
                        <input type="text" id="arrivalDepartureTime_${tripCount}" name="arrival_departure_time_second[]" class="form-control timepicker" placeholder="Please choose exact time of arrival/departure time">
                        <div class="error_div"><span id="error_arrivalDepartureTime_${tripCount}"></span></div>
                    </div>
                    <div class="col-md-6 form-group mb-3">
                        <label for="extraInformation_${tripCount}">Extra Information / Train Timings</label>
                        <textarea id="extraInformation_${tripCount}" name="extra_information_second[]" class="form-control" rows="3" placeholder="Please enter extra information OR Train Details"></textarea>
                        <div class="error_div"><span id="error_extraInformation_${tripCount}"></span></div>
                    </div>
                </div>
            </div>
        </div>
    `;
    $('#additionalTrips').append(tripHtml);
    // Initialize Select2 and Date/Time Pickers for new trip
    initSelect2($(`#pickupLocation_${tripCount}`));
    initSelect2($(`#dropoffLocation_${tripCount}`));
    initSelect2($(`#pickupHotel_${tripCount}`));
    initSelect2($(`#dropoffHotel_${tripCount}`));
    initSelect2($(`#paymentType_${tripCount}`));
    initSelect2($(`#carType_${tripCount}_1`));
    initSelect2($(`#airlineName_${tripCount}`));
    initDateAndTimePickers(tripCount);
    // Load data for new trip
    loadPickupLocations(tripCount);
    loadCars(tripCount);
    loadFlightCompanies(tripCount);
    // Event handlers for new trip
    $(`#pickupLocation_${tripCount}`).on('change', function() {
        let pickupId = $(this).val();
        loadDropoffLocations(pickupId, tripCount);
        handleLocationChange(pickupId, 'pickup', $(this), $(`#pickupHotel_${tripCount}`), tripCount);
    });
    $(`#dropoffLocation_${tripCount}`).on('change', function() {
        handleLocationChange($(this).val(), 'dropoff', $(this), $(`#dropoffHotel_${tripCount}`), tripCount);
    });
    $(`#paymentType_${tripCount}`).on('change', function() {
        let $cashField = $(`#cashAmountField_${tripCount}`);
        if ($(this).val() === 'cash') {
            $cashField.show();
            $(`#cashAmount_${tripCount}`).prop('required', true);
        } else {
            $cashField.hide();
            $(`#cashAmount_${tripCount}`).prop('required', false).val('');
        }
    }).trigger('change');
    $(`#carType_${tripCount}_1`).on('change', function() {
        let carId = $(this).val();
        let fare = carsData[carId] ? carsData[carId].fare : 0;
        $(`#vehicleFare_${tripCount}_1`).val(fare);
        validateCarAndRoute(tripCount);
    });
    $(`.input-passenger-cls`, `#trip_${tripCount}`).on('input', function() {
        calculateTotalPassengers(tripCount);
    });
    // Remove trip button
    $(`.remove-trip[data-trip-id="${tripCount}"]`).on('click', function() {
        $(`#trip_${tripCount}`).remove();
        updateGrandTotal();
    });
}

function updateGrandTotal() {
    let grandTotal = 0;
    $('.trip-container').each(function() {
        let tripId = $(this).attr('id').split('_')[1];
        let fareSelector = `#vehicleFare_${tripId}_1`;
        let fare = parseFloat($(fareSelector).val()) || 0;
        grandTotal += fare;
    });
    $('#grand_total').val(grandTotal.toFixed(2));
}

$(document).ready(function() {
    // Extend jQuery Validate with custom pattern method
    $.validator.addMethod('pattern', function(value, element, param) {
        if (this.optional(element)) {
            return true;
        }
        var regex = new RegExp(param);
        return regex.test(value);
    }, 'Please enter a valid value.');
    // Delay initialization to ensure AJAX calls complete
    setTimeout(function() {
        loadPickupLocations();
        loadDropoffLocations($('#pickupLocation').val());
        loadCars();
        loadAgents();
        loadVisaTypes();
        loadFlightCompanies();
        // Event handlers
        $('#pickupLocation').on('change', function() {
            let pickupId = $(this).val();
            loadDropoffLocations(pickupId);
            handleLocationChange(pickupId, 'pickup', $(this), $('#pickupHotel'));
        });
        $('#dropoffLocation').on('change', function() {
            handleLocationChange($(this).val(), 'dropoff', $(this), $('#dropoffHotel'));
        });
        $('#paymentType').on('change', function() {
            let $cashField = $('#cashAmountField');
            if ($(this).val() === 'cash') {
                $cashField.show();
                $('#cashAmount').prop('required', true);
            } else {
                $cashField.hide();
                $('#cashAmount').prop('required', false).val('');
            }
        }).trigger('change');
        $('#carType_0_1').on('change', function() {
            let carId = $(this).val();
            let fare = carsData[carId] ? carsData[carId].fare : 0;
            $('#vehicleFare_0_1').val(fare);
            validateCarAndRoute();
        });
        $('.input-passenger-cls').on('input', function() {
            calculateTotalPassengers();
        });
        $('#sameAsContact').on('change', function() {
            if ($(this).is(':checked')) {
                $('#guestWhatsappNo').val($('#guestContactNo').val());
            } else {
                $('#guestWhatsappNo').val('');
            }
        });
        // Form validation
        $('#bookingForm').validate({
            rules: {
                guest_name: { required: true },
                guest_contact_no: { required: true, pattern: /^\d{10,15}$/ },
                pickup_date: { required: true },
                pickup_time: { required: true },
                pickup_location: { required: true },
                dropoff_location: { required: true },
                visaType: { required: true },
                bookedBy: { required: true },
                payment_type: { required: true },
                'vehicle[]': { required: true },
                noOfAdults: { required: true, min: 1 }
            },
            messages: {
                guest_name: "Please enter guest name",
                guest_contact_no: "Please enter a valid contact number (10-15 digits)",
                pickup_date: "Please select pickup date",
                pickup_time: "Please select pickup time",
                pickup_location: "Please select pickup location",
                dropoff_location: "Please select dropoff location",
                visaType: "Please select visa type",
                bookedBy: "Please select an agent",
                payment_type: "Please select payment type",
                'vehicle[]': "Please select a car type",
                noOfAdults: "Please enter at least 1 adult"
            },
            errorPlacement: function(error, element) {
                error.appendTo($(element).parent().find('.error_div'));
            },
            submitHandler: function(form) {
                if (!validateCarAndRoute()) {
                    return false;
                }
                $('.trip-container').each(function() {
                    let tripId = $(this).attr('id').split('_')[1];
                    if (!validateCarAndRoute(tripId)) {
                        return false;
                    }
                });
                $('.loader1').show();
                form.submit();
            }
        });
        initDateAndTimePickers();
        // Handle form submission with additional validation
        $('#submitBookingBtn').on('click', function(e) {
            let isValid = $('#bookingForm').valid();
            if (!isValid) {
                toastr.error('Please fix the validation errors before submitting.');
                return false;
            }
            let mainValid = validateCarAndRoute();
            if (!mainValid) {
                toastr.error('Please resolve car and route validation issues.');
                return false;
            }
            $('.trip-container').each(function() {
                let tripId = $(this).attr('id').split('_')[1];
                let tripValid = validateCarAndRoute(tripId);
                if (!tripValid) {
                    toastr.error(`Please resolve validation issues for Trip #${tripId}.`);
                    e.preventDefault();
                    return false;
                }
            });
            $('.loader1').show();
            $('#bookingForm').submit();
        });
    }, 1000); // 1-second delay to ensure data loads
});

// Add this outside the document.ready block to handle dynamic updates
$(document).on('change', '.input-passenger-cls', function() {
    let $container = $(this).closest('.trip-container');
    let tripId = $container.length ? $container.attr('id').split('_')[1] : null;
    calculateTotalPassengers(tripId);
});

$(document).on('change', '#pickupLocation, #dropoffLocation, .select2', function() {
    let $container = $(this).closest('.trip-container');
    let tripId = $container.length ? $container.attr('id').split('_')[1] : null;
    if (tripId) {
        let pickupSelector = `#pickupLocation_${tripId}`;
        let dropoffSelector = `#dropoffLocation_${tripId}`;
        let pickupId = $(pickupSelector).val();
        let dropoffId = $(dropoffSelector).val();
        if ($(this).attr('id') === `pickupLocation_${tripId}`) {
            loadDropoffLocations(pickupId, tripId);
            handleLocationChange(pickupId, 'pickup', $(pickupSelector), $(`#pickupHotel_${tripId}`), tripId);
        } else if ($(this).attr('id') === `dropoffLocation_${tripId}`) {
            handleLocationChange(dropoffId, 'dropoff', $(dropoffSelector), $(`#dropoffHotel_${tripId}`), tripId);
        }
    } else {
        if ($(this).attr('id') === 'pickupLocation') {
            loadDropoffLocations($(this).val());
            handleLocationChange($(this).val(), 'pickup', $('#pickupLocation'), $('#pickupHotel'));
        } else if ($(this).attr('id') === 'dropoffLocation') {
            handleLocationChange($(this).val(), 'dropoff', $('#dropoffLocation'), $('#dropoffHotel'));
        }
    }
    validateCarAndRoute(tripId);
});

$(document).on('click', '.remove-trip', function() {
    let tripId = $(this).data('trip-id');
    $(`#trip_${tripId}`).remove();
    updateGrandTotal();
});

$(document).on('change', '#paymentType, [id^="paymentType_"]', function() {
    let tripId = $(this).attr('id').split('_')[1] || null;
    let $cashField = tripId ? $(`#cashAmountField_${tripId}`) : $('#cashAmountField');
    let $cashInput = tripId ? $(`#cashAmount_${tripId}`) : $('#cashAmount');
    if ($(this).val() === 'cash') {
        $cashField.show();
        $cashInput.prop('required', true);
    } else {
        $cashField.hide();
        $cashInput.prop('required', false).val('');
    }
});

$(document).on('change', '#carType_0_1, [id^="carType_"]', function() {
    let idParts = $(this).attr('id').split('_');
    let tripId = idParts.length > 2 ? idParts[1] : null;
    let carId = $(this).val();
    let fareSelector = tripId ? `#vehicleFare_${tripId}_1` : '#vehicleFare_0_1';
    let fare = carsData[carId] ? carsData[carId].fare : 0;
    $(fareSelector).val(fare);
    validateCarAndRoute(tripId);
    updateGrandTotal();
});