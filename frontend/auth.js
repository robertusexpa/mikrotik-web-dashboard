// Dikembangkan dengan bantuan AI: Claude Sonnet 5.5 (Anthropic)
// Memastikan pengguna sudah login. Jika belum, diarahkan ke login.html.
(function () {
    var html = document.documentElement;
    html.style.visibility = 'hidden';

    var origFetch = window.fetch.bind(window);

    function toLogin() { location.replace('login.html'); }

    // Jika backend menjawab 401 (sesi habis), kembali ke halaman login
    window.fetch = function () {
        var args = arguments;
        return origFetch.apply(null, args).then(function (res) {
            if (res.status === 401 && String(args[0]).indexOf('api.php') !== -1) { toLogin(); }
            return res;
        });
    };

    function ready(fn) {
        if (document.readyState !== 'loading') { fn(); }
        else { document.addEventListener('DOMContentLoaded', fn); }
    }

    origFetch('/backend/auth.php?action=me', {cache: 'no-store'})
        .then(function (r) { if (!r.ok) { throw new Error('belum login'); } return r.json(); })
        .then(function (data) {
            html.style.visibility = '';
            ready(function () {
                var nav = document.querySelector('.nav');
                if (!nav) { return; }
                var link = document.createElement('a');
                link.href = '#';
                link.textContent = 'Keluar (' + data.user + ')';
                link.addEventListener('click', function (e) {
                    e.preventDefault();
                    origFetch('/backend/auth.php?action=logout', {method: 'POST'}).then(toLogin, toLogin);
                });
                nav.appendChild(link);
            });
        })
        .catch(toLogin);
})();
