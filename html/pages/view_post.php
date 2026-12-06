<?php
require_once __DIR__ . '/../includes/auth_middleware.php';
require_once __DIR__ . '/../includes/seo_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_logged_in = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
$username     = $_SESSION['fullname'] ?? $_SESSION['username'] ?? 'User';
$user_email   = $_SESSION['email'] ?? '';

$is_preview = isset($_POST['is_preview']) && $_POST['is_preview'] === '1';

if ($is_preview) {
    if (!$is_logged_in) {
        die("Akses ditolak. Anda tidak memiliki izin untuk melakukan preview.");
    }
    
    $post = [
        'title'      => $_POST['title'] ?? 'Tanpa Judul',
        'content'    => $_POST['content'] ?? '',
        'created_at' => date('Y-m-d H:i:s')
    ];
} else {
    $slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

    if (empty($slug)) {
        http_response_code(404);
        die("Artikel tidak ditemukan.");
    }

    $stmt = $conn->prepare("SELECT title, content, created_at FROM posts WHERE slug = ? AND status = 'published'");
    $stmt->bind_param("s", $slug);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $post = $result->fetch_assoc();
    } else {
        http_response_code(404);
        die("Maaf, artikel tidak ditemukan atau belum dipublikasikan.");
    }
    $stmt->close();
}

$raw_title = trim((string) ($post['title'] ?? 'Artikel'));
$raw_description = iqra_excerpt($post['content'] ?? '', 150, 'Baca artikel ' . $raw_title . ' di IQRA Society.');
$post_title = htmlspecialchars($raw_title, ENT_QUOTES, 'UTF-8');
$post_description = htmlspecialchars($raw_description, ENT_QUOTES, 'UTF-8');

$words = array_filter(explode(' ', strtolower(preg_replace('/[^a-zA-Z0-9\s]/', '', $raw_title))));
$keywords_list = array_merge(['IQRA Society', 'Artikel Islam', 'Edukasi Islam'], $words);
$post_keywords = htmlspecialchars(implode(', ', array_unique($keywords_list)), ENT_QUOTES, 'UTF-8');

$site_url = iqra_site_url();
$current_url = iqra_current_url(!empty($slug) ? '/post/' . rawurlencode($slug) : '/');
$og_image_url = iqra_default_og_image();
$article_schema_json = iqra_json_ld([
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Article',
            'headline' => $raw_title,
            'description' => $raw_description,
            'image' => [$og_image_url],
            'datePublished' => date('c', strtotime((string) $post['created_at'])),
            'mainEntityOfPage' => $current_url,
            'author' => [
                [
                    '@type' => 'Organization',
                    'name' => 'IQRA Society',
                    'url' => $site_url,
                ],
            ],
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $site_url . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Artikel', 'item' => $site_url . '/artikel'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $raw_title, 'item' => $current_url],
            ],
        ],
    ],
]);
$extra_head = <<<'HTML'
<style>
    .ql-editor { padding: 0 !important; font-family: inherit !important; font-size: 1rem; line-height: 1.75; }
    .ql-editor p { margin-bottom: 1.25em; }
    .ql-editor h1, .ql-editor h2, .ql-editor h3 { font-weight: 700; margin-top: 2em; margin-bottom: 1em; line-height: 1.33; color: #111827; font-family: 'Zilla Slab', serif; }
    .ql-editor h2 { font-size: 1.5rem; }
    .ql-editor h3 { font-size: 1.25rem; }
    .ql-editor ul, .ql-editor ol { padding-left: 1.5em; margin-bottom: 1.25em; }
    .ql-editor li { margin-bottom: 0.5em; }
    .ql-editor a { color: #047857; text-decoration: underline; }
    .ql-editor blockquote { border-left: 4px solid #10b981; padding-left: 1em; font-style: italic; color: #4b5563; margin-bottom: 1.25em; background: #ecfdf5; padding: 1rem; border-radius: 0.5rem; }
    .ql-editor img { max-width: 100%; height: auto; border-radius: 0.5rem; margin: 1.5rem 0; }
</style>
HTML;

$layout_config = [
    'title'         => $raw_title . ' - IQRA Society',
    'description'   => $raw_description,
    'keywords'      => implode(', ', array_unique($keywords_list)),
    'canonical'     => $current_url,
    'og_type'       => 'article',
    'og_url'        => $current_url,
    'og_image'      => $og_image_url,
    'schema_json'   => $article_schema_json,
    'typography'    => true,
    'use_quill_css' => true,
    'active_nav'    => 'pustaka',
    'extra_head'    => $extra_head,
    'body_class'    => 'bg-white text-gray-800 antialiased w-full flex flex-col min-h-screen',
];

require_once __DIR__ . '/../includes/layout/head.php';
require_once __DIR__ . '/../includes/layout/navbar.php';
?>

<main id="main-content" class="max-w-4xl mx-auto w-full mt-8 p-6 bg-white rounded-2xl shadow-sm border border-gray-100 mb-12 flex-grow">
    <article class="max-w-3xl mx-auto px-4 sm:px-6">
        <header class="mb-10 border-b border-gray-100 pb-8 text-center">
            <nav class="flex justify-center text-xs text-emerald-700 font-semibold mb-6" aria-label="Breadcrumb">
                <a href="/" class="hover:text-emerald-900">Beranda</a>
                <span class="mx-2 text-gray-300" aria-hidden="true">/</span>
                <a href="/artikel" class="hover:text-emerald-900">Artikel</a>
                <span class="mx-2 text-gray-300" aria-hidden="true">/</span>
                <span class="text-gray-600 truncate max-w-[200px] sm:max-w-xs inline-block"><?= $post_title ?></span>
            </nav>

            <h1 class="text-3xl md:text-4xl font-extrabold font-zilla text-gray-900 mb-4">
                <?= $post_title ?>
            </h1>

            <div class="flex items-center justify-center gap-4 text-sm text-gray-600">
                <div class="flex items-center gap-1.5">
                    <i class="fa-regular fa-calendar text-emerald-700" aria-hidden="true"></i>
                    <span><?= date('d F Y', strtotime((string) $post['created_at'])) ?></span>
                </div>
            </div>
        </header>

        <div class="ql-editor prose prose-emerald max-w-none">
            <?= $post['content'] ?>
        </div>

        <div class="mt-12 pt-8 border-t border-gray-100 flex items-center justify-between gap-4">
            <span class="text-sm font-bold text-gray-700">Bagikan artikel ini:</span>
            <div class="flex items-center gap-3">
                <a href="https://api.whatsapp.com/send?text=<?= urlencode($raw_title . ' - ' . $current_url) ?>"
                   target="_blank"
                   rel="noopener noreferrer"
                   aria-label="Bagikan artikel ke WhatsApp"
                   class="w-11 h-11 rounded-full bg-green-100 text-green-700 hover:bg-green-700 hover:text-white flex items-center justify-center transition">
                    <i class="fa-brands fa-whatsapp text-lg" aria-hidden="true"></i>
                </a>
                <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($current_url) ?>"
                   target="_blank"
                   rel="noopener noreferrer"
                   aria-label="Bagikan artikel ke Facebook"
                   class="w-11 h-11 rounded-full bg-blue-100 text-blue-700 hover:bg-blue-700 hover:text-white flex items-center justify-center transition">
                    <i class="fa-brands fa-facebook-f text-lg" aria-hidden="true"></i>
                </a>
                <a href="https://twitter.com/intent/tweet?text=<?= urlencode($raw_title) ?>&amp;url=<?= urlencode($current_url) ?>"
                   target="_blank"
                   rel="noopener noreferrer"
                   aria-label="Bagikan artikel ke Twitter atau X"
                   class="w-11 h-11 rounded-full bg-sky-100 text-sky-700 hover:bg-sky-700 hover:text-white flex items-center justify-center transition">
                    <i class="fa-brands fa-twitter text-lg" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </article>
</main>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>