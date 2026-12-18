@auth
<script>
(function () {
    var timeoutMs = {{ (int) config('session.lifetime', 5) * 60 * 1000 }};
    var logoutUrl = @json(route('logout.get', ['inactive' => 1]));
    var storageKey = 'qdop_last_activity';
    var timerId = null;

    function now() {
        return Date.now();
    }

    function redirectToLogout() {
        window.location.href = logoutUrl;
    }

    function scheduleTimer() {
        if (timerId) {
            clearTimeout(timerId);
        }
        timerId = setTimeout(checkInactivity, timeoutMs);
    }

    function recordActivity() {
        try {
            localStorage.setItem(storageKey, String(now()));
        } catch (e) {}
        scheduleTimer();
    }

    function checkInactivity() {
        var last = now();
        try {
            var stored = parseInt(localStorage.getItem(storageKey), 10);
            if (!isNaN(stored)) {
                last = stored;
            }
        } catch (e) {}

        var elapsed = now() - last;
        if (elapsed >= timeoutMs) {
            redirectToLogout();
        } else {
            timerId = setTimeout(checkInactivity, timeoutMs - elapsed);
        }
    }

    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach(function (evt) {
        document.addEventListener(evt, recordActivity, { passive: true });
    });

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            checkInactivity();
        }
    });

    recordActivity();
})();
</script>
@endauth
