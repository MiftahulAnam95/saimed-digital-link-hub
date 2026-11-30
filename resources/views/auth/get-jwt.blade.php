<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Verify Token</title>
</head>
<body>
    <pre id="output" style="display: none;">Memuat token dari Domain SSO...</pre>
    <?php
        $getJwtName = env('GET_JWT_NAME');
    ?>
    <script>
        const JWT_KEY = "{{ $getJwtName }}";
        document.addEventListener('DOMContentLoaded', () => {
            fetch('{{ rtrim($domainSso, '/') }}/api/send-jwt.php', {
                method: 'GET',
                credentials: 'include'
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                return response.json();
            })
            .then(data => {
                document.getElementById('output').textContent = JSON.stringify({
                    current_domain: '{{ $currentDomain }}',
                    domain_sso: '{{ $domainSso }}',
                    response: data
                }, null, 2);

                const token = data?.data?.[JWT_KEY];

                if (token) {
                    window.location.href = `{{ route('jwt.create-cookie') }}?token=${encodeURIComponent(token)}`;
                } else {
                    window.location.href = `{{ route('verify') }}`;
                }
            })
            .catch(error => {
                document.getElementById('output').textContent = 'Gagal ambil token: ' + error.message;
                // console.error(error);
                window.location.href = `{{ route('verify') }}`;
            });
        });
    </script>
</body>
</html>