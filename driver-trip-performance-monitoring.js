let currentDriver = null;
        let currentLicense = null;
        let tripCounter = 0; // Start fresh so first trip is 001
        let savedTrips = []; // Array to store all trips
        
        // Load saved trips from localStorage when page loads (reset to empty)
        function loadSavedTrips() {
            // Clear any existing saved trips so we start fresh
            localStorage.removeItem('logisticsTrips');
            savedTrips = [];
            tripCounter = 0;
            const tripsGrid = document.querySelector('.trips-grid');
            tripsGrid.innerHTML = '';
        }
        
        // Save trips to localStorage
        function saveTrips() {
            localStorage.setItem('logisticsTrips', JSON.stringify(savedTrips));
        }
        
        // Clear all saved trips (for testing/reset purposes)
        function clearAllTrips() {
            if (confirm('Are you sure you want to clear all saved trip records?')) {
                localStorage.removeItem('logisticsTrips');
                savedTrips = [];
                tripCounter = 4;
                location.reload(); // Reload page to show only original trips
            }
        }
        
        // Load trips when page loads
        window.addEventListener('load', loadSavedTrips);
        
        function assignDriver(driverName, license) {
            currentDriver = driverName;
            currentLicense = license;
            
            // Set driver info in modal
            document.getElementById('driverInfo').value = `${driverName} (${license})`;
            
            // Set current date/time as default
            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            
            document.getElementById('tripTime').value = `${year}-${month}-${day}T${hours}:${minutes}`;
            
            // Show modal
            document.getElementById('tripModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('tripModal').style.display = 'none';
            document.getElementById('tripForm').reset();
            currentDriver = null;
            currentLicense = null;
        }
        
        function createTripCard(tripId, origin, destination, tripTime, remarks, driverName) {
            const date = new Date(tripTime);
            const formattedDate = date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
            
            const tripCard = document.createElement('div');
            tripCard.className = 'trip-card';
            tripCard.innerHTML = `
                <div class="trip-header">
                    <h4>Trip #${tripId}</h4>
                    <span class="trip-status scheduled">Scheduled</span>
                </div>
                <div class="trip-details">
                    <div class="trip-route">
                        <p><strong>Origin:</strong> ${origin}</p>
                        <p><strong>Destination:</strong> ${destination}</p>
                    </div>
                    <div class="trip-time">
                        <p><strong>Time:</strong> ${formattedDate}</p>
                    </div>
                    <div class="trip-remarks">
                        <p><strong>Remarks:</strong> ${remarks || 'No remarks'}</p>
                    </div>
                    <div class="trip-driver">
                        <p><strong>Assigned Driver:</strong> ${driverName}</p>
                    </div>
                </div>
            `;
            return tripCard;
        }
        
        function addTripToRecords(origin, destination, tripTime, remarks) {
            tripCounter++;
            const tripId = String(tripCounter).padStart(3, '0');
            
            // Create trip object to save
            const newTrip = {
                id: tripId,
                origin: origin,
                destination: destination,
                tripTime: tripTime,
                remarks: remarks,
                driverName: currentDriver,
                status: 'Scheduled',
                createdAt: new Date().toISOString()
            };
            
            // Add to saved trips array
            savedTrips.unshift(newTrip); // Add to beginning of array
            
            // Save to localStorage
            saveTrips();
            
            // Create new trip card
            const newTripCard = createTripCard(tripId, origin, destination, tripTime, remarks, currentDriver);
            
            // Add to the trips grid (at the beginning to show newest first)
            const tripsGrid = document.querySelector('.trips-grid');
            tripsGrid.insertBefore(newTripCard, tripsGrid.firstChild);
            
            // Add smooth animation
            newTripCard.style.opacity = '0';
            newTripCard.style.transform = 'translateY(-20px)';
            setTimeout(() => {
                newTripCard.style.transition = 'all 0.3s ease';
                newTripCard.style.opacity = '1';
                newTripCard.style.transform = 'translateY(0)';
            }, 100);
            
            // After adding trip, mark the driver as unavailable (On Trip)
            markDriverOnTrip(currentDriver);
        }

        // Helper to mark a driver as On Trip and disable the button
        function markDriverOnTrip(driverName) {
            const driverCards = document.querySelectorAll('.driver-card');
            driverCards.forEach(card => {
                const nameEl = card.querySelector('.driver-info h4');
                if (nameEl && nameEl.textContent.trim() === driverName) {
                    const badge = card.querySelector('.availability');
                    if (badge) {
                        badge.classList.remove('available');
                        badge.classList.add('busy');
                        badge.textContent = 'On Trip';
                    }
                    const btn = card.querySelector('.assign-btn');
                    if (btn) {
                        btn.classList.add('disabled');
                        btn.setAttribute('disabled', 'disabled');
                    }
                }
            });
        }
        
        // Handle form submission
        document.getElementById('tripForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const origin = document.getElementById('origin').value;
            const destination = document.getElementById('destination').value;
            const tripTime = document.getElementById('tripTime').value;
            const remarks = document.getElementById('remarks').value;
            
            // Format the date for display
            const date = new Date(tripTime);
            const formattedDate = date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
            
            // Persist to server
            try {
                const formData = new FormData();
                formData.append('action', 'create_trip');
                formData.append('origin', origin);
                formData.append('destination', destination);
                formData.append('tripTime', tripTime);
                formData.append('remarks', remarks);
                formData.append('driverName', currentDriver || '');
                formData.append('driverLicense', (currentLicense || '').toString());

                const response = await fetch('index.php', { method: 'POST', body: formData });
                const raw = await response.text();
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status + ': ' + raw);
                }
                let result;
                try {
                    result = JSON.parse(raw);
                } catch (parseErr) {
                    throw new Error('Invalid JSON from server: ' + raw);
                }
                if (!result.success) {
                    alert('Failed to save trip: ' + (result.error || 'Unknown error'));
                    return;
                }

                // Add new trip to records with the trip_code from DB
                addTripToRecords(origin, destination, tripTime, remarks);
                
                // Overwrite the displayed trip number with DB code
                const lastCard = document.querySelector('.trips-grid .trip-card');
                if (lastCard) {
                    const h4 = lastCard.querySelector('.trip-header h4');
                    if (h4) h4.textContent = `Trip #${result.trip_code}`;
                }
            } catch (err) {
                console.error(err);
                alert('Network error saving trip: ' + (err && err.message ? err.message : err));
                return;
            }
            
            // Show success message
            alert(`Trip assigned successfully!\n\nDriver: ${currentDriver} (${currentLicense})\nOrigin: ${origin}\nDestination: ${destination}\nTime: ${formattedDate}\nRemarks: ${remarks || 'None'}`);
            
            // Close modal and reset form
            closeModal();
        });
        
        // Close modal when clicking outside of it
        window.onclick = function(event) {
            const modal = document.getElementById('tripModal');
            if (event.target === modal) {
                closeModal();
            }
        }