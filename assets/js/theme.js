(function() {
    const storageKey = 'erp_theme';

    function getPreferredTheme() {
        const storedTheme = localStorage.getItem(storageKey);
        if (storedTheme) {
            return storedTheme;
        }

        if (window.erpInitialTheme) {
            return window.erpInitialTheme;
        }

        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
            ? 'dark'
            : 'light';
    }

    function applyTheme(theme, persist = true) {
        const isDark = theme === 'dark';
        document.documentElement.classList.toggle('dark-mode', isDark);
        if (document.body) {
            document.body.classList.toggle('dark-mode', isDark);
        }
        if (persist) {
            localStorage.setItem(storageKey, theme);
        }
        
        // Trigger custom event for theme change
        window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: theme } }));
        
        return isDark;
    }

    window.erpSaveThemePreference = function(theme) {
        if (!window.USER_ID || Number(window.USER_ID) <= 0) {
            return;
        }

        fetch('/sch_erp/api/theme-preference.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: 'theme=' + encodeURIComponent(theme)
        }).catch(() => {
            // Fail silently, preference is still stored locally.
        });
    };

    // Apply theme immediately before DOM is fully loaded
    const theme = getPreferredTheme();
    applyTheme(theme, false);

    // Also set theme after DOM is loaded for better compatibility
    document.addEventListener('DOMContentLoaded', function() {
        const currentTheme = getPreferredTheme();
        applyTheme(currentTheme, false);
    });
})();
