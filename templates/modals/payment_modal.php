<?php
?>
<div id="paymentModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <div class="modal-layout">
            <div class="service-card">
                <h3 id="modalServiceTitle"></h3>
                <p id="modalMusicianNames"></p>
                <p id="modalDescription"></p>
                <p>Genre: <span id="modalGenre"></span></p>
                <p>Price per hour: €<span id="modalPricePerHour"></span></p>
                <p>Average Rating: <span id="modalRating"></span>/5</p>
                <p>Min Duration: <span id="modalMinDuration"></span> minutes</p>
                <p>Max Duration: <span id="modalMaxDuration"></span> minutes</p>
                <div id="modalMedia"></div>
            </div>
            <div class="duration-section">
                <h3>Select Duration</h3>
                <div class="slider-container">
                    <input type="range" id="durationSlider" min="0" max="0" value="0">
                    <div class="duration-display">
                        <span>Duration: </span>
                        <span id="durationValue">0</span>
                        <span> minutes</span>
                    </div>
                </div>
                <div class="total-price">
                    <span>Total Price: €</span>
                    <span id="totalPrice">0.00</span>
                </div>
                <form id="paymentForm" action="payment_page.php" method="GET">
                    <input type="hidden" id="modalServiceId" name="service_id">
                    <input type="hidden" id="modalDuration" name="duration">
                    <label for="event_date"><strong>Select Date & Time:</strong></label>
                    <input type="datetime-local" id="event_date" name="event_date" required style="margin-bottom:10px;">
                    <div id="date-error" style="color:red;display:none;margin-bottom:10px;"></div>
                    <button type="submit" id="proceedToCheckout" class="checkout-btn">Proceed to Checkout</button>
                </form>
            </div>
        </div>
    </div>
</div>