<?php
// admin/auctions_list.php
$stmt = $pdo->query("SELECT * FROM auctions ORDER BY id DESC");
?>
<table style="width:100%; border-collapse:collapse;">
    <thead>
        <tr style="background:#1f1f2e;">
            <th style="padding:12px; text-align:left;">ID</th>
            <th style="padding:12px; text-align:left;">Title</th>
            <th style="padding:12px;">Category</th>
            <th style="padding:12px; text-align:right;">Current Bid</th>
            <th style="padding:12px;">End Time</th>
            <th style="padding:12px;">Status</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = $stmt->fetch()): ?>
        <tr>
            <td style="padding:12px;"><?= $row['id'] ?></td>
            <td style="padding:12px;"><?= htmlspecialchars($row['title']) ?></td>
            <td style="padding:12px;"><?= htmlspecialchars($row['category']) ?></td>
            <td style="padding:12px; text-align:right;">₹<?= number_format($row['current_bid'], 0) ?></td>
            <td style="padding:12px;"><?= date('d M Y H:i', strtotime($row['end_time'])) ?></td>
            <td style="padding:12px;"><?= ucfirst($row['status']) ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>