<script>
    @if (session('success'))
        Swal.fire({ icon: 'success', title: @json(session('success')), timer: 1800, showConfirmButton: false });
    @endif
    @if (session('error'))
        Swal.fire({ icon: 'error', title: @json(session('error')) });
    @endif
    @if ($errors->any())
        Swal.fire({ icon: 'warning', title: 'กรุณาตรวจสอบข้อมูล', html: @json(implode('<br>', array_map('e', $errors->all()))) });
    @endif
</script>
