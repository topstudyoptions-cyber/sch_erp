<?php
$name = $_SESSION['name'] ?? 'User';
$email = $_SESSION['email'] ?? '';
$role = $_SESSION['role'] ?? 'Student';
$title = $page_title ?? 'Dashboard';
?>
<header class="app-topbar">
    <script>window.USER_ID = <?php echo json_encode($_SESSION['user_id'] ?? 0); ?>; window.erpInitialTheme = <?php echo json_encode($_SESSION['theme_preference'] ?? 'light'); ?>;</script>
    <div class="topbar-left" style="display: flex; align-items: center; gap: 1rem;">
        <button id="sidebarToggleBtn" class="sidebar-toggle-btn" aria-label="Toggle Sidebar" type="button">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
        </button>
        <div class="page-info">
            <h1 style="display: flex; align-items: center; gap: 0.5rem;">
                <?php echo $title; ?> 
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--warning);"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </h1>
            <p><?php echo date('l, F j, Y'); ?></p>
        </div>
    </div>
    
    <div class="user-profile-section">
        <!-- Notification Bell -->
        <div class="notifications-dropdown">
            <button class="notif-bell-btn" id="notifBell">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                <span class="unread-badge" id="unreadCount">0</span>
            </button>
            <div class="notif-dropdown-content" id="notifDropdown">
                <div class="notif-dropdown-header">
                    <span>Notifications</span>
                    <a href="/sch_erp/notifications-list.php">View All</a>
                </div>
                <div class="notif-items-list" id="notifList">
                    <div class="notif-loading">Loading...</div>
                </div>
            </div>
        </div>

        <button id="themeToggleBtn" class="theme-toggle" type="button" aria-label="Toggle theme" aria-pressed="false">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
            <span>Dark Mode</span>
        </button>

        <button id="customizeSidebarBtn" class="theme-toggle customize-sidebar-btn" type="button" aria-label="Customize sidebar">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #a855f7; animation: spin-slow 20s linear infinite;"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            <span>Customize UI</span>
        </button>

        <div class="user-meta">
            <span class="name"><?php echo $name; ?></span>
            <span class="role"><?php echo ucfirst($role); ?> Portal</span>
        </div>
        <div class="avatar-wrapper">
            <div class="avatar-inner">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </div>
        </div>
    </div>
</header>

<!-- Slide-out Navigation Customizer Panel -->
<div class="customizer-overlay" id="customizerOverlay"></div>
<div class="customizer-panel" id="customizerPanel">
    <div class="customizer-header">
        <div class="customizer-title-area">
            <h3>Customize Workspace</h3>
            <p>Personalize navigation, notifications &amp; appearance.</p>
        </div>
        <button class="customizer-close" id="customizerClose" aria-label="Close Customizer">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
        </button>
    </div>

    <!-- Tab Bar -->
    <div class="customizer-tabs">
        <button class="cust-tab active" data-tab="navigation" type="button">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" x2="21" y1="12" y2="12"/><line x1="3" x2="21" y1="6" y2="6"/><line x1="3" x2="21" y1="18" y2="18"/></svg>
            Navigation
        </button>
        <button class="cust-tab" data-tab="notifications" type="button">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            Notifications
        </button>
        <button class="cust-tab" data-tab="appearance" type="button">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" x2="12" y1="1" y2="3"/><line x1="12" x2="12" y1="21" y2="23"/><line x1="4.22" x2="5.64" y1="4.22" y2="5.64"/><line x1="18.36" x2="19.78" y1="18.36" y2="19.78"/><line x1="1" x2="3" y1="12" y2="12"/><line x1="21" x2="23" y1="12" y2="12"/><line x1="4.22" x2="5.64" y1="19.78" y2="18.36"/><line x1="18.36" x2="19.78" y1="5.64" y2="4.22"/></svg>
            Appearance
        </button>
    </div>

    <div class="customizer-body">
        <!-- Navigation Tab -->
        <div class="cust-tab-panel active" id="tab-navigation">
            <form id="customizerForm">
                <div class="customizer-items-list" id="customizerItemsList">
                    <!-- Populated dynamically via JavaScript -->
                </div>
            </form>
        </div>

        <!-- Notifications Tab -->
        <div class="cust-tab-panel" id="tab-notifications">
            <div class="cust-section-label">Notification Controls</div>
            <div class="customizer-items-list">
                <div class="customizer-item-row">
                    <div class="customizer-item-info">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <div><span>Notification Bell</span><small>Show / hide the bell icon</small></div>
                    </div>
                    <label class="customizer-switch">
                        <input type="checkbox" id="pref_notif_bell" checked>
                        <span class="customizer-slider"></span>
                    </label>
                </div>
                <div class="customizer-item-row">
                    <div class="customizer-item-info">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
                        <div><span>Unread Badge</span><small>Show count on bell icon</small></div>
                    </div>
                    <label class="customizer-switch">
                        <input type="checkbox" id="pref_notif_badge" checked>
                        <span class="customizer-slider"></span>
                    </label>
                </div>
                <div class="customizer-item-row">
                    <div class="customizer-item-info">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 17H2a3 3 0 0 0 3-3V9a7 7 0 0 1 14 0v5a3 3 0 0 0 3 3z"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <div><span>Live Polling</span><small>Auto-refresh notifications</small></div>
                    </div>
                    <label class="customizer-switch">
                        <input type="checkbox" id="pref_notif_poll" checked>
                        <span class="customizer-slider"></span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Appearance Tab -->
        <div class="cust-tab-panel" id="tab-appearance">
            <div class="cust-section-label">Theme &amp; Display</div>
            <div class="customizer-items-list">
                <div class="customizer-item-row">
                    <div class="customizer-item-info">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                        <div><span>Dark Mode</span><small>Switch between light &amp; dark</small></div>
                    </div>
                    <label class="customizer-switch">
                        <input type="checkbox" id="pref_dark_mode">
                        <span class="customizer-slider"></span>
                    </label>
                </div>
                <div class="customizer-item-row">
                    <div class="customizer-item-info">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9"/></svg>
                        <div><span>Show Theme Button</span><small>Display Dark/Light toggle in topbar</small></div>
                    </div>
                    <label class="customizer-switch">
                        <input type="checkbox" id="pref_show_theme_btn" checked>
                        <span class="customizer-slider"></span>
                    </label>
                </div>
                <div class="customizer-item-row">
                    <div class="customizer-item-info">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                        <div><span>Compact Sidebar</span><small>Icons-only sidebar on desktop</small></div>
                    </div>
                    <label class="customizer-switch">
                        <input type="checkbox" id="pref_compact_sidebar">
                        <span class="customizer-slider"></span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="customizer-footer">
        <button type="button" class="btn-customizer-secondary" id="customizerResetBtn">Reset All</button>
        <button type="button" class="btn-customizer-primary" id="customizerSaveBtn">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="save-icon"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            <span class="btn-text">Save Changes</span>
        </button>
    </div>
</div>

<style>
    @keyframes spin-slow {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    
    .customize-sidebar-btn:hover svg {
        animation: spin-slow 4s linear infinite !important;
    }

    /* Customizer Slide-out Panel CSS */
    .customizer-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background: rgba(15, 23, 42, 0.4);
        backdrop-filter: blur(4px);
        z-index: 1050;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .customizer-overlay.active {
        opacity: 1;
        visibility: visible;
    }
    .customizer-panel {
        position: fixed;
        top: 0;
        right: -380px;
        width: min(380px, 100%);
        height: 100vh;
        min-height: 100vh;
        box-sizing: border-box;
        background: var(--bg-surface, #ffffff);
        box-shadow: -10px 0 30px rgba(0, 0, 0, 0.12);
        z-index: 1060;
        display: flex;
        flex-direction: column;
        transition: right 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        font-family: inherit;
        overflow: hidden;
        padding-bottom: env(safe-area-inset-bottom, 0);
    }
    body.dark-mode .customizer-panel {
        background: #0f172a;
        border-left: 1px solid rgba(255, 255, 255, 0.08);
        box-shadow: -10px 0 30px rgba(0, 0, 0, 0.4);
    }
    .customizer-panel.active {
        right: 0;
    }
    @media (max-width: 480px) {
        .customizer-panel {
            width: 100%;
            right: -100%;
            padding-top: env(safe-area-inset-top, 1rem);
            padding-bottom: env(safe-area-inset-bottom, 1rem);
        }
    }
    .customizer-header {
        padding: 1.5rem;
        border-bottom: 1px solid var(--border-color, #e2e8f0);
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 1rem;
    }
    body.dark-mode .customizer-header {
        border-color: rgba(255, 255, 255, 0.08);
    }
    .customizer-title-area h3 {
        font-size: 1.15rem;
        font-weight: 700;
        color: var(--text-main, #1e293b);
        margin: 0 0 0.25rem 0;
    }
    body.dark-mode .customizer-title-area h3 {
        color: #f8fafc;
    }
    .customizer-title-area p {
        font-size: 0.8rem;
        color: var(--text-muted, #64748b);
        margin: 0;
        line-height: 1.4;
    }
    .customizer-close {
        background: none;
        border: none;
        color: var(--text-muted, #64748b);
        cursor: pointer;
        padding: 0.35rem;
        border-radius: 50%;
        transition: var(--transition, all 0.25s);
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .customizer-close:hover {
        background: rgba(99, 102, 241, 0.1);
        color: var(--primary, #6366f1);
    }
    .customizer-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
        padding: 1.5rem 1.5rem 0;
    }
    .customizer-items-list {
        display: flex;
        flex-direction: column;
        gap: 0.85rem;
    }

    /* Customizer switches styles */
    .customizer-item-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.85rem 1rem;
        background: var(--bg-body, #f8fafc);
        border: 1px solid var(--border-color, #e2e8f0);
        border-radius: var(--radius-md, 8px);
        transition: var(--transition, all 0.25s);
    }
    body.dark-mode .customizer-item-row {
        background: rgba(255, 255, 255, 0.02);
        border-color: rgba(255, 255, 255, 0.06);
    }
    .customizer-item-row:hover {
        border-color: var(--primary, #6366f1);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.05);
    }
    .customizer-item-info {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        color: var(--text-main, #1e293b);
    }
    body.dark-mode .customizer-item-info {
        color: #cbd5e1;
    }
    .customizer-item-info svg {
        color: var(--text-muted, #64748b);
        width: 18px;
        height: 18px;
        flex-shrink: 0;
        stroke-width: 2.2px;
    }
    .customizer-item-info span {
        font-size: 0.9rem;
        font-weight: 600;
    }

    /* Toggle switches CSS */
    .customizer-switch {
        position: relative;
        display: inline-block;
        width: 44px;
        height: 24px;
        cursor: pointer;
    }
    .customizer-switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    .customizer-slider {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #cbd5e1;
        transition: .3s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 24px;
    }
    body.dark-mode .customizer-slider {
        background-color: #334155;
    }
    .customizer-slider:before {
        position: absolute;
        content: "";
        height: 18px;
        width: 18px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: .3s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 50%;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .customizer-switch input:checked + .customizer-slider {
        background: linear-gradient(135deg, var(--primary, #6366f1), #8b5cf6);
    }
    .customizer-switch input:checked + .customizer-slider:before {
        transform: translateX(20px);
    }

    .customizer-footer {
        position: sticky;
        bottom: 0;
        z-index: 2;
        padding: 1rem 1.5rem calc(1rem + env(safe-area-inset-bottom, 1rem));
        border-top: 1px solid var(--border-color, #e2e8f0);
        display: flex;
        gap: 0.75rem;
        align-items: center;
        justify-content: flex-end;
        background: var(--bg-surface, #ffffff);
    }
    body.dark-mode .customizer-footer {
        background: #0f172a;
        border-color: rgba(255, 255, 255, 0.08);
    }
    @media (max-width: 640px) {
        .customizer-footer {
            flex-direction: column;
            align-items: stretch;
            justify-content: stretch;
        }
        .btn-customizer-secondary,
        .btn-customizer-primary {
            width: 100%;
        }
    }
    .btn-customizer-primary {
        flex: 1;
        background: linear-gradient(135deg, var(--primary, #6366f1), #8b5cf6);
        color: white;
        border: none;
        border-radius: var(--radius-md, 8px);
        padding: 0.75rem 1rem;
        font-weight: 600;
        font-size: 0.9rem;
        cursor: pointer;
        transition: var(--transition, all 0.25s);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
    }
    .btn-customizer-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(99, 102, 241, 0.35);
    }
    .btn-customizer-primary:active {
        transform: translateY(0);
    }
    .btn-customizer-secondary {
        background: none;
        border: 1px solid var(--border-color, #e2e8f0);
        color: var(--text-main, #1e293b);
        border-radius: var(--radius-md, 8px);
        padding: 0.75rem 1rem;
        font-weight: 600;
        font-size: 0.9rem;
        cursor: pointer;
        transition: var(--transition, all 0.25s);
    }
    body.dark-mode .btn-customizer-secondary {
        border-color: rgba(255, 255, 255, 0.12);
        color: #cbd5e1;
    }
    .btn-customizer-secondary:hover {
        background: rgba(99, 102, 241, 0.05);
        border-color: var(--primary, #6366f1);
        color: var(--primary, #6366f1);
    }

    /* Spinner animation */
    .btn-spinner {
        width: 16px;
        height: 16px;
        border: 2px solid rgba(255, 255, 255, 0.3);
        border-radius: 50%;
        border-top-color: white;
        animation: spin-slow 1s linear infinite;
        display: inline-block;
    }

    /* ── Tab Bar ── */
    .customizer-tabs {
        display: flex;
        border-bottom: 1px solid var(--border-color, #e2e8f0);
        background: var(--bg-body, #f8fafc);
        padding: 0 1rem;
        gap: 0.1rem;
        flex-shrink: 0;
    }
    body.dark-mode .customizer-tabs {
        background: rgba(255,255,255,0.02);
        border-color: rgba(255,255,255,0.08);
    }
    .cust-tab {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.75rem 0.85rem;
        background: none;
        border: none;
        border-bottom: 2px solid transparent;
        color: var(--text-muted, #64748b);
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        white-space: nowrap;
        margin-bottom: -1px;
    }
    .cust-tab:hover { color: var(--primary, #6366f1); }
    .cust-tab.active {
        color: var(--primary, #6366f1);
        border-bottom-color: var(--primary, #6366f1);
    }
    .cust-tab svg { flex-shrink: 0; }

    /* ── Tab Panels ── */
    .cust-tab-panel { display: none; }
    .cust-tab-panel.active { display: block; }

    /* ── Section Label ── */
    .cust-section-label {
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--text-muted, #94a3b8);
        margin-bottom: 0.75rem;
        padding-bottom: 0.4rem;
        border-bottom: 1px solid var(--border-color, #e2e8f0);
    }
    body.dark-mode .cust-section-label { border-color: rgba(255,255,255,0.06); }

    /* ── Info sub-text in rows ── */
    .customizer-item-info div { display: flex; flex-direction: column; gap: 0.1rem; }
    .customizer-item-info div small {
        font-size: 0.72rem;
        font-weight: 400;
        color: var(--text-muted, #94a3b8);
        line-height: 1.3;
    }

    /* ── Responsive ── */
    @media (max-width: 768px) {
        .customizer-panel { width: 340px; right: -340px; }
        .cust-tab { font-size: 0.75rem; padding: 0.65rem 0.7rem; }
    }
    @media (max-width: 480px) {
        .customizer-panel { width: 100%; right: -100%; }
        .cust-tab span { display: none; }
        .cust-tab { padding: 0.7rem 0.9rem; }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const bell = document.getElementById('notifBell');
        const dropdown = document.getElementById('notifDropdown');
        const unreadBadge = document.getElementById('unreadCount');
        const list = document.getElementById('notifList');

        // Fetch unread count initially
        updateUnreadCount();

        // Toggle dropdown
        bell.addEventListener('click', function(e) {
            e.stopPropagation();
            dropdown.classList.toggle('show');
            if (dropdown.classList.contains('show')) {
                fetchLatestNotifications();
            }
        });

        document.addEventListener('click', function() {
            dropdown.classList.remove('show');
        });

        dropdown.addEventListener('click', (e) => e.stopPropagation());

        function updateUnreadCount() {
            fetch('/sch_erp/api/notifications-api.php?action=get_unread_count')
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.unread > 0) {
                        unreadBadge.textContent = data.unread;
                        unreadBadge.style.display = 'flex';
                    } else {
                        unreadBadge.style.display = 'none';
                    }
                });
        }

        function formatDate(dateStr) {
            const date = new Date(dateStr);
            return date.toLocaleDateString() + ' ' + date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }

        function fetchLatestNotifications() {
            list.innerHTML = '<div class="notif-loading">Loading...</div>';
            fetch('/sch_erp/api/notifications-api.php?action=get_latest')
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        if (!data.notifications || data.notifications.length === 0) {
                            list.innerHTML = '<div class="notif-empty">No notifications</div>';
                            return;
                        }

                        list.innerHTML = '';
                        data.notifications.forEach(n => {
                            const item = document.createElement('a');
                            item.href = '/sch_erp/notifications-list.php?id=' + n.id;
                            item.className = 'notif-dropdown-item' + (n.is_read == 0 ? ' unread' : '');
                            item.innerHTML = `
                                <div class="notif-item-title">${n.title}</div>
                                <div class="notif-item-time">${formatDate(n.created_at)}</div>
                            `;
                            list.appendChild(item);
                        });
                    } else {
                        list.innerHTML = '<div class="notif-empty">Error loading notifications</div>';
                        console.error('Notification API Error:', data.message);
                    }
                })
                .catch(err => {
                    list.innerHTML = '<div class="notif-empty">Network Error</div>';
                    console.error('Fetch Error:', err);
                });
        }

        // Poll for new notifications every 60 seconds
        setInterval(updateUnreadCount, 60000);

        const themeToggle = document.getElementById('themeToggleBtn');
        if (themeToggle) {
            // Set initial state correctly
            const isDarkMode = document.documentElement.classList.contains('dark-mode') || document.body.classList.contains('dark-mode');
            updateThemeToggle(isDarkMode);
            
            themeToggle.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                
                const isDark = !document.documentElement.classList.contains('dark-mode');
                
                // Apply theme to both html and body
                document.documentElement.classList.toggle('dark-mode', isDark);
                if (document.body) {
                    document.body.classList.toggle('dark-mode', isDark);
                }
                
                localStorage.setItem('erp_theme', isDark ? 'dark' : 'light');
                updateThemeToggle(isDark);
                
                if (window.erpSaveThemePreference) {
                    window.erpSaveThemePreference(isDark ? 'dark' : 'light');
                }
            });
        }

        function updateThemeToggle(isDark) {
            if (!themeToggle) return;
            const icon = isDark 
                ? '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a9 9 0 0 0 0 18 9 9 0 0 1 0-18z"/></svg>'
                : '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>';
            const text = isDark ? 'Light Mode' : 'Dark Mode';
            
            themeToggle.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            themeToggle.innerHTML = icon + '<span>' + text + '</span>';
        }

        updateThemeToggle(document.documentElement.classList.contains('dark-mode'));

        // ============================================
        // CUSTOM SIDEBAR NAVIGATION CUSTOMIZER SYSTEM
        // ============================================
        
        const customizeBtn = document.getElementById('customizeSidebarBtn');
        const customizerPanel = document.getElementById('customizerPanel');
        const customizerOverlay = document.getElementById('customizerOverlay');
        const customizerClose = document.getElementById('customizerClose');
        const customizerSave = document.getElementById('customizerSaveBtn');
        const customizerReset = document.getElementById('customizerResetBtn');
        const customizerItemsList = document.getElementById('customizerItemsList');
        
        if (customizeBtn && customizerPanel && customizerOverlay) {
            
            // ── Tab switching ──
            document.querySelectorAll('.cust-tab').forEach(tab => {
                tab.addEventListener('click', function() {
                    document.querySelectorAll('.cust-tab').forEach(t => t.classList.remove('active'));
                    document.querySelectorAll('.cust-tab-panel').forEach(p => p.classList.remove('active'));
                    this.classList.add('active');
                    const panel = document.getElementById('tab-' + this.dataset.tab);
                    if (panel) panel.classList.add('active');
                });
            });

            // ── Open panel ──
            customizeBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                populateNavItems();
                syncAppearanceToggles();
                syncNotifToggles();
                customizerPanel.classList.add('active');
                customizerOverlay.classList.add('active');
                if (window.innerWidth <= 768) document.body.style.overflow = 'hidden';
            });

            // ── Close ──
            function closeCustomizer() {
                customizerPanel.classList.remove('active');
                customizerOverlay.classList.remove('active');
                document.body.style.overflow = '';
            }
            customizerClose.addEventListener('click', closeCustomizer);
            customizerOverlay.addEventListener('click', closeCustomizer);
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape' && customizerPanel.classList.contains('active')) closeCustomizer();
            });

            // ── Populate Navigation tab ──
            function populateNavItems() {
                customizerItemsList.innerHTML = '';
                const sidebarItems = document.querySelectorAll('.nav-menu li[data-sidebar-id]');
                if (sidebarItems.length === 0) {
                    customizerItemsList.innerHTML = '<div style="text-align:center;padding:2rem;color:var(--text-muted);font-size:0.85rem;">No customizable items found.</div>';
                    return;
                }
                sidebarItems.forEach(li => {
                    const id = li.getAttribute('data-sidebar-id');
                    const labelSpan = li.querySelector('.nav-link span');
                    const label = labelSpan ? labelSpan.textContent.trim() : 'Menu Item';
                    const iconSvg = li.querySelector('.nav-link svg');
                    const iconMarkup = iconSvg ? iconSvg.outerHTML : '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/></svg>';
                    const isVisible = !li.classList.contains('sidebar-item-hidden');
                    const row = document.createElement('div');
                    row.className = 'customizer-item-row';
                    row.innerHTML = `<div class="customizer-item-info">${iconMarkup}<span>${label}</span></div>
                        <label class="customizer-switch">
                            <input type="checkbox" data-item-id="${id}" ${isVisible ? 'checked' : ''}>
                            <span class="customizer-slider"></span>
                        </label>`;
                    customizerItemsList.appendChild(row);
                });
            }

            // ── Sync Appearance toggles from localStorage ──
            function syncAppearanceToggles() {
                const stored = loadAllPrefs();
                const darkEl  = document.getElementById('pref_dark_mode');
                const themeEl = document.getElementById('pref_show_theme_btn');
                const compEl  = document.getElementById('pref_compact_sidebar');
                if (darkEl)  darkEl.checked  = document.documentElement.classList.contains('dark-mode');
                if (themeEl) themeEl.checked = stored.show_theme_btn !== false;
                if (compEl)  compEl.checked  = stored.compact_sidebar === true;

                // Live dark mode toggle inside panel
                if (darkEl && !darkEl._bound) {
                    darkEl._bound = true;
                    darkEl.addEventListener('change', function() {
                        const isDark = this.checked;
                        document.documentElement.classList.toggle('dark-mode', isDark);
                        document.body.classList.toggle('dark-mode', isDark);
                        localStorage.setItem('erp_theme', isDark ? 'dark' : 'light');
                        updateThemeToggle(isDark);
                        if (window.erpSaveThemePreference) window.erpSaveThemePreference(isDark ? 'dark' : 'light');
                    });
                }
            }

            // ── Sync Notifications toggles from localStorage ──
            function syncNotifToggles() {
                const stored   = loadAllPrefs();
                const bellEl   = document.getElementById('pref_notif_bell');
                const badgeEl  = document.getElementById('pref_notif_badge');
                const pollEl   = document.getElementById('pref_notif_poll');
                if (bellEl)  bellEl.checked  = stored.notif_bell  !== false;
                if (badgeEl) badgeEl.checked = stored.notif_badge !== false;
                if (pollEl)  pollEl.checked  = stored.notif_poll  !== false;
            }

            // ── Load all UI prefs from localStorage ──
            function loadAllPrefs() {
                try { return JSON.parse(localStorage.getItem('erp_ui_prefs') || '{}'); }
                catch(e) { return {}; }
            }

            // ── Apply nav sidebar prefs ──
            function applySidebarPreferences(navPrefs) {
                Object.keys(navPrefs).forEach(id => {
                    const li = document.querySelector(`.nav-menu li[data-sidebar-id="${id}"]`);
                    if (li) li.classList.toggle('sidebar-item-hidden', !navPrefs[id]);
                });
            }

            // ── Apply notification prefs ──
            function applyNotifPrefs(prefs) {
                const bellWrapper = document.querySelector('.notifications-dropdown');
                const badge       = document.getElementById('unreadCount');
                if (bellWrapper) bellWrapper.style.display = prefs.notif_bell === false ? 'none' : '';
                if (badge)       badge.style.display       = prefs.notif_badge === false ? 'none' : '';
            }

            // ── Apply appearance prefs ──
            function applyAppearancePrefs(prefs) {
                const themeBtn = document.getElementById('themeToggleBtn');
                if (themeBtn) themeBtn.style.display = prefs.show_theme_btn === false ? 'none' : '';
                document.body.classList.toggle('sidebar-compact', prefs.compact_sidebar === true);
            }

            // ── Save (Optimistic UI – instant close, background API) ──
            customizerSave.addEventListener('click', function(e) {
                e.preventDefault();

                // Collect nav prefs
                const navPrefs = {};
                customizerItemsList.querySelectorAll('input[data-item-id]').forEach(inp => {
                    navPrefs[inp.getAttribute('data-item-id')] = inp.checked;
                });

                // Collect UI prefs
                const uiPrefs = {
                    notif_bell:      document.getElementById('pref_notif_bell')?.checked     ?? true,
                    notif_badge:     document.getElementById('pref_notif_badge')?.checked    ?? true,
                    notif_poll:      document.getElementById('pref_notif_poll')?.checked     ?? true,
                    show_theme_btn:  document.getElementById('pref_show_theme_btn')?.checked ?? true,
                    compact_sidebar: document.getElementById('pref_compact_sidebar')?.checked ?? false,
                };

                // 1) Apply instantly to DOM
                applySidebarPreferences(navPrefs);
                applyNotifPrefs(uiPrefs);
                applyAppearancePrefs(uiPrefs);

                // 2) Persist to localStorage (synchronous – instant)
                localStorage.setItem('sidebar_preferences', JSON.stringify(navPrefs));
                localStorage.setItem('erp_ui_prefs', JSON.stringify(uiPrefs));
                window.ERP_SIDEBAR_PREFERENCES = navPrefs;

                // 3) Close panel & show toast immediately
                closeCustomizer();
                showToast('Preferences saved!', 'success');

                // 4) Fire API in background (non-blocking)
                fetch('/sch_erp/api/sidebar-preferences.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ preferences: navPrefs, ui_prefs: uiPrefs })
                }).catch(() => {}); // silently ignore server errors
            });

            // ── Reset (Optimistic UI) ──
            customizerReset.addEventListener('click', function(e) {
                e.preventDefault();

                // Reset nav checkboxes
                const navPrefs = {};
                customizerItemsList.querySelectorAll('input[data-item-id]').forEach(inp => {
                    inp.checked = true;
                    navPrefs[inp.getAttribute('data-item-id')] = true;
                });

                // Reset UI toggle checkboxes
                ['pref_notif_bell','pref_notif_badge','pref_notif_poll','pref_show_theme_btn'].forEach(id => {
                    const el = document.getElementById(id); if (el) el.checked = true;
                });
                const compEl = document.getElementById('pref_compact_sidebar');
                if (compEl) compEl.checked = false;

                const uiPrefs = { notif_bell: true, notif_badge: true, notif_poll: true, show_theme_btn: true, compact_sidebar: false };

                // Apply + save + close instantly
                applySidebarPreferences(navPrefs);
                applyNotifPrefs(uiPrefs);
                applyAppearancePrefs(uiPrefs);
                localStorage.removeItem('sidebar_preferences');
                localStorage.setItem('erp_ui_prefs', JSON.stringify(uiPrefs));
                window.ERP_SIDEBAR_PREFERENCES = {};
                closeCustomizer();
                showToast('Settings reset to defaults!', 'success');

                // Background API
                fetch('/sch_erp/api/sidebar-preferences.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ preferences: navPrefs, ui_prefs: uiPrefs })
                }).catch(() => {});
            });

            // ── Apply saved prefs on page load (instant, no network) ──
            (function initPrefs() {
                try {
                    const navRaw = localStorage.getItem('sidebar_preferences');
                    if (navRaw) {
                        const parsed = JSON.parse(navRaw);
                        if (parsed && typeof parsed === 'object') {
                            window.ERP_SIDEBAR_PREFERENCES = parsed;
                            applySidebarPreferences(parsed);
                        }
                    } else if (window.ERP_SIDEBAR_PREFERENCES && Object.keys(window.ERP_SIDEBAR_PREFERENCES).length > 0) {
                        applySidebarPreferences(window.ERP_SIDEBAR_PREFERENCES);
                    }
                    const uiPrefs = loadAllPrefs();
                    if (Object.keys(uiPrefs).length > 0) {
                        applyNotifPrefs(uiPrefs);
                        applyAppearancePrefs(uiPrefs);
                    }
                } catch(e) { console.error('ERP prefs init error', e); }
            })();
        }
        
        // ============================================
        // LIGHTWEIGHT TOAST NOTIFICATION SYSTEM
        // ============================================
        
        function showToast(message, type = 'success') {
            let container = document.getElementById('erpToastContainer');
            if (!container) {
                container = document.createElement('div');
                container.id = 'erpToastContainer';
                container.style.cssText = `
                    position: fixed;
                    bottom: 24px;
                    right: 24px;
                    z-index: 2000;
                    display: flex;
                    flex-direction: column;
                    gap: 12px;
                    pointer-events: none;
                `;
                document.body.appendChild(container);
            }
            
            const toast = document.createElement('div');
            toast.className = `erp-toast erp-toast-${type}`;
            
            let icon = '';
            let bgColor = '';
            
            if (type === 'success') {
                icon = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';
                bgColor = 'linear-gradient(135deg, #10b981, #059669)';
            } else if (type === 'error') {
                icon = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" x2="9" y1="9" y2="15"/><line x1="9" x2="15" y1="9" y2="15"/></svg>';
                bgColor = 'linear-gradient(135deg, #ef4444, #dc2626)';
            } else {
                icon = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>';
                bgColor = 'linear-gradient(135deg, #f59e0b, #d97706)';
            }
            
            toast.style.cssText = `
                background: ${bgColor};
                color: white;
                padding: 12px 20px;
                border-radius: 8px;
                box-shadow: 0 10px 25px rgba(0,0,0,0.15);
                display: flex;
                align-items: center;
                gap: 12px;
                font-weight: 600;
                font-size: 0.85rem;
                opacity: 0;
                transform: translateY(20px) scale(0.95);
                transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
                pointer-events: auto;
                min-width: 280px;
            `;
            
            toast.innerHTML = `
                <span style="display:flex;align-items:center;justify-content:center;background:rgba(255,255,255,0.20);padding:4px;border-radius:50%;">${icon}</span>
                <span style="font-family:inherit;">${message}</span>
            `;
            
            container.appendChild(toast);
            
            // Trigger animate-in reflow
            setTimeout(() => {
                toast.style.opacity = '1';
                toast.style.transform = 'translateY(0) scale(1)';
            }, 50);
            
            // Remove with fade out
            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-20px) scale(0.95)';
                setTimeout(() => {
                    toast.remove();
                }, 300);
            }, 4000);
        }
    });
</script>
<script defer src="/sch_erp/assets/js/theme.js"></script>
