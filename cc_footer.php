</main>
<footer class="cc-footer mt-auto">
    <div class="container">
        <div class="row">
            <div class="col-md-6">
                <strong class="text-light">Career Coach</strong>
                <p class="small mb-0">Practical tools and real conversations for anyone taking their next career step at school, after graduation, or in those first few roles.</p>
            </div>
            <div class="col-md-6 text-md-right small">
                <a href="home.php" class="text-warning">Home</a>
                <?php if (!empty($_SESSION['user_id'])): ?>
                    &middot; <a href="subscription.php" class="text-warning">Subscription</a>
                <?php else: ?>
                    &middot; <a href="register.php" class="text-warning">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</footer>
</body>
</html>
