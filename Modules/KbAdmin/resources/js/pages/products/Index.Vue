<template>
    <AdminLayout :stats="props.stats" :open-requests-count="props.openRequestsCount">
        <div class="page-head">
            <div>
                <h2>Quản lý sản phẩm</h2>
                <p>Thêm, sửa, xóa mặt hàng và quản lý thư viện ảnh.</p>
            </div>
            <div class="actions">
                <div class="view-mode-switch" role="group" aria-label="Chế độ hiển thị sản phẩm">
                    <button
                        type="button"
                        class="view-mode-btn"
                        :class="{ active: viewMode === 'card' }"
                        :aria-pressed="viewMode === 'card'"
                        title="Xem dạng thẻ (Card)"
                        @click="setViewMode('card')"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="3" width="7.5" height="7.5" rx="1.5" />
                            <rect x="13.5" y="3" width="7.5" height="7.5" rx="1.5" />
                            <rect x="3" y="13.5" width="7.5" height="7.5" rx="1.5" />
                            <rect x="13.5" y="13.5" width="7.5" height="7.5" rx="1.5" />
                        </svg>
                        <span>Card</span>
                    </button>
                    <button
                        type="button"
                        class="view-mode-btn"
                        :class="{ active: viewMode === 'list' }"
                        :aria-pressed="viewMode === 'list'"
                        title="Xem dạng danh sách"
                        @click="setViewMode('list')"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="8" y1="6" x2="21" y2="6" />
                            <line x1="8" y1="12" x2="21" y2="12" />
                            <line x1="8" y1="18" x2="21" y2="18" />
                            <circle cx="4" cy="6" r="1" fill="currentColor" stroke="none" />
                            <circle cx="4" cy="12" r="1" fill="currentColor" stroke="none" />
                            <circle cx="4" cy="18" r="1" fill="currentColor" stroke="none" />
                        </svg>
                        <span>Danh sách</span>
                    </button>
                </div>
                <button class="btn primary" type="button" @click="createProduct">＋ Thêm sản phẩm</button>
                <input v-model="search" class="search" type="search" placeholder="Tìm sản phẩm..." aria-label="Tìm sản phẩm">
            </div>
        </div>

        <div class="filters">
            <label>
                LOẠI SẢN PHẨM
                <select v-model="tagFilter" aria-label="Lọc theo loại sản phẩm">
                    <option value="all">Tất cả ({{ products.length }})</option>
                    <option value="1">Nổi bật ({{ featuredProductsCount }})</option>
                    <option value="0">Thông thường ({{ products.length - featuredProductsCount }})</option>
                </select>
            </label>
            <div class="filter-group">
                <span>TỪ NGÀY</span>
                <AdminDatePicker v-model="dateFrom" placeholder="Chọn từ ngày..." aria-label="Lọc sản phẩm từ ngày" />
            </div>
            <div class="filter-group">
                <span>ĐẾN NGÀY</span>
                <AdminDatePicker v-model="dateTo" placeholder="Chọn đến ngày..." aria-label="Lọc sản phẩm đến ngày" />
            </div>
            <button
                v-if="dateFrom || dateTo || tagFilter !== 'all'"
                class="btn"
                type="button"
                @click="clearDates"
            >Xóa lọc</button>
            <em>{{ filteredProducts.length }} / {{ products.length }} sản phẩm</em>
        </div>

        <div v-if="filteredProducts.length && viewMode === 'list'" class="tablewrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Danh mục</th>
                        <th>Xuất xứ</th>
                        <th>Loại sản phẩm</th>
                        <th>Giá tham khảo</th>
                        <th>Ảnh</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="product in paginatedProducts" :key="product.id">
                        <td>
                            <div class="item">
                                <div class="thumb">
                                    <img v-if="product.image?.[0]" :src="product.image[0]" :alt="product.name">
                                    <span v-else>{{ product.name.charAt(0).toLocaleUpperCase() }}</span>
                                </div>
                                <div>
                                    <b>{{ product.name }}</b>
                                    <small>{{ product.product_title }}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <b>{{ product.category?.name ?? 'Không xác định' }}</b>
                            <small class="muted">{{ product.subcategory?.name ?? 'Chưa có dòng sản phẩm' }}</small>
                        </td>
                        <td>
                            <span class="badge" style="background: #fafafa; color: #09090b; border: 1px solid #e4e4e7">
                                {{ product.origin || '—' }}
                            </span>
                        </td>
                        <td>
                            <span
                                v-if="Number(product.tag) === 1"
                                class="badge"
                                style="background: #18181b; color: #ffffff; border: 1px solid #27272a"
                            >★ Nổi bật</span>
                            <span v-else class="badge">Thông thường</span>
                        </td>
                        <td>
                            <b>{{ formatPrice(product.price) }}</b>
                        </td>
                        <td>
                            <span class="badge" style="background: #f4f4f5; color: #09090b">
                                {{ product.image?.length ?? 0 }} ảnh
                            </span>
                        </td>
                        <td>
                            <div class="row-actions">
                                <button
                                    class="feature-toggle-btn"
                                    :class="{ 'is-featured': Number(product.tag) === 1 }"
                                    type="button"
                                    :disabled="togglingProductId === product.id"
                                    :aria-pressed="Number(product.tag) === 1"
                                    :aria-label="Number(product.tag) === 1 ? `Bỏ nổi bật sản phẩm ${product.name}` : `Đặt nổi bật sản phẩm ${product.name}`"
                                    :title="Number(product.tag) === 1 ? 'Đang nổi bật — Nhấn để chuyển thành Thông thường' : 'Thông thường — Nhấn để đặt làm Nổi bật'"
                                    @click="toggleFeatured(product)"
                                >
                                    <svg viewBox="0 0 24 24" :fill="Number(product.tag) === 1 ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                                    </svg>
                                </button>
                                <button class="mini" type="button" @click="editProduct(product)">Sửa</button>
                                <button
                                    class="mini danger"
                                    type="button"
                                    :disabled="deletingProductId === product.id"
                                    @click="deleteProduct(product)"
                                >{{ deletingProductId === product.id ? 'Đang xóa...' : 'Xóa' }}</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-else-if="filteredProducts.length && viewMode === 'card'" class="product-card-grid">
            <article v-for="product in paginatedProducts" :key="product.id" class="product-card">
                <div class="product-card-media" @click="openDetail(product)">
                    <div class="product-card-img-stage">
                        <img v-if="product.image?.[0]" :src="product.image[0]" :alt="product.name" loading="lazy">
                        <span v-else class="product-card-fallback">{{ product.name.charAt(0).toLocaleUpperCase() }}</span>
                    </div>

                    <span v-if="Number(product.tag) === 1" class="product-card-featured">★ Nổi bật</span>
                    <span class="product-card-photos">{{ product.image?.length ?? 0 }} ảnh</span>
                </div>

                <div class="product-card-body">
                    <div class="product-card-cat">
                        <span>{{ product.category?.name ?? 'Không xác định' }}</span>
                        <template v-if="product.subcategory?.name"> · {{ product.subcategory.name }}</template>
                    </div>

                    <h3 class="product-card-title" @click="openDetail(product)">{{ product.name }}</h3>
                    <p v-if="product.product_title" class="product-card-sub">{{ product.product_title }}</p>

                    <div class="product-card-meta">
                        <span class="product-card-origin">{{ product.origin || 'Chưa rõ xuất xứ' }}</span>
                        <strong class="product-card-price">{{ formatPrice(product.price) }}</strong>
                    </div>
                </div>

                <div class="product-card-foot">
                    <button
                        class="feature-toggle-btn"
                        :class="{ 'is-featured': Number(product.tag) === 1 }"
                        type="button"
                        :disabled="togglingProductId === product.id"
                        :aria-pressed="Number(product.tag) === 1"
                        :aria-label="Number(product.tag) === 1 ? `Bỏ nổi bật sản phẩm ${product.name}` : `Đặt nổi bật sản phẩm ${product.name}`"
                        :title="Number(product.tag) === 1 ? 'Đang nổi bật — Nhấn để chuyển thành Thông thường' : 'Thông thường — Nhấn để đặt làm Nổi bật'"
                        @click="toggleFeatured(product)"
                    >
                        <svg viewBox="0 0 24 24" :fill="Number(product.tag) === 1 ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                        </svg>
                    </button>
                    <button class="mini product-card-edit-btn" type="button" @click="editProduct(product)">Chỉnh sửa</button>
                    <button
                        class="mini danger"
                        type="button"
                        :disabled="deletingProductId === product.id"
                        @click="deleteProduct(product)"
                    >{{ deletingProductId === product.id ? 'Đang xóa...' : 'Xóa' }}</button>
                </div>
            </article>
        </div>
        <div v-else class="empty">
            {{
                products.length
                    ? 'Không tìm thấy sản phẩm phù hợp với điều kiện lọc.'
                    : 'Chưa có sản phẩm nào.'
            }}
        </div>
        <AdminPagination
            :current-page="currentPage"
            :total-items="filteredProducts.length"
            :page-size="pageSize"
            @page-change="goToPage"
        />

        <div v-if="detailProduct" class="modal open" role="presentation" @click.self="closeDetail">
            <section
                class="dialog request-detail-dialog"
                role="dialog"
                aria-modal="true"
                aria-labelledby="productDetailTitle"
            >
                <button class="close" type="button" aria-label="Đóng chi tiết" @click="closeDetail">
                    <FontAwesomeIcon :icon="['fas', 'xmark']" />
                </button>
                <div class="dialog-head">
                    <div class="eyebrow">PRODUCT / DETAILS</div>
                    <div class="request-detail-head">
                        <span class="request-detail-avatar">{{ detailProduct.name.charAt(0).toLocaleUpperCase() }}</span>
                        <div>
                            <h2 id="productDetailTitle">{{ detailProduct.name }}</h2>
                            <p>Mã sản phẩm: #{{ detailProduct.id }}</p>
                        </div>
                    </div>
                </div>
                <div class="request-detail-grid">
                    <div class="request-detail-item">
                        <small>Tên sản phẩm</small>
                        <div>{{ detailProduct.name }}</div>
                    </div>
                    <div class="request-detail-item">
                        <small>Tiêu đề phụ</small>
                        <div>{{ detailProduct.product_title || '—' }}</div>
                    </div>
                    <div class="request-detail-item">
                        <small>Danh mục chính</small>
                        <div>{{ detailProduct.category?.name ?? 'Không xác định' }}</div>
                    </div>
                    <div class="request-detail-item">
                        <small>Dòng sản phẩm</small>
                        <div>{{ detailProduct.subcategory?.name ?? 'Chưa có dòng sản phẩm' }}</div>
                    </div>
                    <div class="request-detail-item">
                        <small>Xuất xứ</small>
                        <div>{{ detailProduct.origin || '—' }}</div>
                    </div>
                    <div class="request-detail-item">
                        <small>Loại sản phẩm</small>
                        <div>{{ Number(detailProduct.tag) === 1 ? 'Nổi bật (Hiển thị trang chủ)' : 'Thông thường' }}</div>
                    </div>
                    <div class="request-detail-item">
                        <small>Giá tham khảo</small>
                        <div>{{ formatPrice(detailProduct.price) }}</div>
                    </div>
                    <div class="request-detail-item">
                        <small>Ngày tạo</small>
                        <div>{{ formatDate(detailProduct.created_at) }}</div>
                    </div>
                    <div class="request-detail-item full">
                        <small>Mô tả sản phẩm</small>
                        <div>{{ detailProduct.description || '—' }}</div>
                    </div>
                </div>
                <div class="request-detail-actions">
                    <button class="btn" type="button" @click="editFromDetail(detailProduct)">Chỉnh sửa</button>
                    <button class="btn primary" type="button" @click="closeDetail">Đóng</button>
                </div>
            </section>
        </div>

        <ProductModal
            v-model:open="isProductModalOpen"
            :product="selectedProduct"
            :categories="categories"
            @saved="showToast($event === 'created' ? 'Đã tạo sản phẩm thành công.' : 'Đã cập nhật sản phẩm thành công.')"
        />
        <div class="toast" :class="{ show: isToastVisible }" role="status" aria-live="polite">{{ toastMessage }}</div>
    </AdminLayout>
</template>

<script setup lang="ts">
    import { router } from '@inertiajs/vue3';
    import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
    import AdminLayout from '../../layout/AdminLayout.Vue';
    import AdminDatePicker from '../../components/AdminDatePicker.Vue';
    import AdminPagination from '../../components/AdminPagination.Vue';
    import ProductModal from '../../components/ProductModal.Vue';
    import { ADMIN_PAGE_SIZE, useAdminSearchParam, useClientPagination } from '../../composables/useClientPagination';

    type Product = {
        id: number;
        name: string;
        product_title: string | null;
        origin?: string | null;
        category_id: number;
        subcategory_id: number | null;
        tag: number | null;
        price: number;
        description: string;
        image: string[] | null;
        created_at?: string | null;
        category: { name: string } | null;
        subcategory: { name: string } | null;
    };

    type Category = {
        id: number;
        name: string;
        parent_id: number | null;
        children: Category[];
    };

    type AdminStat = {
        label: string;
        count: number;
        description: string;
    };

    const props = defineProps<{
        products: Product[];
        categories: Category[];
        stats: AdminStat[];
        openRequestsCount: number;
    }>();

    const isProductModalOpen = ref(false);
    const viewMode = ref<'card' | 'list'>('card');
    const search = useAdminSearchParam();
    const tagFilter = ref<'all' | '0' | '1'>('all');
    const dateFrom = ref('');
    const dateTo = ref('');
    const selectedProduct = ref<Product | null>(null);
    const detailProduct = ref<Product | null>(null);
    const deletingProductId = ref<number | null>(null);
    const togglingProductId = ref<number | null>(null);
    const isToastVisible = ref(false);
    const toastMessage = ref('');
    let toastTimeout: ReturnType<typeof setTimeout> | undefined;

    const featuredProductsCount = computed(
        () => props.products.filter((product) => Number(product.tag) === 1).length,
    );

    const filteredProducts = computed(() => {
        const query = search.value.trim().toLocaleLowerCase();

        return props.products
            .filter((product) => {
                const productTagLabel = Number(product.tag) === 1 ? 'nổi bật' : 'thông thường';
                const matchesQuery = !query || [
                    product.name,
                    product.product_title ?? '',
                    product.origin ?? '',
                    product.category?.name ?? '',
                    product.subcategory?.name ?? '',
                    productTagLabel,
                ].some((value) => value.toLocaleLowerCase().includes(query));
                const matchesTag =
                    tagFilter.value === 'all'
                    || (tagFilter.value === '1' && Number(product.tag) === 1)
                    || (tagFilter.value === '0' && Number(product.tag) !== 1);
                const createdDate = dateKey(product.created_at);

                return (
                    matchesQuery
                    && matchesTag
                    && (!dateFrom.value || (createdDate && createdDate >= dateFrom.value))
                    && (!dateTo.value || (createdDate && createdDate <= dateTo.value))
                );
            })
            .sort((a, b) => {
                const aFeatured = Number(a.tag) === 1 ? 1 : 0;
                const bFeatured = Number(b.tag) === 1 ? 1 : 0;
                if (aFeatured !== bFeatured) {
                    return bFeatured - aFeatured;
                }

                return b.id - a.id;
            });
    });
    const pageSize = computed(() => (viewMode.value === 'card' ? 8 : ADMIN_PAGE_SIZE));
    const { currentPage, goToPage, paginatedItems: paginatedProducts, resetPage } = useClientPagination(filteredProducts, pageSize);

    watch([search, tagFilter, dateFrom, dateTo, viewMode], resetPage);

    function dateKey(value?: string | null): string {
        if (!value) {
            return '';
        }

        const date = new Date(value);
        if (Number.isNaN(date.getTime())) {
            return '';
        }

        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        return `${year}-${month}-${day}`;
    }

    function formatPrice(price: number): string {
        return price > 0 ? `${new Intl.NumberFormat('vi-VN').format(price)} ₫` : 'Liên hệ';
    }

    function formatDate(value?: string | null): string {
        if (!value) {
            return '—';
        }

        const date = new Date(value);
        if (Number.isNaN(date.getTime())) {
            return '—';
        }

        return new Intl.DateTimeFormat('vi-VN', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        }).format(date);
    }

    function clearDates(): void {
        tagFilter.value = 'all';
        dateFrom.value = '';
        dateTo.value = '';
    }

    function openDetail(product: Product): void {
        detailProduct.value = product;
    }

    function closeDetail(): void {
        detailProduct.value = null;
    }

    function editFromDetail(product: Product): void {
        closeDetail();
        editProduct(product);
    }

    function showToast(message: string): void {
        if (toastTimeout) {
            clearTimeout(toastTimeout);
        }

        toastMessage.value = message;
        isToastVisible.value = true;
        toastTimeout = setTimeout(() => {
            isToastVisible.value = false;
            toastTimeout = undefined;
        }, 2400);
    }

    function createProduct(): void {
        selectedProduct.value = null;
        isProductModalOpen.value = true;
    }

    function setViewMode(mode: 'card' | 'list'): void {
        viewMode.value = mode;
    }

    onMounted(() => {
        if (new URLSearchParams(window.location.search).get('action') === 'create') {
            createProduct();
        }
    });

    function editProduct(product: Product): void {
        selectedProduct.value = product;
        isProductModalOpen.value = true;
    }

    function toggleFeatured(product: Product): void {
        if (togglingProductId.value !== null) {
            return;
        }

        const willBeFeatured = Number(product.tag) !== 1;
        togglingProductId.value = product.id;

        router.patch(
            `/admin/products/${product.id}/featured`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    showToast(
                        willBeFeatured
                            ? `Đã đặt "${product.name}" làm sản phẩm nổi bật.`
                            : `Đã chuyển "${product.name}" thành sản phẩm thông thường.`,
                    );
                },
                onError: () => showToast('Không thể cập nhật trạng thái nổi bật. Vui lòng thử lại.'),
                onFinish: () => {
                    togglingProductId.value = null;
                },
            },
        );
    }

    function deleteProduct(product: Product): void {
        if (deletingProductId.value !== null || !window.confirm(`Bạn có chắc muốn xóa sản phẩm "${product.name}" không?`)) {
            return;
        }

        deletingProductId.value = product.id;
        router.delete(`/admin/products/${product.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                if (detailProduct.value?.id === product.id) {
                    closeDetail();
                }
                showToast('Đã xóa sản phẩm thành công.');
            },
            onError: () => showToast('Không thể xóa sản phẩm. Vui lòng thử lại.'),
            onFinish: () => {
                deletingProductId.value = null;
            },
        });
    }

    onBeforeUnmount(() => {
        if (toastTimeout) {
            clearTimeout(toastTimeout);
        }
    });
</script>

<style scoped>
    .view-mode-switch {
        display: inline-flex;
        align-items: center;
        padding: 3px;
        border-radius: 9px;
        background: #f4f4f5;
        border: 1px solid #e4e4e7;
        flex-shrink: 0;
    }

    .view-mode-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 32px;
        padding: 0 11px;
        border: 0;
        border-radius: 6px;
        background: transparent;
        color: #52525b;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        cursor: pointer;
        transition: background 0.18s ease, color 0.18s ease, box-shadow 0.18s ease;
    }

    .view-mode-btn svg {
        width: 14px;
        height: 14px;
        flex-shrink: 0;
    }

    .view-mode-btn:hover:not(.active) {
        color: #09090b;
    }

    .view-mode-btn.active {
        background: #18181b;
        color: #ffffff;
        box-shadow: 0 1px 3px rgba(9, 9, 11, 0.14);
    }

    .feature-toggle-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        padding: 0;
        border: 1px solid #e4e4e7;
        border-radius: 8px;
        background: #ffffff;
        color: #71717a;
        flex: none;
        cursor: pointer;
        transition: background 0.18s ease, color 0.18s ease, border-color 0.18s ease, transform 0.14s ease;
    }

    .feature-toggle-btn svg {
        width: 15px;
        height: 15px;
        display: block;
    }

    .feature-toggle-btn:hover:not(:disabled) {
        background: #fffbeb;
        color: #f59e0b;
        border-color: #fde68a;
    }

    .feature-toggle-btn.is-featured {
        background: #fffbeb;
        color: #f59e0b;
        border-color: #fde68a;
    }

    .feature-toggle-btn.is-featured:hover:not(:disabled) {
        background: #fef3c7;
        color: #d97706;
        border-color: #fcd34d;
    }

    .feature-toggle-btn:active:not(:disabled) {
        transform: scale(0.95);
    }

    .feature-toggle-btn:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }

    .product-card-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
    }

    @media (max-width: 1280px) {
        .product-card-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 900px) {
        .product-card-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 560px) {
        .product-card-grid {
            grid-template-columns: 1fr;
        }
    }

    .product-card {
        display: flex;
        flex-direction: column;
        background: #ffffff;
        border: 1px solid #e4e4e7;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 1px 2px rgba(9, 9, 11, 0.03);
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }

    .product-card:hover {
        border-color: #d4d4d8;
        box-shadow: 0 8px 24px rgba(9, 9, 11, 0.06);
    }

    .product-card-media {
        position: relative;
        width: 100%;
        aspect-ratio: 4 / 3;
        background: #ffffff;
        border-bottom: 1px solid #f4f4f5;
        cursor: pointer;
        overflow: hidden;
    }

    .product-card-img-stage {
        width: 100%;
        height: 100%;
        padding: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .product-card-img-stage img {
        max-width: 100%;
        max-height: 100%;
        width: auto;
        height: auto;
        object-fit: contain;
        display: block;
        transition: transform 0.22s ease;
    }

    .product-card:hover .product-card-img-stage img {
        transform: scale(1.04);
    }

    .product-card-fallback {
        width: 52px;
        height: 52px;
        border-radius: 12px;
        background: #f4f4f5;
        color: #52525b;
        font-size: 20px;
        font-weight: 700;
        display: grid;
        place-items: center;
    }

    .product-card-featured {
        position: absolute;
        top: 10px;
        left: 10px;
        padding: 3px 9px;
        border-radius: 999px;
        background: #18181b;
        color: #ffffff;
        font-size: 10.5px;
        font-weight: 600;
    }

    .product-card-photos {
        position: absolute;
        top: 10px;
        right: 10px;
        padding: 3px 8px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.92);
        border: 1px solid #e4e4e7;
        color: #3f3f46;
        font-size: 10.5px;
        font-weight: 600;
    }

    .product-card-body {
        padding: 14px 15px 12px;
        display: flex;
        flex-direction: column;
        gap: 6px;
        flex: 1;
    }

    .product-card-cat {
        font-size: 11px;
        font-weight: 600;
        color: #71717a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .product-card-title {
        margin: 0;
        font-size: 14px;
        font-weight: 600;
        line-height: 1.4;
        color: #09090b;
        cursor: pointer;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .product-card-title:hover {
        text-decoration: underline;
    }

    .product-card-sub {
        margin: 0;
        font-size: 12px;
        color: #71717a;
        line-height: 1.45;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .product-card-meta {
        margin-top: auto;
        padding-top: 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .product-card-origin {
        font-size: 11px;
        font-weight: 600;
        color: #52525b;
        background: #f4f4f5;
        border: 1px solid #e4e4e7;
        padding: 3px 8px;
        border-radius: 999px;
        max-width: 130px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .product-card-price {
        font-size: 13.5px;
        font-weight: 700;
        color: #09090b;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .product-card-foot {
        padding: 10px 14px 13px;
        border-top: 1px solid #f4f4f5;
        display: flex;
        align-items: center;
        gap: 7px;
    }

    .product-card-edit-btn {
        flex: 1;
    }
</style>
