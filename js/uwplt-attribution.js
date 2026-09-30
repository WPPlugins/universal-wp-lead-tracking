/*!
 * Universal WP Lead Tracking - visitor attribution
 *
 * Captures what brought a visitor to the site ON ARRIVAL, in the browser, and
 * keeps it in a first-party cookie (uwplt_attr) until they submit a form.
 *
 * Why the browser and not PHP: with page caching PHP never runs for the landing
 * page, so the first request PHP sees is often an internal page and the site
 * itself gets recorded as the referrer.
 *
 * Two touches are kept:
 *   first - what originally brought the visitor. Written once, never overwritten.
 *   last  - what brought them back most recently. Only updated by a new
 *           non-direct arrival, so browsing internal pages never overwrites it.
 *
 * Channel names match the IBH Hub: google_ads, microsoft_ads, facebook, social,
 * paid, organic, email, referral, campaign, direct.
 */
(function (w, d) {
    'use strict';

    var COOKIE  = 'uwplt_attr';
    var DAYS    = 90;
    var MAX_LEN = 3800;     // encoded cookie value limit, keeps the cookie under 4KB

    // Click IDs in priority order. A paid click carries BOTH a click ID and a
    // search engine referrer, so click IDs must be tested before the referrer.
    var CLICK_IDS = [
        ['gclid',     'google_ads',    'google_ads'],
        ['gbraid',    'google_ads',    'google_ads'],
        ['wbraid',    'google_ads',    'google_ads'],
        ['msclkid',   'microsoft_ads', 'microsoft_ads'],
        ['fbclid',    'facebook',      'facebook'],
        ['ttclid',    'social',        'tiktok'],
        ['li_fat_id', 'social',        'linkedin']
    ];

    var SEARCH_HOSTS = {
        'google.': 'google', 'bing.': 'bing', 'duckduckgo.': 'duckduckgo',
        'yahoo.': 'yahoo', 'ecosia.': 'ecosia', 'brave.': 'brave',
        'baidu.': 'baidu', 'yandex.': 'yandex'
    };

    // Matched as an exact host or a subdomain of it.
    var SOCIAL_HOSTS = [
        'facebook.com', 'fb.com', 'instagram.com', 'twitter.com', 't.co', 'x.com',
        'linkedin.com', 'lnkd.in', 'pinterest.com', 'reddit.com', 'youtube.com',
        'tiktok.com', 'snapchat.com', 'threads.net', 'tumblr.com'
    ];

    // Per-field length caps.
    // The click ID cap is generous on purpose: a truncated gclid is silently useless for
    // conversion imports. If the cookie gets too big, encode() trims the URLs, never the click ID.
    var CAP = { landing: 500, referrer: 300, source: 80, text: 100, click: 255 };

    function params() {
        var out = {};
        try {
            var q = new URLSearchParams(w.location.search);
            q.forEach(function (v, k) { out[k.toLowerCase()] = v; });
        } catch (e) { /* very old browser: attribution degrades to referrer only */ }
        return out;
    }

    function host(url) {
        try { return new URL(url).hostname.replace(/^www\./, '').toLowerCase(); }
        catch (e) { return ''; }
    }

    function isInternal(h) {
        if (!h) { return false; }
        var here = d.location.hostname.replace(/^www\./, '').toLowerCase();
        return h === here || h.slice(-(here.length + 1)) === '.' + here;
    }

    function searchEngine(h) {
        if (h.indexOf('mail.') === 0) { return ''; }    // webmail is a referral, not a search
        for (var k in SEARCH_HOSTS) {
            if (h.indexOf(k) === 0 || h.indexOf('.' + k) > -1) { return SEARCH_HOSTS[k]; }
        }
        return '';
    }

    function isSocial(h) {
        for (var i = 0; i < SOCIAL_HOSTS.length; i++) {
            var s = SOCIAL_HOSTS[i];
            if (h === s || h.slice(-(s.length + 1)) === '.' + s) { return true; }
        }
        return false;
    }

    function cut(v, n) {
        return String(v || '').slice(0, n);
    }

    /**
     * Classify this arrival. Priority: click ID, then UTM, then external
     * referrer, otherwise direct. Internal referrers are ignored.
     */
    function classify() {
        var p   = params();
        var ref = d.referrer || '';
        var rh  = host(ref);

        var touch = {
            t:        Date.now(),
            landing:  cut(w.location.href, CAP.landing),
            referrer: isInternal(rh) ? '' : cut(ref, CAP.referrer),
            campaign: cut(p.utm_campaign, CAP.text),
            term:     cut(p.utm_term, CAP.text),
            content:  cut(p.utm_content, CAP.text),
            channel:  '',
            source:   '',
            click_id: ''
        };

        // 1. Click ID
        for (var i = 0; i < CLICK_IDS.length; i++) {
            var key = CLICK_IDS[i][0];
            if (p[key]) {
                touch.channel  = CLICK_IDS[i][1];
                touch.source   = cut(p.utm_source || CLICK_IDS[i][2], CAP.source);
                touch.click_id = cut(key + ':' + p[key], CAP.click);
                return touch;
            }
        }

        // 2. UTM (utm_medium=organic covers Google Business Profile links)
        if (p.utm_source || p.utm_medium) {
            var medium = (p.utm_medium || '').toLowerCase();
            if (medium === 'organic') { touch.channel = 'organic'; }
            else if (/cpc|ppc|paid|display|retarget/.test(medium)) { touch.channel = 'paid'; }
            else if (/email|newsletter/.test(medium)) { touch.channel = 'email'; }
            else if (/social/.test(medium)) { touch.channel = 'social'; }
            else { touch.channel = 'campaign'; }
            touch.source = cut(p.utm_source || 'unknown', CAP.source);
            return touch;
        }

        // 3. External referrer
        if (rh && !isInternal(rh)) {
            var eng = searchEngine(rh);
            if (eng) { touch.channel = 'organic'; touch.source = eng; }
            else if (isSocial(rh)) { touch.channel = 'social'; touch.source = cut(rh, CAP.source); }
            else { touch.channel = 'referral'; touch.source = cut(rh, CAP.source); }
            return touch;
        }

        // 4. Direct
        touch.channel = 'direct';
        touch.source  = 'direct';
        return touch;
    }

    function read() {
        try {
            var m = d.cookie.match(new RegExp('(?:^|; )' + COOKIE + '=([^;]*)'));
            return m ? JSON.parse(decodeURIComponent(m[1])) : null;
        } catch (e) { return null; }
    }

    // Shrinks the longest fields until the encoded cookie fits.
    function encode(obj) {
        var out = encodeURIComponent(JSON.stringify(obj));
        var caps = [200, 120, 60, 0];
        for (var c = 0; c < caps.length && out.length > MAX_LEN; c++) {
            ['first', 'last'].forEach(function (k) {
                if (!obj[k]) { return; }
                obj[k].landing  = String(obj[k].landing || '').slice(0, caps[c]);
                obj[k].referrer = String(obj[k].referrer || '').slice(0, caps[c]);
            });
            out = encodeURIComponent(JSON.stringify(obj));
        }
        return out;
    }

    function write(obj) {
        try {
            var exp = new Date(Date.now() + DAYS * 864e5).toUTCString();
            d.cookie = COOKIE + '=' + encode(obj)
                     + '; expires=' + exp + '; path=/; SameSite=Lax'
                     + (w.location.protocol === 'https:' ? '; Secure' : '');
        } catch (e) { /* cookies blocked: this visit is simply unattributed */ }
    }

    var store = read();
    if (!store || typeof store !== 'object') { store = {}; }
    var now = classify();

    // First touch: written once, never overwritten.
    if (!store.first) { store.first = now; }

    // Last touch: only moves for a real new arrival, so internal navigation
    // (direct by these rules) cannot overwrite it.
    if (now.channel !== 'direct' || !store.last) { store.last = now; }

    write(store);
})(window, document);
