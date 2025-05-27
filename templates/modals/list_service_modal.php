<?php
// filepath: /home/leonor/LTW/ltw-project-ltw10g05/templates/modals/list_service_modal.php
?>
<div id="listServiceModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <form id="listServiceForm" method="POST" action="process_service.php" enctype="multipart/form-data" class="service-form">
            <h1>List a New Service</h1>
            <input type="hidden" name="service_id" id="service_id">
            <div class="form-columns">
                <div class="form-col">
                    <label for="title">Service Title:</label>
                    <input type="text" name="title" id="title" required>

                    <label for="description">Description:</label>
                    <textarea name="description" id="description" required></textarea>

                    <label for="genre">Music Genre:</label>
                    <select name="genre_id" id="genre" required>
                        <option value="">Select a Genre</option>
                        <?php foreach ($viewData['genres'] as $genre): ?>
                            <option value="<?= htmlspecialchars($genre['id']) ?>">
                                <?= htmlspecialchars($genre['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="price_per_hour">Hourly Rate (€):</label>
                    <input type="number" step="0.01" min="1" name="price_per_hour" id="price_per_hour" required>
                </div>
                <div class="form-col">
                    <label for="min_duration">Minimum Booking (min):</label>
                    <input type="number" name="min_duration_minutes" id="min_duration" min="1" required>

                    <label for="max_duration">Maximum Booking (min):</label>
                    <input type="number" name="max_duration_minutes" id="max_duration" min="1" required>

                    <label for="musician_search">Add Other Musicians:</label>
                    <div style="display: flex; align-items: center;">
                        <input type="text" id="musician_search" placeholder="Search username...">
                        <button type="button" id="add_musician_btn">Add</button>
                    </div>
                    <ul id="musician_list"></ul>
                    <input type="hidden" name="mentioned_users" id="mentioned_users">

                    <label for="media">Upload a Sample (Image/Video):</label>
                    <input type="file" name="media" id="media" accept="image/*,video/*">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit">Publish Service</button>
            </div>
        </form>
    </div>
</div>

