(function($) {
    "use strict";

    $(document).ready(function() {

        /* ================================================================
           SIDEBAR STATE PERSISTENT (localStorage)
           Default: EXPANDED (tidak ada class toggled).
           Toggle click -> save state sb2|sidebar-toggled.
           Refresh/load page -> apply state tersimpan.
           ================================================================ */
        var SIDEBAR_KEY = 'sb2|sidebar-toggled';
        var $body = $('body');
        var $sidebar = $('.sidebar');

        function applySidebarState() {
            try {
                if (localStorage.getItem(SIDEBAR_KEY) === '1') {
                    $body.addClass('sidebar-toggled');
                    $sidebar.addClass('toggled');
                } else {
                    $body.removeClass('sidebar-toggled');
                    $sidebar.removeClass('toggled');
                }
            } catch(e) {}
        }
        applySidebarState();

        // Toggle buttons (sidebarToggle = left sidebar, sidebarToggleTop = topbar mobile)
        $(document).on('click', '#sidebarToggle, #sidebarToggleTop', function(e) {
            e.preventDefault();
            $body.toggleClass('sidebar-toggled');
            $sidebar.toggleClass('toggled');
            try {
                var newState = $body.hasClass('sidebar-toggled') ? '1' : '0';
                localStorage.setItem(SIDEBAR_KEY, newState);
            } catch(e) {}
        });

        /* ================================================================
           CUSTOM FORM VALIDATION (replace HTML5 default "notif bubble")
           Rules:
             - required    : ada attribute required / data-required
             - min         : data-min   (number / panjang string minimal)
             - max         : data-max
             - minlength   : data-minlength
             - maxlength   : data-maxlength
             - number      : data-number (hanya angka)
             - email       : type=email / data-email
             - label       : diambil dari <label> terkait, atau data-label
           Efek visual:
             - field gagal  : border merah, bg pinkish, shadow merah
             - text error   : .invalid-feedback-custom (merah, 0.75rem, bold)
             - Select2       : pilih select terdekat, border merah juga
           Note: Form menggunakan novalidate agar HTML5 default popup tidak muncul.
           ================================================================ */
        (function initValidation() {
            $('form').each(function() {
                var $f = $(this);
                if ($f.data('custom-validated')) return;
                $f.data('custom-validated', true);
                $f.attr('novalidate', 'novalidate');
            });

            function getLabel($el) {
                var label = $el.attr('data-label');
                if (label) return label;
                var nm = $el.attr('name');
                var $form = $el.closest('form');
                var $lbl = $form.find('label[for="' + $el.attr('id') + '"]').first();
                if (!$lbl.length && nm) $lbl = $form.find('label').filter(function() {
                    return $(this).text().trim().length > 0 && $(this).closest('.form-group, .row, .form-row').find('[name="' + nm + '"]').length;
                }).first();
                if ($lbl.length) {
                    var t = $lbl.clone().children().remove().end().text().trim();
                    return t.replace(/\s*\*$/g, '').replace(/\s+/g, ' ').trim() || nm || 'Kolom ini';
                }
                return nm || 'Kolom ini';
            }

            function showError($el, msg) {
                $el.addClass('is-invalid-input');
                // feedback element (reuse or create)
                var wrap = $el.closest('.form-group');
                if (!wrap.length) wrap = $el.parent();
                var $fb = wrap.find('.invalid-feedback-custom[data-for="' + ($el.attr('name') || $el.attr('id')) + '"]').first();
                if (!$fb.length) {
                    $fb = $('<div class="invalid-feedback-custom" data-for="' + ($el.attr('name') || $el.attr('id')) + '"></div>');
                    // Select2: letakkan .select2-container setelah <select>
                    if ($el.next('.select2-container').length) {
                        $el.next('.select2-container').after($fb);
                    } else if ($el.hasClass('select2') && typeof $el.select2 === 'function') {
                        $el.after($fb);
                    } else {
                        $el.after($fb);
                    }
                }
                $fb.html(msg).addClass('show');
            }

            function clearError($el) {
                $el.removeClass('is-invalid-input');
                var nm = $el.attr('name') || $el.attr('id');
                var wrap = $el.closest('.form-group');
                if (!wrap.length) wrap = $el.parent();
                wrap.find('.invalid-feedback-custom[data-for="' + nm + '"]').removeClass('show').empty();
            }

            function clearAllErrors($form) {
                $form.find('.is-invalid-input').removeClass('is-invalid-input');
                $form.find('.invalid-feedback-custom.show').removeClass('show').empty();
            }

            function validateField($el) {
                var type = ($el.attr('type') || 'text').toLowerCase();
                var tag = $el.prop('tagName').toLowerCase();
                var val = (tag === 'select') ? ($el.val() || '') : ($el.val() != null ? String($el.val()) : '');
                if (type === 'checkbox') val = $el.is(':checked') ? '1' : '';
                if (type === 'radio') {
                    var nm = $el.attr('name');
                    if (nm) val = $('input[name="' + nm + '"]:checked').length ? '1' : '';
                }
                var label = getLabel($el);
                var errors = [];

                var required = $el.is('[required]') || $el.is('[data-required]');
                if (required) {
                    var v = val;
                    if (tag === 'select' && (v === '' || v === null || v === undefined)) errors.push(label + ' harus dipilih.');
                    else if (type === 'checkbox' || type === 'radio') {
                        if (val !== '1') errors.push(label + ' wajib dicentang / dipilih.');
                    } else if (String(v).trim() === '') errors.push(label + ' tidak boleh kosong.');
                }

                if (val !== '' && val != null) {
                    if (type === 'email' || $el.is('[data-email]')) {
                        var re = /^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/;
                        if (!re.test(String(val))) errors.push(label + ' format email tidak valid.');
                    }
                    if ($el.is('[data-number]')) {
                        if (!/^-?\d+(\.\d+)?$/.test(String(val))) errors.push(label + ' harus berupa angka.');
                    }
                    var min = parseFloat($el.attr('data-min'));
                    if (!isNaN(min) && (type === 'number' || $el.is('[data-number]'))) {
                        if (parseFloat(val) < min) errors.push(label + ' minimal ' + min + '.');
                    }
                    var max = parseFloat($el.attr('data-max'));
                    if (!isNaN(max) && (type === 'number' || $el.is('[data-number]'))) {
                        if (parseFloat(val) > max) errors.push(label + ' maksimal ' + max + '.');
                    }
                    var mln = parseInt($el.attr('data-minlength') || $el.attr('minlength'), 10);
                    if (!isNaN(mln) && String(val).length < mln) errors.push(label + ' minimal ' + mln + ' karakter.');
                    var mln2 = parseInt($el.attr('data-maxlength') || $el.attr('maxlength'), 10);
                    if (!isNaN(mln2) && String(val).length > mln2) errors.push(label + ' maksimal ' + mln2 + ' karakter.');
                }

                clearError($el);
                if (errors.length) {
                    showError($el, errors[0]);
                    return false;
                }
                return true;
            }

            // Live validate saat blur / change
            $(document).on('blur change select2:select select2:unselect', 'form .form-control, form select.select2, form textarea, form input', function() {
                var $t = $(this);
                if ($t.closest('form').data('custom-validated')) {
                    validateField($t);
                }
            });
            $(document).on('input', 'form input, form textarea', function() {
                var $t = $(this);
                if ($t.closest('form').data('custom-validated') && $t.hasClass('is-invalid-input')) {
                    validateField($t);
                }
            });

            // Validate on submit
            $(document).on('submit', 'form[data-custom-validated="true"], form[novalidate]', function(e) {
                var $form = $(this);
                if ($form.is('[data-skip-validate="1"]')) return true;
                clearAllErrors($form);
                var firstErr = null;
                var fields = $form.find('input, select, textarea').not('[type="hidden"]').not('[data-skip-validate]').not(':disabled');
                fields.each(function() {
                    var $t = $(this);
                    if ($t.is('[data-skip-validate]')) return;
                    var ok = validateField($t);
                    if (!ok && !firstErr) firstErr = $t;
                });
                if (firstErr) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    // scroll ke error pertama
                    $('html, body').stop().animate({
                        scrollTop: (firstErr.offset().top || 0) - 120
                    }, 300);
                    setTimeout(function() {
                        if (firstErr.next('.select2-container').length) firstErr.next('.select2-container').find('.select2-selection').focus();
                        else firstErr.focus();
                    }, 350);
                    return false;
                }
                return true;
            });
        })();

        /* Auto submit filter form on change (class: filter-form auto-submit) */
        $('.filter-form.auto-submit').each(function() {
            var $form = $(this);
            var submitTimer = null;

            $form.find('select, input[type="date"], input[type="month"]').on('change', function() {
                clearTimeout(submitTimer);
                submitTimer = setTimeout(function() {
                    $form.find('input[name="page"]').remove();
                    $form.submit();
                }, 250);
            });

            $form.find('input[type="text"], input[type="search"]').on('keypress', function(e) {
                if (e.which === 13) {
                    e.preventDefault();
                    $form.find('input[name="page"]').remove();
                    $form.submit();
                }
            });
        });

        /* Tooltip untuk icon action button */
        if ($.fn.tooltip) {
            $('[title]').tooltip({
                placement: 'top',
                trigger: 'hover',
                delay: { show: 300, hide: 100 }
            });
        }

        /* Auto dismiss alert flash message */
        setTimeout(function() {
            $('.alert-dismissible').fadeOut('slow', function() {
                $(this).alert('close');
            });
        }, 4000);

        /* Format angka ribuan realtime (optional class: format-ribuan) */
        function formatRibuan(x) {
            return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        }

        $('input.format-ribuan').on('input', function() {
            var val = $(this).val().replace(/[^0-9]/g, '');
            $(this).val(val ? formatRibuan(val) : '');
        });

        /* Password show/hide toggle (optional) */
        $('[data-toggle="password"]').on('click', function() {
            var target = $($(this).attr('data-target'));
            if (target.length) {
                var type = target.attr('type') === 'password' ? 'text' : 'password';
                target.attr('type', type);
                $(this).find('i').toggleClass('fa-eye fa-eye-slash');
            }
        });

        /* Konfirmasi form reset password - fallback jika onsubmit tidak jalan */
        $('form[action*="reset-password"]').on('submit', function(e) {
            if (!$(this).data('confirmed')) {
                e.preventDefault();
                var $form = $(this);
                if (confirm('Reset password ke default "password"?')) {
                    $form.data('confirmed', true);
                    $form.submit();
                }
            }
        });

        /* Scrollbar smooth untuk table overflow */
        $('.table-responsive').on('mousewheel', function(e, delta) {
            if (Math.abs(e.originalEvent.deltaX) > Math.abs(e.originalEvent.deltaY)) {
                e.preventDefault();
                this.scrollLeft -= (e.originalEvent.deltaX || -e.originalEvent.wheelDeltaX);
            }
        });

        /* Select2 Bahasa Indonesia Inline Locale */
        if ($.fn.select2 && $.fn.select2.amd && !window.__s2idLocaleSet) {
            window.__s2idLocaleSet = true;
            try {
                $.fn.select2.amd.define('select2/i18n/id', [], function () {
                    return {
                        errorLoading: function () { return 'Data tidak dapat dimuat.'; },
                        inputTooLong: function (args) {
                            var overChars = args.input.length - args.maximum;
                            return 'Hapus ' + overChars + ' karakter';
                        },
                        inputTooShort: function (args) {
                            var remainingChars = args.minimum - args.input.length;
                            return 'Masukkan ' + remainingChars + ' atau lebih karakter';
                        },
                        loadingMore: function () { return 'Memuat lebih banyak data…'; },
                        maximumSelected: function (args) {
                            return 'Anda hanya dapat memilih ' + args.maximum + ' pilihan';
                        },
                        noResults: function () { return 'Tidak ada data yang cocok'; },
                        searching: function () { return 'Mencari…'; },
                        removeAllItems: function () { return 'Hapus semua pilihan'; }
                    };
                });
            } catch(e) {}
        }

        /* Inisialisasi Select2 - cocok SB Admin 2 / Bootstrap 4 */
        if ($.fn.select2) {
            $('.select2').each(function() {
                var $sel = $(this);
                if ($sel.data('select2')) return;
                var first = $sel.find('option:first-child');
                var placeholder = '';
                if (first.length && (first.val() === '' || first.attr('value') === '')) {
                    placeholder = first.text().replace(/^[\-\s]+|[\-\s]+$/g, '') || 'Pilih...';
                } else if ($sel.attr('placeholder')) {
                    placeholder = $sel.attr('placeholder');
                } else {
                    placeholder = 'Pilih...';
                }
                var allowClear = (first.length && first.val() === '');
                var min = parseInt($sel.data('min-search') || '5', 10);
                if ($sel.find('option').length < min) min = 999999;

                $sel.select2({
                    theme: 'default',
                    width: '100%',
                    placeholder: placeholder,
                    allowClear: allowClear,
                    language: 'id',
                    minimumResultsForSearch: min,
                    dropdownParent: $sel.closest('.card, .modal, .form-row, .row, body').first() || $('body'),
                    closeOnSelect: true
                });

                /* Beri border select2 seragam form-control-sm */
                var $container = $sel.next('.select2-container');
                if ($sel.hasClass('form-control-sm') || $sel.closest('.form-row').length) {
                    $container.find('.select2-selection--single').css({
                        'height': 'calc(1.8125rem + 2px)',
                        'line-height': '1.5',
                        'font-size': '.875rem',
                        'padding': '0.25rem 0.5rem',
                        'border': '1px solid #d1d3e2',
                        'border-radius': '.2rem'
                    });
                    $container.find('.select2-selection__rendered').css({
                        'line-height': '1.4',
                        'padding-left': '2px',
                        'font-size': '.875rem'
                    });
                    $container.find('.select2-selection__arrow').css({
                        'height': 'calc(1.8125rem + 2px)',
                        'top': '1px',
                        'right': '4px'
                    });
                }
            });

            /* Seragamkan dropdown */
            $(document).on('select2:open', function () {
                $('.select2-dropdown').css({
                    'border': '1px solid #bac2d4',
                    'border-radius': '.35rem',
                    'box-shadow': '0 2px 8px rgba(58,59,69,0.08)',
                    'font-size': '.875rem'
                });
                $('.select2-results__option').css({ 'padding': '0.5rem 0.75rem' });
                $('.select2-results__option--highlighted').css({
                    'background-color': '#4e73df', 'color': '#fff'
                });
            });
        }

        console.log('[LINGGA] app.js loaded');

    });

})(jQuery);

// Buat ngilangin tulisan judul halaman di header PDF, kita ganti title jadi kosong dulu, nanti sesudah print dialog kebuat balik lagi judulnya.
function cetakPDF() {
    var oriTitle = document.title;
    document.title = ' ';
    setTimeout(() => {
        window.print();
        setTimeout(() => {
            document.title = oriTitle;
        }, 800);
    }, 150);
}

window.addEventListener('DOMContentLoaded', function(){
    var stb = document.getElementById('sidebarToggle');
    var stbt = document.getElementById('sidebarToggleTop');
    function doToggle(e){
        e.preventDefault();
        e.stopPropagation();
        var b = document.body;
        var sb = document.querySelector('.sidebar');
        if (!sb) return;
        b.classList.toggle('sidebar-toggled');
        sb.classList.toggle('toggled');
        try {
            localStorage.setItem('sb2|sidebar-toggled', sb.classList.contains('toggled') ? '1' : '0');
        } catch(err){}
    }
    if (stb) stb.addEventListener('click', doToggle, true);
    if (stbt) stbt.addEventListener('click', doToggle, true);
});
