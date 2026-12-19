(function () {
    'use strict';

    // Interactive difficulty filter for [rockriver_trips] shortcode grids.
    document.querySelectorAll('.rr-trips-wrap').forEach(function (wrap) {
        var buttons = wrap.querySelectorAll('.rr-filter-btn');
        var cards = wrap.querySelectorAll('.rr-trip-card');
        var countEl = wrap.querySelector('.rr-trips-count');

        if (!buttons.length || !cards.length) {
            return;
        }

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var selected = btn.getAttribute('data-level') || 'all';
                var visible = 0;

                buttons.forEach(function (other) {
                    var active = other === btn;
                    other.classList.toggle('is-active', active);
                    other.setAttribute('aria-pressed', active ? 'true' : 'false');
                });

                cards.forEach(function (card) {
                    var level = card.getAttribute('data-level') || '';
                    var match = selected === 'all' || level === selected;
                    card.hidden = !match;
                    if (match) {
                        visible += 1;
                    }
                });

                if (countEl) {
                    countEl.textContent = visible + (visible === 1 ? ' trip shown' : ' trips shown');
                }
            });
        });
    });

    // Live group-discount note on [rockriver_group_form].
    var sizeInput = document.querySelector('#rr-group-size');
    var sizeHint = document.querySelector('#rr-group-size-hint');
    if (sizeInput && sizeHint) {
        var updateHint = function () {
            var count = parseInt(sizeInput.value, 10);
            if (!isNaN(count) && count >= 10) {
                sizeHint.textContent = 'Qualifies for 15% group pricing and a private shuttle time.';
            } else if (!isNaN(count) && count > 0) {
                sizeHint.textContent = 'Group pricing starts at 10 paddlers; smaller groups can still request a private guide.';
            } else {
                sizeHint.textContent = 'Groups of 10 or more get 15% off and a dedicated shuttle.';
            }
        };
        sizeInput.addEventListener('input', updateHint);
        updateHint();
    }
})();
