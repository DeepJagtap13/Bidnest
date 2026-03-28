// script.js - Final Timer Fix (Minimal Changes)
let cursor, ring, mx = 0, my = 0, rx = 0, ry = 0;
let currentAuctionId = null;
let currentMinBid = 0;
// ==================== THEME TOGGLE ====================
function initTheme() {
    const savedTheme = localStorage.getItem('theme') ||
                      (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    document.documentElement.setAttribute('data-theme', savedTheme);
    const themeBtn = document.getElementById('themeBtn');
    if (themeBtn) themeBtn.textContent = savedTheme === 'dark' ? '☀️' : '🌙';
}
function toggleTheme() {
    const current = document.documentElement.getAttribute('data-theme') || 'dark';
    const newTheme = current === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
    const themeBtn = document.getElementById('themeBtn');
    if (themeBtn) themeBtn.textContent = newTheme === 'dark' ? '☀️' : '🌙';
}
// ==================== CUSTOM CURSOR ====================
function initCursor() {
    cursor = document.getElementById('cursor');
    ring = document.getElementById('cursorRing');
    if (!cursor || !ring) return;
    document.addEventListener('mousemove', e => {
        mx = e.clientX;
        my = e.clientY;
        cursor.style.left = mx + 'px';
        cursor.style.top = my + 'px';
    });
    function animRing() {
        if (!ring) return;
        rx += (mx - rx) * 0.12;
        ry += (my - ry) * 0.12;
        ring.style.left = rx + 'px';
        ring.style.top = ry + 'px';
        requestAnimationFrame(animRing);
    }
    animRing();
}
// ==================== SCROLL REVEAL ====================
function initReveal() {
    document.querySelectorAll('.reveal').forEach(el => {
        new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) entry.target.classList.add('visible');
            });
        }, { threshold: 0.1 }).observe(el);
    });
}
// ==================== NORMAL BID MODAL ====================
function showBidModal(auctionId, title, currentBid, startingBid) {
    if (!auctionId) {
        alert("Please click on a live auction card to bid.");
        return;
    }

    currentAuctionId = auctionId;

    let displayBid = currentBid == 0 ? startingBid : currentBid;

    currentMinBid = currentBid > 0 
        ? Math.ceil(currentBid * 1.01) 
        : startingBid;

    // 🔥 SAFE ELEMENT FETCH (FIX)
    const modalTitle = document.getElementById('modalTitle');
    const modalItemName = document.getElementById('modalItemName');
    const modalCurrentBid = document.getElementById('modalCurrentBid');
    const bidInput = document.getElementById('bidInput');
    const bidMessage = document.getElementById('bidMessage');
    const bidModal = document.getElementById('bidModal');

    // ❌ Prevent crash if modal not present
    if (!modalTitle || !modalItemName || !modalCurrentBid || !bidInput || !bidMessage || !bidModal) {
        return;
    }

    // ✅ SET VALUES (same as your logic)
    modalTitle.textContent = "Place Your Bid";
    modalItemName.textContent = title;
    modalCurrentBid.textContent = '₹' + Number(displayBid).toLocaleString('en-IN');
    bidInput.placeholder = `Minimum ₹${currentMinBid.toLocaleString('en-IN')}`;
    bidInput.value = '';
    bidMessage.textContent = '';
    bidModal.style.display = 'flex';
}function closeBidModal() {
    document.getElementById('bidModal').style.display = 'none';
}
function confirmBid() {
    const bidAmount = parseFloat(document.getElementById('bidInput').value);
    if (!bidAmount || bidAmount < currentMinBid) {
        const msg = document.getElementById('bidMessage');
        msg.innerHTML = `⚠ Minimum bid is ₹${currentMinBid.toLocaleString('en-IN')}`;
        msg.style.color = 'var(--danger)';
        return;
    }
    fetch('place_bid.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `auction_id=${currentAuctionId}&bid_amount=${bidAmount}`
    })
    .then(r => r.json())
    .then(data => {
        const msg = document.getElementById('bidMessage');
        if (data.success) {
            msg.innerHTML = '✓ Bid placed successfully!';
            msg.style.color = 'var(--neon)';
            setTimeout(() => { closeBidModal(); refreshLiveAuctions(); }, 1500);
        } else {
            msg.innerHTML = '⚠ ' + (data.message || 'Failed');
            msg.style.color = 'var(--danger)';
        }
    })
    .catch(() => {
        const msg = document.getElementById('bidMessage');
        msg.innerHTML = '⚠ Connection error';
        msg.style.color = 'var(--danger)';
    });
}
// ==================== TOAST NOTIFICATION ====================
function showToast(message, type = 'success') {
    const existing = document.querySelector('.toast');
    if (existing) existing.remove();
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 4000);
}
// ==================== REFRESH LIVE AUCTIONS (REDESIGNED CARDS) ====================
function refreshLiveAuctions() {
    const container = document.getElementById('liveAuctionsContainer');
    if (!container) return;

    fetch('php/get_live_auctions.php')
        .then(r => r.json())
        .then(data => {
            container.innerHTML = '';
            if (data.length === 0) {
                container.innerHTML = `
                    <div style="grid-column:1/-1; text-align:center; padding:100px 40px;">
                        <div style="font-size:64px; margin-bottom:20px; opacity:0.3;">🔔</div>
                        <div style="font-family:'Bebas Neue',sans-serif; font-size:32px; margin-bottom:10px; color:var(--muted);">No Live Auctions</div>
                        <div style="font-size:14px; color:var(--tiny); max-width:360px; margin:0 auto; line-height:1.7;">Check back soon — new auctions are listed every day. Browse categories in the meantime!</div>
                    </div>`;
                return;
            }
            data.forEach((item, index) => {
                const isLive = item.live_status === 'live';
                const displayBid = parseFloat(item.current_bid == 0 ? item.starting_bid : item.current_bid);
                const category = item.category || 'Auction';
                const descText = item.description ? item.description.substring(0, 70) : 'Premium listed item';

                // Calculate time progress (what % of auction time has passed)
                const endTime = new Date(item.end_time).getTime();
                const now = Date.now();
                const totalDuration = 48 * 60 * 60 * 1000; // assume 48h total
                const remaining = Math.max(0, endTime - now);
                const progress = Math.min(100, Math.max(5, ((totalDuration - remaining) / totalDuration) * 100));

                const card = `
                    <div class="featured-card" style="animation-delay:${index * 0.1}s">
                        <div style="position:relative; overflow:hidden;">
                            <img src="${item.image_url}" alt="${item.title}" loading="lazy">
                            <div class="fc-category-badge">${category}</div>
                        </div>
                        <div class="fc-body">
                            <div class="fc-label">
                                <div class="ticker-dot"></div>
                                ${isLive ? 'LIVE NOW' : 'ACTIVE'}
                            </div>
                            <div class="fc-title">${item.title}</div>
                            <div class="fc-desc">${descText}...</div>
                            <div class="fc-bid-row">
                                <div>
                                    <div class="bid-label">Current Bid</div>
                                    <div class="bid-amount">₹${displayBid.toLocaleString('en-IN')}</div>
                                </div>
                                <div class="bid-timer">
                                    <div class="bid-label">Ends In</div>
                                    <div class="timer-val" data-endtime="${item.end_time}">--:--:--</div>
                                </div>
                            </div>
                            <div class="auction-progress">
                                <div class="auction-progress-bar" style="width:${progress}%"></div>
                            </div>
                            <button class="bid-btn" onclick="${isLive ? `openLiveWindow(${item.id}, '${item.title.replace(/'/g,"\\\\'")}')`  : `showBidModal(${item.id}, '${item.title.replace(/'/g,"\\\\'")}', ${item.current_bid}, ${item.starting_bid})`}">
                                ${isLive ? '⚡ JOIN LIVE BIDDING' : '⚡ PLACE BID'}
                            </button>
                        </div>
                    </div>`;
                container.insertAdjacentHTML('beforeend', card);
            });
        })
        .catch(err => console.error('Live auctions load error:', err));
}
// ==================== GLOBAL TIMER - FIXED ====================
setInterval(() => {
    document.querySelectorAll('.timer-val[data-endtime]').forEach(el => {
        const endTimeStr = el.getAttribute('data-endtime');
        if (!endTimeStr) return;
        const endTime = new Date(endTimeStr).getTime();
        const now = Date.now();
        let sec = Math.floor((endTime - now) / 1000);
        if (sec < 0) sec = 0;
        const h = Math.floor(sec / 3600).toString().padStart(2, '0');
        const m = Math.floor((sec % 3600) / 60).toString().padStart(2, '0');
        const s = (sec % 60).toString().padStart(2, '0');
        el.textContent = `${h}:${m}:${s}`;
    });
}, 1000);
// ==================== REAL-TIME BID NOTIFICATIONS ====================
let lastBidCheckTime = Date.now();
function checkForNewBids() {
    fetch('php/get_latest_bids.php')
        .then(r => r.json())
        .then(data => {
            data.forEach(bid => {
                if (new Date(bid.created_at).getTime() > lastBidCheckTime) {
                    showToast(`🔔 New bid on <strong>${bid.title}</strong> by ${bid.username} - ₹${parseFloat(bid.bid_amount).toLocaleString('en-IN')}`, 'success');
                    lastBidCheckTime = Date.now();
                }
            });
        })
        .catch(() => {});
}
setInterval(checkForNewBids, 3000);
// IPL Player Auction Functions
function floatAntiGravity() {
    document.querySelectorAll('.anti-gravity-card, .anti-gravity-player').forEach(el => {
        el.style.animation = 'float 4s ease-in-out infinite';
    });
}
window.addEventListener('load', floatAntiGravity);
// ==================== INIT ====================
window.addEventListener('load', () => {
    initTheme();
    initCursor();
    initReveal();
    refreshLiveAuctions();
    setInterval(refreshLiveAuctions, 8000); // Slightly slower refresh to avoid flicker
});