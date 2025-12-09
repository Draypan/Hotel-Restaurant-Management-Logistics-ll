function editVehicle(vehicle) {
    document.getElementById('action').value = 'update';
    document.getElementById('editId').value = vehicle.id;
    document.querySelector('input[name="plate_number"]').value = vehicle.plate_number;
    document.querySelector('input[name="type"]').value = vehicle.type;
    document.querySelector('input[name="capacity"]').value = vehicle.capacity;
    document.querySelector('select[name="status"]').value = vehicle.status;
}

document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const vehicleSelect = document.getElementById('vehicleSelect');
            const driverSelect = document.getElementById('driverSelect');
            if (vehicleSelect && !vehicleSelect.value) {
                alert('Please select a vehicle.');
                e.preventDefault();
            }
            if (driverSelect && !driverSelect.value) {
                alert('Please select a driver.');
                e.preventDefault();
            }
        });
    });
});