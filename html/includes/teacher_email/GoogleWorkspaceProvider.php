<?php
require_once __DIR__ . '/ProviderInterface.php';

/**
 * Driver Google Workspace lewat Admin SDK Directory API.
 *
 * Autentikasi: service account dengan domain-wide delegation, bertindak
 * atas nama super admin (GOOGLE_WORKSPACE_ADMIN_EMAIL). JWT RS256 dibuat
 * dengan openssl, tanpa dependency tambahan. JSON key service account
 * WAJIB di luar webroot, permission ketat, tidak masuk Git/log.
 *
 * Scope: https://www.googleapis.com/auth/admin.directory.user
 */
final class GoogleWorkspaceProvider implements MailProviderInterface
{
    private const SCOPE = 'https://www.googleapis.com/auth/admin.directory.user';
    private const API_BASE = 'https://admin.googleapis.com/admin/directory/v1';

    private ?string $accessToken = null;

    public function __construct(
        private string $serviceAccountKeyPath,
        private string $adminEmail,
        private string $orgUnitPath = ''
    ) {}

    public function name(): string
    {
        return 'google';
    }

    public function createMailbox(string $emailAddress, string $givenName, string $familyName, string $initialPassword): ProviderMailbox
    {
        $body = self::createPayload($emailAddress, $givenName, $familyName, $initialPassword);
        if ($this->orgUnitPath !== '') {
            $body['orgUnitPath'] = $this->orgUnitPath;
        }
        [$status, $data] = $this->api('POST', '/users', $body, true);
        if ($status === 200 || $status === 201) {
            if (empty($data['id'])) {
                // Mailbox mungkin terbuat tetapi ID tidak terbaca.
                throw ProviderException::outcomeUnknown('membuat mailbox');
            }
            return new ProviderMailbox((string)$data['id'], (string)($data['primaryEmail'] ?? $emailAddress));
        }
        throw $this->mapError($status, $data, 'membuat mailbox');
    }

    public function resetPassword(string $providerUserId, string $emailAddress, string $newPassword): void
    {
        $key = $providerUserId !== '' ? $providerUserId : $emailAddress;
        [$status, $data] = $this->api('PATCH', '/users/' . rawurlencode($key), self::resetPayload($newPassword), true);
        if ($status !== 200) {
            throw $this->mapError($status, $data, 'reset password');
        }
    }

    public function suspendMailbox(string $providerUserId, string $emailAddress): void
    {
        $this->setSuspended($providerUserId, $emailAddress, true);
    }

    public function reactivateMailbox(string $providerUserId, string $emailAddress): void
    {
        $this->setSuspended($providerUserId, $emailAddress, false);
    }

    public function findMailboxByEmail(string $emailAddress): ?ProviderMailbox
    {
        [$status, $data] = $this->api('GET', '/users/' . rawurlencode($emailAddress));
        if ($status === 404) {
            return null;
        }
        if ($status !== 200) {
            throw $this->mapError($status, $data, 'mencari mailbox');
        }
        return new ProviderMailbox(
            (string)($data['id'] ?? ''),
            (string)($data['primaryEmail'] ?? $emailAddress),
            !empty($data['suspended']) ? 'suspended' : 'active'
        );
    }

    private function setSuspended(string $providerUserId, string $emailAddress, bool $suspended): void
    {
        $key = $providerUserId !== '' ? $providerUserId : $emailAddress;
        [$status, $data] = $this->api('PATCH', '/users/' . rawurlencode($key), ['suspended' => $suspended], true);
        if ($status !== 200) {
            throw $this->mapError($status, $data, $suspended ? 'suspend mailbox' : 'mengaktifkan mailbox');
        }
    }

    /**
     * Payload buat mailbox. Pengajar menentukan password sendiri lewat form
     * aplikasi, jadi Google tidak memaksa ganti password lagi saat login
     * pertama (temuan pilot 1 Jan 2027: ganti password dobel).
     */
    public static function createPayload(string $emailAddress, string $givenName, string $familyName, string $initialPassword): array
    {
        return [
            'primaryEmail' => $emailAddress,
            'name' => [
                'givenName' => $givenName !== '' ? $givenName : $emailAddress,
                'familyName' => $familyName !== '' ? $familyName : '-',
            ],
            'password' => $initialPassword,
            'changePasswordAtNextLogin' => false,
        ];
    }

    /** Payload reset: password baru ditentukan pengajar sendiri, tanpa paksa ganti lagi. */
    public static function resetPayload(string $newPassword): array
    {
        return [
            'password' => $newPassword,
            'changePasswordAtNextLogin' => false,
        ];
    }

    /**
     * Pesan penolakan kebijakan password Google yang bisa ditindaklanjuti.
     * Google hanya memberi "Invalid Password" tanpa penyebab persis, jadi
     * daftar di bawah adalah kemungkinan, bukan vonis.
     */
    public static function passwordPolicyMessage(string $googleMessage): string
    {
        return 'Password ditolak kebijakan Google (' . $googleMessage . '). '
            . 'Google tidak menyebut penyebab persisnya. Kemungkinan penyebab: '
            . 'password sama dengan password lama, terlalu umum atau lemah, '
            . 'atau mengandung nama, username, atau alamat email Anda. '
            . 'Coba password yang berbeda dari password lama, minimal 12 karakter, '
            . 'campuran huruf besar, huruf kecil, angka, dan simbol, '
            . 'tanpa nama atau username Anda.';
    }

    private function mapError(int $status, array $data, string $action): ProviderException
    {
        $message = (string)($data['error']['message'] ?? '');
        // Pesan Google tidak memuat password; tetap dibatasi panjangnya.
        $safe = $message !== '' ? substr($message, 0, 300) : ('HTTP ' . $status);
        if ($status === 409 || stripos($message, 'already exists') !== false) {
            return new ProviderException('already_exists', 'Alamat email sudah terdaftar di Google Workspace.');
        }
        if ($status === 400 && stripos($message, 'password') !== false) {
            return new ProviderException('password_policy', self::passwordPolicyMessage($safe));
        }
        if ($status === 404) {
            return new ProviderException('not_found', 'Mailbox tidak ditemukan di Google Workspace.');
        }
        if ($status === 401 || $status === 403) {
            return new ProviderException('not_configured', 'Kredensial/delegasi Google ditolak saat ' . $action . ': ' . $safe);
        }
        if ($status === 0 || $status >= 500) {
            // Hanya tercapai untuk operasi baca / kegagalan sebelum request
            // mutasi terkirim; mutasi tak pasti ditangani api().
            return new ProviderException('unavailable', 'Google Workspace tidak terjangkau saat ' . $action . '.');
        }
        return new ProviderException('provider_error', 'Gagal ' . $action . ': ' . $safe);
    }

    /**
     * @return array{0:int,1:array}
     * Untuk mutasi ($mutating), timeout/koneksi putus sesudah request
     * terkirim dan HTTP 5xx adalah hasil TIDAK PASTI: dilempar sebagai
     * outcome_unknown agar pemanggil masuk needs_reconciliation, bukan
     * finalisasi gagal yang mengundang retry duplikat. Kegagalan sebelum
     * request terkirim (DNS/connect gagal) adalah kegagalan pasti.
     */
    private function api(string $method, string $path, ?array $body = null, bool $mutating = false): array
    {
        $token = $this->accessToken();
        $headers = [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json',
        ];
        [$status, $data, $transport] = $this->http(
            $method, self::API_BASE . $path, $headers,
            $body === null ? null : json_encode($body)
        );
        if ($mutating && self::isOutcomeUnknown($status, $transport)) {
            throw ProviderException::outcomeUnknown('operasi ' . strtolower($method) . ' mailbox');
        }
        return [$status, $data];
    }

    /**
     * Klasifikasi hasil tak pasti untuk mutasi. $transport:
     * 'not_sent' = request terbukti belum terkirim (DNS/connect gagal),
     * 'unknown' = koneksi sudah terjalin lalu putus/timeout.
     */
    public static function isOutcomeUnknown(int $status, ?string $transport): bool
    {
        if ($transport === 'unknown') {
            return true;
        }
        if ($transport === 'not_sent') {
            return false;
        }
        // Respons HTTP diterima: 5xx pada mutasi bisa terjadi sesudah
        // provider memproses request, jadi hasilnya tidak pasti.
        return $status >= 500;
    }

    /** Klasifikasi error curl: request sudah mungkin terkirim atau belum. */
    public static function curlTransport(int $errno, float $connectTime): ?string
    {
        if ($errno === 0) {
            return null;
        }
        // 6 resolve host, 7 connect gagal, 35/60 TLS handshake gagal:
        // request HTTP belum terkirim, kegagalan pasti.
        if (in_array($errno, [6, 7, 35, 60], true) && $connectTime <= 0) {
            return 'not_sent';
        }
        // Timeout (28) tanpa koneksi terjalin = belum terkirim.
        if ($errno === 28 && $connectTime <= 0) {
            return 'not_sent';
        }
        return 'unknown';
    }

    private function accessToken(): string
    {
        if ($this->accessToken !== null) {
            return $this->accessToken;
        }
        if ($this->serviceAccountKeyPath === '' || !is_readable($this->serviceAccountKeyPath)) {
            throw new ProviderException('not_configured', 'File key service account Google belum dikonfigurasi.');
        }
        if ($this->adminEmail === '') {
            throw new ProviderException('not_configured', 'GOOGLE_WORKSPACE_ADMIN_EMAIL belum dikonfigurasi.');
        }
        $perms = @fileperms($this->serviceAccountKeyPath);
        if ($perms !== false && ($perms & 0o007) !== 0) {
            throw new ProviderException('not_configured', 'Permission file key service account terlalu terbuka; wajib tanpa akses other (maks 640).');
        }
        $key = json_decode((string)file_get_contents($this->serviceAccountKeyPath), true);
        if (!is_array($key) || empty($key['client_email']) || empty($key['private_key'])) {
            throw new ProviderException('not_configured', 'File key service account Google tidak valid.');
        }
        // Token URI dipatok ke endpoint OAuth Google; nilai dari file key
        // tidak dipercaya agar key yang dimanipulasi tidak mengarahkan JWT
        // bertanda tangan ke server lain.
        $tokenUri = 'https://oauth2.googleapis.com/token';
        $now = time();
        $jwt = self::buildJwt(
            ['alg' => 'RS256', 'typ' => 'JWT'],
            [
                'iss' => $key['client_email'],
                'sub' => $this->adminEmail,
                'scope' => self::SCOPE,
                'aud' => $tokenUri,
                'iat' => $now,
                'exp' => $now + 3600,
            ],
            (string)$key['private_key']
        );
        [$status, $data] = $this->http('POST', $tokenUri, ['Content-Type: application/x-www-form-urlencoded'],
            http_build_query([
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]));
        if ($status !== 200 || empty($data['access_token'])) {
            throw new ProviderException('not_configured', 'Gagal memperoleh token Google (HTTP ' . $status . '). Periksa domain-wide delegation.');
        }
        return $this->accessToken = (string)$data['access_token'];
    }

    /** JWT RS256; public agar dapat diuji unit tanpa jaringan. */
    public static function buildJwt(array $header, array $claims, string $privateKeyPem): string
    {
        $encode = static fn(array $a): string => rtrim(strtr(base64_encode(json_encode($a)), '+/', '-_'), '=');
        $signingInput = $encode($header) . '.' . $encode($claims);
        $signature = '';
        if (!openssl_sign($signingInput, $signature, $privateKeyPem, OPENSSL_ALGO_SHA256)) {
            throw new ProviderException('not_configured', 'Private key service account tidak dapat dipakai menandatangani JWT.');
        }
        return $signingInput . '.' . rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
    }

    /** @return array{0:int,1:array,2:?string} status HTTP, body JSON, transport not_sent|unknown|null */
    private function http(string $method, string $url, array $headers, ?string $body): array
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_FOLLOWLOCATION => false,
            ]);
            if ($body !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            }
            $raw = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $errno = curl_errno($ch);
            $connectTime = (float)curl_getinfo($ch, CURLINFO_CONNECT_TIME);
            curl_close($ch);
            if ($raw === false) {
                return [0, [], self::curlTransport($errno, $connectTime)];
            }
            $data = json_decode((string)$raw, true);
            return [$status, is_array($data) ? $data : [], null];
        }
        $context = stream_context_create(['http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'content' => $body ?? '',
            'timeout' => 20,
            'ignore_errors' => true,
            'follow_location' => 0,
            'max_redirects' => 1,
        ]]);
        $raw = @file_get_contents($url, false, $context);
        if ($raw === false) {
            // Jalur stream tidak memberi bukti request belum terkirim.
            return [0, [], 'unknown'];
        }
        $status = 0;
        foreach ($http_response_header ?? [] as $line) {
            if (preg_match('#^HTTP/\S+ (\d+)#', $line, $m)) {
                $status = (int)$m[1];
            }
        }
        $data = json_decode($raw, true);
        return [$status, is_array($data) ? $data : [], null];
    }
}
