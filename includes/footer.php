<footer class="footer">
    <div class="footer-inner">
        <div class="footer-brand">
            <!--
                FOOTER LOGO: Same as navbar — replace with your own image.
                Example: <img src="/cineflix/assets/images/logo.svg" alt="Cineflix" height="28">
            -->
            <div class="footer-logo-text">CINEFLIX</div>
            <p>The Philippines' premier cinema booking platform. Book multiple seats, eat well, pay your way.</p>
            <div class="footer-social">
                <a href="#" aria-label="Facebook"><?= icon('globe', 'icon', '16') ?></a>
                <a href="#" aria-label="Instagram"><?= icon('star-outline', 'icon', '16') ?></a>
                <a href="#" aria-label="Twitter"><?= icon('globe', 'icon', '16') ?></a>
            </div>
        </div>
        <div class="footer-links">
            <h4>Explore</h4>
            <a href="/cineflix/index.php">Home</a>
            <a href="/cineflix/user/movies.php">Now Showing</a>
            <a href="/cineflix/user/branches.php">Branches</a>
            <a href="/cineflix/user/my-bookings.php">My Bookings</a>
        </div>
        <div class="footer-links">
            <h4>Help</h4>
            <a href="#">FAQs</a>
            <a href="#">Contact Us</a>
            <a href="#">Refund Policy</a>
            <a href="#">Privacy Policy</a>
        </div>
        <div class="footer-contact">
            <h4>Contact</h4>
            <p><?= icon('mobile', 'icon-inline', '16') ?> 02-8888-CINE</p>
            <p><?= icon('globe', 'icon-inline', '16') ?> hello@cineflix.ph</p>
            <p><?= icon('location', 'icon-inline', '16') ?> Metro Manila, Philippines</p>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; <?= date('Y') ?> Cineflix Philippines. All rights reserved.</p>
    </div>
</footer>

<script src="/cineflix/assets/js/main.js"></script>
<?= $extraScripts ?? '' ?>
</body>
</html>
