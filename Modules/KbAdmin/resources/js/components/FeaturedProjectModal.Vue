<template>
    <div
        class="modal"
        :class="{ open }"
        role="dialog"
        aria-modal="true"
        aria-labelledby="featuredProjectModalTitle"
        @click.self="closeModal"
    >
        <div class="dialog">
            <button class="close" type="button" aria-label="Đóng" :disabled="isSubmitting || isProcessingImage" @click="closeModal"><FontAwesomeIcon :icon="['fas', 'xmark']" /></button>
            <div class="dialog-head">
                <div class="eyebrow">ADMIN / FEATURED PROJECT</div>
                <h2 id="featuredProjectModalTitle">{{ project ? 'Sửa dự án' : 'Thêm dự án' }}</h2>
                <p>Thông tin công trình, sản phẩm thực tế sử dụng và hình ảnh dự án tiêu biểu.</p>
            </div>
            <form class="form" @submit.prevent="saveProject">
                <div class="formgrid">
                    <div class="field full">
                        <label for="featuredProjectName">Tên dự án</label>
                        <input id="featuredProjectName" v-model="name" name="name" maxlength="255" required placeholder="Tên dự án">
                    </div>
                    <div class="field full">
                        <label for="featuredProjectDescription">Mô tả</label>
                        <textarea id="featuredProjectDescription" v-model="description" name="description" required placeholder="Mô tả dự án"></textarea>
                    </div>
                    <div class="field full">
                        <label for="featuredProjectLocation">Vị trí</label>
                        <input id="featuredProjectLocation" v-model="location" name="location" maxlength="255" required placeholder="Ví dụ: Hà Nội">
                    </div>
                    <div class="field full">
                        <div class="product-picker-head">
                            <label>
                                Hạng mục (có thể chọn nhiều)
                                <span v-if="selectedCategories.length" class="product-picker-badge">
                                    Đã chọn {{ selectedCategories.length }}
                                </span>
                            </label>
                            <div class="product-picker-controls">
                                <button
                                    v-if="categories.length && selectedCategories.length < categories.length"
                                    type="button"
                                    class="product-filter-toggle"
                                    @click="selectAllCategories"
                                >
                                    Chọn tất cả
                                </button>
                                <button
                                    v-if="selectedCategories.length"
                                    type="button"
                                    class="product-clear-btn"
                                    @click="clearCategories"
                                >
                                    Bỏ chọn hết
                                </button>
                            </div>
                        </div>
                        <div v-if="categories.length" class="multi-choice-grid" role="group" aria-label="Chọn hạng mục">
                            <button
                                v-for="item in categories"
                                :key="item.id"
                                type="button"
                                class="multi-choice-chip"
                                :class="{ selected: selectedCategories.includes(item.name) }"
                                :aria-pressed="selectedCategories.includes(item.name)"
                                @click="toggleCategorySelection(item.name)"
                            >
                                <span class="product-picker-check" aria-hidden="true">
                                    {{ selectedCategories.includes(item.name) ? '✓' : '+' }}
                                </span>
                                <span class="multi-choice-copy">
                                    <b>{{ item.name }}</b>
                                    <small>{{ item.children.length }} loại sản phẩm</small>
                                </span>
                            </button>
                        </div>
                    </div>

                    <div class="field full">
                        <div class="product-picker-head">
                            <label>
                                Loại sản phẩm / Nhóm vật tư (có thể chọn nhiều)
                                <span v-if="selectedSubcategories.length" class="product-picker-badge">
                                    Đã chọn {{ selectedSubcategories.length }}
                                </span>
                            </label>
                            <div class="product-picker-controls">
                                <button
                                    v-if="visibleSubcategories.length && selectedSubcategories.length < visibleSubcategories.length"
                                    type="button"
                                    class="product-filter-toggle"
                                    @click="selectAllSubcategories"
                                >
                                    Chọn tất cả loại
                                </button>
                                <button
                                    v-if="selectedSubcategories.length"
                                    type="button"
                                    class="product-clear-btn"
                                    @click="selectedSubcategories = []"
                                >
                                    Bỏ chọn hết
                                </button>
                            </div>
                        </div>
                        <div v-if="visibleSubcategories.length" class="multi-choice-grid" role="group" aria-label="Chọn loại sản phẩm">
                            <button
                                v-for="item in visibleSubcategories"
                                :key="`${item.parentName}-${item.id}`"
                                type="button"
                                class="multi-choice-chip"
                                :class="{ selected: selectedSubcategories.includes(item.name) }"
                                :aria-pressed="selectedSubcategories.includes(item.name)"
                                @click="toggleSubcategorySelection(item.name)"
                            >
                                <span class="product-picker-check" aria-hidden="true">
                                    {{ selectedSubcategories.includes(item.name) ? '✓' : '+' }}
                                </span>
                                <span class="multi-choice-copy">
                                    <b>{{ item.name }}</b>
                                    <small>{{ item.parentName }}</small>
                                </span>
                            </button>
                        </div>
                        <p v-else class="image-help">
                            Vui lòng chọn ít nhất một Hạng mục ở trên để hiển thị các loại sản phẩm tương ứng.
                        </p>
                    </div>

                    <div class="field full">
                        <label for="featuredProjectType">Loại dự án</label>
                        <select id="featuredProjectType" v-model="type" name="type" required>
                            <option value="" disabled>Vui lòng chọn loại dự án</option>
                            <option value="1">Chung cư thương mại &amp; NOXH</option>
                            <option value="2">Văn phòng &amp; Khách sạn &amp; Bệnh viện</option>
                            <option value="3">Khu công nghiệp</option>
                        </select>
                    </div>
                    <div class="field full">
                        <div class="product-picker-head">
                            <label for="featuredProjectProductSearch">
                                Vật tư &amp; sản phẩm thực tế sử dụng (có thể chọn nhiều)
                                <span v-if="selectedProducts.length" class="product-picker-badge">
                                    Đã chọn {{ selectedProducts.length }}
                                </span>
                            </label>
                            <div class="product-picker-controls">
                                <button
                                    v-if="selectedCategories.length || selectedSubcategories.length"
                                    type="button"
                                    class="product-filter-toggle"
                                    :class="{ active: filterBySelectedCategory }"
                                    @click="filterBySelectedCategory = !filterBySelectedCategory"
                                >
                                    {{ filterBySelectedCategory ? `Đang lọc theo hạng mục & loại (${selectedCategories.length})` : 'Tất cả danh mục & loại' }}
                                </button>
                                <button
                                    v-if="filteredPickerProducts.length"
                                    type="button"
                                    class="product-filter-toggle"
                                    @click="selectAllFilteredProducts"
                                >
                                    Chọn hết đang hiển thị
                                </button>
                                <button
                                    v-if="selectedProducts.length"
                                    type="button"
                                    class="product-clear-btn"
                                    @click="selectedProducts = []"
                                >
                                    Bỏ chọn hết
                                </button>
                            </div>
                        </div>

                        <div v-if="selectedProducts.length" class="selected-products-chips">
                            <span
                                v-for="prodName in selectedProducts"
                                :key="prodName"
                                class="selected-product-chip"
                            >
                                {{ prodName }}
                                <button
                                    type="button"
                                    :aria-label="`Bỏ chọn ${prodName}`"
                                    @click="toggleProductSelection(prodName)"
                                >×</button>
                            </span>
                        </div>

                        <div class="product-search-row">
                            <input
                                id="featuredProjectProductSearch"
                                v-model="productSearchQuery"
                                type="search"
                                placeholder="Tìm sản phẩm theo tên, hạng mục, loại vật tư hoặc nhập tên mới..."
                                @keydown.enter.prevent="addCustomProductFromSearch"
                            >
                            <button
                                v-if="canAddCustomProduct"
                                type="button"
                                class="product-filter-toggle active"
                                @click="addCustomProductFromSearch"
                            >
                                ＋ Thêm "{{ productSearchQuery.trim() }}"
                            </button>
                        </div>

                        <div v-if="filteredPickerProducts.length" class="product-picker-grid" role="group" aria-label="Danh sách sản phẩm">
                            <button
                                v-for="item in filteredPickerProducts"
                                :key="item.id"
                                type="button"
                                class="product-picker-item"
                                :class="{ selected: selectedProducts.includes(item.name) }"
                                :aria-pressed="selectedProducts.includes(item.name)"
                                @click="toggleProductSelection(item.name)"
                            >
                                <span class="product-picker-check" aria-hidden="true">
                                    {{ selectedProducts.includes(item.name) ? '✓' : '+' }}
                                </span>
                                <span class="product-picker-copy">
                                    <b>{{ item.name }}</b>
                                    <small>{{ item.category?.name }}<template v-if="item.subcategory?.name"> · {{ item.subcategory.name }}</template></small>
                                </span>
                            </button>
                        </div>
                        <p v-else class="image-help">
                            Không tìm thấy sản phẩm phù hợp. Bạn có thể tắt bộ lọc hạng mục hoặc đổi từ khóa tìm kiếm.
                        </p>
                        <p class="image-help">
                            Chọn nhiều loại vật tư &amp; sản phẩm thực tế đã cung ứng cho dự án. Nếu để trống, hệ thống sẽ tự động gợi ý sản phẩm theo các Hạng mục &amp; Loại sản phẩm đã chọn.
                        </p>
                    </div>
                    <div class="field full">
                        <label>Ảnh dự án (tối đa 3 ảnh)</label>
                        <label class="image-upload">
                            <div>
                                <b>＋ Chọn ảnh từ máy tính</b>
                                <small>JPG, PNG, WEBP · tối đa 5 MB/ảnh · có thể chọn nhiều ảnh</small>
                            </div>
                            <span aria-hidden="true">⇧</span>
                            <input
                                type="file"
                                accept="image/*"
                                multiple
                                :disabled="isProcessingImage || isSubmitting"
                                @change="handleImageFiles"
                            >
                        </label>
                        <div class="image-count" aria-live="polite">
                            {{ visibleImages.length }} / 3 ảnh
                            <span v-if="selectedImages.length && project"> · ảnh mới sẽ thay thế bộ ảnh hiện tại</span>
                        </div>
                        <div v-if="visibleImages.length" class="project-images-preview" aria-live="polite">
                            <div v-for="(image, index) in visibleImages" :key="image.key" class="project-image-preview-wrap">
                                <img class="project-image-preview" :src="image.url" :alt="`Ảnh dự án số ${index + 1}`">
                                <button
                                    v-if="selectedImages.length"
                                    type="button"
                                    class="image-remove"
                                    :aria-label="`Bỏ ảnh số ${index + 1}`"
                                    @click="removeSelectedImage(index)"
                                ><FontAwesomeIcon :icon="['fas', 'xmark']" /></button>
                            </div>
                        </div>
                        <p v-if="project" class="image-help">Không chọn ảnh mới để giữ nguyên bộ ảnh hiện tại.</p>
                    </div>
                    <div class="field full">
                        <label for="featuredProjectSeoTitle">Tiêu đề SEO (Tùy chọn - để trống hệ thống sẽ tự tạo chuẩn Google)</label>
                        <input id="featuredProjectSeoTitle" v-model="seoTitle" name="seo_title" maxlength="180" placeholder="Tự động tạo theo tên dự án + địa điểm + thương hiệu">
                    </div>
                    <div class="field full">
                        <label for="featuredProjectSeoDesc">Mô tả SEO Meta Description (Tùy chọn - để trống tự tạo)</label>
                        <textarea id="featuredProjectSeoDesc" v-model="seoDescription" name="seo_description" rows="2" maxlength="350" placeholder="Tự động tóm tắt mô tả công trình, hạng mục & vật tư cung ứng"></textarea>
                    </div>
                    <div class="field full">
                        <label for="featuredProjectSeoKeywords">Từ khóa SEO Meta Keywords (Tùy chọn - để trống tự tạo)</label>
                        <input id="featuredProjectSeoKeywords" v-model="seoKeywords" name="seo_keywords" maxlength="500" placeholder="Tự động tạo từ tên dự án, địa điểm, hạng mục và sản phẩm thực tế">
                    </div>
                </div>
                <div class="formfoot">
                    <button type="button" class="btn" :disabled="isSubmitting || isProcessingImage" @click="closeModal">Hủy</button>
                    <button type="submit" class="btn primary" :disabled="isSubmitting || isProcessingImage">
                        {{ isSubmitting ? 'Đang lưu...' : isProcessingImage ? 'Đang xử lý ảnh...' : project ? 'Cập nhật dự án' : 'Lưu dự án' }} <FontAwesomeIcon :icon="['fas', 'arrow-right']" class="icon-ne" />
                    </button>
                </div>
            </form>
        </div>
        <div class="toast" :class="{ show: isToastVisible }" role="status" aria-live="polite">{{ toastMessage }}</div>
    </div>
</template>

<script setup lang="ts">
    import { router } from '@inertiajs/vue3';
    import { computed, onBeforeUnmount, ref, watch } from 'vue';

    type FeaturedProject = {
        id: number;
        name: string;
        description: string;
        seo_title?: string | null;
        seo_description?: string | null;
        seo_keywords?: string | null;
        location: string;
        category: string;
        subcategory: string;
        products?: string[] | null;
        type: string;
        image: string;
        image_url: string | null;
        images: string[] | null;
        images_url: string[];
    };

    type Category = {
        id: number;
        name: string;
        children: Array<{
            id: number;
            name: string;
            parent_id: number;
        }>;
    };

    type AdminProduct = {
        id: number;
        name: string;
        category_id: number;
        subcategory_id: number | null;
        category?: { id: number; name: string } | null;
        subcategory?: { id: number; name: string } | null;
    };

    const props = withDefaults(
        defineProps<{
            open: boolean;
            project: FeaturedProject | null;
            categories: Category[];
            products?: AdminProduct[];
        }>(),
        {
            products: () => [],
        },
    );

    const emit = defineEmits<{
        'update:open': [open: boolean];
        saved: [action: 'created' | 'updated'];
    }>();

    const name = ref('');
    const description = ref('');
    const seoTitle = ref('');
    const seoDescription = ref('');
    const seoKeywords = ref('');
    const location = ref('');
    const selectedCategories = ref<string[]>([]);
    const selectedSubcategories = ref<string[]>([]);
    const selectedProducts = ref<string[]>([]);
    const productSearchQuery = ref('');
    const filterBySelectedCategory = ref(true);
    const type = ref('');
    const selectedImages = ref<File[]>([]);
    const selectedImagePreviewUrls = ref<string[]>([]);
    const isProcessingImage = ref(false);
    const isSubmitting = ref(false);
    const toastMessage = ref('');
    const isToastVisible = ref(false);
    let toastTimeout: ReturnType<typeof setTimeout> | undefined;

    const visibleSubcategories = computed(() => {
        const list: Array<{ id: number; name: string; parent_id: number; parentName: string }> = [];
        for (const cat of props.categories) {
            if (!selectedCategories.value.includes(cat.name)) {
                continue;
            }
            for (const child of cat.children ?? []) {
                list.push({
                    ...child,
                    parentName: cat.name,
                });
            }
        }
        return list;
    });

    const canAddCustomProduct = computed(() => {
        const trimmed = productSearchQuery.value.trim();
        if (!trimmed) {
            return false;
        }
        const lower = trimmed.toLocaleLowerCase();
        return !selectedProducts.value.some((name) => name.toLocaleLowerCase() === lower)
            && !props.products.some((prod) => prod.name.toLocaleLowerCase() === lower);
    });

    const filteredPickerProducts = computed(() => {
        const query = productSearchQuery.value.trim().toLocaleLowerCase();
        const catLowers = selectedCategories.value.map((c) => c.trim().toLocaleLowerCase());
        const subLowers = selectedSubcategories.value.map((s) => s.trim().toLocaleLowerCase());

        return [...props.products]
            .filter((product) => {
                if (filterBySelectedCategory.value && catLowers.length > 0 && !selectedProducts.value.includes(product.name)) {
                    const pCat = (product.category?.name ?? '').trim().toLocaleLowerCase();
                    const pSub = (product.subcategory?.name ?? '').trim().toLocaleLowerCase();
                    const matchesCat = catLowers.includes(pCat);
                    const matchesSub = subLowers.length === 0 || subLowers.includes(pSub);

                    if (!matchesCat || !matchesSub) {
                        return false;
                    }
                }

                if (!query) {
                    return true;
                }

                const haystack = `${product.name} ${product.category?.name ?? ''} ${product.subcategory?.name ?? ''}`.toLocaleLowerCase();

                return haystack.includes(query);
            })
            .sort((a, b) => {
                const aSelected = selectedProducts.value.includes(a.name) ? 1 : 0;
                const bSelected = selectedProducts.value.includes(b.name) ? 1 : 0;
                if (aSelected !== bSelected) {
                    return bSelected - aSelected;
                }

                const aSub = subLowers.includes((a.subcategory?.name ?? '').trim().toLocaleLowerCase()) ? 1 : 0;
                const bSub = subLowers.includes((b.subcategory?.name ?? '').trim().toLocaleLowerCase()) ? 1 : 0;
                if (aSub !== bSub) {
                    return bSub - aSub;
                }

                return a.name.localeCompare(b.name, 'vi');
            });
    });

    const existingImages = computed(() => {
        if (props.project?.images_url.length) {
            return props.project.images_url;
        }

        return props.project?.image_url ? [props.project.image_url] : [];
    });
    const visibleImages = computed(() => {
        const urls = selectedImagePreviewUrls.value.length
            ? selectedImagePreviewUrls.value
            : existingImages.value;

        return urls.map((url, index) => ({
            key: `${selectedImages.value.length ? 'selected' : 'existing'}-${index}`,
            url,
        }));
    });

    watch(
        () => props.open,
        (isOpen) => {
            if (isOpen) {
                resetForm();
            }
        },
    );

    function splitCsvValues(raw?: string | null): string[] {
        if (!raw) {
            return [];
        }
        return raw
            .split(',')
            .map((item) => item.trim())
            .filter(Boolean);
    }

    function syncSubcategoriesWithCategories(): void {
        const validSubNames = new Set(visibleSubcategories.value.map((sub) => sub.name));
        selectedSubcategories.value = selectedSubcategories.value.filter((subName) => validSubNames.has(subName));
    }

    function toggleCategorySelection(categoryName: string): void {
        const index = selectedCategories.value.indexOf(categoryName);
        if (index >= 0) {
            selectedCategories.value.splice(index, 1);
            syncSubcategoriesWithCategories();
            return;
        }

        selectedCategories.value.push(categoryName);
        const catObj = props.categories.find((c) => c.name === categoryName);
        if (catObj?.children?.length) {
            const hasSubForCat = catObj.children.some((child) => selectedSubcategories.value.includes(child.name));
            if (!hasSubForCat) {
                selectedSubcategories.value.push(catObj.children[0].name);
            }
        }
    }

    function selectAllCategories(): void {
        selectedCategories.value = props.categories.map((c) => c.name);
        for (const cat of props.categories) {
            if (cat.children?.length && !cat.children.some((child) => selectedSubcategories.value.includes(child.name))) {
                selectedSubcategories.value.push(cat.children[0].name);
            }
        }
    }

    function clearCategories(): void {
        selectedCategories.value = [];
        selectedSubcategories.value = [];
    }

    function toggleSubcategorySelection(subcategoryName: string): void {
        const index = selectedSubcategories.value.indexOf(subcategoryName);
        if (index >= 0) {
            selectedSubcategories.value.splice(index, 1);
            return;
        }

        selectedSubcategories.value.push(subcategoryName);
    }

    function selectAllSubcategories(): void {
        selectedSubcategories.value = Array.from(new Set(visibleSubcategories.value.map((item) => item.name)));
    }

    function toggleProductSelection(productName: string): void {
        const index = selectedProducts.value.indexOf(productName);
        if (index >= 0) {
            selectedProducts.value.splice(index, 1);
            return;
        }

        selectedProducts.value.push(productName);
    }

    function selectAllFilteredProducts(): void {
        for (const prod of filteredPickerProducts.value) {
            if (!selectedProducts.value.includes(prod.name)) {
                selectedProducts.value.push(prod.name);
            }
        }
    }

    function addCustomProductFromSearch(): void {
        const trimmed = productSearchQuery.value.trim();
        if (!trimmed) {
            return;
        }
        if (!selectedProducts.value.includes(trimmed)) {
            selectedProducts.value.push(trimmed);
        }
        productSearchQuery.value = '';
    }

    function resetForm(): void {
        name.value = props.project?.name ?? '';
        description.value = props.project?.description ?? '';
        seoTitle.value = props.project?.seo_title ?? '';
        seoDescription.value = props.project?.seo_description ?? '';
        seoKeywords.value = props.project?.seo_keywords ?? '';
        location.value = props.project?.location ?? '';

        const validCatNames = new Set(props.categories.map((c) => c.name));
        selectedCategories.value = splitCsvValues(props.project?.category).filter((c) => validCatNames.has(c));

        const validSubNames = new Set(visibleSubcategories.value.map((s) => s.name));
        selectedSubcategories.value = splitCsvValues(props.project?.subcategory).filter((s) => validSubNames.has(s));

        selectedProducts.value = Array.isArray(props.project?.products) ? [...props.project.products] : [];
        productSearchQuery.value = '';
        filterBySelectedCategory.value = true;
        type.value = props.project?.type ?? '';
        clearSelectedImages();
        toastMessage.value = '';
        isToastVisible.value = false;
    }

    function closeModal(): void {
        if (!isSubmitting.value && !isProcessingImage.value) {
            emit('update:open', false);
        }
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

    async function handleImageFiles(event: Event): Promise<void> {
        const input = event.target;
        if (!(input instanceof HTMLInputElement)) {
            return;
        }

        const files = Array.from(input.files ?? []);
        if (!files.length) {
            return;
        }

        if (files.length > 3) {
            showToast('Bạn chỉ có thể chọn tối đa 3 ảnh cho mỗi dự án.');
            input.value = '';
            return;
        }

        if (files.some((file) => !file.type.startsWith('image/'))) {
            showToast('Tệp đã chọn không phải ảnh. Vui lòng chỉ chọn tệp ảnh.');
            input.value = '';
            return;
        }

        if (files.some((file) => file.size > 5 * 1024 * 1024)) {
            showToast('Mỗi ảnh phải nhỏ hơn 5 MB.');
            input.value = '';
            return;
        }

        isProcessingImage.value = true;

        try {
            const optimizedImages = await Promise.all(files.map((file) => optimizeImage(file)));
            clearSelectedImages();
            selectedImages.value = optimizedImages;
            selectedImagePreviewUrls.value = optimizedImages.map((image) => URL.createObjectURL(image));
            showToast(`Đã chọn ${optimizedImages.length} ảnh dự án.`);
        } catch {
            showToast('Không thể xử lý ảnh. Vui lòng chọn lại ảnh.');
        } finally {
            input.value = '';
            isProcessingImage.value = false;
        }
    }

    async function optimizeImage(file: File): Promise<File> {
        if (typeof createImageBitmap !== 'function') {
            return file;
        }

        let bitmap: ImageBitmap;

        try {
            bitmap = await createImageBitmap(file);
        } catch {
            return file;
        }

        try {
            const scale = Math.min(1, 1400 / Math.max(bitmap.width, bitmap.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(bitmap.width * scale));
            canvas.height = Math.max(1, Math.round(bitmap.height * scale));

            const context = canvas.getContext('2d');
            if (!context) {
                return file;
            }

            context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
            const blob = await new Promise<Blob | null>((resolve) => {
                canvas.toBlob(resolve, 'image/webp', 0.78);
            });

            return blob
                ? new File([blob], `${file.name.replace(/\.[^.]+$/, '')}.webp`, { type: 'image/webp' })
                : file;
        } finally {
            bitmap.close();
        }
    }

    function clearSelectedImages(): void {
        selectedImagePreviewUrls.value.forEach((url) => URL.revokeObjectURL(url));
        selectedImages.value = [];
        selectedImagePreviewUrls.value = [];
    }

    function removeSelectedImage(index: number): void {
        const previewUrl = selectedImagePreviewUrls.value[index];
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }

        selectedImages.value.splice(index, 1);
        selectedImagePreviewUrls.value.splice(index, 1);
    }

    function saveProject(): void {
        if (isSubmitting.value || isProcessingImage.value) {
            return;
        }
        if (selectedCategories.value.length === 0) {
            showToast('Vui lòng chọn ít nhất một hạng mục.');
            return;
        }
        if (selectedSubcategories.value.length === 0) {
            showToast('Vui lòng chọn ít nhất một loại sản phẩm / nhóm vật tư.');
            return;
        }
        if (!props.project && selectedImages.value.length === 0) {
            showToast('Vui lòng chọn ít nhất một ảnh cho dự án.');
            return;
        }

        isSubmitting.value = true;
        const data = {
            name: name.value,
            description: description.value,
            seo_title: seoTitle.value,
            seo_description: seoDescription.value,
            seo_keywords: seoKeywords.value,
            location: location.value,
            category: selectedCategories.value.join(', '),
            subcategory: selectedSubcategories.value.join(', '),
            categories: selectedCategories.value,
            subcategories: selectedSubcategories.value,
            products: selectedProducts.value,
            type: type.value,
            images: selectedImages.value.length ? selectedImages.value : null,
        };
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                emit('update:open', false);
                emit('saved', props.project ? 'updated' : 'created');
            },
            onError: (errors: Record<string, string>) => {
                const firstError = Object.values(errors)[0];
                showToast(typeof firstError === 'string' ? firstError : 'Không thể lưu dự án. Vui lòng kiểm tra thông tin.');
            },
            onFinish: () => {
                isSubmitting.value = false;
            },
        };

        if (props.project) {
            router.post(`/admin/case-studies/${props.project.id}`, { ...data, _method: 'put' }, options);
            return;
        }

        router.post('/admin/case-studies', data, options);
    }

    onBeforeUnmount(() => {
        clearSelectedImages();

        if (toastTimeout) {
            clearTimeout(toastTimeout);
        }
    });
</script>

<style scoped>
    .product-picker-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 6px;
    }

    .product-picker-head label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin: 0;
    }

    .product-picker-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        background: #18181b;
        color: #fff;
        font-size: 10px;
        font-weight: 800;
    }

    .product-picker-controls {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .product-filter-toggle,
    .product-clear-btn {
        border: 1px solid #e4e4e7;
        border-radius: 8px;
        background: #ffffff;
        color: #27272a;
        padding: 5px 10px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        transition: background .22s cubic-bezier(.22, 1, .36, 1), color .22s ease, border-color .22s ease, transform .15s ease;
    }

    .product-filter-toggle:hover {
        border-color: #18181b;
        background: #18181b;
        color: #ffffff;
    }

    .product-filter-toggle.active {
        border-color: #18181b;
        background: #18181b;
        color: #ffffff;
    }

    .product-filter-toggle.active:hover {
        border-color: #18181b;
        background: #f4f4f5;
        color: #18181b;
    }

    .product-clear-btn {
        border-color: #fecaca;
        color: #dc2626;
    }

    .product-clear-btn:hover {
        border-color: #dc2626;
        background: #dc2626;
        color: #ffffff;
    }

    .selected-products-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 8px;
    }

    .selected-product-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 9px;
        border: 1px solid #52525b;
        border-radius: 3px;
        background: #f4f4f5;
        color: #09090b;
        font-size: 11.5px;
        font-weight: 700;
    }

    .selected-product-chip button {
        border: 0;
        background: transparent;
        color: #18181b;
        padding: 0;
        font-size: 14px;
        font-weight: 800;
        line-height: 1;
        cursor: pointer;
    }

    .selected-product-chip button:hover {
        color: #b42318;
    }

    .product-picker-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 7px;
        max-height: 196px;
        overflow-y: auto;
        margin-top: 8px;
        padding: 8px;
        border: 1px solid #e4e4e7;
        border-radius: 4px;
        background: #fafafa;
    }

    .multi-choice-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 7px;
        max-height: 168px;
        overflow-y: auto;
        padding: 8px;
        border: 1px solid #e4e4e7;
        border-radius: 4px;
        background: #fafafa;
    }

    .multi-choice-chip {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 8px 10px;
        border: 1px solid #e4e4e7;
        border-radius: 3px;
        background: #ffffff;
        color: #09090b;
        text-align: left;
        cursor: pointer;
        transition: border-color .18s, background .18s, box-shadow .18s;
    }

    .multi-choice-chip:hover {
        border-color: #18181b;
        background: #fafafa;
    }

    .multi-choice-chip.selected {
        border-color: #18181b;
        background: #f4f4f5;
        box-shadow: inset 0 0 0 1px #18181b;
    }

    .multi-choice-chip.selected .product-picker-check {
        border-color: #27272a;
        background: #18181b;
        color: #fff;
    }

    .multi-choice-copy {
        min-width: 0;
        display: grid;
        gap: 2px;
    }

    .multi-choice-copy b {
        font-size: 12px;
        font-weight: 700;
        color: #09090b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .multi-choice-copy small {
        font-size: 10.5px;
        color: #71717a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .product-search-row {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .product-search-row input {
        flex: 1;
        min-width: 0;
    }

    .product-picker-item {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 8px 10px;
        border: 1px solid #e4e4e7;
        border-radius: 3px;
        background: #ffffff;
        color: #09090b;
        text-align: left;
        cursor: pointer;
        transition: border-color .18s, background .18s, box-shadow .18s;
    }

    .product-picker-item:hover {
        border-color: #18181b;
        background: #fafafa;
    }

    .product-picker-item.selected {
        border-color: #18181b;
        background: #f4f4f5;
        box-shadow: inset 0 0 0 1px #18181b;
    }

    .product-picker-check {
        width: 20px;
        height: 20px;
        border: 1px solid #d4d4d8;
        border-radius: 3px;
        background: #fff;
        color: #18181b;
        font-size: 11px;
        font-weight: 900;
        display: grid;
        place-items: center;
        flex: none;
    }

    .product-picker-item.selected .product-picker-check {
        border-color: #27272a;
        background: #18181b;
        color: #fff;
    }

    .product-picker-copy {
        min-width: 0;
        display: grid;
        gap: 2px;
    }

    .product-picker-copy b {
        font-size: 12px;
        font-weight: 700;
        color: #09090b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .product-picker-copy small {
        font-size: 10.5px;
        color: #71717a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    @media (max-width: 560px) {
        .product-picker-grid {
            grid-template-columns: 1fr;
        }
    }

    .image-upload {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        min-height: 62px;
        padding: 12px 14px;
        border: 1px dashed #18181b;
        border-radius: 9px;
        background: #fafafa;
        cursor: pointer;
    }

    .image-upload small {
        display: block;
        margin-top: 4px;
        color: #71717a;
    }

    .image-upload input[type='file'] {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
    }

    .project-image-preview-wrap {
        position: relative;
        width: fit-content;
        margin-top: 10px;
    }

    .project-image-preview {
        display: block;
        width: min(220px, 100%);
        max-height: 160px;
        object-fit: contain;
        border: 1px solid #e4e4e7;
        border-radius: 9px;
    }

    .image-remove {
        position: absolute;
        top: 5px;
        right: 5px;
        width: 26px;
        height: 26px;
        border: 0;
        border-radius: 50%;
        background: #fff;
        color: #b42318;
        font-size: 20px;
        cursor: pointer;
    }

    .project-images-preview {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 9px;
        margin-top: 10px;
    }

    .project-images-preview .project-image-preview-wrap {
        width: 100%;
        min-width: 0;
        margin-top: 0;
    }

    .project-images-preview .project-image-preview {
        width: 100%;
        height: 125px;
        max-height: none;
        object-fit: cover;
    }
</style>
