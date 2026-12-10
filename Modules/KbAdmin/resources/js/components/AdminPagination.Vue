<script setup lang="ts">
    import { computed } from 'vue';
    import { ADMIN_PAGE_SIZE } from '../composables/useClientPagination';

    const props = withDefaults(
        defineProps<{
            currentPage: number;
            totalItems: number;
            pageSize?: number;
        }>(),
        {
            pageSize: ADMIN_PAGE_SIZE,
        },
    );

    const emit = defineEmits<{
        pageChange: [page: number];
    }>();

    const resolvedPageSize = computed(() => Math.max(1, props.pageSize));
    const pageCount = computed(() => Math.ceil(props.totalItems / resolvedPageSize.value));
    const firstPage = computed(() => Math.max(1, Math.min(props.currentPage - 2, pageCount.value - 4)));
    const visiblePages = computed(() => Array.from(
        { length: Math.min(5, pageCount.value) },
        (_, index) => firstPage.value + index,
    ));
    const firstItem = computed(() => (props.currentPage - 1) * resolvedPageSize.value + 1);
    const lastItem = computed(() => Math.min(props.currentPage * resolvedPageSize.value, props.totalItems));
</script>

<template>
    <nav v-if="totalItems > resolvedPageSize" class="admin-pagination" aria-label="Phân trang">
        <span class="pagination-summary">Hiển thị {{ firstItem }}–{{ lastItem }} / {{ totalItems }} bản ghi</span>
        <div class="pagination-controls">
            <button
                class="pagination-button"
                type="button"
                :disabled="currentPage === 1"
                aria-label="Trang trước"
                @click="emit('pageChange', currentPage - 1)"
            >
                ‹
            </button>
            <button
                v-for="page in visiblePages"
                :key="page"
                class="pagination-button"
                :class="{ active: page === currentPage }"
                type="button"
                :aria-label="`Trang ${page}`"
                :aria-current="page === currentPage ? 'page' : undefined"
                @click="emit('pageChange', page)"
            >
                {{ page }}
            </button>
            <button
                class="pagination-button"
                type="button"
                :disabled="currentPage === pageCount"
                aria-label="Trang sau"
                @click="emit('pageChange', currentPage + 1)"
            >
                ›
            </button>
        </div>
    </nav>
</template>

<style scoped>
    .admin-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 14px;
        color: var(--muted);
        font-size: 12px;
    }

    .pagination-controls {
        display: flex;
        gap: 5px;
    }

    .pagination-button {
        min-width: 32px;
        height: 32px;
        padding: 0 8px;
        border: 1px solid #e4e4e7;
        border-radius: 8px;
        background: #ffffff;
        color: #27272a;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.22s cubic-bezier(0.22, 1, 0.36, 1), color 0.22s ease, border-color 0.22s ease, transform 0.15s ease;
    }

    .pagination-button:hover:not(:disabled) {
        background: #18181b;
        color: #ffffff;
        border-color: #18181b;
    }

    .pagination-button:active:not(:disabled) {
        transform: scale(0.97);
    }

    .pagination-button.active {
        border-color: #18181b;
        background: #18181b;
        color: #ffffff;
    }

    .pagination-button.active:hover:not(:disabled) {
        background: #f4f4f5;
        color: #18181b;
        border-color: #18181b;
    }

    .pagination-button:disabled {
        cursor: not-allowed;
        opacity: 0.45;
    }

    @media (max-width: 520px) {
        .admin-pagination {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>
