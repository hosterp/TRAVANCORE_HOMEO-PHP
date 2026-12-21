@if (session('error'))
    <div class="flash flash-error">{{ session('error') }}</div>
@endif
@if (session('success'))
    <div class="flash flash-success">{{ session('success') }}</div>
    <script>
        (function () {
            try {
                localStorage.setItem('pharmacy-masters-rev', String(Date.now()));
                if (typeof BroadcastChannel !== 'undefined') {
                    new BroadcastChannel('pharmacy-masters').postMessage({
                        type: 'masters-changed',
                        at: Date.now()
                    });
                }
            } catch (e) {}
        })();
    </script>
@endif
@if ($errors->any())
    <div class="flash flash-error">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
