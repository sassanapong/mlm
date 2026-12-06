    <script>
    (function () {
        var fmt = function (d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
        var $s = $('.date_start'), $e = $('.date_end');
        function setRange(r) {
            var t = new Date(), a = new Date(), b = new Date();
            if (r === '7') a.setDate(t.getDate() - 6);
            else if (r === 'month') { a = new Date(t.getFullYear(), t.getMonth(), 1); b = new Date(t.getFullYear(), t.getMonth() + 1, 0); }
            else if (r === 'lastmonth') { a = new Date(t.getFullYear(), t.getMonth() - 1, 1); b = new Date(t.getFullYear(), t.getMonth(), 0); }
            $s.val(fmt(a)); $e.val(fmt(b)); $s.trigger('change');
            $('.ol-chip').removeClass('on').filter('[data-range="' + r + '"]').addClass('on');
        }
        $('.ol-chip').on('click', function () { setRange(this.dataset.range); });
        $('.date_start, .date_end').on('input', function () { $('.ol-chip').removeClass('on'); });
        $('#olReset').on('click', function () { $('.myLike').val(''); setRange('month'); });
        $('#olFile').on('change', function () { $('#olFileName').text(this.files[0] ? this.files[0].name : 'เลือกไฟล์ Import'); });
        $('.ol-chip[data-range="month"]').addClass('on');
        if (window.lucide) lucide.createIcons();
    })();
    </script>
