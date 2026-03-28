<?php
// admin/ended_auctions_list.php
$stmt = $pdo->query("
    SELECT a.*, u.username as winner_name 
    FROM auctions a 
    LEFT JOIN users u ON a.winner_id = u.id 
    WHERE a.status = 'ended' 
    ORDER BY a.end_time DESC
");
?>
<table style="width:100%; border-collapse:collapse;">
    <thead>
        <tr style="background:#1f1f2e;">
            <th style="padding:12px; text-align:left;">ID</th>
            <th style="padding:12px; text-align:left;">Title</th>
            <th style="padding:12px;">Category</th>
            <th style="padding:12px; text-align:right;">Final Price</th>
            <th style="padding:12px;">Winner</th>
            <th style="padding:12px;">Ended On</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = $stmt->fetch()): ?>
        <tr>
            <td style="padding:12px;"><?= $row['id'] ?></td>
            <td style="padding:12px;"><?= htmlspecialchars($row['title']) ?></td>
            <td style="padding:12px;"><?= htmlspecialchars($row['category']) ?></td>
            <td style="padding:12px; text-align:right; color:var(--gold);">₹<?= number_format($row['current_bid'], 0) ?></td>
            <td style="padding:12px;"><?= htmlspecialchars($row['winner_name'] ?? 'No Winner') ?></td>
            <td style="padding:12px;"><?= date('d M Y H:i', strtotime($row['end_time'])) ?></td>
        </tr>
        <?php endwhile; ?>
        <?php if ($stmt->rowCount() === 0): ?>
        <tr><td colspan="6" style="padding:40px; text-align:center; color:var(--muted);">No ended auctions yet.</td></tr>
        <?php endif; ?>
    </tbody>
</table>