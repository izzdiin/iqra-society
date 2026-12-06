<?php
require_once __DIR__ . '/../includes/auth_middleware.php';
require_once __DIR__ . '/../includes/seo_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$about_query   = $conn->query("SELECT content FROM section_about WHERE id = 1");
$about_data    = $about_query ? $about_query->fetch_assoc() : null;
$about_content = $about_data ? $about_data['content'] : '<p class="text-center text-gray-500">Profil belum ditambahkan.</p>';

$post_title       = "Tentang Kami";
$raw_description  = iqra_excerpt($about_content, 150, "Mengenal lebih dekat visi, misi, dan program edukasi IQRA' Society.");
$post_keywords    = "Tentang Kami, Profil IQRA Society, Komunitas Islam, Edukasi Islam, Artikel Islam";

$site_url          = iqra_site_url();
$current_url       = iqra_current_url('/tentang-kami');
$about_schema_json = iqra_json_ld([
    '@context'  => 'https://schema.org',
    '@type'     => 'AboutPage',
    'name'      => $post_title . ' - IQRA Society',
    'description' => $raw_description,
    'url'       => $current_url,
    'publisher' => [
        '@type' => 'Organization',
        'name'  => 'IQRA Society',
        'logo'  => [
            '@type' => 'ImageObject',
            'url'   => $site_url . '/asset/img/logo_kitab.png',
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
    'title'       => $post_title . ' - IQRA Society',
    'description' => $raw_description,
    'keywords'    => $post_keywords,
    'canonical'   => $current_url,
    'og_url'      => $current_url,
    'schema_json' => $about_schema_json,
    'typography'  => true,
    'active_nav'  => 'tentang',
    'extra_head'  => $extra_head,
    'body_class'  => 'bg-white text-gray-800 antialiased w-full flex flex-col min-h-screen',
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
                <span class="text-gray-600">Tentang Kami</span>
            </nav>

            <h1 class="text-3xl md:text-4xl font-bold font-zilla text-gray-900 mb-4">
                <?= htmlspecialchars($post_title, ENT_QUOTES, 'UTF-8') ?>
            </h1>
            <div class="w-16 h-1 bg-emerald-700 mx-auto rounded-full"></div>
        </header>

        <div class="ql-editor prose prose-emerald max-w-none text-gray-700 leading-relaxed">
            <?= $about_content ?>
        </div>
    </article>
</main>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
