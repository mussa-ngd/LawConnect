document.addEventListener('DOMContentLoaded', function() {

    // --- Configuration ---
    const FLASH_MESSAGE_DURATION = 5000; // ms for auto-hide
    const APPOINTMENT_START_HOUR = 9;    // 9 AM (inclusive)
    const APPOINTMENT_END_HOUR = 17;     // 5 PM (exclusive for start time, e.g., 16:59 is okay, 17:00 is not)

    // --- Utility Functions ---

    /**
     * Creates and displays a dynamic notification on the screen.
     * @param {string} message - The message to display.
     * @param {string} type - The type of notification ('info', 'success', 'warning', 'danger').
     */
    function showNotification(message, type = 'info') {
        const notificationArea = document.getElementById('notification-area') || createNotificationArea();
        const alertDiv = document.createElement('div');
        // Basic styling; recommend using CSS classes for better appearance
        alertDiv.style.padding = '10px 15px';
        alertDiv.style.marginBottom = '10px';
        alertDiv.style.border = '1px solid transparent';
        alertDiv.style.borderRadius = '4px';
        alertDiv.style.opacity = '1';
        alertDiv.style.transition = 'opacity 0.5s ease-out';

        // Apply type-specific styles (basic examples)
        if (type === 'success') {
            alertDiv.style.color = '#155724';
            alertDiv.style.backgroundColor = '#d4edda';
            alertDiv.style.borderColor = '#c3e6cb';
        } else if (type === 'danger') {
            alertDiv.style.color = '#721c24';
            alertDiv.style.backgroundColor = '#f8d7da';
            alertDiv.style.borderColor = '#f5c6cb';
        } else if (type === 'warning') {
            alertDiv.style.color = '#856404';
            alertDiv.style.backgroundColor = '#fff3cd';
            alertDiv.style.borderColor = '#ffeeba';
        } else { // info
            alertDiv.style.color = '#0c5460';
            alertDiv.style.backgroundColor = '#d1ecf1';
            alertDiv.style.borderColor = '#bee5eb';
        }

        alertDiv.className = `dynamic-alert alert-${type}`; // Use classes if you have CSS for .alert-success, etc.
        alertDiv.textContent = message;
        notificationArea.appendChild(alertDiv);

        setTimeout(() => {
            fadeOutAndRemove(alertDiv, 500);
        }, FLASH_MESSAGE_DURATION);
    }

    /**
     * Creates the notification area if it doesn't exist.
     * @returns {HTMLElement} The notification area element.
     */
    function createNotificationArea() {
        let area = document.getElementById('notification-area');
        if (!area) {
            area = document.createElement('div');
            area.id = 'notification-area';
            area.style.position = 'fixed';
            area.style.top = '20px';
            area.style.right = '20px';
            area.style.zIndex = '1050'; // High z-index to be on top
            area.style.width = '300px'; // Example width
            document.body.appendChild(area);
        }
        return area;
    }

    /**
     * Fades out and then removes an HTML element.
     * @param {HTMLElement} element - The element to remove.
     * @param {number} duration - The duration of the fade-out animation in ms.
     */
    function fadeOutAndRemove(element, duration = 1000) {
        if (!element) return;
        element.style.transition = `opacity ${duration / 1000}s ease-out`;
        element.style.opacity = '0';
        setTimeout(() => {
            element.remove();
        }, duration);
    }

    // --- Modal Management ---

    /**
     * Shows a custom confirmation modal.
     * @param {string} message - The message to display in the modal.
     * @param {function} confirmCallback - Function to call if the user confirms.
     */
    function showConfirmationModal(message, confirmCallback) {
        const existingModal = document.getElementById('confirmationModal');
        if (existingModal) {
            existingModal.remove();
        }

        const modalHTML = `
            <div id="confirmationModal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); display: flex; justify-content: center; align-items: center; z-index: 2000;">
                <div style="background-color: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.2); text-align: center; max-width: 400px;">
                    <p style="margin-bottom: 20px; font-size: 1.1em;">${message}</p>
                    <button id="modalConfirmBtn" style="background-color: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; margin-right: 10px;">Confirm</button>
                    <button id="modalCancelBtn" style="background-color: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Cancel</button>
                </div>
            </div>
        `;
        document.body.insertAdjacentHTML('beforeend', modalHTML);

        const modal = document.getElementById('confirmationModal');
        document.getElementById('modalConfirmBtn').addEventListener('click', () => {
            confirmCallback();
            modal.remove();
        });
        document.getElementById('modalCancelBtn').addEventListener('click', () => {
            modal.remove();
        });
    }


    // --- Event Handlers ---

    // 1. Handle cancellation confirmation (using new custom modal)
    const cancelLinks = document.querySelectorAll('a.btn-danger');
    cancelLinks.forEach(link => {
        // Check if a listener is already attached to avoid duplication if script runs multiple times
        if (link.dataset.listenerAttached === 'true') return;

        link.addEventListener('click', function(e) {
            e.preventDefault(); // Prevent default link behavior immediately
            const message = link.dataset.confirmMessage || 'Are you sure you want to cancel this appointment?';

            showConfirmationModal(message, () => {
                // If confirmed, navigate to the link's href or perform other action
                if (link.href && link.href !== '#' && !link.href.startsWith('javascript:')) {
                    window.location.href = link.href;
                } else {
                    // If it's not a simple link, it might be a button in a form
                    // or require a specific JS action. This part might need customization.
                    console.warn('Confirmation modal: No valid href on link, or custom action needed.', link);
                    // Example: if it's intended to submit a form:
                    // const form = link.closest('form');
                    // if (form) { form.submit(); }
                }
            });
        });
        link.dataset.listenerAttached = 'true'; // Mark as listener attached
    });

    // 2. Display and animate server-rendered flash messages
    const staticAlerts = document.querySelectorAll('.alert:not(.dynamic-alert)'); // Exclude dynamically added alerts
    staticAlerts.forEach(alert => {
        setTimeout(() => {
            fadeOutAndRemove(alert);
        }, FLASH_MESSAGE_DURATION);
    });


    // 3. Enhanced Appointment Form Validation
    const appointmentForm = document.querySelector('.appointment-form');
    if (appointmentForm) {
        const timeInput = appointmentForm.querySelector('#appointment_time');
        const dateInput = appointmentForm.querySelector('#appointment_date'); // Assuming an ID for date input

        appointmentForm.addEventListener('submit', function(e) {
            let isValid = true;
            let errorMessages = [];

            clearAllCustomErrors(appointmentForm); // Clear previous errors

            // Validate Time
            if (timeInput) {
                if (timeInput.value === '') {
                    errorMessages.push('Please select an appointment time.');
                    displayCustomError(timeInput, 'Please select an appointment time.');
                    isValid = false;
                } else {
                    const timeParts = timeInput.value.split(':');
                    const hours = parseInt(timeParts[0], 10);
                    const minutes = parseInt(timeParts[1], 10);

                    if (isNaN(hours) || isNaN(minutes)) {
                        errorMessages.push('Invalid time format. Please use HH:MM.');
                        displayCustomError(timeInput, 'Invalid time format. Please use HH:MM.');
                        isValid = false;
                    } else if (hours < APPOINTMENT_START_HOUR || hours >= APPOINTMENT_END_HOUR || (hours === APPOINTMENT_END_HOUR && minutes > 0) ) {
                        errorMessages.push(`Please select a time between ${APPOINTMENT_START_HOUR}:00 and ${APPOINTMENT_END_HOUR -1}:59.`);
                        displayCustomError(timeInput, `Time must be between ${APPOINTMENT_START_HOUR}:00 and ${APPOINTMENT_END_HOUR -1}:59.`);
                        isValid = false;
                    }
                }
            }

            // Validate Date (Example: ensure it's not in the past)
            if (dateInput) {
                if (dateInput.value === '') {
                    errorMessages.push('Please select an appointment date.');
                    displayCustomError(dateInput, 'Please select an appointment date.');
                    isValid = false;
                } else {
                    const today = new Date();
                    today.setHours(0, 0, 0, 0); // Normalize today to midnight for comparison
                    
                    // JavaScript date parsing can be tricky. Ensure dateInput.value is in 'YYYY-MM-DD' format
                    // or adjust parsing accordingly. Adding T00:00:00 helps avoid timezone interpretation issues for date-only strings.
                    const selectedDate = new Date(dateInput.value + 'T00:00:00');

                    if (isNaN(selectedDate.getTime())) { // Check if date is valid
                        errorMessages.push('Invalid appointment date format.');
                        displayCustomError(dateInput, 'Invalid appointment date format.');
                        isValid = false;
                    } else if (selectedDate < today) {
                        errorMessages.push('Appointment date cannot be in the past.');
                        displayCustomError(dateInput, 'Appointment date cannot be in the past.');
                        isValid = false;
                    }
                }
            }

            if (!isValid) {
                e.preventDefault(); // Prevent form submission
                showNotification('Please correct the errors in the form: ' + errorMessages.join(' '), 'danger');
            }
        });
    }

    function displayCustomError(inputElement, message) {
        clearCustomErrorForElement(inputElement); // Clear previous error for this specific element

        const errorElement = document.createElement('div');
        errorElement.className = 'custom-error-message';
        errorElement.style.color = 'red';
        errorElement.style.fontSize = '0.875em';
        errorElement.style.marginTop = '4px';
        errorElement.textContent = message;
        errorElement.setAttribute('data-for-input', inputElement.id || inputElement.name);

        inputElement.classList.add('is-invalid'); // Optional: Bootstrap class for styling
        if (inputElement.parentNode) {
            inputElement.parentNode.insertBefore(errorElement, inputElement.nextSibling);
        }
    }
    
    function clearCustomErrorForElement(inputElement) {
        const parent = inputElement.parentNode;
        if (parent) {
            const existingError = parent.querySelector(`.custom-error-message[data-for-input="${inputElement.id || inputElement.name}"]`);
            if (existingError) {
                existingError.remove();
            }
        }
        inputElement.classList.remove('is-invalid');
    }

    function clearAllCustomErrors(form) {
        const errorMessages = form.querySelectorAll('.custom-error-message');
        errorMessages.forEach(msg => msg.remove());

        const invalidInputs = form.querySelectorAll('.is-invalid');
        invalidInputs.forEach(input => input.classList.remove('is-invalid'));
    }


    // --- New Operative Functions ---

    /**
     * Fetches and displays available appointment slots. (Illustrative AJAX example)
     * @param {string} date - The date for which to fetch slots (e.g., "YYYY-MM-DD").
     */
    async function fetchAvailableSlots(date) {
        const slotsContainer = document.getElementById('available-slots-container');
        if (!slotsContainer) {
            console.warn('Element with ID "available-slots-container" not found.');
            return;
        }
        slotsContainer.innerHTML = '<p style="padding: 10px; color: #555;">Loading available slots...</p>';

        try {
            // IMPORTANT: Replace with your actual API endpoint
            const response = await fetch(`/api/available-slots?date=${encodeURIComponent(date)}`);
            if (!response.ok) {
                const errorData = await response.text();
                throw new Error(`Network response was not ok (${response.status}): ${errorData}`);
            }
            const slots = await response.json(); // Expects JSON: e.g., ["09:00", "09:30", "14:00"]

            if (slots && slots.length > 0) {
                let slotsHTML = '<ul style="list-style: none; padding: 0; display: flex; flex-wrap: wrap; gap: 10px;">';
                slots.forEach(slot => {
                    slotsHTML += `<li><button type="button" class="slot-button" data-time="${slot}" style="padding: 8px 12px; border: 1px solid #ccc; border-radius: 4px; cursor: pointer;">${formatTimeForDisplay(slot)}</button></li>`;
                });
                slotsHTML += '</ul>';
                slotsContainer.innerHTML = slotsHTML;

                slotsContainer.querySelectorAll('.slot-button').forEach(button => {
                    button.addEventListener('click', function() {
                        const timeInput = document.getElementById('appointment_time');
                        if (timeInput) {
                            timeInput.value = this.dataset.time;
                            showNotification(`Selected time: ${formatTimeForDisplay(this.dataset.time)}`, 'success');
                            // Optionally, clear/hide slots after selection or highlight selection
                            slotsContainer.innerHTML = `<p style="padding: 10px; color: green;">Time slot ${formatTimeForDisplay(this.dataset.time)} selected.</p>`;
                        }
                    });
                });
            } else {
                slotsContainer.innerHTML = '<p style="padding: 10px; color: #777;">No available slots for this date.</p>';
            }
        } catch (error) {
            console.error('Error fetching available slots:', error);
            slotsContainer.innerHTML = `<p style="padding: 10px; color: red;">Could not load slots: ${error.message}</p>`;
            showNotification('Error fetching slots. ' + error.message, 'danger');
        }
    }

    /**
     * Formats a time string (HH:MM) for display.
     * @param {string} timeString - Time in "HH:MM" format.
     * @returns {string} Formatted time (e.g., "9:00 AM").
     */
    function formatTimeForDisplay(timeString) { // "HH:MM"
        if (!timeString || !timeString.includes(':')) return "Invalid Time";
        const [hoursStr, minutesStr] = timeString.split(':');
        const hours = parseInt(hoursStr, 10);
        const minutes = parseInt(minutesStr, 10);

        if (isNaN(hours) || isNaN(minutes)) return "Invalid Time";

        const ampm = hours >= 12 ? 'PM' : 'AM';
        const displayHours = hours % 12 || 12; // Convert 0 or 12 to 12 for 12hr format
        return `${displayHours}:${minutes.toString().padStart(2, '0')} ${ampm}`;
    }

    // Example: Attach fetchAvailableSlots to a date input change
    const appointmentDateInputForSlots = document.getElementById('appointment_date');
    if (appointmentDateInputForSlots) {
        appointmentDateInputForSlots.addEventListener('change', function() {
            if (this.value) {
                 const today = new Date();
                 today.setHours(0, 0, 0, 0);
                 const selectedDate = new Date(this.value + 'T00:00:00');

                if (isNaN(selectedDate.getTime())) {
                    const slotsContainer = document.getElementById('available-slots-container');
                    if (slotsContainer) slotsContainer.innerHTML = '<p style="padding: 10px; color: orange;">Invalid date selected.</p>';
                     showNotification('Invalid date selected for fetching slots.', 'warning');
                    return;
                }

                if (selectedDate >= today) {
                    fetchAvailableSlots(this.value);
                } else {
                    const slotsContainer = document.getElementById('available-slots-container');
                    if (slotsContainer) slotsContainer.innerHTML = '<p style="padding: 10px; color: orange;">Please select a current or future date to see available slots.</p>';
                    showNotification('Cannot fetch slots for a past date.', 'warning');
                }
            } else {
                 const slotsContainer = document.getElementById('available-slots-container');
                 if (slotsContainer) slotsContainer.innerHTML = ''; // Clear if date is cleared
            }
        });
    }

    /**
     * Debounce function: Limits the rate at which a function can fire.
     * @param {function} func - The function to debounce.
     * @param {number} delay - The debounce delay in milliseconds.
     * @returns {function} The debounced function.
     */
    function debounce(func, delay) {
        let timeoutId;
        return function(...args) {
            clearTimeout(timeoutId);
            timeoutId = setTimeout(() => {
                func.apply(this, args);
            }, delay);
        };
    }

    // Example usage of debounce (uncomment and adapt to an existing input):
    // const searchInput = document.getElementById('some-search-input');
    // if (searchInput) {
    //     searchInput.addEventListener('input', debounce(function(e) {
    //         console.log('Debounced search:', e.target.value);
    //         // Call your search/filter function here
    //     }, 300));
    // }

    // Initialize: Ensure a notification area exists if dynamic notifications are planned
    createNotificationArea();
    console.log('Enhanced script loaded and initialized.');
});