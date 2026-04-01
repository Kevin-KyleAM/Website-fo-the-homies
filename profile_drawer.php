<?php
// Right-side profile drawer (requires session_start() already called)
?>
<style>
    .profile-overlay {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.55);
        opacity: 0;
        pointer-events: none;
        transition: opacity 160ms ease;
        z-index: 999;
    }
    .profile-drawer {
        position: fixed;
        top: 0;
        right: 0;
        height: 100vh;
        width: min(420px, 92vw);
        background: #0f0f10;
        border-left: 1px solid rgba(255, 255, 255, 0.10);
        transform: translateX(102%);
        transition: transform 180ms ease;
        z-index: 1000;
        box-shadow: -18px 0 40px rgba(0, 0, 0, 0.55);
        display: flex;
        flex-direction: column;
    }
    .profile-drawer-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 14px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.10);
        background: linear-gradient(180deg, rgba(255,152,0,0.10), rgba(0,0,0,0));
    }
    .profile-drawer-title {
        font-weight: 900;
        color: #fff;
        font-size: 14px;
        letter-spacing: 0.2px;
    }
    .profile-drawer-close {
        appearance: none;
        border: 1px solid rgba(255, 255, 255, 0.12);
        background: rgba(0, 0, 0, 0.35);
        color: #fff;
        border-radius: 10px;
        padding: 6px 10px;
        cursor: pointer;
        font-weight: 900;
    }
    .profile-drawer-close:hover { border-color: rgba(255, 152, 0, 0.9); }
    .profile-drawer-body { flex: 1; }
    .profile-frame { width: 100%; height: 100%; border: 0; display: block; background: transparent; }

    body.profile-open { overflow: hidden; }
    body.profile-open .profile-overlay { opacity: 1; pointer-events: auto; }
    body.profile-open .profile-drawer { transform: translateX(0); }
</style>

<div class="profile-overlay" data-profile-close></div>
<aside class="profile-drawer" aria-label="Profile panel" aria-hidden="true">
    <div class="profile-drawer-head">
        <div class="profile-drawer-title">My Account</div>
        <button type="button" class="profile-drawer-close" data-profile-close>Close</button>
    </div>
    <div class="profile-drawer-body">
        <iframe class="profile-frame" title="User Panel" src="user_panel.php?embed=1"></iframe>
    </div>
</aside>

<script>
    (function () {
        const body = document.body;
        const openers = document.querySelectorAll('[data-profile-toggle]');
        const closers = document.querySelectorAll('[data-profile-close]');

        function openProfile(e) {
            if (e) e.preventDefault();
            body.classList.add('profile-open');
        }
        function closeProfile() {
            body.classList.remove('profile-open');
        }

        openers.forEach(a => a.addEventListener('click', openProfile));
        closers.forEach(el => el.addEventListener('click', closeProfile));
        window.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeProfile();
        });
    })();
</script>

