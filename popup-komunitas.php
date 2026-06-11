<?php
// Mulai session jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Admin tidak melihat popup
if (isset($_SESSION['admin_id'])) {
    return;
}

// Tentukan status VIP dari konteks halaman yang meng-include file ini.
// - index.php men-set $isVipUser (bool)
// - quiz.php men-set $isVip (bool)
// Kita cek kedua variabel itu.
$_popupIsVip = false;

// Cek variabel dari halaman parent
if (isset($isVipUser) && $isVipUser === true) {
    $_popupIsVip = true;
}
if (isset($isVip) && $isVip === true) {
    $_popupIsVip = true;
}

// Fallback: cek session VIP secara langsung
if (!$_popupIsVip && !empty($_SESSION['vip_user_id']) && !empty($_SESSION['vip_session_token'])) {
    // Ada session VIP aktif, anggap user VIP
    $_popupIsVip = true;
}

// Popup tampil untuk SEMUA user (free & VIP), kecuali admin
// VIP user mendapat class tambahan 'vip-popup' untuk styling berbeda
?>
<!-- POPUP KOMUNITAS — Untuk semua user (free & VIP) -->
<div id="community-popup" class="popup-overlay <?= $_popupIsVip ? 'vip-popup' : '' ?>" style="opacity:0;visibility:hidden;pointer-events:none;">
    <div class="popup-box">
        <button class="popup-close-btn" onclick="closePopup()" aria-label="Tutup">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
        
        <div class="popup-inner">
            <div class="popup-badge-icon">
                <img src="ikuze.png" alt="icon" style="width: 120px; height: 120px;">
            </div>
            <p class="popup-sub">Join Komunitas IKUZE JAPAN</p>
            
            <div class="popup-btns">
                <a href="https://whatsapp.com/channel/0029Vb7hzsdDzgTKCVpmJI0Y" target="_blank" class="popup-btn wa">
                    Ikuti Saluran WA
                </a>
                <a href="https://chat.whatsapp.com/DmVyvk8Twuc7ozZXUsgO9f" target="_blank" class="popup-btn grp">
                    Gabung Grup JFT
                </a>
                <a href="https://chat.whatsapp.com/CigMsJAw9biGfRkQSRgHbU" target="_blank" class="popup-btn grp">
                    Gabung Grup Kaiwa
                </a>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    'use strict';

    var POPUP_KEY = 'ikuzePopupShown';
    var POPUP_DELAY_MS = 5000; // 5 detik

    function showPopup() {
        var popup = document.getElementById('community-popup');
        if (!popup) return;
        
        // Set visibility dan opacity lewat style langsung + class
        popup.style.opacity = '';
        popup.style.visibility = '';
        popup.style.pointerEvents = '';
        popup.classList.add('show');
        
        // Tandai sudah tampil di sesi tab ini
        try {
            sessionStorage.setItem(POPUP_KEY, '1');
        } catch(e) {
            // sessionStorage tidak tersedia (private browsing, dll)
        }
    }

    function closePopup() {
        var popup = document.getElementById('community-popup');
        if (!popup) return;
        popup.classList.remove('show');
        // Sembunyikan kembali setelah transisi selesai
        setTimeout(function() {
            if (!popup.classList.contains('show')) {
                popup.style.opacity = '0';
                popup.style.visibility = 'hidden';
                popup.style.pointerEvents = 'none';
            }
        }, 400);
    }

    // Expose closePopup ke global scope agar tombol X bisa memanggilnya
    window.closePopup = closePopup;

    // Tutup popup jika klik area luar
    window.addEventListener('click', function(event) {
        var popup = document.getElementById('community-popup');
        if (event.target === popup) {
            closePopup();
        }
    });

    // Cek apakah popup sudah pernah tampil di sesi tab ini
    var alreadyShown = false;
    try {
        alreadyShown = sessionStorage.getItem(POPUP_KEY) === '1';
    } catch(e) {
        alreadyShown = false;
    }

    if (!alreadyShown) {
        // Tunggu DOM ready, lalu delay 5 detik
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                setTimeout(showPopup, POPUP_DELAY_MS);
            });
        } else {
            // DOM sudah ready (script dijalankan setelah HTML)
            setTimeout(showPopup, POPUP_DELAY_MS);
        }
    }
})();
</script>