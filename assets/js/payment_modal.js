document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('paymentModal');
    const closeBtn = document.querySelector('.close');
    const durationSlider = document.getElementById('durationSlider');
    const durationValue = document.getElementById('durationValue');
    const totalPrice = document.getElementById('totalPrice');
    const proceedToCheckout = document.getElementById('proceedToCheckout');
    const modalServiceId = document.getElementById('modalServiceId');
    const modalDuration = document.getElementById('modalDuration');

    const eventDateInput = document.getElementById('event_date');
    const dateError = document.getElementById('date-error');
    let bookedDates = [];

    // Close modal when clicking the X
    closeBtn.onclick = function() {
        modal.style.display = "none";
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }

    // Handle duration slider changes
    durationSlider.oninput = function() {
        const duration = parseInt(this.value);
        durationValue.textContent = duration;
        const pricePerHour = parseFloat(document.getElementById('modalPricePerHour').textContent);
        const total = (duration / 60) * pricePerHour;
        totalPrice.textContent = total.toFixed(2);
        
        // Enable/disable checkout button based on duration
        proceedToCheckout.disabled = duration < parseInt(durationSlider.min);
    }

    // Handle payment button clicks
    document.querySelectorAll('.simulate-payment-btn').forEach(button => {
        button.onclick = function() {
            const serviceId = this.dataset.serviceId;
            const pricePerHour = parseFloat(this.dataset.pricePerHour);
            const minDuration = parseInt(this.dataset.minDuration);
            const maxDuration = parseInt(this.dataset.maxDuration);

            // Update modal content
            document.getElementById('modalServiceTitle').textContent = this.closest('.service-card').querySelector('h3').textContent;
            document.getElementById('modalMusicianNames').textContent = this.closest('.service-card').querySelector('p:nth-child(2)').textContent;
            document.getElementById('modalDescription').textContent = this.closest('.service-card').querySelector('p:nth-child(3)').textContent;
            document.getElementById('modalGenre').textContent = this.closest('.service-card').querySelector('p:nth-child(4)').textContent.replace('Genre: ', '');
            document.getElementById('modalPricePerHour').textContent = pricePerHour;
            document.getElementById('modalRating').textContent = this.closest('.service-card').querySelector('p:nth-child(6)').textContent.replace('Average Rating: ', '').replace('/5', '');
            document.getElementById('modalMinDuration').textContent = minDuration;
            document.getElementById('modalMaxDuration').textContent = maxDuration;

            // Update slider
            durationSlider.min = minDuration;
            durationSlider.max = maxDuration;
            durationSlider.value = minDuration;
            durationValue.textContent = minDuration;
            totalPrice.textContent = pricePerHour.toFixed(2);

            // Update form values
            modalServiceId.value = serviceId;
            modalDuration.value = minDuration;

            // Show modal
            modal.style.display = "block";
        }
    });

    // Handle form submission
    document.getElementById('paymentForm').onsubmit = function(e) {
        const duration = parseInt(durationSlider.value);
        if (duration < parseInt(durationSlider.min)) {
            e.preventDefault();
            alert('Please select a valid duration');
            return false;
        }
        modalDuration.value = duration;
        return true;
    }

    // Fetch booked dates when modal opens
    function fetchBookedDates(serviceId) {
        fetch('get_booked_dates.php?service_id=' + encodeURIComponent(serviceId))
            .then(res => res.json())
            .then(data => {
                bookedDates = data.booked_dates || [];
            });
    }

    // When modal opens, fetch booked dates
    document.getElementById('paymentModal').addEventListener('show', function() {
        const serviceId = modalServiceId.value;
        fetchBookedDates(serviceId);
    });

    // Validate date before submitting
    document.getElementById('paymentForm').addEventListener('submit', function(e) {
        const selectedDate = eventDateInput.value;
        if (bookedDates.includes(selectedDate)) {
            dateError.textContent = "This date and time is already booked. Please choose another.";
            dateError.style.display = "block";
            e.preventDefault();
        } else {
            dateError.style.display = "none";
        }
    });
});