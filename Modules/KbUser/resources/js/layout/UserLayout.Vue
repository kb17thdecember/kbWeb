<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import ChatWidget from '../components/ChatWidget.Vue';
import HvacCalculatorModal from '../components/HvacCalculatorModal.Vue';
import NavbarActions from '../components/NavbarActions.Vue';
import { isPageScrollLocked, lockPageScroll } from '../utils/pageScrollLock';

type AuthUser = {
    id: number;
    name: string;
    email: string;
    phone?: string | null;
    is_admin?: boolean;
};

type NavSubcategory = {
    id: number;
    slug?: string;
    name: string;
    parent_id: number;
};

type NavCategory = {
    id: number;
    slug?: string;
    name: string;
    children?: NavSubcategory[];
};

const props = defineProps<{
    cartCount: number;
    activePage?: 'home' | 'categories' | 'products' | 'catalogues' | 'projects' | 'news' | 'about' | 'contact';
    theme?: 'default' | 'editorial-crimson';
}>();

const useCrimsonTheme = computed<boolean>(() => props.theme !== 'default');
const isMorePageActive = computed<boolean>(
    () => props.activePage === 'categories' || props.activePage === 'news' || props.activePage === 'catalogues',
);

const page = usePage<{
    auth?: { user?: AuthUser | null };
    siteSettings?: Record<string, string>;
    navCategories?: NavCategory[];
    toast?: string | null;
}>();
const authUser = computed<AuthUser | null>(() => page.props.auth?.user ?? null);
const siteSettings = computed<Record<string, string>>(() => page.props.siteSettings ?? {});
const navCategories = computed<NavCategory[]>(() => page.props.navCategories ?? []);

const siteLogoUrl = computed<string>(() => {
    const raw = (siteSettings.value.site_logo || '').trim();
    if (!raw) {
        return '';
    }
    if (raw.startsWith('data:') || raw.startsWith('http://') || raw.startsWith('https://') || raw.startsWith('/')) {
        return raw;
    }

    return `/storage/${raw}`;
});

const productCategoryLinks = computed(() => {
    const aristonCat = navCategories.value.find((cat) => cat.name.toLowerCase().includes('ariston'));
    const kflexCat = navCategories.value.find((cat) => cat.name.toLowerCase().includes('flex'));
    const others = navCategories.value.filter(
        (cat) => cat.id !== aristonCat?.id && cat.id !== kflexCat?.id,
    );

    const items = [
        {
            key: 'ariston',
            label: aristonCat ? aristonCat.name : 'Ariston',
            sublabel: 'Bình nước nóng & Bơm nhiệt',
            href: `/products?category=${encodeURIComponent(String(aristonCat?.slug || aristonCat?.id || 'ariston'))}#products`,
        },
        {
            key: 'kflex',
            label: kflexCat ? kflexCat.name : 'K-Flex',
            sublabel: 'Bảo ôn cách nhiệt NBR/PVC',
            href: `/products?category=${encodeURIComponent(String(kflexCat?.slug || kflexCat?.id || 'k-flex'))}#products`,
        },
        ...others.map((cat) => ({
            key: `cat-${cat.id}`,
            label: cat.name,
            sublabel: 'Danh mục sản phẩm',
            href: `/products?category=${encodeURIComponent(String(cat.slug || cat.id))}#products`,
        })),
    ];

    return items;
});

const catalogueCategoryLinks = computed(() => {
    if (navCategories.value.length > 0) {
        return navCategories.value.map((cat) => ({
            key: `cat-${cat.id}`,
            label: cat.name,
            href: `/catalogues?category=${encodeURIComponent(String(cat.slug || cat.id))}`,
        }));
    }

    return [
        {
            key: 'ariston',
            label: 'Ariston',
            href: '/catalogues?category=ariston',
        },
        {
            key: 'kflex',
            label: 'K-Flex',
            href: '/catalogues?category=k-flex',
        },
    ];
});

const projectTypeLinks = [
    {
        value: '1',
        label: 'Chung cư thương mại & NOXH',
        href: '/featured-projects?type=1',
    },
    {
        value: '2',
        label: 'Văn phòng, khách sạn & bệnh viện',
        href: '/featured-projects?type=2',
    },
    {
        value: '3',
        label: 'Khu công nghiệp',
        href: '/featured-projects?type=3',
    },
];

const hotlineHref = computed<string>(() => {
    const raw = siteSettings.value.hotline || '0979.807.234';
    const digits = raw.replace(/[^0-9+]/g, '');

    return `tel:${digits || '0979807234'}`;
});

const emailHref = computed<string>(() => {
    const email = siteSettings.value.contact_email || 'kbnguyen0311@gmail.com';

    return `mailto:${email}`;
});

const isExternalUrl = (url?: string): boolean => Boolean(url && /^https?:\/\//i.test(url));

const isToastVisible = ref(false);
const toastMessage = ref('');
let toastTimeout: ReturnType<typeof setTimeout> | undefined;

const showToast = (message: string): void => {
    if (toastTimeout) {
        clearTimeout(toastTimeout);
    }

    toastMessage.value = message;
    isToastVisible.value = true;
    toastTimeout = setTimeout(() => {
        isToastVisible.value = false;
        toastTimeout = undefined;
    }, 3500);
};

watch(
    () => page.props.toast,
    (message) => {
        if (message) {
            showToast(message);
        }
    },
    { immediate: true },
);

const isMenuOpen = ref(false);
const isMoreOpen = ref(false);
const isGlobalCalculatorOpen = ref(false);
const moreMenuRef = ref<HTMLElement | null>(null);
let releaseMenuScrollLock: (() => void) | null = null;
let moreCloseTimer: ReturnType<typeof setTimeout> | undefined;

const openMoreMenu = (): void => {
    if (moreCloseTimer) {
        clearTimeout(moreCloseTimer);
        moreCloseTimer = undefined;
    }
    isMoreOpen.value = true;
};

const scheduleCloseMoreMenu = (): void => {
    if (moreCloseTimer) {
        clearTimeout(moreCloseTimer);
    }
    moreCloseTimer = setTimeout(() => {
        isMoreOpen.value = false;
        moreCloseTimer = undefined;
    }, 180);
};

const closeMoreMenuImmediately = (): void => {
    if (moreCloseTimer) {
        clearTimeout(moreCloseTimer);
        moreCloseTimer = undefined;
    }
    isMoreOpen.value = false;
};

const closeMenu = (): void => {
    isMenuOpen.value = false;
};

const openGlobalCalculator = (): void => {
    closeMenu();
    isGlobalCalculatorOpen.value = true;
};

const addGlobalCalculatorProductToCart = (product: { id: number; name: string }): void => {
    try {
        const raw = sessionStorage.getItem('kbuser-cart');
        const current = raw ? (JSON.parse(raw) as Record<number, number>) : {};
        current[product.id] = (current[product.id] ?? 0) + 1;
        sessionStorage.setItem('kbuser-cart', JSON.stringify(current));
        window.dispatchEvent(new Event('kbuser-cart-updated'));
        showToast(`Đã thêm ${product.name} vào giỏ báo giá.`);
    } catch {
        showToast('Không thể cập nhật giỏ hàng lúc này.');
    }
};

const openAuthFromMenu = (mode: 'login' | 'register'): void => {
    closeMenu();
    closeMoreMenuImmediately();
    window.dispatchEvent(new CustomEvent('kbuser-auth-open', { detail: { mode } }));
};

const openAccountFromMenu = (tab: 'profile' | 'quotes' | 'wishlist' = 'profile'): void => {
    closeMenu();
    closeMoreMenuImmediately();
    window.dispatchEvent(new CustomEvent('kbuser-account-open', { detail: { tab } }));
};

const logoutFromMenu = (): void => {
    closeMenu();
    closeMoreMenuImmediately();
    router.post('/logout');
};

const onDocumentPointerDown = (event: MouseEvent): void => {
    const target = event.target as Node | null;
    if (isMoreOpen.value && target && moreMenuRef.value && !moreMenuRef.value.contains(target)) {
        closeMoreMenuImmediately();
    }
};

const onEscapeKey = (event: KeyboardEvent): void => {
    if (event.key === 'Escape') {
        if (isMoreOpen.value) {
            closeMoreMenuImmediately();
        }
        if (isMenuOpen.value) {
            closeMenu();
        }
        if (isGlobalCalculatorOpen.value) {
            isGlobalCalculatorOpen.value = false;
        }
    }
};

watch([isMenuOpen, isGlobalCalculatorOpen], ([menuOpen, calcOpen]) => {
    if (menuOpen || calcOpen) {
        releaseMenuScrollLock ??= lockPageScroll();
        return;
    }

    releaseMenuScrollLock?.();
    releaseMenuScrollLock = null;
});

let removeSuccessListener: (() => void) | undefined;
let removePrerenderListener: (() => void) | undefined;
let removeSmoothScroll: (() => void) | undefined;

const setupSmoothWheelScroll = (): (() => void) => {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return () => {};
    }

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return () => {};
    }

    const SMOOTHING_LAMBDA = 11.5;
    const SCROLL_KEYS = new Set(['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' ']);

    let currentY = window.scrollY;
    let targetY = window.scrollY;
    let rafId: number | null = null;
    let isAnimating = false;
    let lastFrameTime = 0;
    let savedScrollBehavior: string | null = null;

    const getMaxScroll = (): number =>
        Math.max(0, document.documentElement.scrollHeight - window.innerHeight);

    const scrollInstant = (top: number): void => {
        window.scrollTo({
            top,
            left: window.scrollX,
            behavior: 'instant',
        });
    };

    const restoreScrollBehavior = (): void => {
        if (savedScrollBehavior !== null) {
            document.documentElement.style.scrollBehavior = savedScrollBehavior;
            savedScrollBehavior = null;
        }
    };

    const stopAnimation = (): void => {
        if (rafId !== null) {
            window.cancelAnimationFrame(rafId);
            rafId = null;
        }
        isAnimating = false;
        lastFrameTime = 0;
        restoreScrollBehavior();
        currentY = window.scrollY;
        targetY = currentY;
    };

    const hasInnerScrollableParent = (target: EventTarget | null, deltaY: number): boolean => {
        let el: HTMLElement | null =
            target instanceof HTMLElement
                ? target
                : target instanceof Node
                  ? target.parentElement
                  : null;

        while (el && el !== document.body && el !== document.documentElement) {
            const tag = el.tagName;
            if (tag === 'SELECT') {
                return true;
            }

            const style = window.getComputedStyle(el);
            const overflowY = style.overflowY;
            if (
                (overflowY === 'auto' || overflowY === 'scroll' || overflowY === 'overlay') &&
                el.scrollHeight > el.clientHeight + 1
            ) {
                if (style.overscrollBehaviorY === 'contain' || style.overscrollBehaviorY === 'none') {
                    return true;
                }

                const atTop = el.scrollTop <= 0 && deltaY < 0;
                const atBottom = el.scrollTop + el.clientHeight >= el.scrollHeight - 1 && deltaY > 0;
                if (!atTop && !atBottom) {
                    return true;
                }
            }
            el = el.parentElement;
        }

        return false;
    };

    const tick = (now: number): void => {
        if (isPageScrollLocked() || document.body.style.position === 'fixed') {
            stopAnimation();
            return;
        }

        const maxScroll = getMaxScroll();
        if (targetY > maxScroll) {
            targetY = maxScroll;
        } else if (targetY < 0) {
            targetY = 0;
        }

        const dt =
            lastFrameTime > 0
                ? Math.min(0.05, Math.max(0.001, (now - lastFrameTime) / 1000))
                : 1 / 60;
        lastFrameTime = now;

        const diff = targetY - currentY;
        if (Math.abs(diff) < 0.35) {
            currentY = targetY;
            scrollInstant(Math.round(currentY));
            rafId = null;
            isAnimating = false;
            lastFrameTime = 0;
            restoreScrollBehavior();

            return;
        }

        const factor = 1 - Math.exp(-SMOOTHING_LAMBDA * dt);
        currentY += diff * factor;
        scrollInstant(currentY);
        rafId = window.requestAnimationFrame(tick);
    };

    const onWheel = (event: WheelEvent): void => {
        if (
            event.ctrlKey ||
            event.metaKey ||
            event.altKey ||
            event.shiftKey ||
            event.defaultPrevented ||
            event.deltaY === 0 ||
            Math.abs(event.deltaX) > Math.abs(event.deltaY) ||
            isMenuOpen.value ||
            isGlobalCalculatorOpen.value ||
            isPageScrollLocked() ||
            document.body.style.position === 'fixed' ||
            document.documentElement.style.overflow === 'hidden' ||
            document.body.style.overflow === 'hidden'
        ) {
            return;
        }

        if (hasInnerScrollableParent(event.target, event.deltaY)) {
            return;
        }

        const maxScroll = getMaxScroll();
        if (maxScroll <= 0) {
            return;
        }

        event.preventDefault();

        const normalizedDelta =
            event.deltaMode === 1
                ? event.deltaY * 34
                : event.deltaMode === 2
                  ? event.deltaY * window.innerHeight * 0.85
                  : event.deltaY;

        if (!isAnimating) {
            currentY = window.scrollY;
            targetY = currentY;
        }

        const clampedStep = Math.max(-320, Math.min(320, normalizedDelta));
        targetY = Math.max(0, Math.min(maxScroll, targetY + clampedStep));

        if (rafId === null) {
            if (savedScrollBehavior === null) {
                savedScrollBehavior = document.documentElement.style.scrollBehavior;
                document.documentElement.style.scrollBehavior = 'auto';
            }
            isAnimating = true;
            lastFrameTime = 0;
            rafId = window.requestAnimationFrame(tick);
        }
    };

    const syncFromNativeScroll = (): void => {
        if (!isAnimating) {
            currentY = window.scrollY;
            targetY = currentY;
        }
    };

    const onKeyDown = (event: KeyboardEvent): void => {
        if (SCROLL_KEYS.has(event.key)) {
            stopAnimation();
        }
    };

    const onResize = (): void => {
        const maxScroll = getMaxScroll();
        if (targetY > maxScroll) {
            targetY = maxScroll;
        }
    };

    const removeStartListener = router.on('start', stopAnimation);
    const removeNavigateListener = router.on('navigate', stopAnimation);

    window.addEventListener('wheel', onWheel, { passive: false });
    window.addEventListener('scroll', syncFromNativeScroll, { passive: true });
    window.addEventListener('touchstart', stopAnimation, { passive: true });
    window.addEventListener('mousedown', stopAnimation, { passive: true });
    window.addEventListener('keydown', onKeyDown, { passive: true });
    window.addEventListener('resize', onResize, { passive: true });

    return () => {
        stopAnimation();
        removeStartListener();
        removeNavigateListener();
        window.removeEventListener('wheel', onWheel);
        window.removeEventListener('scroll', syncFromNativeScroll);
        window.removeEventListener('touchstart', stopAnimation);
        window.removeEventListener('mousedown', stopAnimation);
        window.removeEventListener('keydown', onKeyDown);
        window.removeEventListener('resize', onResize);
    };
};

const onCustomToast = (event: Event): void => {
    const message = (event as CustomEvent<{ message?: string }>).detail?.message;
    if (message) {
        showToast(message);
    }
};

const confirmActivePageVisit = (): void => {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return;
    }

    if ((navigator as Navigator & { webdriver?: boolean }).webdriver) {
        return;
    }

    const xsrfToken = decodeURIComponent(
        document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1] ?? '',
    );

    void fetch('/site-visits/track', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(xsrfToken ? { 'X-XSRF-TOKEN': xsrfToken } : {}),
        },
        body: JSON.stringify({
            path: window.location.pathname || '/',
        }),
        keepalive: true,
    }).catch(() => {
        // Ignore background visit tracking network errors
    });
};

onMounted(() => {
    window.addEventListener('keydown', onEscapeKey);
    window.addEventListener('kbuser-calculator-open', openGlobalCalculator);
    window.addEventListener('kbuser-toast', onCustomToast);
    document.addEventListener('mousedown', onDocumentPointerDown);
    removeSmoothScroll = setupSmoothWheelScroll();

    const docWithPrerender = document as Document & { prerendering?: boolean };
    if (docWithPrerender.prerendering) {
        const onPrerenderActivate = (): void => {
            confirmActivePageVisit();
        };
        document.addEventListener('prerenderingchange', onPrerenderActivate, { once: true });
        removePrerenderListener = () => {
            document.removeEventListener('prerenderingchange', onPrerenderActivate);
        };
    }

    removeSuccessListener = router.on('success', (event) => {
        const flashedToast = (event.detail.page.props as { toast?: string | null }).toast;

        if (flashedToast) {
            showToast(flashedToast);
        }
    });
});

onUnmounted(() => {
    removeSuccessListener?.();
    removePrerenderListener?.();
    removeSmoothScroll?.();
    window.removeEventListener('keydown', onEscapeKey);
    window.removeEventListener('kbuser-calculator-open', openGlobalCalculator);
    window.removeEventListener('kbuser-toast', onCustomToast);
    document.removeEventListener('mousedown', onDocumentPointerDown);
    if (toastTimeout) {
        clearTimeout(toastTimeout);
    }
    if (moreCloseTimer) {
        clearTimeout(moreCloseTimer);
    }
    releaseMenuScrollLock?.();
    releaseMenuScrollLock = null;
});
</script>

<template>
    <div :class="{ 'kb-theme-crimson': useCrimsonTheme }">
        <header v-if="useCrimsonTheme" class="ed-header" @mouseleave="scheduleCloseMoreMenu">
            <div class="wrap ed-header-inner">
                <Link href="/" class="ed-brand" :aria-label="`${siteSettings.company_name || 'HVAC Mart'} trang chủ`">
                    <img
                        v-if="siteLogoUrl"
                        :src="siteLogoUrl"
                        :alt="siteSettings.company_name || 'HVAC Mart'"
                        class="ed-brand-logo"
                    >
                    <span v-else class="ed-brand-dots" aria-hidden="true">
                        <i></i><i></i><i></i><i></i>
                    </span>
                    <span class="ed-brand-name">{{ siteSettings.company_name || 'HVAC Mart' }}</span>
                </Link>

                <nav class="ed-nav" aria-label="Điều hướng chính">
                    <Link href="/" prefetch class="ed-nav-link" :aria-current="props.activePage === 'home' ? 'page' : undefined" @mouseenter="closeMoreMenuImmediately">Trang chủ</Link>
                    <Link href="/products" prefetch class="ed-nav-link" :aria-current="props.activePage === 'products' ? 'page' : undefined" @mouseenter="closeMoreMenuImmediately">Sản phẩm</Link>
                    <Link href="/featured-projects" prefetch class="ed-nav-link" :aria-current="props.activePage === 'projects' ? 'page' : undefined" @mouseenter="closeMoreMenuImmediately">Dự án</Link>
                    <Link href="/about-us" prefetch class="ed-nav-link" :aria-current="props.activePage === 'about' ? 'page' : undefined" @mouseenter="closeMoreMenuImmediately">Về chúng tôi</Link>
                    <Link href="/contacts" prefetch class="ed-nav-link" :aria-current="props.activePage === 'contact' ? 'page' : undefined" @mouseenter="closeMoreMenuImmediately">Liên hệ</Link>

                    <div
                        ref="moreMenuRef"
                        class="ed-nav-more"
                        :class="{ 'is-open': isMoreOpen }"
                        @mouseenter="openMoreMenu"
                        @mouseleave="scheduleCloseMoreMenu"
                        @focusin="openMoreMenu"
                        @focusout="scheduleCloseMoreMenu"
                    >
                        <button
                            type="button"
                            class="ed-nav-link ed-more-trigger"
                            :aria-current="isMorePageActive ? 'page' : undefined"
                            :aria-expanded="isMoreOpen"
                            aria-haspopup="menu"
                            @click="isMoreOpen = !isMoreOpen"
                        >
                            <span>More</span>
                            <FontAwesomeIcon :icon="['fas', 'chevron-right']" class="ed-more-arrow" aria-hidden="true" />
                        </button>

                        <div
                            class="ed-more-popover"
                            role="menu"
                            aria-label="Các mục mở rộng"
                            @mouseenter="openMoreMenu"
                            @mouseleave="scheduleCloseMoreMenu"
                        >
                            <div class="ed-more-panel">
                                <Link
                                    href="/categories"
                                    prefetch
                                    class="ed-more-row"
                                    :class="{ 'is-active': props.activePage === 'categories' }"
                                    role="menuitem"
                                    @click="closeMoreMenuImmediately"
                                >
                                    <span class="ed-more-row-left">
                                        <em aria-hidden="true">01</em>
                                        <strong>DANH MỤC</strong>
                                    </span>
                                    <span class="ed-more-row-arrow" aria-hidden="true">→</span>
                                </Link>

                                <Link
                                    href="/news"
                                    prefetch
                                    class="ed-more-row"
                                    :class="{ 'is-active': props.activePage === 'news' }"
                                    role="menuitem"
                                    @click="closeMoreMenuImmediately"
                                >
                                    <span class="ed-more-row-left">
                                        <em aria-hidden="true">02</em>
                                        <strong>TIN TỨC</strong>
                                    </span>
                                    <span class="ed-more-row-arrow" aria-hidden="true">→</span>
                                </Link>

                                <Link
                                    href="/catalogues"
                                    prefetch
                                    class="ed-more-row"
                                    :class="{ 'is-active': props.activePage === 'catalogues' }"
                                    role="menuitem"
                                    @click="closeMoreMenuImmediately"
                                >
                                    <span class="ed-more-row-left">
                                        <em aria-hidden="true">03</em>
                                        <strong>CATALOGUE</strong>
                                    </span>
                                    <span class="ed-more-row-arrow" aria-hidden="true">→</span>
                                </Link>

                                <div
                                    v-if="authUser"
                                    class="ed-more-row ed-more-row-auth"
                                    role="menuitem"
                                    tabindex="0"
                                    @click="openAccountFromMenu('profile')"
                                    @keydown.enter.prevent="openAccountFromMenu('profile')"
                                >
                                    <span class="ed-more-row-left">
                                        <em aria-hidden="true">04</em>
                                        <strong class="ed-more-auth-links">
                                            <button type="button" class="ed-more-auth-inline" @click.stop="openAccountFromMenu('profile')">TÀI KHOẢN</button>
                                            <span aria-hidden="true">/</span>
                                            <button type="button" class="ed-more-auth-inline" @click.stop="logoutFromMenu">ĐĂNG XUẤT</button>
                                        </strong>
                                    </span>
                                    <span class="ed-more-row-arrow" aria-hidden="true">→</span>
                                </div>

                                <div
                                    v-else
                                    class="ed-more-row ed-more-row-auth"
                                    role="menuitem"
                                    tabindex="0"
                                    @click="openAuthFromMenu('login')"
                                    @keydown.enter.prevent="openAuthFromMenu('login')"
                                >
                                    <span class="ed-more-row-left">
                                        <em aria-hidden="true">04</em>
                                        <strong class="ed-more-auth-links">
                                            <button type="button" class="ed-more-auth-inline" @click.stop="openAuthFromMenu('login')">ĐĂNG NHẬP</button>
                                            <span aria-hidden="true">/</span>
                                            <button type="button" class="ed-more-auth-inline" @click.stop="openAuthFromMenu('register')">ĐĂNG KÝ</button>
                                        </strong>
                                    </span>
                                    <span class="ed-more-row-arrow" aria-hidden="true">→</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </nav>

                <div class="ed-header-actions">
                    <NavbarActions :initial-cart-count="props.cartCount" :active-page="props.activePage" minimal />

                    <Link href="/contacts" class="ed-header-cta">
                        <span>Nhận báo giá</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M5 12h14m-6-6 6 6-6 6" />
                        </svg>
                    </Link>

                    <button
                        type="button"
                        class="ed-menu-btn"
                        :class="{ 'is-open': isMenuOpen }"
                        :aria-label="isMenuOpen ? 'Đóng danh mục điều hướng' : 'Mở danh mục điều hướng'"
                        :aria-expanded="isMenuOpen"
                        @click="isMenuOpen = !isMenuOpen"
                    >
                        <svg v-if="isMenuOpen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true">
                            <path d="M6 6l12 12M18 6 6 18" />
                        </svg>
                        <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true">
                            <path d="M4 7h16M4 12h16M4 17h16" />
                        </svg>
                    </button>
                </div>
            </div>
        </header>

        <template v-else>
        <div class="announcement">
            {{ siteSettings.announcement_text || 'Giải pháp vật tư & thiết bị · Tư vấn đúng nhu cầu, đồng hành đến hoàn thiện' }}
        </div>

        <header class="nav-shell">
            <div class="wrap nav">
                <Link href="/" class="brand" aria-label="HVAC Mart trang chủ">
                    <img
                        v-if="siteLogoUrl"
                        :src="siteLogoUrl"
                        :alt="siteSettings.company_name || 'HVAC Mart'"
                        class="brandmark brandmark-logo"
                    >
                    <span v-else class="brandmark">HM</span>
                    <span class="brandname">
                        {{ siteSettings.company_name || 'HVAC Mart' }}
                        <small>{{ siteSettings.company_tagline || 'HVAC & ENGINEERING SUPPLY' }}</small>
                    </span>
                </Link>

                <nav class="navlinks" :class="{ open: isMenuOpen }" id="navlinks" aria-label="Điều hướng chính">
                    <Link href="/" prefetch class="nav-top-link" :aria-current="props.activePage === 'home' ? 'page' : undefined" @click="closeMenu">Trang chủ</Link>

                    <div class="nav-dropdown">
                        <Link
                            href="/categories"
                            prefetch
                            class="nav-top-link"
                            :aria-current="props.activePage === 'categories' ? 'page' : undefined"
                            @click="closeMenu"
                        >
                            <span>Danh mục</span>
                            <span class="nav-caret" aria-hidden="true">▾</span>
                        </Link>
                        <div class="nav-dropdown-menu" role="menu" aria-label="Danh mục cha và con">
                            <template v-if="navCategories.length > 0">
                                <div
                                    v-for="cat in navCategories"
                                    :key="cat.id"
                                    class="nav-dropdown-item"
                                    :class="{ 'has-sub': Boolean(cat.children?.length) }"
                                >
                                    <Link
                                        :href="`/categories/${encodeURIComponent(String(cat.slug || cat.id))}`"
                                        class="nav-dropdown-link"
                                        @click="closeMenu"
                                    >
                                        <span>{{ cat.name }}</span>
                                        <span v-if="cat.children?.length" class="nav-sub-caret" aria-hidden="true">›</span>
                                    </Link>
                                    <div v-if="cat.children?.length" class="nav-dropdown-submenu" role="menu">
                                        <Link
                                            v-for="child in cat.children"
                                            :key="child.id"
                                            :href="`/categories/${encodeURIComponent(String(cat.slug || cat.id))}/${encodeURIComponent(String(child.slug || child.id))}#products`"
                                            class="nav-dropdown-sublink"
                                            @click="closeMenu"
                                        >
                                            <span>{{ child.name }}</span>
                                        </Link>
                                    </div>
                                </div>
                            </template>
                            <Link v-else href="/categories" class="nav-dropdown-link" @click="closeMenu">
                                <span>Tất cả danh mục</span>
                            </Link>
                        </div>
                    </div>

                    <div class="nav-dropdown">
                        <Link
                            href="/products"
                            prefetch
                            class="nav-top-link"
                            :aria-current="props.activePage === 'products' ? 'page' : undefined"
                            @click="closeMenu"
                        >
                            <span>Sản phẩm</span>
                            <span class="nav-caret" aria-hidden="true">▾</span>
                        </Link>
                        <div class="nav-dropdown-menu" role="menu" aria-label="Sản phẩm theo danh mục cha">
                            <div
                                v-for="item in productCategoryLinks"
                                :key="item.key"
                                class="nav-dropdown-item"
                            >
                                <Link :href="item.href" class="nav-dropdown-link" @click="closeMenu">
                                    <div class="nav-dropdown-label-stack">
                                        <strong>{{ item.label }}</strong>
                                        <small v-if="item.sublabel">{{ item.sublabel }}</small>
                                    </div>
                                    <span class="nav-sub-caret" aria-hidden="true">→</span>
                                </Link>
                            </div>
                        </div>
                    </div>

                    <div class="nav-dropdown">
                        <Link
                            href="/catalogues"
                            prefetch
                            class="nav-top-link"
                            :aria-current="props.activePage === 'catalogues' ? 'page' : undefined"
                            @click="closeMenu"
                        >
                            <span>Catalogue</span>
                            <span class="nav-caret" aria-hidden="true">▾</span>
                        </Link>
                        <div class="nav-dropdown-menu" role="menu" aria-label="Catalogue theo danh mục cha">
                            <div
                                v-for="cat in catalogueCategoryLinks"
                                :key="cat.key"
                                class="nav-dropdown-item"
                            >
                                <Link :href="cat.href" class="nav-dropdown-link" @click="closeMenu">
                                    <span>Catalogue {{ cat.label }}</span>
                                    <span class="nav-sub-caret" aria-hidden="true">→</span>
                                </Link>
                            </div>
                        </div>
                    </div>

                    <div class="nav-dropdown">
                        <Link
                            href="/featured-projects"
                            prefetch
                            class="nav-top-link"
                            :aria-current="props.activePage === 'projects' ? 'page' : undefined"
                            @click="closeMenu"
                        >
                            <span>Dự án tiêu biểu</span>
                            <span class="nav-caret" aria-hidden="true">▾</span>
                        </Link>
                        <div class="nav-dropdown-menu" role="menu" aria-label="Các loại dự án tiêu biểu">
                            <div
                                v-for="projType in projectTypeLinks"
                                :key="projType.value"
                                class="nav-dropdown-item"
                            >
                                <Link :href="projType.href" class="nav-dropdown-link" @click="closeMenu">
                                    <span>{{ projType.label }}</span>
                                    <span class="nav-sub-caret" aria-hidden="true">→</span>
                                </Link>
                            </div>
                        </div>
                    </div>

                    <Link href="/news" prefetch class="nav-top-link" :aria-current="props.activePage === 'news' ? 'page' : undefined" @click="closeMenu">Tin tức</Link>
                    <Link href="/about-us" prefetch class="nav-top-link" :aria-current="props.activePage === 'about' ? 'page' : undefined" @click="closeMenu">Về chúng tôi</Link>
                    <Link href="/contacts" prefetch class="nav-top-link" :aria-current="props.activePage === 'contact' ? 'page' : undefined" @click="closeMenu">Liên hệ</Link>

                    <div class="navlinks-auth-mobile">
                        <template v-if="authUser">
                            <span class="navlinks-user-badge">{{ authUser.name }}</span>
                            <button type="button" class="navlinks-auth-btn" @click="logoutFromMenu">Đăng xuất</button>
                        </template>
                        <template v-else>
                            <button type="button" class="navlinks-auth-btn" @click="openAuthFromMenu('login')">Đăng nhập</button>
                            <button type="button" class="navlinks-auth-btn" @click="openAuthFromMenu('register')">Đăng ký</button>
                        </template>
                    </div>
                </nav>

                <div class="navactions">
                    <NavbarActions :initial-cart-count="props.cartCount" :active-page="props.activePage" />

                    <Link class="btn btn-primary" href="/contacts">
                        Nhận báo giá
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M5 12h14m-6-6 6 6-6 6"></path>
                        </svg>
                    </Link>

                    <button
                        class="icon-btn menu-toggle"
                        id="menuToggle"
                        type="button"
                        aria-label="Mở danh mục điều hướng"
                        :aria-expanded="isMenuOpen"
                        @click="isMenuOpen = !isMenuOpen"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M4 7h16M4 12h16M4 17h16"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </header>
        </template>

        <Teleport to="body">
            <Transition name="kb-modal">
                <div
                    v-if="isMenuOpen"
                    class="modal-wrap open kb-mobile-nav-wrap"
                    role="presentation"
                    @click.self="closeMenu"
                >
                    <div class="modal kb-mobile-nav-modal" role="dialog" aria-modal="true" aria-label="Menu điều hướng HVAC Mart">
                        <div class="kb-auth-modal-head">
                            <div>
                                <span class="eyebrow"><span class="dot"></span> HVAC MART NAVIGATION</span>
                                <h3>Danh mục điều hướng</h3>
                            </div>
                            <button class="close-btn" type="button" aria-label="Đóng menu" @click="closeMenu">×</button>
                        </div>

                        <nav class="kb-mobile-nav-list" aria-label="Điều hướng di động">
                            <Link href="/" class="kb-mobile-nav-item" :class="{ active: props.activePage === 'home' }" @click="closeMenu">
                                <span class="kb-mobile-nav-label"><em class="kb-mobile-nav-num" aria-hidden="true">01</em>Trang chủ</span>
                                <b aria-hidden="true">→</b>
                            </Link>
                            <Link href="/categories" class="kb-mobile-nav-item" :class="{ active: props.activePage === 'categories' }" @click="closeMenu">
                                <span class="kb-mobile-nav-label"><em class="kb-mobile-nav-num" aria-hidden="true">02</em>Danh mục</span>
                                <b aria-hidden="true">→</b>
                            </Link>
                            <Link href="/products" class="kb-mobile-nav-item" :class="{ active: props.activePage === 'products' }" @click="closeMenu">
                                <span class="kb-mobile-nav-label"><em class="kb-mobile-nav-num" aria-hidden="true">03</em>Sản phẩm</span>
                                <b aria-hidden="true">→</b>
                            </Link>
                            <Link href="/catalogues" class="kb-mobile-nav-item" :class="{ active: props.activePage === 'catalogues' }" @click="closeMenu">
                                <span class="kb-mobile-nav-label"><em class="kb-mobile-nav-num" aria-hidden="true">04</em>Thư viện Catalogue &amp; Tài liệu</span>
                                <b aria-hidden="true">→</b>
                            </Link>
                            <Link href="/featured-projects" class="kb-mobile-nav-item" :class="{ active: props.activePage === 'projects' }" @click="closeMenu">
                                <span class="kb-mobile-nav-label"><em class="kb-mobile-nav-num" aria-hidden="true">05</em>Dự án tiêu biểu</span>
                                <b aria-hidden="true">→</b>
                            </Link>
                            <Link href="/news" class="kb-mobile-nav-item" :class="{ active: props.activePage === 'news' }" @click="closeMenu">
                                <span class="kb-mobile-nav-label"><em class="kb-mobile-nav-num" aria-hidden="true">06</em>Tin tức</span>
                                <b aria-hidden="true">→</b>
                            </Link>
                            <Link href="/about-us" class="kb-mobile-nav-item" :class="{ active: props.activePage === 'about' }" @click="closeMenu">
                                <span class="kb-mobile-nav-label"><em class="kb-mobile-nav-num" aria-hidden="true">07</em>Về chúng tôi</span>
                                <b aria-hidden="true">→</b>
                            </Link>
                            <Link href="/contacts" class="kb-mobile-nav-item" :class="{ active: props.activePage === 'contact' }" @click="closeMenu">
                                <span class="kb-mobile-nav-label"><em class="kb-mobile-nav-num" aria-hidden="true">08</em>Liên hệ</span>
                                <b aria-hidden="true">→</b>
                            </Link>
                        </nav>

                        <div class="kb-mobile-nav-footer">
                            <button type="button" class="btn btn-outline kb-mobile-quote-btn" @click="openGlobalCalculator">
                                Công cụ tính chọn thiết bị
                            </button>
                            <Link class="btn btn-primary kb-mobile-quote-btn" href="/contacts" @click="closeMenu">
                                Nhận báo giá công trình
                            </Link>
                            <div class="kb-mobile-auth-row">
                                <template v-if="authUser">
                                    <button type="button" class="navlinks-auth-btn kb-mobile-auth-pill" @click="openAccountFromMenu('profile')">
                                        {{ authUser.name }}
                                    </button>
                                    <button type="button" class="navlinks-auth-btn kb-mobile-auth-pill is-outline" @click="logoutFromMenu">
                                        Đăng xuất
                                    </button>
                                </template>
                                <template v-else>
                                    <button type="button" class="navlinks-auth-btn kb-mobile-auth-pill" @click="openAuthFromMenu('login')">
                                        Đăng nhập
                                    </button>
                                    <button type="button" class="navlinks-auth-btn kb-mobile-auth-pill is-outline" @click="openAuthFromMenu('register')">
                                        Đăng ký
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <div class="ed-page-stage">
            <slot />
        </div>

        <footer class="ed-footer">
            <div class="wrap">
                <div class="ed-footer-top">
                    <div class="ed-footer-cta-copy">
                        <span class="ed-footer-kicker">TƯ VẤN &amp; CUNG ỨNG VẬT TƯ DỰ ÁN</span>
                        <h3>Sẵn sàng cho công trình tiếp theo?</h3>
                    </div>
                    <div class="ed-footer-cta-actions">
                        <a :href="hotlineHref" class="ed-footer-btn is-outline">
                            {{ siteSettings.hotline || '0979.807.234' }}
                        </a>
                        <Link href="/contacts" class="ed-footer-btn is-solid">
                            <span>Gửi yêu cầu báo giá</span>
                            <span aria-hidden="true">→</span>
                        </Link>
                    </div>
                </div>

                <div class="ed-footer-grid">
                    <div class="ed-footer-brand">
                        <Link href="/" class="ed-brand" :aria-label="`${siteSettings.company_name || 'HVAC Mart'} trang chủ`">
                            <img
                                v-if="siteLogoUrl"
                                :src="siteLogoUrl"
                                :alt="siteSettings.company_name || 'HVAC Mart'"
                                class="ed-brand-logo"
                            >
                            <span v-else class="ed-brand-dots" aria-hidden="true">
                                <i></i><i></i><i></i><i></i>
                            </span>
                            <span class="ed-brand-name">{{ siteSettings.company_name || 'HVAC Mart' }}</span>
                        </Link>
                        <p class="ed-footer-desc">
                            {{ siteSettings.footer_description || 'Đối tác cung ứng thiết bị nước nóng Ariston, bảo ôn K-FLEX và vật tư kỹ thuật HVAC chính hãng cho công trình trên toàn quốc.' }}
                        </p>
                        <div class="ed-footer-socials">
                            <a
                                :href="siteSettings.facebook_url || '/contacts'"
                                :target="isExternalUrl(siteSettings.facebook_url) ? '_blank' : undefined"
                                :rel="isExternalUrl(siteSettings.facebook_url) ? 'noopener noreferrer' : undefined"
                            >Facebook</a>
                            <span aria-hidden="true">·</span>
                            <a
                                :href="siteSettings.linkedin_url || '/contacts'"
                                :target="isExternalUrl(siteSettings.linkedin_url) ? '_blank' : undefined"
                                :rel="isExternalUrl(siteSettings.linkedin_url) ? 'noopener noreferrer' : undefined"
                            >LinkedIn</a>
                            <span aria-hidden="true">·</span>
                            <a
                                :href="siteSettings.zalo_url || '/contacts'"
                                :target="isExternalUrl(siteSettings.zalo_url) ? '_blank' : undefined"
                                :rel="isExternalUrl(siteSettings.zalo_url) ? 'noopener noreferrer' : undefined"
                            >Zalo</a>
                        </div>
                    </div>

                    <div class="ed-footer-col">
                        <h4>ĐIỀU HƯỚNG</h4>
                        <div class="ed-footer-links">
                            <Link href="/">Trang chủ</Link>
                            <Link href="/products">Sản phẩm</Link>
                            <Link href="/categories">Danh mục</Link>
                            <Link href="/featured-projects">Dự án tiêu biểu</Link>
                            <Link href="/catalogues">Catalogue</Link>
                            <Link href="/about-us">Về chúng tôi</Link>
                        </div>
                    </div>

                    <div class="ed-footer-col">
                        <h4>LIÊN HỆ</h4>
                        <div class="ed-footer-contact">
                            <span>{{ siteSettings.address || 'Hà Nội, Việt Nam' }}</span>
                            <a :href="emailHref">{{ siteSettings.contact_email || 'kbnguyen0311@gmail.com' }}</a>
                            <a :href="hotlineHref">{{ siteSettings.hotline || '0979.807.234' }}</a>
                            <span>{{ siteSettings.working_hours || 'Thứ 2 – Thứ 7 · 08:00–17:30' }}</span>
                        </div>
                    </div>
                </div>

                <div class="ed-footer-bottom">
                    <span>{{ siteSettings.copyright_text || '© 2026 HVAC Mart. Bảo lưu mọi quyền.' }}</span>
                    <div class="ed-footer-bottom-links">
                        <button type="button" class="ed-footer-text-btn" @click="openGlobalCalculator">
                            Công cụ tính chọn thiết bị
                        </button>
                        <span aria-hidden="true">·</span>
                        <Link href="/news">Tin tức</Link>
                        <span aria-hidden="true">·</span>
                        <Link href="/contacts">Liên hệ</Link>
                    </div>
                </div>
            </div>
        </footer>

        <HvacCalculatorModal
            :open="isGlobalCalculatorOpen"
            @close="isGlobalCalculatorOpen = false"
            @add-to-cart="addGlobalCalculatorProductToCart"
        />

        <ChatWidget />

        <div class="toast" :class="{ show: isToastVisible }" role="status" aria-live="polite">
            <span class="toast-dot"></span>{{ toastMessage }}
        </div>
    </div>
</template>

<style>
/* Global smoothness & unified #fff0dc / #790b13 design tokens */
html {
    scroll-behavior: auto;
    overflow-x: clip;
}

body {
    background: #fff0dc;
    color: #430409;
    overflow-x: clip;
}

img {
    backface-visibility: hidden;
}

.kb-theme-crimson {
    --kb-crimson: #790b13;
    --kb-crimson-deep: #5a070d;
    --kb-crimson-dark: #430409;
    --kb-crimson-soft: #96141e;
    --kb-cream: #fff0dc;
    --kb-cream-soft: #f7e2c6;
    --kb-cream-muted: rgba(255, 240, 220, 0.78);

    /* Remap shared style.scss tokens for every subpage */
    --paper: #fff0dc;
    --surface: #fff7ec;
    --white: #fff7ec;
    --ink: #430409;
    --muted: #783c40;
    --line: rgba(121, 11, 19, 0.16);
    --green: #790b13;
    --gold: #790b13;
    --brass: #790b13;
    --gold2: #fff0dc;
    --champ: #fff0dc;
    --deep: #5a070d;
    --dark: #790b13;
    --dark2: #5a070d;
    --shadow: 0 20px 50px rgba(121, 11, 19, 0.12);

    background: var(--kb-cream);
    color: var(--ink);
    min-height: 100vh;
}

/* Dedicated Editorial Crimson Header (solid bg without backdrop-filter for silky 60fps scrolling) */
.ed-header {
    position: sticky;
    top: 0;
    z-index: 60;
    background: #69080f;
    border-bottom: 1px solid rgba(255, 240, 220, 0.14);
    transform: translateZ(0);
}

.ed-header-inner {
    display: grid;
    grid-template-columns: auto 1fr auto;
    align-items: center;
    gap: 20px;
    height: 74px;
}

.ed-brand {
    display: inline-flex;
    align-items: center;
    gap: 11px;
    color: var(--kb-cream);
    white-space: nowrap;
}

.ed-brand-logo {
    width: 34px;
    height: 34px;
    object-fit: contain;
    border-radius: 8px;
    background: var(--kb-cream);
    padding: 3px;
}

.ed-brand-dots {
    display: grid;
    grid-template-columns: repeat(2, 8px);
    gap: 4px;
    flex-shrink: 0;
}

.ed-brand-dots i {
    display: block;
    width: 8px;
    height: 8px;
    border-radius: 2px;
    background: var(--kb-cream);
}

.ed-brand-name {
    font-size: 13.5px;
    font-weight: 800;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--kb-cream);
}

.ed-nav {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 30px;
    min-width: 0;
}

.ed-nav-link {
    position: relative;
    padding: 6px 2px;
    font-size: 11.5px;
    font-weight: 600;
    letter-spacing: 0.13em;
    text-transform: uppercase;
    color: rgba(255, 240, 220, 0.8);
    white-space: nowrap;
    transition: color 0.2s ease;
    background: transparent;
    border: none;
}

.ed-nav-link::after {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    height: 1.5px;
    background: var(--kb-cream);
    transform: scaleX(0);
    transform-origin: center;
    transition: transform 0.2s ease;
}

.ed-nav-link:hover,
.ed-nav-link[aria-current="page"],
.ed-nav-more.is-open .ed-more-trigger {
    color: var(--kb-cream);
}

.ed-nav-link:hover::after,
.ed-nav-link[aria-current="page"]::after,
.ed-nav-more.is-open .ed-more-trigger::after {
    transform: scaleX(1);
}

/* Vertical Editorial More Window */
.ed-nav-more {
    position: relative;
    display: inline-flex;
    align-items: center;
}

.ed-more-trigger {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
}

.ed-more-arrow {
    font-size: 1em;
    width: 1em;
    height: 1em;
    line-height: 1;
    transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);
}

.ed-nav-more.is-open .ed-more-arrow {
    transform: rotate(90deg);
}

.ed-more-popover {
    position: absolute;
    top: 100%;
    left: 0;
    padding-top: 14px;
    min-width: 268px;
    transform: translate(0, -8px);
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    transition:
        opacity 0.42s cubic-bezier(0.22, 1, 0.36, 1),
        transform 0.42s cubic-bezier(0.22, 1, 0.36, 1),
        visibility 0.42s ease;
    z-index: 95;
}

.ed-nav-more.is-open .ed-more-popover {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
    transform: translate(0, 0);
}

.ed-more-panel {
    display: flex;
    flex-direction: column;
    background: #790b13;
    border: 1px solid rgba(255, 240, 220, 0.3);
    border-radius: 14px;
    padding: 8px;
    box-shadow: 0 22px 48px rgba(43, 3, 6, 0.36);
}

.ed-more-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    width: 100%;
    padding: 12px 14px;
    border: none;
    border-radius: 9px;
    background: transparent;
    color: #fff0dc;
    text-align: left;
    cursor: pointer;
    transition: background 0.25s ease, color 0.25s ease;
}

.ed-more-row + .ed-more-row {
    border-top: 1px solid rgba(255, 240, 220, 0.12);
}

.ed-more-row-left {
    display: inline-flex;
    align-items: center;
    gap: 11px;
}

.ed-more-row em {
    font-family: 'Oswald', 'Be Vietnam Pro', sans-serif;
    font-style: normal;
    font-weight: 600;
    font-size: 13px;
    letter-spacing: 0.08em;
    font-variant-numeric: tabular-nums;
    line-height: 1;
    min-width: 18px;
    opacity: 0.8;
}

.ed-more-row strong {
    font-size: 11.5px;
    font-weight: 700;
    letter-spacing: 0.15em;
    text-transform: uppercase;
    color: inherit;
    white-space: nowrap;
}

.ed-more-auth-links {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.ed-more-auth-inline {
    padding: 0;
    border: none;
    background: transparent;
    color: inherit;
    font: inherit;
    letter-spacing: inherit;
    text-transform: inherit;
    cursor: pointer;
}

.ed-more-auth-inline:hover {
    text-decoration: underline;
    text-underline-offset: 3px;
}

.ed-more-row-arrow {
    display: inline-block;
    font-size: 13px;
    line-height: 1;
    transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
}

.ed-more-row:hover,
.ed-more-row.is-active {
    background: #fff0dc;
    color: #790b13;
}

.ed-more-row:hover .ed-more-row-arrow {
    transform: translate(3px, -2px) rotate(-45deg);
}

/* Search & Cart icons inside Editorial Header (strict #790b13 / #fff0dc) */
.ed-header-actions .navbar-tools.is-minimal {
    display: inline-flex !important;
    align-items: center;
    gap: 8px;
    position: relative;
    order: 0 !important;
    flex: 0 0 auto !important;
    width: auto !important;
    padding: 0 !important;
    border: none !important;
    border-radius: 0 !important;
    background: transparent !important;
    box-shadow: none !important;
}

.ed-header-actions .navbar-tools.is-minimal > .icon-btn {
    width: 36px !important;
}

.ed-header-actions .navbar-tools.is-minimal .icon-btn {
    width: 36px !important;
    height: 36px !important;
    min-width: 36px !important;
    min-height: 36px !important;
    border-radius: 999px !important;
    border: 1px solid #fff0dc !important;
    background: #790b13 !important;
    color: #fff0dc !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    position: relative;
    flex: 0 0 auto;
    transition: background 0.22s ease, border-color 0.22s ease, color 0.22s ease;
}

.ed-header-actions .navbar-tools.is-minimal .icon-btn svg {
    width: 16px;
    height: 16px;
}

.ed-header-actions .navbar-tools.is-minimal .icon-btn:hover {
    background: #fff0dc !important;
    border: 1px solid #fff0dc !important;
    color: #790b13 !important;
}

.ed-header-actions .navbar-tools.is-minimal .cart-count {
    background: #fff0dc !important;
    color: #790b13 !important;
    border: 1px solid #790b13 !important;
    font-weight: 800;
}

.ed-header-actions {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    flex-shrink: 0;
}

.ed-header-cta {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 8px 16px;
    border-radius: 999px;
    border: 1.5px solid #fff0dc;
    background: #790b13;
    color: #fff0dc;
    font-size: 11.5px;
    font-weight: 700;
    letter-spacing: 0.04em;
    white-space: nowrap;
    transition: background 0.2s ease, color 0.2s ease, border-color 0.2s ease;
}

.ed-header-cta svg {
    width: 14px;
    height: 14px;
}

.ed-header-cta:hover {
    background: #fff0dc;
    color: #790b13;
    border-color: #fff0dc;
}

.ed-menu-btn {
    display: none;
    width: 36px;
    height: 36px;
    padding: 0;
    flex-shrink: 0;
    border-radius: 999px;
    border: 1px solid #fff0dc;
    background: #790b13;
    color: #fff0dc;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background 0.22s ease, border-color 0.22s ease, color 0.22s ease;
}

.ed-menu-btn:hover,
.ed-menu-btn.is-open {
    background: #fff0dc;
    border-color: #fff0dc;
    color: #790b13;
}

.ed-menu-btn svg {
    width: 16px;
    height: 16px;
    display: block;
    flex-shrink: 0;
}

/* Mobile Navigation Numbered Labels & Auth Pills */
.kb-mobile-nav-label {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}

.kb-mobile-nav-num {
    font-family: 'Oswald', 'Be Vietnam Pro', sans-serif;
    font-style: normal;
    font-weight: 600;
    font-size: 12.5px;
    letter-spacing: 0.08em;
    font-variant-numeric: tabular-nums;
    line-height: 1;
    opacity: 0.68;
    min-width: 18px;
}

.kb-mobile-nav-item.active .kb-mobile-nav-num,
.kb-mobile-nav-item:hover .kb-mobile-nav-num {
    opacity: 0.92;
}

.kb-mobile-auth-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    padding-top: 4px;
}

.kb-mobile-auth-pill {
    width: 100%;
    min-height: 40px;
    padding: 9px 14px;
    border-radius: 999px;
    border: 1.5px solid #790b13;
    background: #790b13;
    color: #fff0dc;
    font-size: 12.5px;
    font-weight: 700;
    text-align: center;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    transition: background 0.2s ease, color 0.2s ease;
}

.kb-mobile-auth-pill.is-outline {
    background: #fff0dc;
    color: #790b13;
}

.kb-mobile-auth-pill:hover {
    background: #5a070d;
    border-color: #5a070d;
    color: #fff0dc;
}

@media (max-width: 1240px) {
    .ed-header-inner {
        gap: 14px;
    }

    .ed-nav {
        gap: 20px;
    }

    .ed-nav-link {
        font-size: 11px;
        letter-spacing: 0.1em;
    }
}

@media (max-width: 1080px) {
    .ed-nav {
        gap: 14px;
    }

    .ed-nav-link {
        font-size: 10.5px;
        letter-spacing: 0.07em;
    }

    .ed-header-cta {
        padding: 7px 13px;
        font-size: 11px;
    }
}

@media (max-width: 980px) {
    .ed-header-inner {
        grid-template-columns: minmax(0, 1fr) auto;
        justify-content: space-between;
        height: 64px;
        gap: 12px;
    }

    .ed-nav {
        display: none;
    }

    .ed-menu-btn {
        display: inline-flex;
    }

    .ed-header-actions {
        gap: 8px;
    }
}

@media (max-width: 640px) {
    .ed-header-inner {
        height: 60px;
    }

    .ed-brand {
        gap: 9px;
        min-width: 0;
    }

    .ed-brand-name {
        font-size: 12.5px;
        letter-spacing: 0.11em;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .ed-header-actions {
        gap: 8px;
    }

    .ed-header-actions .navbar-tools.is-minimal {
        gap: 8px;
    }

    .ed-header-cta {
        display: none;
    }

    .kb-mobile-nav-wrap {
        padding: 0 !important;
        align-items: end !important;
    }

    .kb-mobile-nav-modal {
        width: 100% !important;
        max-width: 100% !important;
        max-height: 92dvh;
        display: flex;
        flex-direction: column;
        padding: 20px 18px calc(20px + env(safe-area-inset-bottom, 0px)) !important;
        border-radius: 20px 20px 0 0 !important;
        align-self: end;
    }

    .kb-mobile-nav-list {
        overflow-y: auto;
        overscroll-behavior: contain;
        flex: 1;
        min-height: 0;
        padding-right: 2px;
    }
}

@media (max-width: 400px) {
    .ed-brand-dots {
        grid-template-columns: repeat(2, 6px);
        gap: 3px;
    }

    .ed-brand-dots i {
        width: 6px;
        height: 6px;
    }

    .ed-brand-name {
        font-size: 11.5px;
        letter-spacing: 0.08em;
    }

    .ed-header-actions {
        gap: 6px;
    }

    .ed-header-actions .navbar-tools.is-minimal {
        gap: 6px;
    }

    .ed-header-actions .navbar-tools.is-minimal > .icon-btn,
    .ed-header-actions .navbar-tools.is-minimal .icon-btn,
    .ed-menu-btn {
        width: 34px !important;
        height: 34px !important;
        min-width: 34px !important;
        min-height: 34px !important;
    }
}

/* Harmonize shared subpage buttons, cards, filters & modals with #fff0dc & #790b13 */
.kb-theme-crimson .btn-primary,
.kb-theme-crimson .btn-dark {
    background: var(--kb-crimson) !important;
    color: var(--kb-cream) !important;
    border: 1.5px solid var(--kb-crimson) !important;
    border-radius: 999px;
}

.kb-theme-crimson .btn-primary:hover,
.kb-theme-crimson .btn-dark:hover {
    background: var(--kb-crimson-dark) !important;
    border-color: var(--kb-crimson-dark) !important;
    color: #ffffff !important;
}

.kb-theme-crimson .btn-outline {
    background: transparent !important;
    color: var(--kb-crimson) !important;
    border: 1.5px solid rgba(121, 11, 19, 0.45) !important;
    border-radius: 999px;
}

.kb-theme-crimson .btn-outline:hover {
    background: var(--kb-crimson) !important;
    color: var(--kb-cream) !important;
    border-color: var(--kb-crimson) !important;
}

.kb-theme-crimson .eyebrow .dot {
    background: var(--kb-crimson);
}

.kb-theme-crimson .filter-btn.active,
.kb-theme-crimson .subcat-filter.active,
.kb-theme-crimson .page-btn.active {
    background: var(--kb-crimson) !important;
    color: var(--kb-cream) !important;
    border-color: var(--kb-crimson) !important;
}

.kb-theme-crimson .product-section {
    background: #f7e3c8 !important;
    border: 1px solid rgba(121, 11, 19, 0.14);
    border-radius: 24px !important;
    color: var(--ink);
}

.kb-theme-crimson .product-photo {
    background: linear-gradient(145deg, #fffaf2 0%, #f5e2c8 100%) !important;
}

.kb-theme-crimson .searchbox {
    background: #fffaf2 !important;
    border: 1.5px solid rgba(121, 11, 19, 0.22) !important;
    color: var(--ink) !important;
}

.kb-theme-crimson .filter-btn,
.kb-theme-crimson .subcat-filter,
.kb-theme-crimson .page-btn {
    background: #fff7ec;
    border-color: rgba(121, 11, 19, 0.22);
    color: var(--kb-crimson);
}

.kb-theme-crimson .product-card,
.kb-theme-crimson .category-card,
.kb-theme-crimson .project-group-card,
.kb-theme-crimson .project-detail-card,
.kb-theme-crimson .process-step,
.kb-theme-crimson .modal,
.kb-theme-crimson .kb-mobile-nav-modal {
    background: #fff7ec;
    border-color: rgba(121, 11, 19, 0.16);
    color: var(--ink);
}

.kb-theme-crimson .contact-card {
    background: var(--kb-crimson);
    color: var(--kb-cream);
}

.kb-theme-crimson .contact-card .contact-form {
    background: var(--kb-cream);
    color: var(--ink);
}

.kb-theme-crimson .project-image-tag,
.kb-theme-crimson .pill {
    background: var(--kb-crimson);
    color: var(--kb-cream);
}

.kb-theme-crimson .reveal {
    transition: opacity 0.42s ease-out, transform 0.42s cubic-bezier(0.22, 1, 0.36, 1);
}

/* Minimalist Editorial Crimson Footer */
.ed-footer {
    background: #790b13;
    color: #fff0dc;
    padding: 64px 0 36px;
    border-top: 1px solid rgba(255, 240, 220, 0.16);
}

.ed-footer-top {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 28px;
    padding-bottom: 44px;
    border-bottom: 1px solid rgba(255, 240, 220, 0.16);
}

.ed-footer-kicker {
    display: block;
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: 0.2em;
    text-transform: uppercase;
    color: rgba(255, 240, 220, 0.72);
    margin-bottom: 10px;
}

.ed-footer-cta-copy h3 {
    margin: 0;
    font-family: 'Playfair Display', Georgia, serif;
    font-style: italic;
    font-weight: 500;
    font-size: clamp(1.6rem, 3vw, 2.3rem);
    line-height: 1.2;
    color: #fff0dc;
}

.ed-footer-cta-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
}

.ed-footer-btn {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 11px 22px;
    border-radius: 999px;
    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
    transition: background 0.22s ease, color 0.22s ease, border-color 0.22s ease;
}

.ed-footer-btn.is-solid {
    background: #fff0dc;
    color: #790b13;
    border: 1.5px solid #fff0dc;
}

.ed-footer-btn.is-solid:hover {
    background: #790b13;
    color: #fff0dc;
    border-color: #fff0dc;
}

.ed-footer-btn.is-outline {
    background: #790b13;
    color: #fff0dc;
    border: 1.5px solid #fff0dc;
}

.ed-footer-btn.is-outline:hover {
    background: #fff0dc;
    color: #790b13;
}

.ed-footer-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.3fr) minmax(0, 0.9fr) minmax(0, 1fr);
    gap: 48px;
    padding: 44px 0;
}

.ed-footer-desc {
    margin: 16px 0 20px;
    max-width: 360px;
    font-size: 13.5px;
    line-height: 1.7;
    color: rgba(255, 240, 220, 0.78);
}

.ed-footer-socials {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: rgba(255, 240, 220, 0.8);
}

.ed-footer-socials a:hover {
    color: #fff0dc;
    text-decoration: underline;
    text-underline-offset: 4px;
}

.ed-footer-col h4 {
    margin: 0 0 18px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.18em;
    text-transform: uppercase;
    color: rgba(255, 240, 220, 0.65);
}

.ed-footer-links {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 11px 20px;
    font-size: 13.5px;
    color: rgba(255, 240, 220, 0.88);
}

.ed-footer-links a:hover,
.ed-footer-contact a:hover,
.ed-footer-bottom-links a:hover,
.ed-footer-text-btn:hover {
    color: #fff0dc;
    text-decoration: underline;
    text-underline-offset: 4px;
}

.ed-footer-contact {
    display: flex;
    flex-direction: column;
    gap: 10px;
    font-size: 13.5px;
    line-height: 1.55;
    color: rgba(255, 240, 220, 0.86);
}

.ed-footer-bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    padding-top: 24px;
    border-top: 1px solid rgba(255, 240, 220, 0.14);
    font-size: 12.5px;
    color: rgba(255, 240, 220, 0.72);
}

.ed-footer-bottom-links {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.ed-footer-text-btn {
    padding: 0;
    border: none;
    background: transparent;
    color: inherit;
    font-size: inherit;
    cursor: pointer;
}

@media (max-width: 900px) {
    .ed-footer {
        padding: 52px 0 32px;
    }

    .ed-footer-top {
        flex-direction: column;
        align-items: flex-start;
        gap: 20px;
        padding-bottom: 34px;
    }

    .ed-footer-grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 32px;
        padding: 34px 0;
    }
}

@media (max-width: 640px) {
    .ed-footer {
        padding: 44px 0 calc(92px + env(safe-area-inset-bottom, 0px));
    }

    .ed-footer-cta-actions {
        width: 100%;
    }

    .ed-footer-btn {
        flex: 1 1 auto;
        justify-content: center;
        padding: 11px 16px;
        font-size: 12.5px;
    }

    .ed-footer-links {
        gap: 10px 14px;
        font-size: 13px;
    }

    .ed-footer-bottom {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
        padding-top: 20px;
    }
}

@media (max-width: 420px) {
    .ed-footer-cta-actions {
        flex-direction: column;
        align-items: stretch;
    }

    .ed-footer-btn {
        width: 100%;
    }
}

@keyframes edPageEnter {
    0% {
        opacity: 0;
        transform: translate3d(0, 12px, 0);
    }
    100% {
        opacity: 1;
        transform: none;
    }
}

.ed-page-stage {
    animation: edPageEnter 0.44s cubic-bezier(0.22, 1, 0.36, 1);
}

@media (prefers-reduced-motion: reduce) {
    .ed-page-stage {
        animation: none;
    }
}

.kb-theme-crimson .toast {
    background: var(--kb-crimson-dark);
    color: var(--kb-cream);
    border: 1px solid rgba(255, 240, 220, 0.28);
}

.kb-theme-crimson .toast-dot {
    background: var(--kb-cream);
}
</style>
