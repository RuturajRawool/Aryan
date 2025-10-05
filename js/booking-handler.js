/**
 * Booking Form Handler
 * Handles form submission for the booking form
 */

/**
 * Booking Form Handler
 * Handles form submission for the booking form
 */

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('bookingForm');
    const submitBtn = document.getElementById('submitBtn');
    const statusDiv = document.getElementById('bookingStatus');
    const paymentModal = document.getElementById('paymentModal');
    const closePaymentModal = document.getElementById('closePaymentModal');
    const cancelPaymentBtn = document.getElementById('cancelPaymentBtn');
    
    if (!form) return;
    
    // Utility functions
    const utils = {
        showLoading: (element) => {
            const originalHTML = element.innerHTML;
            element.disabled = true;
            element.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            return () => {
                element.disabled = false;
                element.innerHTML = originalHTML;
            };
        },
        
        showSuccess: (message) => {
            statusDiv.className = 'alert alert-success';
            statusDiv.innerHTML = '✅ ' + message;
            statusDiv.style.display = 'block';
            statusDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
            // Auto-hide success message after 5 seconds
            setTimeout(() => {
                statusDiv.style.display = 'none';
            }, 5000);
        },
        
        showError: (message) => {
            statusDiv.className = 'alert alert-danger';
            statusDiv.innerHTML = '❌ ' + message;
            statusDiv.style.display = 'block';
            statusDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
        },
        
        validateEmail: (email) => {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        },
        
        validatePhone: (phone) => {
            const re = /^[0-9]{10,15}$/;
            return re.test(phone);
        },
        
        resetForm: () => {
            form.reset();
            statusDiv.style.display = 'none';
        }
    };
    
    // Form validation
    function validateForm() {
        const fullName = document.getElementById('bookingName').value.trim();
        const email = document.getElementById('bookingEmail').value.trim();
        const phone = document.getElementById('bookingPhone').value.trim();
        const tourDate = document.getElementById('bookingDate').value;
        const persons = document.getElementById('bookingPeople').value;
        
        // Required fields
        if (!fullName) return 'Full name is required';
        if (!email) return 'Email is required';
        if (!phone) return 'Phone number is required';
        if (!tourDate) return 'Tour date is required';
        if (!persons || isNaN(persons) || persons < 1) return 'Please enter a valid number of persons';
        
        // Email format
        if (!utils.validateEmail(email)) {
            return 'Please enter a valid email address';
        }
        
        // Phone format
        if (!utils.validatePhone(phone)) {
            return 'Please enter a valid phone number (10-15 digits)';
        }
        
        return null; // No errors
    }
    
    // Handle form submission
    async function handleSubmit(e) {
        e.preventDefault();
        
        // Validate form
        const validationError = validateForm();
        if (validationError) {
            utils.showError(validationError);
            return false;
        }
        
        // Get selected waterfalls
        const selectedWaterfalls = [];
        const waterfallInput = document.getElementById('bookingWaterfall');
        if (waterfallInput && waterfallInput.value) {
            selectedWaterfalls.push(waterfallInput.value);
        }
        
        // Get selected payment method
        const paymentMethod = document.querySelector('input[name="payment"]:checked');
        
        // Prepare form data with correct field names
        const formData = new FormData();
        formData.append('full_name', document.getElementById('bookingName').value.trim());
        formData.append('email', document.getElementById('bookingEmail').value.trim());
        formData.append('phone', document.getElementById('bookingPhone').value.trim());
        formData.append('tourDate', document.getElementById('bookingDate').value);
        formData.append('persons', document.getElementById('bookingPeople').value);
        formData.append('waterfalls', selectedWaterfalls.join(', '));
        formData.append('payment', paymentMethod ? paymentMethod.value : 'offline');
        
        const messageInput = document.getElementById('bookingMessage');
        if (messageInput && messageInput.value.trim()) {
            formData.append('message', messageInput.value.trim());
        }
        
        // Show loading state
        const resetButton = utils.showLoading(submitBtn);
        
        try {
            // Send data to the server
            const response = await fetch('process_booking.php', {
                method: 'POST',
                body: formData
            });
            
            // If response is a redirect, follow it
            if (response.redirected) {
                window.location.href = response.url;
                return;
            }
            
            // If we get here, show success message
            utils.showSuccess('Booking submitted successfully!');
            
            // Reset form
            form.reset();
            
            // Redirect to success page after a short delay
            setTimeout(() => {
                window.location.href = '/AmbolihillStation/booking_success.php';
            }, 2000);
            
        } catch (error) {
            console.error('Booking submission error:', error);
            utils.showError('Failed to submit booking. Please try again.');
        } finally {
            // Reset loading state
            if (resetButton) resetButton();
        }
    }
    
    // Event listeners
    form.addEventListener('submit', handleSubmit);
    
    // Close payment modal
    if (closePaymentModal) {
        closePaymentModal.addEventListener('click', () => {
            paymentModal.style.display = 'none';
        });
    }
    
    if (cancelPaymentBtn) {
        cancelPaymentBtn.addEventListener('click', () => {
            paymentModal.style.display = 'none';
        });
    }
    
    // Close modal when clicking outside
    window.addEventListener('click', (e) => {
        if (e.target === paymentModal) {
            paymentModal.style.display = 'none';
        }
    });
});
