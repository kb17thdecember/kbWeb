<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import UserLayout from '../layout/UserLayout.Vue';
import { lockPageScroll } from '../utils/pageScrollLock';
import { buildProductDetailUrl } from '../utils/recentlyViewedProducts';
import aristonLogo from '../../assets/images/ariston_logo.png';
import kflexLogo from '../../assets/images/kfkex_logo.png';

type HomeProduct = {
    id: number;
    slug?: string;
    name: string;
    product_title: string | null;
    origin?: string | null;
    description: string;
    price: number;
    tag: number | null;
    image: string[] | null;
    category_id: number;
    subcategory_id: number | null;
    category: { id: number; name: string } | null;
    subcategory: { id: number; name: string } | null;
};

type HomeCategory = {
    id: number;
    slug?: string;
    name: string;
    description: string | null;
    image: string | null;
    children: { id: number; slug?: string; name: string; parent_id: number }[];
};

type RelatedProduct = {
    id: number;
    slug?: string;
    name: string;
    product_title: string | null;
    price: number;
    image: string[];
    category: { id: number; name: string } | null;
    subcategory: { id: number; name: string } | null;
};

type HomeProject = {
    id: number;
    slug?: string;
    name: string;
    description: string;
    location: string;
    category: string;
    subcategory: string;
    type: number | string;
    image: string;
    image_url: string | null;
    images: string[] | null;
    images_url: string[];
    related_products?: RelatedProduct[];
};

const props = defineProps<{
    categories: HomeCategory[];
    products: HomeProduct[];
    featuredProjects: HomeProject[];
}>();

const page = usePage<{
    siteSettings?: Record<string, string>;
}>();

const siteSettings = computed<Record<string, string>>(() => page.props.siteSettings ?? {});
const companyName = computed(() => siteSettings.value.company_name || 'HVAC Mart');

const splitTwoLines = (raw: string | undefined, fallback1: string, fallback2: string): [string, string] => {
    const lines = (raw || '')
        .split(/\r?\n/)
        .map((line) => line.trim())
        .filter(Boolean);

    if (lines.length >= 2) {
        return [lines[0], lines.slice(1).join(' ')];
    }

    if (lines.length === 1) {
        return [lines[0], ''];
    }

    return [fallback1, fallback2];
};

const heroKicker = computed(() => siteSettings.value.home_hero_kicker || 'THẾ HỆ MỚI');
const heroTitleLine1 = computed(() => siteSettings.value.home_hero_title_line1 || 'CHUẨN MỰC');
const heroTitleLine2 = computed(() => siteSettings.value.home_hero_title_line2 || 'VẬT TƯ HVAC');
const heroTaglineLines = computed(() =>
    splitTwoLines(
        siteSettings.value.home_hero_tagline,
        'Giải pháp nhiệt & bảo ôn',
        'chuyển động cùng công trình của bạn.',
    ),
);
const manifestoQuoteLines = computed(() =>
    splitTwoLines(siteSettings.value.home_manifesto_quote, 'Less loss.', 'More life.'),
);
const manifestoDesc = computed(
    () =>
        siteSettings.value.home_manifesto_desc ||
        'Chúng tôi định vị là cầu nối kỹ thuật tin cậy giữa các thương hiệu vật tư hàng đầu thế giới với chủ đầu tư, tư vấn thiết kế và tổng thầu cơ điện MEP tại Việt Nam.',
);
const homeAboutHeadingLines = computed(() =>
    splitTwoLines(
        siteSettings.value.home_about_heading,
        'Từ bản vẽ kỹ thuật đến',
        'công trình thực tế.',
    ),
);
const homeAboutLead = computed(
    () =>
        siteSettings.value.home_about_lead ||
        `Thay vì chỉ cung cấp sản phẩm đơn lẻ, ${companyName.value} tập trung chuẩn hóa giải pháp cách nhiệt, cấp nước nóng và vật tư HVAC đồng bộ — giúp đội ngũ dự án rút ngắn thời gian tra cứu, kiểm soát chi phí và đảm bảo hồ sơ nghiệm thu.`,
);
const homeQuoteText = computed(
    () =>
        siteSettings.value.home_quote_text ||
        'Một đối tác cung ứng tốt không chỉ giao đúng hàng — mà còn giúp đội dự án chọn đúng giải pháp ngay từ bản vẽ đầu tiên.',
);

const cartCount = ref(0);
const activeProjectSector = ref<'all' | '1' | '2' | '3'>('all');
const brokenProjectIds = ref<Record<number, boolean>>({});
const isProjectModalOpen = ref(false);
const selectedProject = ref<HomeProject | null>(null);
const selectedProjectImageIndex = ref(0);
const addedProductId = ref<number | null>(null);
const contactSuccessMessage = ref('');
const toastMessage = ref('');
const isToastVisible = ref(false);
const attachmentInput = ref<HTMLInputElement | null>(null);

let toastTimer: ReturnType<typeof setTimeout> | undefined;
let revealObserver: IntersectionObserver | undefined;
let releasePageScrollLock: (() => void) | null = null;

const heroHighlights = [
    {
        line1: 'Chính hãng',
        line2: 'CO / CQ',
        icon: 'bolt',
    },
    {
        line1: 'Hiệu năng',
        line2: 'tối ưu nhiệt',
        icon: 'target',
    },
    {
        line1: 'Đồng hành',
        line2: 'cùng dự án',
        icon: 'shield',
    },
];

const brandMetrics = computed(() => [
    {
        value: `${Math.max(props.categories.length * 10, 28)}+`,
        label: 'Dòng sản phẩm & quy cách',
        detail: 'Bảo ôn K-FLEX, nước nóng Ariston và vật tư cơ điện đồng bộ.',
    },
    {
        value: `${Math.max(props.featuredProjects.length, 35)}+`,
        label: 'Dự án & công trình tiêu biểu',
        detail: 'Chung cư, khách sạn, bệnh viện và nhà máy công nghiệp toàn quốc.',
    },
    {
        value: '100%',
        label: 'Minh bạch hồ sơ kỹ thuật',
        detail: 'Catalogue, TDS, chứng nhận xuất xứ (CO) và chất lượng (CQ).',
    },
    {
        value: '24H',
        label: 'Phản hồi bóc tách BOQ',
        detail: 'Hỗ trợ lập dự toán, trình mẫu vật tư và báo giá nhanh trong ngày.',
    },
]);

const coreSolutions = [
    {
        code: '01 / THERMAL INSULATION',
        title: 'Bảo ôn & Cách nhiệt K-FLEX',
        summary:
            'Vật liệu cao su lưu hóa cấu trúc ô kín NBR & Polyolefin XLPE dạng ống, dạng tấm giúp ngăn đọng sương, hạn chế thất thoát nhiệt và giảm ồn cho hệ thống lạnh trung tâm.',
        highlights: [
            'Dải nhiệt độ làm việc rộng từ -200°C đến +116°C',
            'Hệ số kháng ẩm cao, đáp ứng BS 476 Class 0 & UL94 V-0',
            'Ứng dụng cho ống Chiller, VRV/VRF, ống gió và phòng sạch',
        ],
        ctaLabel: 'Tìm hiểu giải pháp K-FLEX',
        href: '/products',
    },
    {
        code: '02 / WATER HEATING SYSTEMS',
        title: 'Thiết bị Nước nóng Ariston',
        summary:
            'Cung ứng đầy đủ các dòng bình nước nóng gián tiếp Slim3, AN3, Pro R và máy nước nóng bơm nhiệt Heat Pump đáp ứng tiêu chuẩn vận hành an toàn, tiết kiệm năng lượng.',
        highlights: [
            'Dung tích đa dạng từ 15L – 30L đến hệ trung tâm 300L+',
            'Công nghệ an toàn ELCB, vi mạch kiểm soát 3D & men Titan',
            'Phù hợp căn hộ cao tầng, khách sạn, resort và bệnh viện',
        ],
        ctaLabel: 'Tìm hiểu thiết bị Ariston',
        href: '/products',
    },
    {
        code: '03 / MEP PROJECT SUPPLY',
        title: 'Đồng hành Cung ứng Dự án',
        summary:
            'Không chỉ phân phối vật tư, HVAC Mart đóng vai trò đầu mối kỹ thuật hỗ trợ nhà thầu MEP và chủ đầu tư từ khâu chọn giải pháp, trình mẫu vật tư đến giao hàng theo tiến độ.',
        highlights: [
            'Hỗ trợ bóc tách khối lượng BOQ và đối chiếu thông số bản vẽ',
            'Chuẩn hóa bộ hồ sơ đệ trình Material Submittal đầy đủ',
            'Điều phối giao hàng linh hoạt theo từng giai đoạn thi công',
        ],
        ctaLabel: 'Xem hồ sơ năng lực',
        href: '/about-us',
    },
];

const processSteps = [
    {
        code: '01 — DISCOVER',
        title: 'Tiếp nhận nhu cầu',
        desc: 'Làm rõ hạng mục, bản vẽ kỹ thuật, quy cách vật tư và tiến độ triển khai dự kiến.',
    },
    {
        code: '02 — CONSULT',
        title: 'Tư vấn giải pháp',
        desc: 'Đề xuất cấu hình thiết bị và độ dày bảo ôn phù hợp với điều kiện vận hành thực tế.',
    },
    {
        code: '03 — PROPOSE',
        title: 'Báo giá & Hồ sơ',
        desc: 'Thống nhất quy cách, báo giá minh bạch cùng hồ sơ Catalogue, TDS và chứng chỉ CO/CQ.',
    },
    {
        code: '04 — DELIVER',
        title: 'Phối hợp giao hàng',
        desc: 'Cung ứng theo đúng tiến độ công trường và đồng hành xử lý kỹ thuật đến khi hoàn thiện.',
    },
];

const projectSectors = [
    { value: 'all' as const, label: 'Tất cả công trình' },
    { value: '1' as const, label: 'Chung cư & NOXH' },
    { value: '2' as const, label: 'Văn phòng, Khách sạn & Bệnh viện' },
    { value: '3' as const, label: 'Khu công nghiệp' },
];

const filteredProjects = computed(() => {
    const list =
        activeProjectSector.value === 'all'
            ? props.featuredProjects
            : props.featuredProjects.filter(
                  (project) => String(project.type) === activeProjectSector.value,
              );

    return list.slice(0, 6);
});

const contactForm = useForm<{
    name: string;
    phone: string;
    email: string;
    category_id: string;
    project_name: string;
    message: string;
    attachment: File | null;
}>({
    name: '',
    phone: '',
    email: '',
    category_id: '',
    project_name: '',
    message: '',
    attachment: null,
});

const notify = (message: string): void => {
    toastMessage.value = message;
    isToastVisible.value = true;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        isToastVisible.value = false;
    }, 3200);
};

const loadCartCount = (): void => {
    try {
        const raw = sessionStorage.getItem('kbuser-cart');
        const parsed = raw ? (JSON.parse(raw) as Record<string, number>) : {};
        cartCount.value = Object.values(parsed).reduce(
            (sum, qty) => sum + (Number.isFinite(qty) && qty > 0 ? qty : 0),
            0,
        );
    } catch {
        cartCount.value = 0;
    }
};

const categoryPageUrl = (category: Pick<HomeCategory, 'id' | 'slug'>): string =>
    `/categories/${encodeURIComponent(String(category.slug || category.id))}`;

const projectDetailUrl = (project: HomeProject): string =>
    `/featured-projects/${project.slug || project.id}`;

const projectTypeLabel = (type: number | string): string =>
    ({
        '1': 'Chung cư & NOXH',
        '2': 'Văn phòng · Khách sạn · Bệnh viện',
        '3': 'Khu công nghiệp',
    })[String(type)] ?? 'Dự án tiêu biểu';

const resolveMediaUrl = (image?: string | null): string => {
    if (!image) {
        return '';
    }
    if (
        image.startsWith('data:') ||
        image.startsWith('http://') ||
        image.startsWith('https://') ||
        image.startsWith('/')
    ) {
        return image;
    }

    return `/storage/${image}`;
};

const projectImageUrl = (project: HomeProject): string => {
    if (brokenProjectIds.value[project.id]) {
        return '';
    }
    if (project.image_url) {
        return project.image_url;
    }
    if (project.images_url?.length) {
        return project.images_url[0];
    }

    return resolveMediaUrl(project.image);
};

const markProjectImageBroken = (projectId: number): void => {
    brokenProjectIds.value = {
        ...brokenProjectIds.value,
        [projectId]: true,
    };
};

const selectedProjectImages = computed<string[]>(() => {
    if (!selectedProject.value) {
        return [];
    }
    if (selectedProject.value.images_url?.length) {
        return selectedProject.value.images_url;
    }
    const single = projectImageUrl(selectedProject.value);

    return single ? [single] : [];
});

const projectSummary = (description: string): string => {
    const chars = Array.from(description || '');

    return chars.length > 155 ? `${chars.slice(0, 152).join('')}...` : description;
};

const openProject = (project: HomeProject): void => {
    selectedProject.value = project;
    selectedProjectImageIndex.value = 0;
    isProjectModalOpen.value = true;
};

const closeProject = (): void => {
    isProjectModalOpen.value = false;
    selectedProject.value = null;
};

const stepProjectImage = (delta: number): void => {
    const count = selectedProjectImages.value.length;
    if (count > 0) {
        selectedProjectImageIndex.value =
            (selectedProjectImageIndex.value + delta + count) % count;
    }
};

const productThumbUrl = (product: RelatedProduct): string | null => {
    const first = product.image?.[0];

    if (!first) {
        return null;
    }

    return first.startsWith('http') || first.startsWith('/') ? first : `/storage/${first}`;
};

const formatPrice = (price: number): string =>
    price > 0 ? `${new Intl.NumberFormat('vi-VN').format(price)}₫` : 'Báo giá theo dự án';

const productDetailUrl = (product: RelatedProduct): string => buildProductDetailUrl(product);

const goToProductDetail = (product: RelatedProduct): void => {
    releasePageScrollLock?.();
    releasePageScrollLock = null;
    closeProject();
    router.visit(productDetailUrl(product));
};

const addProjectProductToCart = (product: RelatedProduct): void => {
    if (!product.id) {
        return;
    }

    try {
        const raw = sessionStorage.getItem('kbuser-cart');
        const current = raw ? (JSON.parse(raw) as Record<string, number>) : {};
        current[String(product.id)] = (current[String(product.id)] ?? 0) + 1;
        sessionStorage.setItem('kbuser-cart', JSON.stringify(current));
        window.dispatchEvent(new Event('kbuser-cart-updated'));
        loadCartCount();
        addedProductId.value = product.id;
        setTimeout(() => {
            if (addedProductId.value === product.id) {
                addedProductId.value = null;
            }
        }, 2000);
    } catch {
        // Ignore sessionStorage errors
    }
};

const onAttachmentChange = (event: Event): void => {
    const input = event.target as HTMLInputElement;
    contactForm.attachment = input.files?.[0] ?? null;
};

const clearAttachment = (): void => {
    contactForm.attachment = null;
    if (attachmentInput.value) {
        attachmentInput.value.value = '';
    }
};

const formatAttachmentSize = (bytes: number): string => {
    if (bytes >= 1048576) {
        return `${(bytes / 1048576).toFixed(2)} MB`;
    }

    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
};

const submitContactForm = (): void => {
    contactSuccessMessage.value = '';
    contactForm.post('/contacts?from=home', {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            contactForm.reset();
            clearAttachment();
            contactSuccessMessage.value =
                'Yêu cầu tư vấn đã được gửi. Chuyên viên HVAC Mart sẽ liên hệ với bạn sớm.';
            notify(contactSuccessMessage.value);
        },
    });
};

const onEscape = (event: KeyboardEvent): void => {
    if (event.key === 'Escape' && isProjectModalOpen.value) {
        closeProject();
    }
};

watch(isProjectModalOpen, (open) => {
    if (open) {
        releasePageScrollLock ??= lockPageScroll();

        return;
    }

    releasePageScrollLock?.();
    releasePageScrollLock = null;
});

onMounted(() => {
    loadCartCount();
    window.addEventListener('kbuser-cart-updated', loadCartCount);
    window.addEventListener('keydown', onEscape);

    if ('IntersectionObserver' in window) {
        revealObserver = new IntersectionObserver(
            (entries, observer) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.01, rootMargin: '120px 0px' },
        );

        document.querySelectorAll('.ed-reveal').forEach((element) => {
            const rect = element.getBoundingClientRect();
            if (rect.top < window.innerHeight + 120) {
                element.classList.add('visible');
            } else {
                revealObserver?.observe(element);
            }
        });
    } else {
        document.querySelectorAll('.ed-reveal').forEach((element) => {
            element.classList.add('visible');
        });
    }
});

onUnmounted(() => {
    window.removeEventListener('kbuser-cart-updated', loadCartCount);
    window.removeEventListener('keydown', onEscape);
    revealObserver?.disconnect();
    clearTimeout(toastTimer);
    releasePageScrollLock?.();
    releasePageScrollLock = null;
});
</script>

<template>
    <UserLayout :cart-count="cartCount" active-page="home" theme="editorial-crimson">
        <Head>
            <title>{{ companyName }} - Giải pháp Bình Nước Nóng Ariston &amp; Bảo Ôn K-FLEX</title>
            <meta
                name="description"
                content="HVAC Mart — Đối tác cung ứng giải pháp thiết bị nước nóng Ariston và bảo ôn cách nhiệt K-FLEX chính hãng cho các công trình dân dụng, thương mại và công nghiệp."
            />
        </Head>

        <main class="ed-home">
            <!-- 1. EDITORIAL CRIMSON HERO (Inspired by deep crimson #790b13 & cream #fff0dc showcase) -->
            <section id="home" class="ed-hero">
                <div class="ed-hero-rings" aria-hidden="true">
                    <span class="ed-ring ed-ring-lg"></span>
                    <span class="ed-ring ed-ring-md"></span>
                    <span class="ed-ring ed-ring-glow"></span>
                </div>

                <div class="wrap ed-hero-grid">
                    <!-- Left Editorial Headline -->
                    <div class="ed-hero-copy">
                        <div class="ed-hero-kicker">
                            <span>{{ heroKicker }}</span>
                            <span class="ed-hero-rule" aria-hidden="true"></span>
                        </div>

                        <h1 class="ed-hero-title">
                            {{ heroTitleLine1 }}<template v-if="heroTitleLine2"><br>{{ heroTitleLine2 }}</template>
                        </h1>

                        <p class="ed-hero-tagline">
                            {{ heroTaglineLines[0] }}<template v-if="heroTaglineLines[1]"><br>{{ heroTaglineLines[1] }}</template>
                        </p>

                        <div class="ed-hero-actions">
                            <Link href="/about-us" class="ed-pill-primary">
                                <span>Khám phá hồ sơ năng lực</span>
                                <span class="ed-pill-arrow" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <path d="M5 12h14m-6-6 6 6-6 6" />
                                    </svg>
                                </span>
                            </Link>

                            <Link href="/products" class="ed-pill-ghost">
                                <span>Danh mục sản phẩm</span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M5 12h14m-6-6 6 6-6 6" />
                                </svg>
                            </Link>
                        </div>
                    </div>

                    <!-- Right Minimalist Sidebar Rail (matches reference image) -->
                    <aside class="ed-hero-rail" aria-label="Giá trị cốt lõi">
                        <div
                            v-for="item in heroHighlights"
                            :key="item.line1"
                            class="ed-rail-item"
                        >
                            <span class="ed-rail-icon" aria-hidden="true">
                                <svg v-if="item.icon === 'bolt'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                                    <path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z" />
                                </svg>
                                <svg v-else-if="item.icon === 'target'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                                    <circle cx="12" cy="12" r="8" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                                    <rect x="4" y="4" width="16" height="16" rx="4" />
                                    <path d="m9 12 2 2 4-4" />
                                </svg>
                            </span>
                            <div class="ed-rail-copy">
                                <strong>{{ item.line1 }}</strong>
                                <strong>{{ item.line2 }}</strong>
                            </div>
                        </div>
                    </aside>
                </div>
            </section>

            <!-- 2. BRAND METRICS BAND (Cream #fff0dc surface) -->
            <section class="ed-metrics-band">
                <div class="wrap ed-metrics-grid">
                    <article
                        v-for="metric in brandMetrics"
                        :key="metric.label"
                        class="ed-metric-item ed-reveal"
                    >
                        <div class="ed-metric-value">{{ metric.value }}</div>
                        <h2 class="ed-metric-label">{{ metric.label }}</h2>
                        <p class="ed-metric-detail">{{ metric.detail }}</p>
                    </article>
                </div>
            </section>

            <!-- 3. ABOUT / BRAND STORY SECTION (Cream #fff0dc + Crimson #790b13 manifesto) -->
            <section id="about" class="ed-section ed-section-cream">
                <div class="wrap ed-about-grid">
                    <div class="ed-manifesto-card ed-reveal">
                        <div class="ed-manifesto-kicker">
                            <span class="ed-dot"></span>
                            HỒ SƠ THƯƠNG HIỆU · {{ companyName.toUpperCase() }}
                        </div>

                        <div class="ed-manifesto-quote">
                            {{ manifestoQuoteLines[0] }}<template v-if="manifestoQuoteLines[1]"><br><em>{{ manifestoQuoteLines[1] }}</em></template>
                        </div>

                        <p class="ed-manifesto-desc">
                            {{ manifestoDesc }}
                        </p>

                        <div class="ed-partner-strip">
                            <span class="ed-partner-label">ĐỐI TÁC CHIẾN LƯỢC</span>
                            <div class="ed-partner-logos">
                                <div class="ed-partner-pill">
                                    <img :src="kflexLogo" alt="K-FLEX" loading="lazy">
                                </div>
                                <div class="ed-partner-pill">
                                    <img :src="aristonLogo" alt="Ariston" loading="lazy">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="ed-about-copy ed-reveal">
                        <div class="ed-eyebrow">
                            <span class="ed-dot is-crimson"></span>
                            VỀ CHÚNG TÔI
                        </div>
                        <h2 class="ed-heading">
                            {{ homeAboutHeadingLines[0] }}<template v-if="homeAboutHeadingLines[1]"><br><em>{{ homeAboutHeadingLines[1] }}</em></template>
                        </h2>
                        <p class="ed-lead">
                            {{ homeAboutLead }}
                        </p>

                        <ul class="ed-check-grid">
                            <li>
                                <span class="ed-check-badge">01</span>
                                <div>
                                    <strong>Tư vấn đúng thông số</strong>
                                    <p>Đề xuất chủng loại, độ dày bảo ôn và công suất thiết bị sát điều kiện vận hành.</p>
                                </div>
                            </li>
                            <li>
                                <span class="ed-check-badge">02</span>
                                <div>
                                    <strong>Đầu mối cung ứng tập trung</strong>
                                    <p>Tổng hợp đa danh mục vật tư HVAC &amp; MEP trong một quy trình làm việc thống nhất.</p>
                                </div>
                            </li>
                            <li>
                                <span class="ed-check-badge">03</span>
                                <div>
                                    <strong>Hồ sơ CO/CQ &amp; trình mẫu chuẩn</strong>
                                    <p>Đảm bảo sự đồng bộ tuyệt đối giữa hàng giao tại công trường và hồ sơ đệ trình.</p>
                                </div>
                            </li>
                            <li>
                                <span class="ed-check-badge">04</span>
                                <div>
                                    <strong>Bền vững &amp; tiết kiệm năng lượng</strong>
                                    <p>Ưu tiên các dòng sản phẩm hiệu suất cao, giảm thất thoát nhiệt lâu dài cho công trình.</p>
                                </div>
                            </li>
                        </ul>

                        <div class="ed-about-actions">
                            <Link href="/about-us" class="ed-btn-crimson">
                                Xem hồ sơ năng lực đầy đủ
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M5 12h14m-6-6 6 6-6 6" />
                                </svg>
                            </Link>
                            <Link href="/catalogues" class="ed-btn-outline-crimson">
                                Thư viện Catalogue &amp; TDS
                            </Link>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 4. CORE SOLUTIONS & CAPABILITIES (Crimson #790b13 section) -->
            <section id="solutions" class="ed-section ed-section-crimson">
                <div class="wrap">
                    <div class="ed-section-head is-light ed-reveal">
                        <div>
                            <div class="ed-eyebrow is-light">
                                <span class="ed-dot"></span>
                                LĨNH VỰC HOẠT ĐỘNG CỐT LÕI
                            </div>
                            <h2 class="ed-heading is-light">
                                Giải pháp chuyên sâu.<br><em>Đồng bộ cho mọi hệ thống.</em>
                            </h2>
                        </div>
                        <p class="ed-section-desc is-light">
                            Danh mục giải pháp được thiết kế bài bản cho công trình dân dụng cao cấp, thương mại dịch vụ và nhà máy công nghiệp.
                        </p>
                    </div>

                    <div class="ed-solutions-grid">
                        <article
                            v-for="solution in coreSolutions"
                            :key="solution.code"
                            class="ed-solution-card ed-reveal"
                        >
                            <span class="ed-solution-code">{{ solution.code }}</span>
                            <h3>{{ solution.title }}</h3>
                            <p class="ed-solution-summary">{{ solution.summary }}</p>
                            <ul class="ed-solution-list">
                                <li v-for="point in solution.highlights" :key="point">
                                    <span class="ed-bullet" aria-hidden="true"></span>
                                    <span>{{ point }}</span>
                                </li>
                            </ul>
                            <Link :href="solution.href" class="ed-solution-link">
                                <span>{{ solution.ctaLabel }}</span>
                                <span class="ed-solution-arrow" aria-hidden="true">→</span>
                            </Link>
                        </article>
                    </div>

                    <!-- Quick Directory Links to Existing Categories -->
                    <div v-if="categories.length > 0" class="ed-category-strip ed-reveal">
                        <span class="ed-category-strip-label">DANH MỤC HỆ THỐNG</span>
                        <div class="ed-category-pills">
                            <Link
                                v-for="category in categories"
                                :key="category.id"
                                :href="categoryPageUrl(category)"
                                class="ed-category-pill"
                            >
                                <span>{{ category.name }}</span>
                                <small v-if="category.children?.length">{{ category.children.length }} dòng</small>
                            </Link>
                            <Link href="/categories" class="ed-category-pill is-all">
                                Tất cả danh mục →
                            </Link>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 5. FEATURED PROJECTS PORTFOLIO (Cream #fff0dc surface) -->
            <section id="projects" class="ed-section ed-section-cream">
                <div class="wrap">
                    <div class="ed-section-head ed-reveal">
                        <div>
                            <div class="ed-eyebrow">
                                <span class="ed-dot is-crimson"></span>
                                DẤU ẤN CÔNG TRÌNH
                            </div>
                            <h2 class="ed-heading">
                                Đồng hành cùng<br><em>những không gian lớn.</em>
                            </h2>
                        </div>
                        <p class="ed-section-desc">
                            Hồ sơ các dự án tiêu biểu nơi {{ companyName }} cung ứng vật tư cách nhiệt, thiết bị nước nóng và hỗ trợ kỹ thuật.
                        </p>
                    </div>

                    <div class="ed-sector-tabs" role="tablist" aria-label="Lọc dự án theo phân khúc">
                        <button
                            v-for="sector in projectSectors"
                            :key="sector.value"
                            type="button"
                            role="tab"
                            class="ed-sector-tab"
                            :class="{ 'is-active': activeProjectSector === sector.value }"
                            :aria-selected="activeProjectSector === sector.value"
                            @click="activeProjectSector = sector.value"
                        >
                            {{ sector.label }}
                        </button>
                    </div>

                    <div v-if="filteredProjects.length > 0" class="ed-projects-grid">
                        <article
                            v-for="project in filteredProjects"
                            :key="project.id"
                            class="ed-project-card ed-reveal"
                        >
                            <div class="ed-project-media">
                                <Link :href="projectDetailUrl(project)" class="ed-project-media-link">
                                    <img
                                        v-if="projectImageUrl(project)"
                                        :src="projectImageUrl(project)"
                                        :alt="project.name"
                                        loading="lazy"
                                        decoding="async"
                                        @error="markProjectImageBroken(project.id)"
                                    >
                                    <div v-else class="ed-project-placeholder">
                                        {{ project.name }}
                                    </div>
                                </Link>
                                <span class="ed-project-tag">{{ projectTypeLabel(project.type) }}</span>
                            </div>

                            <div class="ed-project-body">
                                <div class="ed-project-meta">
                                    <span>{{ project.location }}</span>
                                    <span aria-hidden="true">·</span>
                                    <span>{{ project.category }}</span>
                                </div>
                                <h3>
                                    <Link :href="projectDetailUrl(project)">{{ project.name }}</Link>
                                </h3>
                                <p>{{ projectSummary(project.description) }}</p>

                                <div class="ed-project-actions">
                                    <Link :href="projectDetailUrl(project)" class="ed-project-link">
                                        Xem hồ sơ dự án →
                                    </Link>
                                    <button
                                        type="button"
                                        class="ed-project-quick"
                                        @click="openProject(project)"
                                    >
                                        Xem nhanh
                                    </button>
                                </div>
                            </div>
                        </article>
                    </div>
                    <div v-else class="ed-empty-box">
                        Chưa có hồ sơ dự án trong phân khúc này.
                    </div>

                    <div class="ed-center-cta">
                        <Link href="/featured-projects" class="ed-btn-crimson">
                            Khám phá toàn bộ dự án tiêu biểu
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M5 12h14m-6-6 6 6-6 6" />
                            </svg>
                        </Link>
                    </div>
                </div>
            </section>

            <!-- 6. 4-STEP WORKING PROCESS (Crimson #790b13 surface) -->
            <section id="process" class="ed-section ed-section-crimson-deep">
                <div class="wrap">
                    <div class="ed-section-head is-light ed-reveal">
                        <div>
                            <div class="ed-eyebrow is-light">
                                <span class="ed-dot"></span>
                                CÁCH CHÚNG TÔI LÀM VIỆC
                            </div>
                            <h2 class="ed-heading is-light">
                                Rõ ràng từ bước đầu.<br><em>Chuẩn xác đến nghiệm thu.</em>
                            </h2>
                        </div>
                        <p class="ed-section-desc is-light">
                            Quy trình phối hợp tinh gọn giúp tối ưu thời gian trao đổi giữa chủ đầu tư, tư vấn và nhà thầu cơ điện.
                        </p>
                    </div>

                    <div class="ed-process-grid">
                        <article
                            v-for="step in processSteps"
                            :key="step.code"
                            class="ed-process-card ed-reveal"
                        >
                            <span class="ed-process-code">{{ step.code }}</span>
                            <h3>{{ step.title }}</h3>
                            <p>{{ step.desc }}</p>
                        </article>
                    </div>

                    <blockquote class="ed-quote-banner ed-reveal">
                        <span class="ed-quote-mark" aria-hidden="true">“</span>
                        <p>
                            {{ homeQuoteText }}
                        </p>
                        <footer>
                            <strong>{{ companyName }}</strong> · Cam kết đồng hành cùng chất lượng công trình Việt Nam
                        </footer>
                    </blockquote>
                </div>
            </section>

            <!-- 7. CONSULTATION & CONTACT SECTION (Cream #fff0dc outer + Crimson #790b13 editorial card) -->
            <section id="contact" class="ed-section ed-section-cream">
                <div class="wrap">
                    <div class="ed-contact-shell ed-reveal">
                        <div class="ed-contact-info">
                            <div class="ed-eyebrow is-light">
                                <span class="ed-dot"></span>
                                BẮT ĐẦU MỘT CUỘC TRAO ĐỔI
                            </div>
                            <h2 class="ed-heading is-light">
                                Công trình của bạn.<br><em>Giải pháp của chúng tôi.</em>
                            </h2>
                            <p class="ed-contact-lead">
                                Gửi yêu cầu tư vấn kỹ thuật, danh mục hạng mục hoặc đính kèm bảng khối lượng BOQ để đội ngũ chuyên viên phản hồi chi tiết.
                            </p>

                            <div class="ed-contact-list">
                                <div class="ed-contact-row">
                                    <span class="ed-contact-label">HOTLINE DỰ ÁN</span>
                                    <strong>{{ siteSettings.hotline || '0979.807.234' }}</strong>
                                </div>
                                <div class="ed-contact-row">
                                    <span class="ed-contact-label">EMAIL PHÒNG KINH DOANH</span>
                                    <strong>{{ siteSettings.contact_email || 'kbnguyen0311@gmail.com' }}</strong>
                                </div>
                                <div class="ed-contact-row">
                                    <span class="ed-contact-label">VĂN PHÒNG &amp; KHO VẬT TƯ</span>
                                    <strong>{{ siteSettings.address || 'Hà Nội, Việt Nam' }}</strong>
                                </div>
                            </div>
                        </div>

                        <form class="ed-contact-form" novalidate @submit.prevent="submitContactForm">
                            <div class="ed-form-row">
                                <div class="ed-field">
                                    <label for="edFullName">HỌ VÀ TÊN *</label>
                                    <input
                                        id="edFullName"
                                        v-model="contactForm.name"
                                        type="text"
                                        name="name"
                                        maxlength="255"
                                        autocomplete="name"
                                        placeholder="Nguyễn Văn A"
                                        required
                                    >
                                    <span v-if="contactForm.errors.name" class="ed-field-error">{{ contactForm.errors.name }}</span>
                                </div>
                                <div class="ed-field">
                                    <label for="edPhone">SỐ ĐIỆN THOẠI *</label>
                                    <input
                                        id="edPhone"
                                        v-model="contactForm.phone"
                                        type="tel"
                                        name="phone"
                                        maxlength="30"
                                        autocomplete="tel"
                                        inputmode="tel"
                                        placeholder="09xx xxx xxx"
                                        required
                                    >
                                    <span v-if="contactForm.errors.phone" class="ed-field-error">{{ contactForm.errors.phone }}</span>
                                </div>
                            </div>

                            <div class="ed-form-row">
                                <div class="ed-field">
                                    <label for="edEmail">EMAIL CÔNG VIỆC *</label>
                                    <input
                                        id="edEmail"
                                        v-model="contactForm.email"
                                        type="email"
                                        name="email"
                                        maxlength="255"
                                        autocomplete="email"
                                        placeholder="ban@congty.vn"
                                        required
                                    >
                                    <span v-if="contactForm.errors.email" class="ed-field-error">{{ contactForm.errors.email }}</span>
                                </div>
                                <div class="ed-field">
                                    <label for="edInterest">HẠNG MỤC QUAN TÂM *</label>
                                    <select id="edInterest" v-model="contactForm.category_id" name="category_id" required>
                                        <option value="">Chọn hạng mục</option>
                                        <option value="Bảo ôn K-FLEX">Bảo ôn K-FLEX</option>
                                        <option value="Bình nước nóng Ariston">Bình nước nóng Ariston</option>
                                        <option value="Vật tư HVAC">Vật tư HVAC</option>
                                        <option value="Vật tư MEP tổng hợp">Vật tư MEP tổng hợp</option>
                                        <option value="Cung ứng cho dự án">Cung ứng cho dự án</option>
                                    </select>
                                    <span v-if="contactForm.errors.category_id" class="ed-field-error">{{ contactForm.errors.category_id }}</span>
                                </div>
                            </div>

                            <div class="ed-field">
                                <label for="edProjectName">TÊN DỰ ÁN / CÔNG TRÌNH *</label>
                                <input
                                    id="edProjectName"
                                    v-model="contactForm.project_name"
                                    type="text"
                                    name="project_name"
                                    maxlength="255"
                                    placeholder="Tên công trình hoặc đơn vị thi công"
                                    required
                                >
                                <span v-if="contactForm.errors.project_name" class="ed-field-error">{{ contactForm.errors.project_name }}</span>
                            </div>

                            <div class="ed-field">
                                <label for="edMessage">MÔ TẢ NHU CẦU</label>
                                <textarea
                                    id="edMessage"
                                    v-model="contactForm.message"
                                    name="message"
                                    rows="3"
                                    maxlength="5000"
                                    placeholder="Quy cách sản phẩm, khối lượng dự kiến, tiến độ công trình..."
                                ></textarea>
                                <span v-if="contactForm.errors.message" class="ed-field-error">{{ contactForm.errors.message }}</span>
                            </div>

                            <div class="ed-field">
                                <label for="edAttachment">HỒ SƠ ĐÍNH KÈM (BOQ / BẢN VẼ KỸ THUẬT)</label>
                                <input
                                    id="edAttachment"
                                    ref="attachmentInput"
                                    type="file"
                                    class="ed-file-hidden"
                                    accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.jpg,.jpeg,.png,.webp"
                                    @change="onAttachmentChange"
                                >
                                <label v-if="!contactForm.attachment" for="edAttachment" class="ed-upload-box">
                                    <span>Tải lên bảng khối lượng BOQ hoặc bản vẽ (PDF, Excel, Word, Ảnh · ≤ 10MB)</span>
                                    <strong>Chọn tệp</strong>
                                </label>
                                <div v-else class="ed-upload-selected">
                                    <div>
                                        <strong>{{ contactForm.attachment.name }}</strong>
                                        <small>{{ formatAttachmentSize(contactForm.attachment.size) }}</small>
                                    </div>
                                    <button type="button" class="ed-upload-clear" @click="clearAttachment">Xóa</button>
                                </div>
                                <span v-if="contactForm.errors.attachment" class="ed-field-error">{{ contactForm.errors.attachment }}</span>
                            </div>

                            <button type="submit" class="ed-submit-btn" :disabled="contactForm.processing">
                                <span>{{ contactForm.processing ? 'Đang gửi yêu cầu...' : 'Gửi yêu cầu tư vấn' }}</span>
                                <span class="ed-pill-arrow is-cream" aria-hidden="true">→</span>
                            </button>

                            <p v-if="contactSuccessMessage" class="ed-form-success" role="status" aria-live="polite">
                                {{ contactSuccessMessage }}
                            </p>
                        </form>
                    </div>
                </div>
            </section>
        </main>

        <!-- Quick Project Preview Modal (matches Featured Projects page) -->
        <Transition name="kb-modal">
            <div
                v-if="isProjectModalOpen && selectedProject"
                class="modal-wrap open"
                role="presentation"
                @click.self="closeProject"
            >
                <section
                    class="modal project-modal-detail"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="`Chi tiết dự án ${selectedProject.name}`"
                >
                    <button class="close-btn modal-close" type="button" aria-label="Đóng" @click="closeProject">
                        <FontAwesomeIcon :icon="['fas', 'xmark']" />
                    </button>
                    <div class="project-modal-layout">
                        <div class="project-modal-art project-modal-gallery">
                            <div class="project-gallery-shell">
                                <div class="project-gallery-stage">
                                    <img
                                        v-if="selectedProjectImages[selectedProjectImageIndex]"
                                        class="gallery-photo"
                                        :src="selectedProjectImages[selectedProjectImageIndex]"
                                        :alt="`${selectedProject.name} · ảnh ${selectedProjectImageIndex + 1}`"
                                    >
                                    <div v-else class="project-modal-fallback">
                                        <span>HVAC MART</span>
                                        <small>{{ projectTypeLabel(selectedProject.type) }}</small>
                                    </div>
                                </div>
                                <div v-if="selectedProjectImages.length > 1" class="gallery-control-row project-gallery-control">
                                    <button class="gallery-step" type="button" aria-label="Ảnh trước" @click="stepProjectImage(-1)">
                                        <FontAwesomeIcon :icon="['fas', 'arrow-left']" />
                                    </button>
                                    <span>{{ String(selectedProjectImageIndex + 1).padStart(2, '0') }} / {{ String(selectedProjectImages.length).padStart(2, '0') }}</span>
                                    <button class="gallery-step" type="button" aria-label="Ảnh tiếp theo" @click="stepProjectImage(1)">
                                        <FontAwesomeIcon :icon="['fas', 'arrow-right']" />
                                    </button>
                                </div>
                                <div v-if="selectedProjectImages.length > 1" class="gallery-thumbs project-gallery-thumbs">
                                    <button
                                        v-for="(image, index) in selectedProjectImages"
                                        :key="image"
                                        class="gallery-thumb"
                                        :class="{ active: selectedProjectImageIndex === index }"
                                        type="button"
                                        :aria-label="`Hiển thị ảnh ${index + 1}`"
                                        :aria-pressed="selectedProjectImageIndex === index"
                                        @click="selectedProjectImageIndex = index"
                                    >
                                        <img class="gallery-photo" :src="image" :alt="`${selectedProject.name} · ảnh ${index + 1}`">
                                        <span>Ảnh {{ index + 1 }}</span>
                                    </button>
                                </div>
                            </div>
                            <span class="project-image-tag">HÌNH ẢNH DỰ ÁN</span>
                        </div>

                        <div class="project-modal-copy">
                            <div class="project-detail-type">CHI TIẾT DỰ ÁN</div>
                            <h2>{{ selectedProject.name }}</h2>
                            <p>{{ selectedProject.description }}</p>
                            <div class="project-modal-meta">
                                <div><span>Nhóm dự án</span><strong>{{ projectTypeLabel(selectedProject.type) }}</strong></div>
                                <div><span>Vị trí</span><strong>{{ selectedProject.location || 'Toàn quốc' }}</strong></div>
                                <div><span>Danh mục</span><strong>{{ selectedProject.category || 'Vật tư HVAC' }}</strong></div>
                                <div><span>Hạng mục</span><strong>{{ selectedProject.subcategory || 'Dự án tiêu biểu' }}</strong></div>
                            </div>

                            <div v-if="selectedProject.related_products?.length" class="project-modal-products">
                                <div class="project-modal-products-head">
                                    <div class="project-modal-products-title">
                                        <span class="project-modal-products-dot" aria-hidden="true"></span>
                                        <span>VẬT TƯ &amp; SẢN PHẨM THỰC TẾ TRONG DỰ ÁN</span>
                                        <strong class="project-modal-products-count">{{ selectedProject.related_products.length }}</strong>
                                    </div>
                                    <Link href="/products" class="project-modal-products-more" @click="closeProject">
                                        Xem toàn bộ danh mục →
                                    </Link>
                                </div>
                                <div class="project-modal-products-list">
                                    <article
                                        v-for="prod in selectedProject.related_products"
                                        :key="prod.id || prod.name"
                                        class="project-modal-product-item"
                                        role="link"
                                        tabindex="0"
                                        @click="goToProductDetail(prod)"
                                        @keydown.enter.prevent="goToProductDetail(prod)"
                                    >
                                        <Link
                                            :href="productDetailUrl(prod)"
                                            class="project-modal-product-thumb-wrap"
                                            @click.stop
                                        >
                                            <img
                                                v-if="productThumbUrl(prod)"
                                                :src="productThumbUrl(prod) ?? undefined"
                                                :alt="prod.name"
                                                class="project-modal-product-thumb"
                                            >
                                            <span v-else class="project-modal-product-thumb-fallback">
                                                {{ prod.category?.name ?? 'HVAC' }}
                                            </span>
                                        </Link>
                                        <div class="project-modal-product-info">
                                            <span class="project-modal-product-meta">
                                                {{ prod.category?.name }}<template v-if="prod.subcategory?.name"> · {{ prod.subcategory.name }}</template>
                                            </span>
                                            <Link
                                                :href="productDetailUrl(prod)"
                                                class="project-modal-product-name"
                                                @click.stop
                                            >
                                                {{ prod.name }}
                                            </Link>
                                            <small class="project-modal-product-sub">
                                                {{ prod.product_title || formatPrice(prod.price) }}
                                            </small>
                                        </div>
                                        <button
                                            v-if="prod.id"
                                            type="button"
                                            class="project-modal-product-btn"
                                            :class="{ 'is-added': addedProductId === prod.id }"
                                            @click.stop="addProjectProductToCart(prod)"
                                            @keydown.enter.stop
                                        >
                                            {{ addedProductId === prod.id ? '✓ Đã thêm' : '+ Giỏ báo giá' }}
                                        </button>
                                        <Link
                                            v-else
                                            href="/contacts"
                                            class="project-modal-product-btn"
                                            @click.stop
                                        >
                                            Nhận báo giá
                                        </Link>
                                    </article>
                                </div>
                            </div>

                            <p class="project-detail-note">
                                Thông tin địa điểm và hạng mục được cung cấp theo dữ liệu dự án. Vui lòng liên hệ để xác nhận chi tiết.
                            </p>
                            <div class="project-modal-footer-actions">
                                <Link class="btn btn-primary" :href="projectDetailUrl(selectedProject)" @click="closeProject">
                                    Xem trang chi tiết dự án <FontAwesomeIcon :icon="['fas', 'arrow-right']" class="icon-ne" />
                                </Link>
                                <Link class="btn btn-outline" href="/contacts" @click="closeProject">
                                    Trao đổi về hạng mục này
                                </Link>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </Transition>

        <div class="toast" :class="{ show: isToastVisible }" role="status" aria-live="polite">
            <span class="toast-dot"></span>{{ toastMessage }}
        </div>
    </UserLayout>
</template>

<style scoped>
.ed-home {
    --ed-crimson: #790b13;
    --ed-crimson-deep: #5a070d;
    --ed-crimson-dark: #430409;
    --ed-crimson-glow: #a61621;
    --ed-cream: #fff0dc;
    --ed-cream-soft: #f5dfc2;
    --ed-cream-muted: rgba(255, 240, 220, 0.78);
    --ed-crimson-muted: rgba(121, 11, 19, 0.78);
    --ed-display: 'Oswald', 'Be Vietnam Pro', sans-serif;
    --ed-serif: 'Playfair Display', Georgia, serif;
    --ed-sans: 'Be Vietnam Pro', Arial, sans-serif;
    background: var(--ed-cream);
    color: var(--ed-crimson);
    font-family: var(--ed-sans);
    overflow-x: clip;
}

/* Smooth GPU-composited reveal animation */
.ed-reveal {
    opacity: 0;
    transform: translate3d(0, 10px, 0);
    transition: opacity 0.42s ease-out, transform 0.42s cubic-bezier(0.22, 1, 0.36, 1);
    will-change: opacity, transform;
}

.ed-reveal.visible {
    opacity: 1;
    transform: translate3d(0, 0, 0);
    will-change: auto;
}

/* =========================================================
   1. HERO SECTION (#790b13 Crimson + #fff0dc Warm Cream)
   ========================================================= */
.ed-hero {
    position: relative;
    overflow: hidden;
    background:
        radial-gradient(circle at 60% 56%, rgba(168, 22, 33, 0.72) 0%, rgba(121, 11, 19, 0.96) 44%, #4f060b 100%);
    color: var(--ed-cream);
    padding: 86px 0 104px;
    border-bottom: 1px solid rgba(255, 240, 220, 0.14);
}

.ed-hero-rings {
    position: absolute;
    inset: 0;
    pointer-events: none;
    overflow: hidden;
}

.ed-ring {
    position: absolute;
    left: 60%;
    top: 56%;
    transform: translate(-50%, -50%);
    border-radius: 50%;
}

.ed-ring-lg {
    width: 660px;
    height: 660px;
    border: 1px solid rgba(255, 240, 220, 0.12);
}

.ed-ring-md {
    width: 420px;
    height: 420px;
    border: 1px solid rgba(255, 240, 220, 0.16);
    background: radial-gradient(circle, rgba(188, 28, 40, 0.42) 0%, rgba(121, 11, 19, 0) 72%);
}

.ed-ring-glow {
    width: 240px;
    height: 240px;
    background: radial-gradient(circle, rgba(255, 240, 220, 0.12) 0%, rgba(255, 240, 220, 0) 70%);
}

.ed-hero-grid {
    position: relative;
    z-index: 2;
    display: grid;
    grid-template-columns: minmax(0, 1fr) 210px;
    align-items: center;
    gap: 48px;
}

.ed-hero-kicker {
    display: flex;
    align-items: center;
    gap: 16px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.24em;
    text-transform: uppercase;
    color: rgba(255, 240, 220, 0.84);
    margin-bottom: 14px;
}

.ed-hero-rule {
    width: 110px;
    height: 1px;
    background: rgba(255, 240, 220, 0.45);
}

.ed-hero-title {
    margin: 0;
    font-family: var(--ed-display);
    font-size: clamp(2.45rem, 7.8vw, 6.6rem);
    font-weight: 700;
    line-height: 0.96;
    letter-spacing: 0.01em;
    text-transform: uppercase;
    color: var(--ed-cream);
}

.ed-hero-tagline {
    margin: 24px 0 36px;
    font-family: var(--ed-serif);
    font-style: italic;
    font-size: clamp(1.15rem, 2vw, 1.5rem);
    line-height: 1.5;
    color: rgba(255, 240, 220, 0.9);
    max-width: 460px;
}

.ed-hero-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 14px;
}

.ed-pill-primary {
    display: inline-flex;
    align-items: center;
    gap: 16px;
    padding: 7px 7px 7px 24px;
    border-radius: 999px;
    background: var(--ed-cream);
    color: var(--ed-crimson);
    font-size: 14px;
    font-weight: 800;
    letter-spacing: 0.01em;
    box-shadow: 0 18px 40px rgba(45, 3, 6, 0.36);
    transition: transform 0.25s ease, background 0.25s ease;
}

.ed-pill-primary:hover {
    background: #ffffff;
    transform: translateY(-2px);
}

.ed-pill-arrow {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: var(--ed-crimson);
    color: var(--ed-cream);
    display: grid;
    place-items: center;
    flex-shrink: 0;
}

.ed-pill-arrow svg {
    width: 15px;
    height: 15px;
}

.ed-pill-arrow.is-cream {
    background: var(--ed-cream);
    color: var(--ed-crimson);
    font-weight: 800;
}

.ed-pill-ghost {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 12px 22px;
    border-radius: 999px;
    border: 1.5px solid rgba(255, 240, 220, 0.62);
    color: var(--ed-cream);
    font-size: 13px;
    font-weight: 700;
    transition: background 0.25s ease, border-color 0.25s ease, color 0.25s ease;
}

.ed-pill-ghost svg {
    width: 15px;
    height: 15px;
}

.ed-pill-ghost:hover {
    background: var(--ed-cream);
    color: var(--ed-crimson);
    border-color: var(--ed-cream);
}

/* Right Minimalist Sidebar Rail */
.ed-hero-rail {
    display: flex;
    flex-direction: column;
    justify-self: end;
    width: 100%;
    max-width: 210px;
}

.ed-rail-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 20px 0;
    border-bottom: 1px solid rgba(255, 240, 220, 0.24);
}

.ed-rail-item:first-child {
    padding-top: 0;
}

.ed-rail-item:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.ed-rail-icon {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    border: 1.5px solid rgba(255, 240, 220, 0.72);
    background: transparent;
    color: var(--ed-cream);
    display: grid;
    place-items: center;
    flex-shrink: 0;
}

.ed-rail-icon svg {
    width: 17px;
    height: 17px;
}

.ed-rail-copy {
    display: flex;
    flex-direction: column;
    gap: 1px;
}

.ed-rail-copy strong {
    display: block;
    font-size: 13.5px;
    font-weight: 600;
    color: rgba(255, 240, 220, 0.92);
    line-height: 1.3;
}

/* =========================================================
   2. METRICS BAND
   ========================================================= */
.ed-metrics-band {
    background: var(--ed-cream);
    border-bottom: 1px solid rgba(121, 11, 19, 0.16);
    padding: 40px 0;
}

.ed-metrics-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 24px;
}

.ed-metric-item {
    padding-right: 20px;
    border-right: 1px solid rgba(121, 11, 19, 0.16);
}

.ed-metric-item:last-child {
    border-right: none;
    padding-right: 0;
}

.ed-metric-value {
    font-family: var(--ed-display);
    font-size: clamp(2.1rem, 3.4vw, 2.9rem);
    font-weight: 700;
    line-height: 1;
    color: var(--ed-crimson);
    margin-bottom: 8px;
}

.ed-metric-label {
    margin: 0 0 6px;
    font-size: 14px;
    font-weight: 800;
    color: var(--ed-crimson-dark);
}

.ed-metric-detail {
    margin: 0;
    font-size: 13px;
    line-height: 1.55;
    color: var(--ed-crimson-muted);
}

/* =========================================================
   SHARED SECTION TYPOGRAPHY & BUTTONS
   ========================================================= */
.ed-section {
    padding: 86px 0;
}

.ed-section-cream {
    background: var(--ed-cream);
    color: var(--ed-crimson);
}

.ed-section-crimson {
    background: var(--ed-crimson);
    color: var(--ed-cream);
}

.ed-section-crimson-deep {
    background: linear-gradient(180deg, #6b0910 0%, #4d050a 100%);
    color: var(--ed-cream);
}

.ed-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.18em;
    text-transform: uppercase;
    color: var(--ed-crimson);
    margin-bottom: 12px;
}

.ed-eyebrow.is-light {
    color: var(--ed-cream-muted);
}

.ed-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--ed-cream);
    display: inline-block;
}

.ed-dot.is-crimson {
    background: var(--ed-crimson);
}

.ed-heading {
    margin: 0;
    font-family: var(--ed-display);
    font-size: clamp(2.1rem, 4vw, 3.35rem);
    font-weight: 700;
    line-height: 1.04;
    text-transform: uppercase;
    color: var(--ed-crimson);
}

.ed-heading em {
    font-family: var(--ed-serif);
    font-style: italic;
    font-weight: 500;
    text-transform: none;
    letter-spacing: 0;
}

.ed-heading.is-light {
    color: var(--ed-cream);
}

.ed-section-head {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 28px;
    margin-bottom: 44px;
}

.ed-section-desc {
    margin: 0;
    max-width: 420px;
    font-size: 15px;
    line-height: 1.65;
    color: var(--ed-crimson-muted);
}

.ed-section-desc.is-light {
    color: var(--ed-cream-muted);
}

.ed-btn-crimson {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 13px 24px;
    border-radius: 999px;
    background: var(--ed-crimson);
    color: var(--ed-cream);
    font-size: 13px;
    font-weight: 800;
    transition: transform 0.22s ease, background 0.22s ease;
}

.ed-btn-crimson svg {
    width: 16px;
    height: 16px;
}

.ed-btn-crimson:hover {
    background: var(--ed-crimson-dark);
    transform: translateY(-2px);
}

.ed-btn-outline-crimson {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 13px 22px;
    border-radius: 999px;
    border: 1.5px solid var(--ed-crimson);
    color: var(--ed-crimson);
    font-size: 13px;
    font-weight: 800;
    transition: background 0.22s ease, color 0.22s ease;
}

.ed-btn-outline-crimson:hover {
    background: var(--ed-crimson);
    color: var(--ed-cream);
}

/* =========================================================
   3. ABOUT SECTION
   ========================================================= */
.ed-about-grid {
    display: grid;
    grid-template-columns: minmax(0, 0.92fr) minmax(0, 1.08fr);
    gap: 48px;
    align-items: stretch;
}

.ed-manifesto-card {
    background: linear-gradient(155deg, var(--ed-crimson) 0%, var(--ed-crimson-dark) 100%);
    color: var(--ed-cream);
    border-radius: 28px;
    padding: 40px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 28px;
    box-shadow: 0 28px 60px rgba(121, 11, 19, 0.24);
}

.ed-manifesto-kicker {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.18em;
    color: var(--ed-cream-muted);
}

.ed-manifesto-quote {
    font-family: var(--ed-serif);
    font-size: clamp(1.9rem, 4.2vw, 3.5rem);
    line-height: 1.08;
    font-weight: 600;
    color: var(--ed-cream);
}

.ed-manifesto-quote em {
    font-style: italic;
    font-weight: 400;
    opacity: 0.9;
}

.ed-manifesto-desc {
    margin: 0;
    font-size: 15px;
    line-height: 1.7;
    color: var(--ed-cream-muted);
}

.ed-partner-strip {
    padding-top: 22px;
    border-top: 1px solid rgba(255, 240, 220, 0.2);
}

.ed-partner-label {
    display: block;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.2em;
    color: var(--ed-cream-muted);
    margin-bottom: 12px;
}

.ed-partner-logos {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.ed-partner-pill {
    background: var(--ed-cream);
    border-radius: 14px;
    padding: 0;
    width: 64px;
    height: 64px;
    overflow: hidden;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.ed-partner-pill img {
    width: 100%;
    height: 100%;
    display: block;
    object-fit: cover;
}

.ed-about-copy {
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.ed-lead {
    margin: 18px 0 28px;
    font-size: 15.5px;
    line-height: 1.72;
    color: var(--ed-crimson-muted);
}

.ed-check-grid {
    list-style: none;
    margin: 0 0 30px;
    padding: 0;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.ed-check-grid li {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 16px;
    border-radius: 16px;
    background: rgba(121, 11, 19, 0.05);
    border: 1px solid rgba(121, 11, 19, 0.14);
}

.ed-check-badge {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: var(--ed-crimson);
    color: var(--ed-cream);
    font-family: var(--ed-display);
    font-size: 12px;
    font-weight: 700;
    display: grid;
    place-items: center;
    flex-shrink: 0;
}

.ed-check-grid strong {
    display: block;
    font-size: 14px;
    font-weight: 800;
    color: var(--ed-crimson-dark);
    margin-bottom: 4px;
}

.ed-check-grid p {
    margin: 0;
    font-size: 12.5px;
    line-height: 1.55;
    color: var(--ed-crimson-muted);
}

.ed-about-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

/* =========================================================
   4. SOLUTIONS SECTION (#790b13)
   ========================================================= */
.ed-solutions-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 24px;
}

.ed-solution-card {
    background: rgba(67, 4, 9, 0.38);
    border: 1px solid rgba(255, 240, 220, 0.2);
    border-radius: 24px;
    padding: 32px 28px;
    display: flex;
    flex-direction: column;
    transition: transform 0.25s ease, border-color 0.25s ease, background 0.25s ease;
}

.ed-solution-card:hover {
    transform: translateY(-4px);
    border-color: rgba(255, 240, 220, 0.52);
    background: rgba(67, 4, 9, 0.58);
}

.ed-solution-code {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.18em;
    color: var(--ed-cream-muted);
    margin-bottom: 14px;
}

.ed-solution-card h3 {
    margin: 0 0 12px;
    font-family: var(--ed-display);
    font-size: 26px;
    font-weight: 700;
    text-transform: uppercase;
    line-height: 1.12;
    color: var(--ed-cream);
}

.ed-solution-summary {
    margin: 0 0 20px;
    font-size: 14px;
    line-height: 1.68;
    color: var(--ed-cream-muted);
}

.ed-solution-list {
    list-style: none;
    margin: 0 0 26px;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.ed-solution-list li {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 13px;
    line-height: 1.5;
    color: rgba(255, 240, 220, 0.9);
}

.ed-bullet {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: var(--ed-cream);
    margin-top: 7px;
    flex-shrink: 0;
}

.ed-solution-link {
    margin-top: auto;
    display: inline-flex;
    align-items: center;
    justify-content: space-between;
    padding-top: 16px;
    border-top: 1px solid rgba(255, 240, 220, 0.2);
    font-size: 13px;
    font-weight: 800;
    color: var(--ed-cream);
}

.ed-solution-arrow {
    transition: transform 0.2s ease;
}

.ed-solution-card:hover .ed-solution-arrow {
    transform: translateX(4px);
}

.ed-category-strip {
    margin-top: 40px;
    padding-top: 28px;
    border-top: 1px solid rgba(255, 240, 220, 0.2);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    flex-wrap: wrap;
}

.ed-category-strip-label {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.2em;
    color: var(--ed-cream-muted);
}

.ed-category-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.ed-category-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 16px;
    border-radius: 999px;
    border: 1px solid rgba(255, 240, 220, 0.34);
    background: rgba(255, 240, 220, 0.08);
    color: var(--ed-cream);
    font-size: 13px;
    font-weight: 700;
    transition: all 0.22s ease;
}

.ed-category-pill small {
    font-size: 11px;
    opacity: 0.75;
}

.ed-category-pill:hover,
.ed-category-pill.is-all {
    background: var(--ed-cream);
    color: var(--ed-crimson);
    border-color: var(--ed-cream);
}

/* =========================================================
   5. PROJECTS PORTFOLIO (#fff0dc)
   ========================================================= */
.ed-sector-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 32px;
}

.ed-sector-tab {
    padding: 10px 18px;
    border-radius: 999px;
    border: 1.5px solid rgba(121, 11, 19, 0.28);
    background: transparent;
    color: var(--ed-crimson);
    font-size: 13px;
    font-weight: 700;
    transition: all 0.22s ease;
}

.ed-sector-tab:hover,
.ed-sector-tab.is-active {
    background: var(--ed-crimson);
    color: var(--ed-cream);
    border-color: var(--ed-crimson);
}

.ed-projects-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 24px;
}

.ed-project-card {
    background: #fff7ec;
    border: 1px solid rgba(121, 11, 19, 0.16);
    border-radius: 22px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    contain: layout paint;
    transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.28s ease;
}

.ed-project-card:hover {
    transform: translate3d(0, -4px, 0);
    box-shadow: 0 18px 38px rgba(121, 11, 19, 0.14);
}

.ed-project-media {
    position: relative;
    aspect-ratio: 16 / 10;
    background: var(--ed-crimson-dark);
    overflow: hidden;
    transform: translateZ(0);
}

.ed-project-media-link {
    display: block;
    width: 100%;
    height: 100%;
}

.ed-project-media img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    backface-visibility: hidden;
    transform: translate3d(0, 0, 0);
    transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);
}

.ed-project-card:hover .ed-project-media img {
    transform: scale3d(1.03, 1.03, 1);
}

.ed-project-placeholder {
    width: 100%;
    height: 100%;
    display: grid;
    place-items: center;
    padding: 20px;
    text-align: center;
    color: var(--ed-cream);
    font-weight: 700;
}

.ed-project-tag {
    position: absolute;
    left: 14px;
    top: 14px;
    padding: 5px 12px;
    border-radius: 999px;
    background: rgba(121, 11, 19, 0.92);
    color: var(--ed-cream);
    font-size: 11px;
    font-weight: 700;
}

.ed-project-body {
    padding: 22px;
    display: flex;
    flex-direction: column;
    flex: 1;
}

.ed-project-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--ed-crimson-muted);
    margin-bottom: 8px;
}

.ed-project-body h3 {
    margin: 0 0 10px;
    font-size: 18px;
    font-weight: 800;
    line-height: 1.35;
    color: var(--ed-crimson-dark);
}

.ed-project-body p {
    margin: 0 0 18px;
    font-size: 13.5px;
    line-height: 1.62;
    color: var(--ed-crimson-muted);
}

.ed-project-actions {
    margin-top: auto;
    padding-top: 14px;
    border-top: 1px solid rgba(121, 11, 19, 0.14);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.ed-project-link {
    font-size: 13px;
    font-weight: 800;
    color: var(--ed-crimson);
}

.ed-project-quick {
    padding: 6px 12px;
    border-radius: 999px;
    border: 1px solid rgba(121, 11, 19, 0.24);
    background: transparent;
    color: var(--ed-crimson);
    font-size: 12px;
    font-weight: 700;
}

.ed-project-quick:hover {
    background: var(--ed-crimson);
    color: var(--ed-cream);
}

.ed-empty-box {
    padding: 36px;
    border-radius: 18px;
    border: 1px dashed rgba(121, 11, 19, 0.3);
    text-align: center;
    color: var(--ed-crimson-muted);
}

.ed-center-cta {
    margin-top: 38px;
    text-align: center;
}

/* =========================================================
   6. PROCESS & QUOTE SECTION (#5a070d)
   ========================================================= */
.ed-process-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
}

.ed-process-card {
    padding: 28px 24px;
    border-radius: 20px;
    border: 1px solid rgba(255, 240, 220, 0.22);
    background: rgba(255, 240, 220, 0.05);
}

.ed-process-code {
    display: inline-block;
    font-family: var(--ed-display);
    font-size: 12px;
    letter-spacing: 0.16em;
    color: var(--ed-cream-muted);
    margin-bottom: 14px;
}

.ed-process-card h3 {
    margin: 0 0 10px;
    font-size: 18px;
    font-weight: 800;
    color: var(--ed-cream);
}

.ed-process-card p {
    margin: 0;
    font-size: 13.5px;
    line-height: 1.62;
    color: var(--ed-cream-muted);
}

.ed-quote-banner {
    margin: 56px 0 0;
    padding: 36px 40px;
    border-radius: 24px;
    background: var(--ed-cream);
    color: var(--ed-crimson);
    position: relative;
}

.ed-quote-mark {
    display: block;
    font-family: var(--ed-serif);
    font-size: 56px;
    line-height: 0.7;
    color: var(--ed-crimson);
    margin-bottom: 12px;
}

.ed-quote-banner p {
    margin: 0 0 14px;
    font-family: var(--ed-serif);
    font-style: italic;
    font-size: clamp(1.25rem, 2.3vw, 1.75rem);
    line-height: 1.45;
    color: var(--ed-crimson-dark);
}

.ed-quote-banner footer {
    font-size: 13px;
    color: var(--ed-crimson-muted);
}

/* =========================================================
   7. CONTACT SECTION
   ========================================================= */
.ed-contact-shell {
    display: grid;
    grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr);
    gap: 36px;
    background: var(--ed-crimson);
    color: var(--ed-cream);
    border-radius: 30px;
    padding: 46px;
    box-shadow: 0 32px 68px rgba(121, 11, 19, 0.24);
}

.ed-contact-lead {
    margin: 18px 0 30px;
    font-size: 15px;
    line-height: 1.7;
    color: var(--ed-cream-muted);
}

.ed-contact-list {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.ed-contact-row {
    padding-top: 16px;
    border-top: 1px solid rgba(255, 240, 220, 0.2);
}

.ed-contact-label {
    display: block;
    font-size: 10.5px;
    font-weight: 800;
    letter-spacing: 0.18em;
    color: var(--ed-cream-muted);
    margin-bottom: 4px;
}

.ed-contact-row strong {
    font-size: 16px;
    font-weight: 700;
    color: var(--ed-cream);
}

.ed-contact-form {
    background: var(--ed-cream);
    color: var(--ed-crimson);
    border-radius: 22px;
    padding: 32px;
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.ed-form-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.ed-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.ed-field label {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.1em;
    color: var(--ed-crimson-dark);
}

.ed-field input,
.ed-field select,
.ed-field textarea {
    width: 100%;
    padding: 11px 14px;
    border-radius: 12px;
    border: 1.5px solid rgba(121, 11, 19, 0.22);
    background: #fffaf2;
    color: var(--ed-crimson-dark);
    font-size: 14px;
    outline: none;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.ed-field input:focus,
.ed-field select:focus,
.ed-field textarea:focus {
    border-color: var(--ed-crimson);
    box-shadow: 0 0 0 3px rgba(121, 11, 19, 0.12);
}

.ed-field-error {
    font-size: 12px;
    font-weight: 600;
    color: #b42318;
}

.ed-file-hidden {
    display: none;
}

.ed-upload-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 12px;
    border: 1.5px dashed rgba(121, 11, 19, 0.34);
    background: rgba(121, 11, 19, 0.04);
    font-size: 12.5px;
    color: var(--ed-crimson-muted);
    cursor: pointer;
}

.ed-upload-box strong {
    padding: 6px 12px;
    border-radius: 999px;
    background: var(--ed-crimson);
    color: var(--ed-cream);
    font-size: 11.5px;
    white-space: nowrap;
}

.ed-upload-selected {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 14px;
    border-radius: 12px;
    background: rgba(121, 11, 19, 0.08);
}

.ed-upload-selected strong {
    display: block;
    font-size: 13px;
    color: var(--ed-crimson-dark);
}

.ed-upload-selected small {
    font-size: 11.5px;
    color: var(--ed-crimson-muted);
}

.ed-upload-clear {
    border: none;
    background: var(--ed-crimson);
    color: var(--ed-cream);
    padding: 6px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
}

.ed-submit-btn {
    margin-top: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 10px 14px 10px 24px;
    border: none;
    border-radius: 999px;
    background: var(--ed-crimson);
    color: var(--ed-cream);
    font-size: 14px;
    font-weight: 800;
    align-self: flex-start;
    transition: transform 0.2s ease, background 0.2s ease;
}

.ed-submit-btn:hover:not(:disabled) {
    background: var(--ed-crimson-dark);
    transform: translateY(-1px);
}

.ed-submit-btn:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}

.ed-form-success {
    margin: 0;
    padding: 12px 14px;
    border-radius: 12px;
    background: rgba(121, 11, 19, 0.1);
    color: var(--ed-crimson-dark);
    font-size: 13px;
    font-weight: 700;
}

.project-modal-fallback {
    width: 100%;
    height: 100%;
    min-height: 240px;
    background: linear-gradient(145deg, #790b13 0%, #430409 100%);
    color: #fff0dc;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    text-align: center;
    padding: 20px;
}

.project-modal-fallback span {
    font-family: 'Oswald', 'Be Vietnam Pro', sans-serif;
    font-size: 26px;
    letter-spacing: 0.14em;
    font-weight: 700;
}

.project-modal-fallback small {
    font-size: 12px;
    opacity: 0.8;
}

/* =========================================================
   RESPONSIVE BREAKPOINTS
   ========================================================= */
@media (max-width: 1180px) {
    .ed-hero {
        padding: 72px 0 88px;
    }

    .ed-section {
        padding: 74px 0;
    }

    .ed-contact-shell {
        padding: 36px;
        gap: 28px;
    }
}

@media (max-width: 1024px) {
    .ed-hero {
        padding: 64px 0 76px;
    }

    .ed-hero-grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 36px;
    }

    .ed-hero-rail {
        flex-direction: row;
        justify-self: stretch;
        max-width: none;
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        border-top: 1px solid rgba(255, 240, 220, 0.22);
        padding-top: 24px;
    }

    .ed-rail-item {
        padding: 0 14px 0 0;
        border-bottom: none;
        border-right: 1px solid rgba(255, 240, 220, 0.2);
    }

    .ed-rail-item:last-child {
        border-right: none;
        padding-right: 0;
    }

    .ed-metrics-grid,
    .ed-process-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .ed-metric-item {
        padding-bottom: 18px;
        border-bottom: 1px solid rgba(121, 11, 19, 0.14);
    }

    .ed-metric-item:nth-child(2n) {
        border-right: none;
        padding-right: 0;
    }

    .ed-metric-item:nth-last-child(-n + 2) {
        border-bottom: none;
        padding-bottom: 0;
    }

    .ed-solutions-grid,
    .ed-projects-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .ed-solutions-grid .ed-solution-card:last-child:nth-child(odd) {
        grid-column: 1 / -1;
    }

    .ed-about-grid,
    .ed-contact-shell {
        grid-template-columns: minmax(0, 1fr);
        gap: 30px;
    }

    .ed-modal-grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 20px;
    }

    .ed-modal-card {
        overflow-y: auto;
        overscroll-behavior: contain;
    }

    .ed-modal-body {
        max-height: none;
        overflow-y: visible;
        padding-right: 0;
    }
}

@media (max-width: 768px) {
    .ed-hero {
        padding: 46px 0 58px;
    }

    .ed-ring-lg {
        width: 440px;
        height: 440px;
    }

    .ed-ring-md {
        width: 280px;
        height: 280px;
    }

    .ed-hero-kicker {
        gap: 10px;
        font-size: 10.5px;
        letter-spacing: 0.16em;
    }

    .ed-hero-rule {
        width: 56px;
    }

    .ed-hero-tagline {
        margin: 18px 0 28px;
        font-size: 1.08rem;
    }

    .ed-hero-rail {
        grid-template-columns: minmax(0, 1fr);
        gap: 0;
        padding-top: 20px;
    }

    .ed-rail-item {
        padding: 14px 0;
        border-right: none;
        border-bottom: 1px solid rgba(255, 240, 220, 0.2);
    }

    .ed-rail-item:first-child {
        padding-top: 0;
    }

    .ed-rail-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .ed-metrics-band {
        padding: 30px 0;
    }

    .ed-section {
        padding: 56px 0;
    }

    .ed-section-head {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 28px;
    }

    .ed-heading {
        font-size: clamp(1.85rem, 7vw, 2.5rem);
    }

    .ed-section-desc {
        font-size: 14px;
    }

    .ed-check-grid,
    .ed-solutions-grid,
    .ed-projects-grid,
    .ed-process-grid,
    .ed-form-row {
        grid-template-columns: minmax(0, 1fr);
    }

    .ed-solutions-grid .ed-solution-card:last-child:nth-child(odd) {
        grid-column: auto;
    }

    .ed-sector-tabs {
        flex-wrap: nowrap;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        padding-bottom: 4px;
        margin-bottom: 24px;
    }

    .ed-sector-tabs::-webkit-scrollbar {
        display: none;
    }

    .ed-sector-tab {
        flex-shrink: 0;
        white-space: nowrap;
        padding: 9px 15px;
        font-size: 12.5px;
    }

    .ed-manifesto-card,
    .ed-contact-shell,
    .ed-contact-form,
    .ed-quote-banner {
        border-radius: 22px;
        padding: 26px 20px;
    }

    .ed-solution-card {
        padding: 24px 20px;
        border-radius: 20px;
    }

    .ed-solution-card h3 {
        font-size: 22px;
    }

    .ed-project-body {
        padding: 18px;
    }

    .ed-quote-banner {
        margin-top: 36px;
    }

    .ed-field input,
    .ed-field select,
    .ed-field textarea {
        font-size: 16px;
    }

    .ed-modal-backdrop {
        padding: 12px;
    }

    .ed-modal-card {
        border-radius: 20px;
        padding: 22px 18px;
        max-height: 92dvh;
    }

    .ed-modal-body h3 {
        font-size: 22px;
        padding-right: 28px;
    }
}

@media (max-width: 540px) {
    .ed-hero {
        padding: 38px 0 48px;
    }

    .ed-hero-actions {
        flex-direction: column;
        align-items: stretch;
        gap: 10px;
    }

    .ed-pill-primary {
        justify-content: space-between;
        padding: 7px 7px 7px 20px;
    }

    .ed-pill-ghost {
        width: 100%;
    }

    .ed-metrics-grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 16px;
    }

    .ed-metric-item {
        border-right: none;
        padding-right: 0;
        padding-bottom: 16px;
        border-bottom: 1px solid rgba(121, 11, 19, 0.14);
    }

    .ed-metric-item:nth-last-child(-n + 2) {
        border-bottom: 1px solid rgba(121, 11, 19, 0.14);
        padding-bottom: 16px;
    }

    .ed-metric-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .ed-about-actions {
        flex-direction: column;
        align-items: stretch;
    }

    .ed-btn-crimson,
    .ed-btn-outline-crimson {
        width: 100%;
        justify-content: center;
    }

    .ed-category-strip {
        margin-top: 28px;
        padding-top: 22px;
    }

    .ed-category-pill {
        font-size: 12px;
        padding: 8px 13px;
    }

    .ed-contact-shell {
        padding: 22px 16px;
        border-radius: 18px;
    }

    .ed-contact-form {
        padding: 20px 16px;
        border-radius: 16px;
    }

    .ed-upload-box {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }

    .ed-submit-btn {
        width: 100%;
        align-self: stretch;
        justify-content: space-between;
    }

    .ed-modal-specs {
        grid-template-columns: minmax(0, 1fr);
    }

    .ed-modal-actions {
        flex-direction: column;
        align-items: stretch;
    }

    .ed-modal-btn-primary,
    .ed-modal-btn-outline {
        width: 100%;
    }
}

@media (max-width: 380px) {
    .ed-hero-title {
        font-size: 2.15rem;
    }

    .ed-hero-rule {
        width: 34px;
    }

    .ed-project-actions {
        flex-wrap: wrap;
    }
}
</style>
