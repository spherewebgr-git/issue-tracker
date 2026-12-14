<script>
    window.flashMessages = {
        status: @json(session('status')),
        errors: @json($errors->all()),
    };
</script>
