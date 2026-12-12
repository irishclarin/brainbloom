<?php
/** StudySpace — footer. Expects optional $pageChart and $extraScripts. */
?>
        </main>

        <footer class="app-footer">
            <span>StudySpace · Built for focused students</span>
            <span class="app-footer-dot">•</span>
            <span><?= e(date('Y')) ?> · Small steps, every day.</span>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>window.STUDYSPACE_BASE = <?= json_encode(BASE_URL) ?>;</script>
<script src="<?= url('assets/js/script.js') ?>"></script>
<?= $extraScripts ?? '' ?>
</body>
</html>
