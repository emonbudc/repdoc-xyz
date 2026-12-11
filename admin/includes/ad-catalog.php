<?php
declare(strict_types=1);

function repdoc_ad_catalog(): array
{
    return [
        'home_top_banner' => [
            'label' => 'উপরের লিডারবোর্ড',
            'size' => '728 × 90',
            'where' => 'হোমপেজের টুলসের উপরে ও জন্ম ফর্মের শীর্ষে।',
            'width' => 728,
            'height' => 90,
            'kind' => 'banner',
        ],
        'home_middle_banner' => [
            'label' => 'কনটেন্টের ভেতরের ব্যানার',
            'size' => '468 × 60',
            'where' => 'হোমপেজের কনটেন্ট ও জন্ম ফর্মের ব্যান্ডের ভেতরে।',
            'width' => 468,
            'height' => 60,
            'kind' => 'banner',
        ],
        'sidebar_right' => [
            'label' => 'সাইডবার আয়তক্ষেত্র',
            'size' => '300 × 250',
            'where' => 'ডান সাইডবার ও জন্ম ফর্মের ফলাফল এলাকায়।',
            'width' => 300,
            'height' => 250,
            'kind' => 'banner',
        ],
        'footer_banner' => [
            'label' => 'ফুটার লিডারবোর্ড',
            'size' => '728 × 90',
            'where' => 'পেজের নিচে।',
            'width' => 728,
            'height' => 90,
            'kind' => 'banner',
        ],
        'home_rail_tall' => [
            'label' => 'লম্বা স্কাইস্ক্র্যাপার',
            'size' => '160 × 600',
            'where' => 'হোমপেজ সাইডবারে লম্বা ব্যানার।',
            'width' => 160,
            'height' => 600,
            'kind' => 'banner',
        ],
        'home_rail_medium' => [
            'label' => 'মাঝারি রেল',
            'size' => '160 × 300',
            'where' => 'হোমপেজ সাইডবারে ছোট ব্যানার।',
            'width' => 160,
            'height' => 300,
            'kind' => 'banner',
        ],
        'home_mobile_banner' => [
            'label' => 'মোবাইল ব্যানার',
            'size' => '320 × 50',
            'where' => 'শুধু মোবাইল স্ক্রিনে। জন্ম ফর্মের শীর্ষে নিজে থেকে ব্যবহৃত হয়।',
            'width' => 320,
            'height' => 50,
            'kind' => 'banner',
        ],
        'home_native_banner' => [
            'label' => 'নেটিভ ব্যানার',
            'size' => 'রেসপন্সিভ',
            'where' => 'হোমপেজের টুলস ও জন্ম ফর্মের কনটেন্টের সঙ্গে মিশে থাকে।',
            'width' => 0,
            'height' => 0,
            'kind' => 'native',
        ],
        'sitewide_social_bar' => [
            'label' => 'সোশ্যাল বার',
            'size' => 'সারা সাইটের স্ক্রিপ্ট',
            'where' => 'প্রতিটি পেজে ভাসমান বার হিসেবে লোড হয়।',
            'width' => 0,
            'height' => 0,
            'kind' => 'script',
        ],
        'article_top' => [
            'label' => 'আর্টিকেলের উপরে',
            'size' => '728 × 90',
            'where' => 'আর্টিকেল ও বিস্তারিত পেজের শীর্ষে।',
            'width' => 728,
            'height' => 90,
            'kind' => 'banner',
        ],
        'article_bottom' => [
            'label' => 'আর্টিকেলের নিচে',
            'size' => '728 × 90',
            'where' => 'আর্টিকেল ও বিস্তারিত কনটেন্টের নিচে।',
            'width' => 728,
            'height' => 90,
            'kind' => 'banner',
        ],
    ];
}

function repdoc_ad_example(string $slug, string $fallbackName = '', string $fallbackDescription = ''): array
{
    $catalog = repdoc_ad_catalog();
    if (isset($catalog[$slug])) {
        $info = $catalog[$slug];
        if ($fallbackName !== '') {
            $info['name'] = $fallbackName;
        }
        if ($fallbackDescription !== '') {
            $info['where'] = $fallbackDescription;
        }
        return $info;
    }

    return [
        'label' => $fallbackName !== '' ? $fallbackName : ucfirst(str_replace(['-', '_'], ' ', $slug)),
        'size' => 'কাস্টম সাইজ',
        'where' => $fallbackDescription !== '' ? $fallbackDescription : 'অ্যাডমিন প্যানেল থেকে তৈরি কাস্টম প্লেসমেন্ট।',
        'width' => 300,
        'height' => 250,
        'kind' => 'custom',
        'name' => $fallbackName,
    ];
}

function repdoc_ad_demo_dimensions(int $width, int $height): array
{
    if ($width < 1 || $height < 1) {
        return [92, 52];
    }

    $scale = min(92 / $width, 58 / $height);
    return [max(10, (int) round($width * $scale)), max(8, (int) round($height * $scale))];
}

function repdoc_ad_type_for_slug(string $slug): string
{
    $catalog = repdoc_ad_catalog();
    $kind = $catalog[$slug]['kind'] ?? 'banner';
    if ($kind === 'native') {
        return 'native';
    }
    if ($kind === 'script') {
        return 'socialbar';
    }
    if (in_array($slug, ['sidebar_right', 'footer_banner'], true)) {
        return 'sidebar';
    }
    return 'banner';
}
