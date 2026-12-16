</main>
</div>
<footer class="site-footer">
    &copy; <?= date('Y') ?> Kathmandu School of Law Library &middot; Newspaper Archive
</footer>
<button type="button" id="backToTop" class="back-to-top" aria-label="Back to top">↑</button>
<?php foreach ($extraScripts ?? [] as $tag) echo $tag, "\n"; ?>
</body>
</html>
