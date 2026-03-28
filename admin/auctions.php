<?php
// admin/auctions.php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
require '../config.php';

// Handle Add New Auction
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_auction'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category = trim($_POST['category']);
    $image_url = trim($_POST['image_url']);
    $current_bid = (float)$_POST['current_bid'];
    $end_time = $_POST['end_time'];

    $stmt = $pdo->prepare("INSERT INTO auctions
        (title, description, category, image_url, current_bid, end_time, status, live_status)
        VALUES (?, ?, ?, ?, ?, ?, 'active', 'scheduled')");
    $stmt->execute([$title, $description, $category, $image_url, $current_bid, $end_time]);

    $success = "✅ New auction added successfully!";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Auctions - BidNest Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../styles.css">
</head>
<body>
    <!-- CURSOR -->
    <div class="cursor" id="cursor"></div>
    <div class="cursor-ring" id="cursorRing"></div>

    <div class="page">
        <nav style="padding:20px; display:flex; justify-content:space-between; align-items:center; background:#0a0a12;">
            <a href="../index.php" class="nav-logo">
                <div class="logo-mark">B</div>
                <span class="logo-text">BidNest</span>
            </a>
            <a href="dashboard.php" class="btn-ghost">← Dashboard</a>
            <a href="../logout.php" class="btn-primary" style="background:#ff3d6a;">Logout</a>
        </nav>

        <h2 style="text-align:center; margin:40px 0 20px;">Manage Auctions</h2>

        <!-- ADD NEW AUCTION FORM - Attractive Version -->
        <?php if (isset($success)): ?>
            <p style="text-align:center; color:#00ffd1; background:rgba(0,255,209,0.1); padding:15px; border-radius:12px; margin:0 20px 30px;">
                <?= $success ?>
            </p>
        <?php endif; ?>

        <div style="background: linear-gradient(135deg, #1a1a24, #0f0f18); padding: 40px; border-radius: 24px; margin: 0 20px 50px; border: 1px solid rgba(0,255,209,0.15);">
            <h2 style="text-align:center; margin-bottom:30px; color:var(--gold);">Add New Auction</h2>
            
            <form method="POST" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px,1fr)); gap:25px;">
                
                <div>
                    <label style="display:block; margin-bottom:8px; color:#aaa; font-size:14px;">Auction Title</label>
                    <input type="text" name="title" required 
                           style="width:100%; padding:16px; background:#111; border:1px solid #333; border-radius:12px; color:white; font-size:16px;">
                </div>

                <div>
                    <label style="display:block; margin-bottom:8px; color:#aaa; font-size:14px;">Category</label>
                    <select name="category" required 
                            style="width:100%; padding:16px; background:#111; border:1px solid #333; border-radius:12px; color:white; font-size:16px;">
                        <option value="">Select Category</option>
                        <option value="Car">Car</option>
                        <option value="House">House</option>
                        <option value="Watch">Watch & Jewelry</option>
                        <option value="Art">Fine Art</option>
                        <option value="Memorabilia">Memorabilia</option>
                        <option value="Land">Land & Property</option>
                    </select>
                </div>

                <div>
                    <label style="display:block; margin-bottom:8px; color:#aaa; font-size:14px;">Starting / Current Bid (₹)</label>
                    <input type="number" name="current_bid" step="1000" required 
                           style="width:100%; padding:16px; background:#111; border:1px solid #333; border-radius:12px; color:white; font-size:16px;">
                </div>

                <div>
                    <label style="display:block; margin-bottom:8px; color:#aaa; font-size:14px;">End Date & Time</label>
                    <input type="datetime-local" name="end_time" required 
                           style="width:100%; padding:16px; background:#111; border:1px solid #333; border-radius:12px; color:white; font-size:16px;">
                </div>

                <div style="grid-column: 1 / -1;">
                    <label style="display:block; margin-bottom:8px; color:#aaa; font-size:14px;">Image URL (High Quality)</label>
                    <input type="url" name="image_url" placeholder="https://example.com/your-image.jpg" required 
                           style="width:100%; padding:16px; background:#111; border:1px solid #333; border-radius:12px; color:white; font-size:16px;">
                </div>

                <div style="grid-column: 1 / -1;">
                    <label style="display:block; margin-bottom:8px; color:#aaa; font-size:14px;">Full Description</label>
                    <textarea name="description" rows="5" required 
                              style="width:100%; padding:16px; background:#111; border:1px solid #333; border-radius:12px; color:white; font-size:16px; resize:vertical;"></textarea>
                </div>

                <div style="grid-column: 1 / -1;">
                    <button type="submit" name="add_auction" 
                            style="width:100%; padding:18px; background:linear-gradient(90deg, #00ffd1, #f0c040); color:#000; font-size:18px; font-weight:700; border:none; border-radius:14px; cursor:pointer; transition:0.3s;">
                        🚀 Add New Auction to BidNest
                    </button>
                </div>
            </form>
        </div>

        <!-- EXISTING AUCTIONS TABLE - Unchanged -->
        <table style="width:100%; border-collapse:collapse; background:var(--surface); border-radius:16px; overflow:hidden;">
            <thead>
                <tr style="background:#1a1a24;">
                    <th style="padding:15px;">ID</th>
                    <th style="padding:15px;">Title</th>
                    <th style="padding:15px;">Category</th>
                    <th style="padding:15px;">Current Bid</th>
                    <th style="padding:15px;">End Time</th>
                    <th style="padding:15px;">Status</th>
                    <th style="padding:15px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $stmt = $pdo->query("SELECT * FROM auctions ORDER BY id DESC");
                while ($row = $stmt->fetch()):
                ?>
                <tr>
                    <td style="padding:15px; text-align:center;"><?= $row['id'] ?></td>
                    <td style="padding:15px;"><?= htmlspecialchars($row['title']) ?></td>
                    <td style="padding:15px;"><?= htmlspecialchars($row['category']) ?></td>
                    <td style="padding:15px;">₹<?= number_format($row['current_bid'], 0) ?></td>
                    <td style="padding:15px;"><?= date('d M Y H:i', strtotime($row['end_time'])) ?></td>
                    <td style="padding:15px;"><?= ucfirst($row['status']) ?></td>
                    <td style="padding:15px;">
                        <button onclick="endAuction(<?= $row['id'] ?>)"
                                style="background:#00ffd1; color:#000; border:none; padding:8px 16px; border-radius:8px; cursor:pointer; margin-right:8px;">
                            End Now
                        </button>
                        <button onclick="deleteAuction(<?= $row['id'] ?>)"
                                style="background:#ff3d6a; color:white; border:none; padding:8px 16px; border-radius:8px; cursor:pointer;">
                            Delete
                        </button>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <script src="../script.js"></script>
    <script>
    function endAuction(id) {
        if (!confirm('Are you sure you want to END this auction now? This will declare the current highest bidder as winner.')) {
            return;
        }
        fetch('../php/end_auction.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + id
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert('✅ Auction ended successfully! Winner declared.');
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Failed to end auction'));
            }
        })
        .catch(() => alert('Connection error'));
    }

    function deleteAuction(id) {
        if (confirm('Are you sure you want to permanently delete this auction?')) {
            fetch('../php/delete_auction.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'id=' + id
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('Auction deleted successfully');
                    location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Failed'));
                }
            });
        }
    }
    </script>
</body>
</html>