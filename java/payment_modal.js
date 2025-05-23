const modal = document.getElementById("paymentModal");
const span = modal.querySelector(".close");
const slider = document.getElementById("durationSlider");
const durationValue = document.getElementById("durationValue");
const totalPrice = document.getElementById("totalPrice");
const confirmBtn = document.getElementById("confirmPayment");
let currentServiceId = null;

// Add click handlers to all simulate payment buttons
document.querySelectorAll('.simulate-payment-btn').forEach(button => {
    button.onclick = function() {
        const serviceId = this.dataset.serviceId;
        const pricePerHour = parseFloat(this.dataset.pricePerHour);
        const minDuration = parseInt(this.dataset.minDuration);
        const maxDuration = parseInt(this.dataset.maxDuration);
        
        // Get the service card data
        const serviceCard = this.closest('.service-card');
        
        // Update modal service details
        document.getElementById('modalServiceTitle').textContent = serviceCard.querySelector('h3 a').textContent;
        document.getElementById('modalMusicianNames').innerHTML = serviceCard.querySelector('p:nth-of-type(1)').innerHTML;
        document.getElementById('modalDescription').textContent = serviceCard.querySelector('p:nth-of-type(2)').textContent;
        document.getElementById('modalGenre').textContent = serviceCard.querySelector('p:nth-of-type(3)').textContent.replace('Genre: ', '');
        document.getElementById('modalPricePerHour').textContent = pricePerHour;
        document.getElementById('modalRating').textContent = serviceCard.querySelector('p:nth-of-type(5)').textContent.replace('Average Rating: ', '').replace('/5', '');
        document.getElementById('modalMinDuration').textContent = minDuration;
        document.getElementById('modalMaxDuration').textContent = maxDuration;
        
        // Handle media if exists
        const mediaElement = serviceCard.querySelector('img');
        const modalMedia = document.getElementById('modalMedia');
        if (mediaElement) {
            modalMedia.innerHTML = `<img src="${mediaElement.src}" alt="Service Media" style="max-width: 200px; max-height: 200px;">`;
        } else {
            modalMedia.innerHTML = '';
        }
        
        // Update slider values
        slider.min = minDuration;
        slider.max = maxDuration;
        slider.value = minDuration;
        
        // Update displays
        durationValue.textContent = minDuration;
        const hours = minDuration / 60;
        totalPrice.textContent = (pricePerHour * hours).toFixed(2);
        
        // Store current service ID
        currentServiceId = serviceId;
        
        // Show modal
        modal.style.display = "block";
    }
});

span.onclick = function() {
    modal.style.display = "none";
}

// Update duration and price when slider moves
slider.oninput = function() {
    const duration = this.value;
    durationValue.textContent = duration;
    const pricePerHour = parseFloat(document.querySelector(`[data-service-id="${currentServiceId}"]`).dataset.pricePerHour);
    const hours = duration / 60;
    const total = (pricePerHour * hours).toFixed(2);
    totalPrice.textContent = total;
}


// Proceed to checkout
confirmBtn.onclick = function() {
    const duration = slider.value;
    window.location.href = `payment_page.php?service_id=${currentServiceId}&duration=${duration}`;
} 