<section class="panel room-gallery" aria-labelledby="room-preview-title">
    <div class="section-heading">
        <h2 id="room-preview-title">Room preview</h2>
        <a class="text-link" href="rooms.php">View all rooms</a>
    </div>
    <?php if ($rooms): ?>
        <div class="room-grid">
            <?php foreach ($rooms as $room): ?>
                <article class="room-card">
                    <?php $editable = false; require __DIR__ . '/room-card.php'; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="empty">No rooms have been added yet.</p>
    <?php endif; ?>
</section>
