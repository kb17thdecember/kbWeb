<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Throwable;

class SiteSetting extends Model
{
    /**
     * @var array<string, string>|null
     */
    private static ?array $cachedSettings = null;

    protected $fillable = [
        'key',
        'value',
    ];

    protected static function booted(): void
    {
        static::saved(function (): void {
            self::$cachedSettings = null;
        });

        static::deleted(function (): void {
            self::$cachedSettings = null;
        });
    }

    /**
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return [
            'site_logo' => '',
            'company_name' => 'HVAC Mart',
            'company_tagline' => 'HVAC & ENGINEERING SUPPLY',
            'announcement_text' => 'Giải pháp vật tư & thiết bị · Tư vấn đúng nhu cầu, đồng hành đến hoàn thiện',
            'footer_description' => 'Đầu mối cung ứng thiết bị và vật tư kỹ thuật cho các công trình dân dụng, thương mại và công nghiệp.',
            'copyright_text' => '© 2026 HVAC Mart. Bảo lưu mọi quyền.',
            'hotline' => '0979.807.234',
            'zalo_phone' => '0979807234',
            'contact_email' => 'kbnguyen0311@gmail.com',
            'address' => 'Hà Nội, Việt Nam',
            'working_hours' => 'Thứ 2 – Thứ 7 · 08:00–17:30',
            'facebook_url' => '/contacts',
            'linkedin_url' => '/contacts',
            'zalo_url' => 'https://zalo.me/0979807234',
            'seo_meta_title' => 'HVAC Mart - Bình Nước Nóng Ariston, Bảo Ôn K-Flex',
            'seo_meta_description' => 'HVAC Mart phân phối chính hãng bình nước nóng Ariston, bảo ôn cách nhiệt K-Flex và vật tư cơ điện MEP cho dự án xây dựng toàn quốc. Hỗ trợ kỹ thuật, đầy đủ CO/CQ.',
            'seo_meta_keywords' => 'HVAC Mart, bình nước nóng Ariston, bảo ôn K-Flex, vật tư HVAC, vật tư cơ điện MEP, ống bảo ôn K-Flex, bơm nhiệt Ariston, báo giá vật tư HVAC',
            'seo_og_image' => '/favicon.svg',
            'seo_robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
            'seo_canonical_domain' => 'https://hvacmart.io.vn',
            'seo_google_verification' => '',
            'seo_google_analytics_id' => '',
            'seo_google_service_account_json' => '',
            'seo_schema_type' => 'HardwareStore',
            'seo_geo_region' => 'VN-HN',
            'seo_geo_placename' => 'Hà Nội, Việt Nam',
            'seo_home_title' => 'HVAC Mart - Bình Nước Nóng Ariston và Bảo Ôn K-Flex Chính Hãng',
            'seo_home_description' => 'HVAC Mart cung cấp giải pháp bình nước nóng Ariston và bảo ôn K-Flex cho dự án xây dựng trên toàn quốc. Hỗ trợ kỹ thuật, tư vấn MEP và báo giá công trình.',
            'seo_categories_title' => 'Danh Mục Thiết Bị Ariston, Bảo Ôn K-Flex & Vật Tư MEP | HVAC Mart',
            'seo_categories_description' => 'Khám phá đầy đủ các danh mục bình nước nóng Ariston, bơm nhiệt Heatpump, bảo ôn cách nhiệt K-Flex và phụ kiện HVAC chính hãng cho mọi quy mô công trình.',
            'seo_products_title' => 'Danh Mục Sản Phẩm Bình Nước Nóng Ariston & Bảo Ôn K-Flex | HVAC Mart',
            'seo_products_description' => 'Tra cứu bảng giá và thông số kỹ thuật bình nước nóng Ariston, bơm nhiệt Heatpump, ống và tấm bảo ôn cách nhiệt K-Flex chính hãng cho dự án MEP.',
            'seo_projects_title' => 'Dự Án Tiêu Biểu & Hồ Sơ Cung Ứng Vật Tư MEP | HVAC Mart',
            'seo_projects_description' => 'Khám phá các dự án chung cư, tòa nhà văn phòng, khách sạn, bệnh viện và khu công nghiệp tiêu biểu do HVAC Mart cung ứng vật tư Ariston và K-Flex.',
            'seo_news_title' => 'Tin Tức & Cẩm Nang Kỹ Thuật HVAC, Bảo Ôn, Nước Nóng | HVAC Mart',
            'seo_news_description' => 'Cập nhật kiến thức kỹ thuật cơ điện MEP, hướng dẫn tính chọn độ dày bảo ôn K-Flex, giải pháp nước nóng trung tâm Ariston và tin tức dự án.',
            'seo_catalogues_title' => 'Thư Viện Catalogue & Tài Liệu Kỹ Thuật Ariston, K-Flex PDF | HVAC Mart',
            'seo_catalogues_description' => 'Tải miễn phí Catalogue, Datasheet, chứng chỉ kỹ thuật và tài liệu Submittal chính hãng của Ariston và bảo ôn K-Flex phục vụ hồ sơ thầu MEP.',
            'seo_contacts_title' => 'Liên Hệ Tư Vấn Kỹ Thuật & Nhận Báo Giá Dự Án | HVAC Mart',
            'seo_contacts_description' => 'Gửi khối lượng BOQ hoặc yêu cầu tư vấn vật tư HVAC, bình nước nóng Ariston, bảo ôn K-Flex để nhận báo giá chiết khấu tốt nhất cho công trình.',
            'seo_indexnow_key' => 'hvacmart8f92a3c4d5e6718293a4b5c6',
            'seo_last_ping_at' => '',
            'seo_last_ping_url' => '',
            'seo_last_ping_status' => 'Tự động kích hoạt khi thêm/sửa Sản phẩm, Dự án, Bài viết',
            'hero_banner_1_image' => '',
            'hero_banner_2_image' => '',
            'hero_banner_3_image' => '',
            'hero_banners' => '',
            'home_hero_kicker' => 'THẾ HỆ MỚI',
            'home_hero_title_line1' => 'CHUẨN MỰC',
            'home_hero_title_line2' => 'VẬT TƯ HVAC',
            'home_hero_tagline' => "Giải pháp nhiệt & bảo ôn\nchuyển động cùng công trình của bạn.",
            'home_manifesto_quote' => "Less loss.\nMore life.",
            'home_manifesto_desc' => 'Chúng tôi định vị là cầu nối kỹ thuật tin cậy giữa các thương hiệu vật tư hàng đầu thế giới với chủ đầu tư, tư vấn thiết kế và tổng thầu cơ điện MEP tại Việt Nam.',
            'home_about_heading' => "Từ bản vẽ kỹ thuật đến\ncông trình thực tế.",
            'home_about_lead' => 'Thay vì chỉ cung cấp sản phẩm đơn lẻ, HVAC Mart tập trung chuẩn hóa giải pháp cách nhiệt, cấp nước nóng và vật tư HVAC đồng bộ — giúp đội ngũ dự án rút ngắn thời gian tra cứu, kiểm soát chi phí và đảm bảo hồ sơ nghiệm thu.',
            'home_quote_text' => 'Một đối tác cung ứng tốt không chỉ giao đúng hàng — mà còn giúp đội dự án chọn đúng giải pháp ngay từ bản vẽ đầu tiên.',
            'about_intro_eyebrow' => 'HVAC MART / HỒ SƠ NĂNG LỰC & ĐỊNH HƯỚNG',
            'about_intro_title' => 'Về chúng tôi',
            'about_intro_description' => 'Đối tác cung ứng chuyên sâu vật liệu bảo ôn K-FLEX, giải pháp nước nóng Ariston và vật tư cơ điện MEP — chuẩn xác thông số, minh bạch hồ sơ CO/CQ và đồng hành sát sao cùng tiến độ từng công trình.',
            'about_story_title' => 'Giải pháp vật tư chuẩn kỹ thuật cho công trình hiện đại.',
            'about_story_paragraph_1' => 'Trong các dự án xây dựng từ dân dụng đến công nghiệp, chất lượng vật tư bảo ôn và thiết bị nhiệt lạnh quyết định trực tiếp đến hiệu suất tiêu thụ năng lượng, độ bền hệ thống và sự an toàn trong suốt vòng đời vận hành của tòa nhà.',
            'about_story_paragraph_2' => 'HVAC Mart được xây dựng nhằm mang đến cho chủ đầu tư, đơn vị tư vấn thiết kế và nhà thầu cơ điện (MEP) một đầu mối cung ứng chuyên nghiệp: nơi mỗi sản phẩm đều đi kèm thông số kỹ thuật rõ ràng, hồ sơ chứng chỉ minh bạch và dịch vụ điều phối bám sát thực tế công trường.',
            'about_dossier_title' => 'Con số & Cam kết vận hành',
            'about_dossier_description' => 'Hệ thống danh mục được chuẩn hóa giúp rút ngắn thời gian tra cứu thông số, trình duyệt vật tư và lập dự toán cho từng gói thầu.',
            'about_vision_title' => 'Trở thành chuẩn mực cung ứng vật tư kỹ thuật HVAC & MEP minh bạch tại Việt Nam',
            'about_vision_summary' => 'HVAC Mart định vị là cầu nối kỹ thuật đáng tin cậy giữa các thương hiệu vật tư hàng đầu thế giới và đội ngũ chủ đầu tư, tư vấn thiết kế, tổng thầu cơ điện tại Việt Nam.',
            'about_vision_points' => implode("\n", [
                'Chuẩn hóa danh mục vật tư cách nhiệt, cấp nước nóng và phụ kiện HVAC theo tiêu chuẩn quốc tế.',
                'Xây dựng hệ sinh thái tra cứu thông số kỹ thuật, catalogue và hồ sơ trình duyệt nhanh chóng.',
                'Đồng hành dài hạn cùng sự phát triển bền vững và tiết kiệm năng lượng của công trình hiện đại.',
            ]),
            'about_mission_title' => 'Cung cấp đúng giải pháp kỹ thuật, đủ hồ sơ pháp lý và kịp tiến độ thi công',
            'about_mission_summary' => 'Chúng tôi không chỉ phân phối sản phẩm đơn thuần mà giải quyết trọn vẹn bài toán cung ứng vật tư từ giai đoạn thiết kế cơ sở, lập dự toán BOQ đến nghiệm thu bàn giao.',
            'about_mission_points' => implode("\n", [
                'Tư vấn lựa chọn đúng chủng loại, độ dày bảo ôn và công suất thiết bị sát với điều kiện vận hành.',
                'Đảm bảo tính đồng bộ giữa hàng hóa thực tế giao tại công trường và hồ sơ đệ trình (Material Submittal).',
                'Tối ưu chi phí đầu tư và giảm thiểu rủi ro phát sinh nhờ kế hoạch giao hàng linh hoạt theo từng đợt.',
            ]),
            'about_values_title' => 'Chính xác kỹ thuật — Minh bạch nguồn gốc — Trách nhiệm đến cùng',
            'about_values_summary' => 'Mỗi lô hàng xuất kho đều gắn liền với cam kết về xuất xứ chính hãng, thông số kiểm định rõ ràng và sự đồng hành xuyên suốt của đội ngũ chuyên viên.',
            'about_values_points' => implode("\n", [
                'Chính trực trong báo giá, quy cách sản phẩm và chứng từ xuất xứ CO/CQ.',
                'Chủ động phối hợp xử lý các yêu cầu phát sinh tại công trường của nhà thầu MEP.',
                'Lấy hiệu quả vận hành lâu dài và độ an toàn của công trình làm thước đo chất lượng dịch vụ.',
            ]),
            'about_milestones' => json_encode([
                [
                    'step' => 'GIAI ĐOẠN 01',
                    'title' => 'Định hình chuyên môn Vật tư Nhiệt lạnh & Cơ điện',
                    'desc' => 'Tập trung sâu vào hai mảng cốt lõi: vật liệu bảo ôn cách nhiệt K-FLEX và thiết bị nước nóng Ariston, xây dựng nền tảng hiểu biết kỹ thuật vững chắc cho từng dòng sản phẩm.',
                ],
                [
                    'step' => 'GIAI ĐOẠN 02',
                    'title' => 'Chuẩn hóa quy trình Cung ứng cho Nhà thầu MEP',
                    'desc' => 'Phát triển quy trình hỗ trợ dự án chuyên nghiệp: từ bóc tách BOQ, đối chiếu thông số thiết kế, chuẩn bị hồ sơ trình duyệt đến điều phối giao hàng theo tiến độ công trường.',
                ],
                [
                    'step' => 'GIAI ĐOẠN 03',
                    'title' => 'Mở rộng mạng lưới Dự án Thương mại & Công nghiệp',
                    'desc' => 'Đồng hành cung ứng vật tư cho hàng loạt công trình chung cư cao tầng, tòa nhà văn phòng – khách sạn, bệnh viện và nhà máy sản xuất tại nhiều tỉnh thành trên khắp cả nước.',
                ],
                [
                    'step' => 'GIAI ĐOẠN 04',
                    'title' => 'Số hóa Trải nghiệm Tra cứu Kỹ thuật & Báo giá B2B',
                    'desc' => 'Ra mắt nền tảng HVAC Mart trực tuyến tích hợp công cụ tính chọn kỹ thuật HVAC, thư viện Catalogue PDF, so sánh thông số sản phẩm và quản lý giỏ báo giá dự án nhanh chóng.',
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]',
            'about_faqs' => json_encode([
                [
                    'question' => 'HVAC Mart có cung cấp đầy đủ hồ sơ CO/CQ và chứng chỉ chống cháy để nghiệm thu dự án không?',
                    'answer' => 'Có. Đối với mọi đơn hàng dự án, HVAC Mart cung cấp đầy đủ bộ hồ sơ gồm: Catalogue kỹ thuật (TDS), tài liệu an toàn vật liệu (SDS), các báo cáo thử nghiệm chống cháy (FM Approved, UL94 V-0, BS 476 Part 6 & 7 Class 0, ASTM E84 tùy dòng K-FLEX), cùng chứng nhận xuất xứ (CO) và chứng nhận chất lượng (CQ) khớp với lô hàng thực tế bàn giao.',
                ],
                [
                    'question' => 'Nhà thầu gửi bảng khối lượng (BOQ) hoặc bản vẽ thiết kế thì bao lâu nhận được báo giá?',
                    'answer' => 'Ngay khi tiếp nhận BOQ hoặc yêu cầu kỹ thuật qua trang Liên hệ (hỗ trợ đính kèm file Excel, PDF, Word), đội ngũ kỹ thuật của HVAC Mart sẽ rà soát quy cách, đối chiếu tiêu chuẩn thiết kế và phản hồi bảng chào giá chi tiết trong vòng 4 – 24 giờ làm việc.',
                ],
                [
                    'question' => 'HVAC Mart có hỗ trợ giao hàng thành nhiều đợt theo tiến độ thi công công trường không?',
                    'answer' => 'Hoàn toàn hỗ trợ. Chúng tôi hiểu đặc thù mặt bằng kho bãi tại công trường thường hạn chế, do đó HVAC Mart phối hợp cùng Ban chỉ huy công trường lên lịch giao hàng theo từng giai đoạn (theo tầng hoặc theo phân khu), đảm bảo vật tư luôn sẵn sàng đúng thời điểm lắp đặt.',
                ],
                [
                    'question' => 'Làm sao để lựa chọn đúng dòng bảo ôn K-FLEX (ST, M-Flex hay K-Protect) cho từng hạng mục?',
                    'answer' => 'Việc lựa chọn phụ thuộc vào nhiệt độ môi chất, độ ẩm môi trường, vị trí lắp đặt (trong nhà, ngoài trời hay trục kỹ thuật) và yêu cầu an toàn cháy của chủ đầu tư. Đội ngũ HVAC Mart sẽ hỗ trợ đối chiếu thông số kỹ thuật từng dòng và cung cấp bảng tính độ dày bảo ôn chống đọng sương phù hợp.',
                ],
                [
                    'question' => 'Chính sách bảo hành đối với bình nước nóng Ariston và vật tư K-FLEX được áp dụng như thế nào?',
                    'answer' => 'Tất cả sản phẩm do HVAC Mart phân phối đều là hàng chính hãng 100% và được hưởng đầy đủ chế độ bảo hành theo tiêu chuẩn của nhà sản xuất Ariston và K-FLEX. Đối với dự án, chúng tôi hỗ trợ tổng hợp danh mục serial/model và hướng dẫn quy trình kích hoạt, tra cứu bảo hành minh bạch khi bàn giao cho cư dân hoặc ban quản lý tòa nhà.',
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]',
            'about_cta_title' => "Sẵn sàng đồng hành cùng\ndự án tiếp theo của bạn.",
            'about_cta_description' => 'Gửi danh mục vật tư (BOQ) hoặc liên hệ trực tiếp để nhận tư vấn kỹ thuật, bộ hồ sơ trình duyệt mẫu và báo giá tối ưu theo tiến độ công trình.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function allSettings(): array
    {
        if (self::$cachedSettings !== null && ! app()->runningUnitTests()) {
            return self::$cachedSettings;
        }

        $defaults = self::defaults();
        $optionalEmptyKeys = [
            'site_logo',
            'hero_banner_1_image',
            'hero_banner_2_image',
            'hero_banner_3_image',
            'hero_banners',
            'seo_google_verification',
            'seo_google_analytics_id',
            'seo_google_service_account_json',
            'seo_last_ping_at',
            'seo_last_ping_url',
        ];

        try {
            $stored = self::query()
                ->whereIn('key', array_keys($defaults))
                ->pluck('value', 'key')
                ->all();
        } catch (Throwable) {
            return $defaults;
        }

        foreach ($defaults as $key => $defaultValue) {
            if (! array_key_exists($key, $stored)) {
                continue;
            }

            $rawValue = trim((string) ($stored[$key] ?? ''));

            if ($rawValue !== '' || in_array($key, $optionalEmptyKeys, true)) {
                $defaults[$key] = $rawValue;
            }
        }

        self::$cachedSettings = $defaults;

        return $defaults;
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public static function updateSettings(array $values): void
    {
        $allowedKeys = array_keys(self::defaults());

        foreach ($values as $key => $value) {
            if (! in_array($key, $allowedKeys, true)) {
                continue;
            }

            self::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value !== null ? trim($value) : null],
            );
        }

        self::$cachedSettings = null;
    }

    public static function canonicalBaseUrl(): string
    {
        $settings = self::allSettings();
        $configured = rtrim(trim((string) ($settings['seo_canonical_domain'] ?? '')), '/');

        return $configured !== '' ? $configured : 'https://hvacmart.io.vn';
    }

    public static function canonicalUrl(string $path = '/'): string
    {
        $base = self::canonicalBaseUrl();
        $normalizedPath = '/'.ltrim($path, '/');

        return $normalizedPath === '/' ? $base.'/' : $base.$normalizedPath;
    }
}
