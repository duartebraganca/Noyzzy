<section class="search-section">
    <form id="header-search-people" class="form-area" method="GET" action="search_results.php" novalidate autocomplete="off">
        <div class="row">
            <div class="col-md-10">
                <div class="styled-input wide multi">
                    <!-- Genre -->
                    <div class="first-name">
                        <select name="genre" id="genre">
                            <option value="">Any Genre</option>
                            <?php foreach ($viewData['genres'] as $genre): ?>
                                <option value="<?= htmlspecialchars($genre['id']) ?>" <?= isset($_GET['genre']) && $_GET['genre'] === $genre['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($genre['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <label>Genre</label>
                    </div>

                    <!-- Max Price -->
                    <div class="last-name">
                        <input type="number" name="max_price" id="max_price" step="1" min="0" placeholder=" " />
                        <label>Max Price (€)</label>
                    </div>

                    <!-- Min Duration -->
                    <div class="city">
                        <input type="number" name="min_duration" id="min_duration" min="0" placeholder=" " />
                        <label>Min Duration</label>
                    </div>

                    <!-- Min Rating -->
                    <div class="state">
                        <select name="min_rating" id="min_rating">
                            <option value="">Any Rating</option>
                            <option value="1">1+</option>
                            <option value="2">2+</option>
                            <option value="3">3+</option>
                            <option value="4">4+</option>
                            <option value="5">5</option>
                        </select>
                        <label>Min Rating</label>
                    </div>
                </div>
            </div>
            <div class="col-md-2 no-pad-left-10">
                <button type="submit" name="search" class="primary-btn serach-btn">SEARCH</button>
            </div>
        </div>
    </form>
</section>