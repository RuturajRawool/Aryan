// ============================================
// DOM Elements
// ============================================
const elements = {
  // Form elements
  form: document.getElementById('bookGuideForm'),
  submitBtn: document.getElementById('submitBtn'),
  closePaymentModal: document.getElementById('closePaymentModal'),
  cancelPaymentBtn: document.getElementById('cancelPaymentBtn'),
  confirmPaymentBtn: document.getElementById('confirmPaymentBtn'),
  paymentModal: document.getElementById('paymentModal'),
  upiId: document.getElementById('upiId'),
  copyUpiBtn: document.getElementById('copyUpiBtn'),
  qrCode: document.getElementById('qrCode'),
  copyQrBtn: document.getElementById('copyQrBtn'),
  paymentStatus: document.getElementById('paymentStatus'),
  // Input fields
  nameInput: document.getElementById('fullName'),
  emailInput: document.getElementById('email'),
  phoneInput: document.getElementById('phone'),
  dateInput: document.getElementById('tourDate'),
  personsInput: document.getElementById('persons'),
  messageInput: document.getElementById('message'),
  // Other elements
  wfGrid: document.getElementById('wfGrid'),
  slotGrid: document.getElementById('slotGrid'),
  guides: document.querySelectorAll('input[name="guide"]'),
  paymentMethods: document.querySelectorAll('input[name="payment"]'),
  feeRow: document.getElementById('feeRow'),
  amountTotal: document.getElementById('amountTotal'),
  summary: document.getElementById('summary')
};

// ============================================
// Utility Functions
// ============================================
const utils = {
  // Format currency
  formatCurrency: (amount) => `Rs. ${amount.toLocaleString()}`,
  
  // Validate email
  isValidEmail: (email) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email),
  
  // Show loading state
  showLoading: (element) => {
    const originalHTML = element.innerHTML;
    element.disabled = true;
    element.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
    return () => {
      element.disabled = false;
      element.innerHTML = originalHTML;
    };
  },
  
  // Show success message
  showSuccess: (message) => {
    alert(message);
  },
  
  // Show error message
  showError: (message) => {
    alert('Error: ' + message);
  }
};

// ============================================
// Core Functions
// ============================================

/**
 * Update the fee based on selected waterfalls
 */
function updateFee() {
  const selectedWaterfalls = document.querySelectorAll('input[name="waterfalls"]:checked');
  const totalFee = selectedWaterfalls.length * 100; // Assuming 100 per waterfall
  
  if (selectedWaterfalls.length > 0) {
    elements.feeRow.style.display = 'flex';
    elements.amountTotal.textContent = `Rs. ${totalFee}`;
  } else {
    elements.feeRow.style.display = 'none';
  }
  
  return totalFee;
}

/**
 * Update the summary text
 */
function updateSummary() {
  const selectedWaterfalls = document.querySelectorAll('input[name="waterfalls"]:checked');
  const selectedSlot = document.querySelector('input[name="slot"]:checked');
  const selectedGuide = document.querySelector('input[name="guide"]:checked');
  
  if (selectedWaterfalls.length === 0) {
    elements.summary.textContent = 'Select at least one waterfall';
    return;
  }
  
  const waterfallNames = Array.from(selectedWaterfalls)
    .map(checkbox => checkbox.value)
    .join(', ');
    
  const summary = `Booking ${selectedWaterfalls.length} waterfall(s): ${waterfallNames}${selectedSlot ? ` at ${selectedSlot.value}` : ''}${selectedGuide ? ` with ${selectedGuide.value}` : ''}`;
  
  elements.summary.textContent = summary;
}

/**
 * Validate the form
 */
function validateForm() {
  const errors = [];
  const email = document.getElementById('email').value.trim();
  const phone = document.getElementById('phone').value.trim();
  const name = document.getElementById('fullName').value.trim();
  const date = document.getElementById('tourDate').value;
  const persons = document.getElementById('persons').value;
  const selectedWaterfalls = document.querySelectorAll('input[name="waterfalls"]:checked');
  
  if (!name) errors.push('Please enter your full name');
  if (!email) errors.push('Please enter your email');
  else if (!utils.isValidEmail(email)) errors.push('Please enter a valid email');
  if (!phone) errors.push('Please enter your phone number');
  if (!date) errors.push('Please select a date');
  if (!persons || isNaN(persons) || persons < 1) errors.push('Please enter a valid number of persons');
  if (selectedWaterfalls.length === 0) errors.push('Please select at least one waterfall');
  
  return {
    isValid: errors.length === 0,
    errors
  };
}

/**
 * Submit the booking form
 */
async function submitBooking(e) {
  // Prevent default form submission if it's a form event
  if (e) e.preventDefault();
  
  const validation = validateForm();
  if (!validation.isValid) {
    utils.showError(validation.errors[0]);
    return false;
  }
  
  const resetButton = utils.showLoading(elements.submitBtn);
  
  try {
    // Get the selected time slot
    const selectedSlot = document.querySelector('input[name="slot"]:checked');
    const selectedGuide = document.querySelector('input[name="guide"]:checked');
    
    // Prepare form data
    const formData = {
      fullName: document.getElementById('fullName').value.trim(),
      email: document.getElementById('email').value.trim(),
      phone: document.getElementById('phone').value.trim(),
      waterfalls: Array.from(document.querySelectorAll('input[name="waterfalls"]:checked')).map(i => i.value),
      date: document.getElementById('tourDate').value,
      persons: parseInt(document.getElementById('persons').value, 10),
      message: document.getElementById('message')?.value.trim() || '',
      payment: document.querySelector('input[name="payment"]:checked').value,
      time: selectedSlot ? selectedSlot.value : '10:00 AM',
      guide: selectedGuide ? selectedGuide.value : 'Not specified',
      status: 'pending'
    };
    
    console.log('Submitting booking:', formData);
    
    // Send data to the server
    const response = await fetch('process_booking.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify(formData)
    });
    
    const result = await response.json();
    
    if (!response.ok) {
      throw new Error(result.message || 'Failed to process booking');
    }
    
    // Show success message
    utils.showSuccess('Booking submitted successfully!');
    
    // Reset form
    document.getElementById('bookGuideForm').reset();
    
    // If payment is online, show payment modal
    if (formData.payment === 'online') {
      document.getElementById('paymentModal').style.display = 'flex';
    }
    
    return true;
    
  } catch (error) {
    console.error('Booking submission error:', error);
    utils.showError(error.message || 'Failed to submit booking. Please try again.');
    return false;
  } finally {
    // Reset loading state
    if (resetButton) {
      resetButton();
    }
  }
}

// ============================================
// Event Listeners
// ============================================

document.addEventListener('DOMContentLoaded', () => {
  // Waterfall selection
  if (elements.wfGrid) {
    elements.wfGrid.addEventListener('change', (e) => {
      if (e.target.name === 'waterfalls') {
        updateFee();
        updateSummary();
      }
    });
  }
  
  // Time slot selection
  if (elements.slotGrid) {
    elements.slotGrid.addEventListener('click', (e) => {
      const slot = e.target.closest('.slot');
      if (!slot) return;
      
      const input = slot.querySelector('input[type="radio"]');
      if (!input) return;
      
      // Toggle selection
      input.checked = true;
      document.querySelectorAll('.slot').forEach(s => s.classList.remove('selected'));
      slot.classList.add('selected');
      
      updateSummary();
    });
  }
  
  // Guide selection
  if (elements.guides) {
    elements.guides.forEach(guide => {
      guide.addEventListener('change', () => {
        document.querySelectorAll('.guide').forEach(g => g.classList.remove('selected'));
        const label = guide.closest('.guide');
        if (label) label.classList.add('selected');
        updateSummary();
      });
    });
  }
  
  // Form submission
  if (elements.form) {
    elements.form.addEventListener('submit', submitBooking);
  }
  
  // Also handle button click directly in case form submission is prevented
  if (elements.submitBtn) {
    elements.submitBtn.addEventListener('click', submitBooking);
  }
  
  // Payment modal
  if (elements.closePaymentModal) {
    elements.closePaymentModal.addEventListener('click', () => {
      elements.paymentModal.style.display = 'none';
    });
  }
  
  if (elements.cancelPaymentBtn) {
    elements.cancelPaymentBtn.addEventListener('click', () => {
      elements.paymentModal.style.display = 'none';
    });
  }
  
  if (elements.copyUpiBtn) {
    elements.copyUpiBtn.addEventListener('click', () => {
      const upiId = elements.upiId.textContent;
      navigator.clipboard.writeText(upiId).then(() => {
        elements.copyUpiBtn.textContent = 'Copied!';
        setTimeout(() => {
          elements.copyUpiBtn.textContent = 'Copy UPI ID';
        }, 2000);
      });
    });
  }
  
  // Initialize
  updateFee();
  updateSummary();
});
