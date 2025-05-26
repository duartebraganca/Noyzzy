    </main>
    <footer>
        <p>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
    </footer>

    <!-- Base JavaScript -->
    <script src="../java/main.js"></script>
    
    <!-- Page specific JavaScript -->
    <?php if (isset($page_js)): ?>
        <?php foreach ($page_js as $js): ?>
            <script src="../<?= $js ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html> 