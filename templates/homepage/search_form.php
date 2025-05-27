<?php
?>
<section class="search-section">
    <form id="header-search-people" class="form-area" method="GET" action="homepage.php" novalidate autocomplete="off">
        <!-- Hidden field to indicate search mode -->
        <input type="hidden" name="search" value="1">
        
        <div class="row">
            <div class="col-md-10">
                <div class="styled-input wide multi">
                    <!-- Genre -->
                    <div class="first-name">
                        <select name="genre" id="genre">
                            <option value="">Any Genre</option>
                            <?php foreach ($viewData['genres'] as $genre): ?>
                                <?php $isSelected = isset($_GET['genre']) && $_GET['genre'] == $genre['id']; ?>
                                <option value="<?= htmlspecialchars($genre['id']) ?>" <?= $isSelected ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($genre['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <label>Genre</label>
                    </div>

                    <!-- Max Price -->
                    <div class="last-name">
                        <input type="number" name="max_price" id="max_price" 
                               value="<?= isset($_GET['max_price']) ? htmlspecialchars($_GET['max_price']) : '' ?>" 
                               step="1" min="0" placeholder=" " />
                        <label>Max Price (€)</label>
                    </div>

                    <!-- Min Duration -->
                    <div class="city">
                        <input type="number" name="min_duration" id="min_duration" 
                               value="<?= isset($_GET['min_duration']) ? htmlspecialchars($_GET['min_duration']) : '' ?>"
                               min="0" placeholder=" " />
                        <label>Min Duration</label>
                    </div>

                    <!-- Min Rating -->
                    <div class="state">
                        <select name="min_rating" id="min_rating">
                            <option value="">Any Rating</option>
                            <?php for($i = 1; $i <= 5; $i++): ?>
                                <?php $isSelected = isset($_GET['min_rating']) && $_GET['min_rating'] == $i; ?>
                                <option value="<?= $i ?>" <?= $isSelected ? 'selected' : '' ?>><?= $i ?>+</option>
                            <?php endfor; ?>
                        </select>
                        <label>Min Rating</label>
                    </div>
                </div>
            </div>
            <div class="col-md-2 no-pad-left-10">
                <button type="submit" class="primary-btn serach-btn">SEARCH</button>
            </div>
        </div>
    </form>
</section>