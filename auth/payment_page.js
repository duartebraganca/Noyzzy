document.addEventListener('DOMContentLoaded', function() {
    const pricePerHour = parseFloat(document.getElementById('final-price').getAttribute('data-price-per-hour'));
    const finalPriceSpan = document.getElementById('final-price');
    const durationSlider = document.getElementById('duration-slider');
    const durationNumber = document.getElementById('duration-number');
    function updatePrice(duration) {
        const price = (pricePerHour * duration / 60).toFixed(2);
        finalPriceSpan.textContent = price;
    }
    durationSlider.addEventListener('input', function() {
        durationNumber.value = this.value;
        updatePrice(parseInt(this.value, 10));
    });
    durationNumber.addEventListener('input', function() {
        let val = parseInt(this.value, 10);
        if (isNaN(val)) val = durationSlider.min;
        if (val < durationSlider.min) val = durationSlider.min;
        if (val > durationSlider.max) val = durationSlider.max;
        this.value = val;
        durationSlider.value = val;
        updatePrice(val);
    });
    // Initialize price
    updatePrice(parseInt(durationSlider.value, 10));
}); 